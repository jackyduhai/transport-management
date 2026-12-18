<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\OrderItem;
use App\Models\Province;
use App\Models\City;
use App\Models\District;
use App\Models\Quotation;
use App\Models\TransportCycle;
use App\Models\VehicleType;
use App\Services\FreightCalculationService;
use App\Services\QueryOptimizerService;
use App\Services\OrderNoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 发货单控制器（优化版本）
 * 
 * 性能优化：
 * 1. 使用QueryOptimizerService自动预加载关联模型
 * 2. 列表查询使用分页和缓存
 * 3. 批量操作使用事务和批量插入
 * 4. 运费计算使用缓存
 */
class DeliveryOrderController extends Controller
{
    protected FreightCalculationService $freightService;
    protected QueryOptimizerService $queryOptimizer;
    
    public function __construct(
        FreightCalculationService $freightService,
        QueryOptimizerService $queryOptimizer
    ) {
        $this->freightService = $freightService;
        $this->queryOptimizer = $queryOptimizer;
    }

    /**
     * 发货单列表（优化版本）
     */
    public function index(Request $request)
    {
        $startTime = microtime(true);
        $cacheKey = $this->getListCacheKey($request);
        
        // 使用缓存（仅对无实时性要求的查询）
        $useCache = !$request->has('nocache') && !$request->has('keyword');
        
        if ($useCache) {
            $cached = Cache::get($cacheKey);
            if ($cached) {
                return response()->json([
                    'success' => true,
                    'data' => $cached,
                    'cached' => true,
                ]);
            }
        }

        // 基础查询 - 预加载 items 明细（用于前端重量兜底计算）
        $query = DeliveryOrder::query()->with('items');

        // 搜索条件
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('order_no', 'like', "%{$keyword}%")
                    ->orWhere('source_order_no', 'like', "%{$keyword}%")
                    ->orWhere('customer_name', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('customer_name')) {
            $query->where('customer_name', 'like', '%' . $request->customer_name . '%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('delivery_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('delivery_date', '<=', $request->date_to);
        }

        if ($request->filled('merge_status')) {
            $query->where('merge_status', $request->merge_status);
        }

        if ($request->has('exclude_merged') && $request->boolean('exclude_merged')) {
            $query->where('merge_status', '!=', 'merged');
        }

        // 选择特定字段减少数据传输（包含发货单管理列表所需字段）
        $query->select([
            'id', 'order_no', 'source_order_no', 'customer_id', 'customer_name', 'delivery_date',
            'sales_person', 'province', 'province_code', 'city', 'city_code', 'district', 'district_code',
            'detail_address', 'contact_name', 'contact_phone', 'vehicle_type_id', 'total_quantity',
            'total_weight', 'freight_amount', 'other_fees_amount', 'merge_status', 'created_at'
        ]);

        $perPage = min($request->input('per_page', 20), 100); // 限制最大每页数量
        $orders = $query->orderBy('created_at', 'desc')
            ->paginate($perPage);

        // 修复重量：如果有商品明细，优先从 items 重新汇总（避免 total_weight 脏数据）
        foreach ($orders->items() as $order) {
            $items = $order->items;
            if ($items && $items->count() > 0) {
                $itemWeight = $items->sum('total_weight');
                if ($itemWeight == 0) {
                    $itemWeight = $items->sum('quantity');
                }
                if ($itemWeight == 0) {
                    $itemWeight = $items->sum(function ($item) {
                        return (float)($item->unit_weight ?? 0) * (int)($item->pieces ?? 0);
                    });
                }
                if ($itemWeight > 0) {
                    $order->total_weight = $itemWeight;
                }
            }
        }

        $result = [
            'items' => $orders->items(),
            'pagination' => [
                'total' => $orders->total(),
                'per_page' => $orders->perPage(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
            ],
        ];

        // 缓存结果
        if ($useCache) {
            Cache::put($cacheKey, $result, 60); // 缓存1分钟
        }

        $duration = (microtime(true) - $startTime) * 1000;
        
        if ($duration > 200) {
            Log::warning("Slow delivery order list query: {$duration}ms", [
                'params' => $request->all(),
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $result,
            'query_time_ms' => round($duration, 2),
        ]);
    }

    /**
     * 创建发货单（PRD-003 版本）
     * 
     * 支持功能：
     * 1. 车型选择（vehicle_type_id）
     * 2. 免运费产品处理（is_free_freight）
     * 3. 其他费用计算（other_fees）
     * 4. 区域代码（province_code, city_code, district_code）
     */
    public function store(Request $request)
    {
        $startTime = microtime(true);
        
        $validated = $request->validate([
            'customer_id' => 'nullable|string|exists:customers,id',
            'customer_name' => 'required_without:customer_id|string|max:100',
            'customer_department_id' => 'nullable|string|exists:customer_departments,id',
            'department' => 'nullable|string|max:100',
            'delivery_date' => 'nullable|date',
            'sales_person' => 'nullable|string|max:50',
            'source_order_no' => 'nullable|string|max:50',
            'order_no' => 'nullable|string|max:50',
            // 不强制 exists 验证，服务层会处理无效车型ID回退
            'vehicle_type_id' => 'nullable|string',
            'province' => 'nullable|string|max:50',
            'province_code' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:50',
            'city_code' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:50',
            'district_code' => 'nullable|string|max:20',
            'detail_address' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:50',
            'contact_phone' => 'nullable|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.goods_name' => 'required|string|max:100',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit_weight' => 'nullable|numeric|min:0',
            'items.*.weight' => 'nullable|numeric|min:0',
            'items.*.volume' => 'nullable|numeric|min:0',
            'items.*.is_free_freight' => 'nullable|boolean',
            'items.*.is_heat_preservation' => 'nullable|boolean',
            'items.*.is_chartered' => 'nullable|boolean',
            'items.*.is_dangerous' => 'nullable|boolean',
            'other_fees' => 'nullable|array',
            'other_fees.*.rule_id' => 'required_with:other_fees|string',
            'other_fees.*.quantity' => 'nullable|numeric|min:0',
            'remark' => 'nullable|string',
            // 兼容 V4 规则格式（vehicle_type_id + region_configs）和 V3 归一化格式
            'freight_rules' => 'nullable|array',
        ]);

        try {
            DB::beginTransaction();

            // 统一发货单号格式
            $validated['order_no'] = OrderNoService::normalize($validated['order_no'] ?? null) ?: null;

            // 如果传入了自定义发货单号，校验唯一性
            if (!empty($validated['order_no'])) {
                $exists = DeliveryOrder::where('order_no', $validated['order_no'])->exists();
                if ($exists) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => '该发货单号已存在，不允许重复录入',
                    ], 422);
                }
            }

            // 客户管理模块已移除，客户信息直接从前端传入
            $customer = null;
            $department = null;
            if (!empty($validated['customer_id'])) {
                $customer = Customer::find($validated['customer_id']);
            }
            if (!empty($validated['customer_department_id'])) {
                $department = CustomerDepartment::find($validated['customer_department_id']);
            }

            // 构建商品明细（处理免运费产品）
            $itemsForCalculation = [];
            $totalWeight = 0;
            $totalVolume = 0;
            $totalQuantity = 0;

            foreach ($validated['items'] as $item) {
                $itemUnitWeight = $item['unit_weight'] ?? 0;
                $itemPieces = $item['pieces'] ?? 0;
                // 优先使用前端传入的 total_weight；quantity 字段本身就是总重量，直接用 quantity
                $itemQuantity = $item['quantity'] ?? $itemPieces;
                $itemCalcWeight = $itemQuantity ?: ($itemUnitWeight * $itemPieces);
                $itemWeight = $item['total_weight'] ?? $itemCalcWeight;
                $itemVolume = $item['volume'] ?? 0;
                $isFreeFreight = $item['is_free_freight'] ?? false;
                
                $itemsForCalculation[] = [
                    'goods_name' => $item['goods_name'],
                    'total_weight' => $itemWeight,
                    'is_free_freight' => $isFreeFreight,
                ];
                
                $totalWeight += $itemWeight;
                $totalVolume += $itemVolume;
                $totalQuantity += $itemQuantity;
            }

            // 构建其他费用数据
            $otherFees = [];
            if (!empty($validated['other_fees'])) {
                foreach ($validated['other_fees'] as $fee) {
                    $otherFees[] = [
                        'rule_id' => $fee['rule_id'],
                        'quantity' => $fee['quantity'] ?? 1,
                    ];
                }
            }

            // 自动计算运费（使用新的 PRD-003 计算服务）
            $freightData = [
                'province' => $validated['province_code'] ?? $validated['province'] ?? ($customer ? $customer->province : null),
                'city' => $validated['city_code'] ?? $validated['city'] ?? ($customer ? $customer->city : null),
                'district' => $validated['district_code'] ?? $validated['district'] ?? ($customer ? $customer->district : null),
                'vehicle_type_id' => $validated['vehicle_type_id'] ?? null,
                'items' => $itemsForCalculation,
                'other_fees' => $otherFees,
            ];
            
            $freightResult = $this->freightService->calculate($freightData);
            
            if (!$freightResult['success']) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => $freightResult['message'] ?? '运费计算失败',
                ], 422);
            }

            $freightAmount = $freightResult['data']['freight_amount'] ?? 0;
            $otherFeesTotal = $freightResult['data']['other_fees_total'] ?? 0;
            $totalAmount = $freightResult['data']['total_amount'] ?? $freightAmount;

            // 创建发货单
            $order = DeliveryOrder::create([
                'customer_id' => $validated['customer_id'] ?? null,
                'customer_name' => $validated['customer_name'] ?? ($customer ? $customer->name : null),
                'customer_department_id' => $validated['customer_department_id'] ?? null,
                'delivery_date' => $validated['delivery_date'] ?? now(),
                'sales_person' => $validated['sales_person'] ?? ($customer ? $customer->sales_person : null),
                'source_order_no' => $validated['source_order_no'] ?? null,
                'order_no' => $validated['order_no'] ?? null,
                'vehicle_type_id' => $validated['vehicle_type_id'] ?? null,
                'province' => $validated['province'] ?? ($customer ? $customer->province : null),
                'province_code' => $validated['province_code'] ?? null,
                'city' => $validated['city'] ?? ($customer ? $customer->city : null),
                'city_code' => $validated['city_code'] ?? null,
                'district' => $validated['district'] ?? ($customer ? $customer->district : null),
                'district_code' => $validated['district_code'] ?? null,
                'detail_address' => $validated['detail_address'] ?? ($customer ? $customer->detail_address : null),
                'contact_name' => $validated['contact_person'] ?? ($customer ? $customer->contact_person : null),
                'contact_phone' => $validated['contact_phone'] ?? ($customer ? $customer->contact_phone : null),
                'total_weight' => $totalWeight,
                'total_volume' => $totalVolume,
                'total_quantity' => $totalQuantity,
                'freight_amount' => $freightAmount,
                'other_fees_amount' => $otherFeesTotal,
                'remark' => $validated['remark'] ?? null,
                'creator_id' => Auth::id(),
            ]);

            // 批量创建发货单明细
            $orderItems = [];
            foreach ($validated['items'] as $item) {
                $unitWeight = $item['unit_weight'] ?? 0;
                $pieces = $item['pieces'] ?? 0;
                // 优先使用前端传入的 total_weight；quantity 字段本身就是总重量
                $quantity = $item['quantity'] ?? $pieces;
                $calcWeight = $quantity ?: ($unitWeight * $pieces);
                $totalWeight = $item['total_weight'] ?? $calcWeight;
                $unitVolume = $item['unit_volume'] ?? $item['volume'] ?? 0;
                $orderItems[] = [
                    'id' => (string) Str::uuid(),
                    'order_id' => $order->id,
                    'goods_name' => $item['goods_name'],
                    'quantity' => $quantity,
                    'pieces' => $pieces,
                    'unit_weight' => $unitWeight,
                    'total_weight' => $totalWeight,
                    'unit_volume' => $unitVolume,
                    'total_volume' => $item['total_volume'] ?? (($unitVolume * $quantity) ?: ($unitVolume * $pieces)),
                    'is_free_freight' => $item['is_free_freight'] ?? false,
                    'is_heat_preservation' => $item['is_heat_preservation'] ?? false,
                    'is_chartered' => $item['is_chartered'] ?? false,
                    'is_dangerous' => $item['is_dangerous'] ?? false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // 使用批量插入
            if (!empty($orderItems)) {
                OrderItem::insert($orderItems);
            }

            // 保存其他费用明细到订单表
            $otherFeesDetail = [];
            if (!empty($validated['other_fees']) && !empty($freightResult['data']['other_fees'])) {
                foreach ($freightResult['data']['other_fees'] as $index => $feeDetail) {
                    $otherFeesDetail[] = [
                        'rule_id' => $validated['other_fees'][$index]['rule_id'] ?? null,
                        'fee_name' => $feeDetail['fee_name'] ?? '其他费用',
                        'quantity' => $feeDetail['quantity'] ?? 1,
                        'unit_price' => $feeDetail['unit_price'] ?? 0,
                        'amount' => $feeDetail['amount'] ?? 0,
                    ];
                }
            }

            $order->update([
                'other_fees_detail' => $otherFeesDetail,
            ]);

            // 自动创建关联报价单
            $this->createQuotationForOrder($order, $freightResult['data'] ?? [], $otherFeesDetail);

            DB::commit();

            // 清除列表缓存
            $this->clearListCache();

            $duration = (microtime(true) - $startTime) * 1000;

            return response()->json([
                'success' => true,
                'message' => '发货单创建成功',
                'data' => [
                    'order' => $order->load('items'),
                    'freight_calculation' => $freightResult['data'] ?? null,
                ],
                'processing_time_ms' => round($duration, 2),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create delivery order: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => '创建失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 获取发货单详情（优化版本）
     */
    public function show($id)
    {
        $cacheKey = "delivery_order:{$id}";
        
        $order = Cache::remember($cacheKey, 300, function () use ($id) {
            // 客户管理模块已移除，取消 customer 关联
            return DeliveryOrder::with(['items', 'quotations', 'customerDepartment'])
                ->findOrFail($id);
        });

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * 更新发货单（支持完整字段编辑）
     */
    public function update(Request $request, $id)
    {
        $order = DeliveryOrder::findOrFail($id);

        $validated = $request->validate([
            'customer_id' => 'nullable|string|exists:customers,id',
            'customer_name' => 'nullable|string|max:100',
            'customer_department_id' => 'nullable|string|exists:customer_departments,id',
            'department' => 'nullable|string|max:100',
            'delivery_date' => 'nullable|date',
            'sales_person' => 'nullable|string|max:50',
            'source_order_no' => 'nullable|string|max:50',
            'order_no' => 'nullable|string|max:50',
            // 不强制 exists 验证，服务层会处理无效车型ID回退
            'vehicle_type_id' => 'nullable|string',
            'province' => 'nullable|string|max:50',
            'province_code' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:50',
            'city_code' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:50',
            'district_code' => 'nullable|string|max:20',
            'detail_address' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:50',
            'contact_phone' => 'nullable|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.goods_name' => 'required|string|max:100',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit_weight' => 'nullable|numeric|min:0',
            'items.*.weight' => 'nullable|numeric|min:0',
            'items.*.volume' => 'nullable|numeric|min:0',
            'items.*.is_free_freight' => 'nullable|boolean',
            'items.*.is_heat_preservation' => 'nullable|boolean',
            'items.*.is_chartered' => 'nullable|boolean',
            'items.*.is_dangerous' => 'nullable|boolean',
            'other_fees' => 'nullable|array',
            'other_fees.*.rule_id' => 'required_with:other_fees|string',
            'other_fees.*.quantity' => 'nullable|numeric|min:0',
            'remark' => 'nullable|string',
            'merge_status' => 'nullable|string|in:none,merged',
            'merge_group_id' => 'nullable|string',
            // 兼容 V4 规则格式（vehicle_type_id + region_configs）和 V3 归一化格式
            'freight_rules' => 'nullable|array',
        ]);

        try {
            DB::beginTransaction();

            // 统一发货单号格式
            $validated['order_no'] = OrderNoService::normalize($validated['order_no'] ?? null) ?: null;

            // 如果修改了发货单号，校验唯一性（排除当前订单）
            if (!empty($validated['order_no']) && $validated['order_no'] !== $order->order_no) {
                $exists = DeliveryOrder::where('order_no', $validated['order_no'])
                    ->where('id', '!=', $order->id)
                    ->exists();
                if ($exists) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => '该发货单号已存在，不允许重复录入',
                    ], 422);
                }
            }

            $customer = null;
            $department = null;
            if (!empty($validated['customer_id'])) {
                $customer = Customer::find($validated['customer_id']);
            }
            if (!empty($validated['customer_department_id'])) {
                $department = CustomerDepartment::find($validated['customer_department_id']);
            }

            // 构建商品明细并重新计算运费
            $itemsForCalculation = [];
            $totalWeight = 0;
            $totalVolume = 0;
            $totalQuantity = 0;

            foreach ($validated['items'] as $item) {
                $itemUnitWeight = $item['unit_weight'] ?? 0;
                $itemPieces = $item['pieces'] ?? 0;
                // 优先使用前端传入的 total_weight；quantity 字段本身就是总重量
                $itemQuantity = $item['quantity'] ?? $itemPieces;
                $itemCalcWeight = $itemQuantity ?: ($itemUnitWeight * $itemPieces);
                $itemWeight = $item['total_weight'] ?? $itemCalcWeight;
                $itemVolume = $item['volume'] ?? 0;
                $isFreeFreight = $item['is_free_freight'] ?? false;

                $itemsForCalculation[] = [
                    'goods_name' => $item['goods_name'],
                    'total_weight' => $itemWeight,
                    'is_free_freight' => $isFreeFreight,
                ];

                $totalWeight += $itemWeight;
                $totalVolume += $itemVolume;
                $totalQuantity += $itemQuantity;
            }

            $otherFees = [];
            if (!empty($validated['other_fees'])) {
                foreach ($validated['other_fees'] as $fee) {
                    $otherFees[] = [
                        'rule_id' => $fee['rule_id'],
                        'quantity' => $fee['quantity'] ?? 1,
                    ];
                }
            }

            $freightData = [
                'province' => $validated['province_code'] ?? $validated['province'] ?? ($customer ? $customer->province : null),
                'city' => $validated['city_code'] ?? $validated['city'] ?? ($customer ? $customer->city : null),
                'district' => $validated['district_code'] ?? $validated['district'] ?? ($customer ? $customer->district : null),
                'vehicle_type_id' => $validated['vehicle_type_id'] ?? null,
                'items' => $itemsForCalculation,
                'other_fees' => $otherFees,
            ];

            // 如果前端传入了运费规则，使用前端规则进行计算
            if (!empty($validated['freight_rules'])) {
                $freightData['freight_rules'] = $validated['freight_rules'];
            }

            $freightResult = $this->freightService->calculate($freightData);

            if (!$freightResult['success']) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => $freightResult['message'] ?? '运费计算失败',
                ], 422);
            }

            $freightAmount = $freightResult['data']['freight_amount'] ?? 0;
            $otherFeesTotal = $freightResult['data']['other_fees_total'] ?? 0;
            $totalAmount = $freightResult['data']['total_amount'] ?? $freightAmount;

            // 删除旧明细，插入新明细（必须在更新主表前完成，避免 saved 事件读到旧 items）
            $order->items()->delete();
            $orderItems = [];
            foreach ($validated['items'] as $item) {
                $unitWeight = $item['unit_weight'] ?? 0;
                $pieces = $item['pieces'] ?? 0;
                // 优先使用前端传入的 total_weight；quantity 字段本身就是总重量
                $quantity = $item['quantity'] ?? $pieces;
                $calcWeight = $quantity ?: ($unitWeight * $pieces);
                $totalWeight = $item['total_weight'] ?? $calcWeight;
                $unitVolume = $item['unit_volume'] ?? $item['volume'] ?? 0;
                $orderItems[] = [
                    'id' => (string) Str::uuid(),
                    'order_id' => $order->id,
                    'goods_name' => $item['goods_name'],
                    'quantity' => $quantity,
                    'pieces' => $pieces,
                    'unit_weight' => $unitWeight,
                    'total_weight' => $totalWeight,
                    'unit_volume' => $unitVolume,
                    'total_volume' => $item['total_volume'] ?? (($unitVolume * $quantity) ?: ($unitVolume * $pieces)),
                    'is_free_freight' => $item['is_free_freight'] ?? false,
                    'is_heat_preservation' => $item['is_heat_preservation'] ?? false,
                    'is_chartered' => $item['is_chartered'] ?? false,
                    'is_dangerous' => $item['is_dangerous'] ?? false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if (!empty($orderItems)) {
                OrderItem::insert($orderItems);
            }

            // 更新发货单主表（使用 saveQuietly 避免触发 saved 事件，因为 items 已更新）
            $order->saveQuietly([
                'customer_id' => $validated['customer_id'] ?? $order->customer_id,
                'customer_name' => $validated['customer_name'] ?? ($customer ? $customer->name : $order->customer_name),
                'customer_department_id' => $validated['customer_department_id'] ?? $order->customer_department_id,
                'delivery_date' => $validated['delivery_date'] ?? $order->delivery_date,
                'sales_person' => $validated['sales_person'] ?? ($customer ? $customer->sales_person : $order->sales_person),
                'source_order_no' => $validated['source_order_no'] ?? $order->source_order_no,
                'order_no' => $validated['order_no'] ?? $order->order_no,
                'vehicle_type_id' => $validated['vehicle_type_id'] ?? $order->vehicle_type_id,
                'province' => $validated['province'] ?? ($customer ? $customer->province : $order->province),
                'province_code' => $validated['province_code'] ?? $order->province_code,
                'city' => $validated['city'] ?? ($customer ? $customer->city : $order->city),
                'city_code' => $validated['city_code'] ?? $order->city_code,
                'district' => $validated['district'] ?? ($customer ? $customer->district : $order->district),
                'district_code' => $validated['district_code'] ?? $order->district_code,
                'detail_address' => $validated['detail_address'] ?? ($customer ? $customer->detail_address : $order->detail_address),
                'contact_name' => $validated['contact_person'] ?? ($customer ? $customer->contact_person : $order->contact_name),
                'contact_phone' => $validated['contact_phone'] ?? ($customer ? $customer->contact_phone : $order->contact_phone),
                'total_weight' => $totalWeight,
                'total_volume' => $totalVolume,
                'total_quantity' => $totalQuantity,
                'freight_amount' => $freightAmount,
                'other_fees_amount' => $otherFeesTotal,
                'remark' => $validated['remark'] ?? $order->remark,
                'merge_status' => $validated['merge_status'] ?? $order->merge_status,
                'merge_group_id' => $validated['merge_group_id'] ?? $order->merge_group_id,
            ]);

            // 更新其他费用明细
            $otherFeesDetail = [];
            if (!empty($validated['other_fees']) && !empty($freightResult['data']['other_fees'])) {
                foreach ($freightResult['data']['other_fees'] as $index => $feeDetail) {
                    $otherFeesDetail[] = [
                        'rule_id' => $validated['other_fees'][$index]['rule_id'] ?? null,
                        'fee_name' => $feeDetail['fee_name'] ?? '其他费用',
                        'quantity' => $feeDetail['quantity'] ?? 1,
                        'unit_price' => $feeDetail['unit_price'] ?? 0,
                        'amount' => $feeDetail['amount'] ?? 0,
                    ];
                }
            }
            $order->update(['other_fees_detail' => $otherFeesDetail]);

            // 重新生成关联报价单（先删除旧报价单，再创建新报价单）
            $order->quotations()->delete();
            $this->createQuotationForOrder($order, $freightResult['data'] ?? [], $otherFeesDetail);

            DB::commit();

            // 清除缓存
            Cache::forget("delivery_order:{$id}");
            $this->clearListCache();

            return response()->json([
                'success' => true,
                'message' => '更新成功',
                'data' => $order->fresh(['items', 'quotations']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update delivery order: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => '更新失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 删除发货单
     */
    public function destroy($id)
    {
        try {
            $order = DeliveryOrder::findOrFail($id);
            $order->delete();

            // 清除缓存
            Cache::forget("delivery_order:{$id}");
            $this->clearListCache();

            return response()->json([
                'success' => true,
                'message' => '删除成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '删除失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 批量删除发货单
     */
    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:delivery_orders,id',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                DeliveryOrder::whereIn('id', $validated['ids'])->delete();
            });

            // 清除缓存
            foreach ($validated['ids'] as $id) {
                Cache::forget("delivery_order:{$id}");
            }
            $this->clearListCache();

            return response()->json([
                'success' => true,
                'message' => '批量删除成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '批量删除失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 计算运费API
     */
    public function calculateFreight(Request $request)
    {
        $validated = $request->validate([
            'province' => 'nullable|string',
            'city' => 'nullable|string',
            'district' => 'nullable|string',
            'province_code' => 'nullable|string',
            'city_code' => 'nullable|string',
            'district_code' => 'nullable|string',
            // 不强制 exists 验证，允许无效车型ID由服务层回退到默认车型
            'vehicle_type_id' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.goods_name' => 'required|string|max:100',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'items.*.unit_weight' => 'nullable|numeric|min:0',
            'items.*.weight' => 'nullable|numeric|min:0',
            'items.*.total_weight' => 'nullable|numeric|min:0',
            'items.*.volume' => 'nullable|numeric|min:0',
            'items.*.is_free_freight' => 'nullable|boolean',
            'other_fees' => 'nullable|array',
            'other_fees.*.rule_id' => 'required_with:other_fees|string',
            'other_fees.*.quantity' => 'nullable|numeric|min:0',
            // 兼容 V4 规则格式（vehicle_type_id + region_configs）和 V3 归一化格式
            'freight_rules' => 'nullable|array',
        ]);

        // 构造运费计算服务需要的参数
        $freightData = [
            'province' => $validated['province_code'] ?? $validated['province'] ?? '',
            'city' => $validated['city_code'] ?? $validated['city'] ?? '',
            'district' => $validated['district_code'] ?? $validated['district'] ?? '',
            'vehicle_type_id' => $validated['vehicle_type_id'] ?? null,
            'items' => array_map(function ($item) {
                $unitWeight = $item['unit_weight'] ?? 0;
                $pieces = $item['pieces'] ?? 0;
                $quantity = $item['quantity'] ?? $pieces;
                $calcWeight = $quantity ?: ($unitWeight * $pieces);
                $totalWeight = $item['total_weight'] ?? $calcWeight;
                return [
                    'goods_name' => $item['goods_name'],
                    'total_weight' => $totalWeight,
                    'is_free_freight' => $item['is_free_freight'] ?? false,
                ];
            }, $validated['items']),
            'other_fees' => $validated['other_fees'] ?? [],
        ];

        $result = $this->freightService->calculate($freightData);

        // 计算失败时返回 422，与 store/update 的错误语义保持一致；
        // 前端以 success 字段判断，不依赖 HTTP 状态码
        if (empty($result['success'])) {
            return response()->json($result, 422);
        }

        return response()->json($result);
    }

    /**
     * 批量计算运费
     */
    public function batchCalculateFreight(Request $request)
    {
        $validated = $request->validate([
            'orders' => 'required|array',
            'orders.*.customer_id' => 'required|exists:customers,id',
            'orders.*.province' => 'required|string',
            'orders.*.city' => 'required|string',
            'orders.*.vehicle_type' => 'required|string',
            'orders.*.actual_weight' => 'required|numeric|min:0',
            'orders.*.volume' => 'required|numeric|min:0',
        ]);

        $results = $this->freightService->batchCalculate($validated['orders']);

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    /**
     * 生成列表缓存键
     */
    protected function getListCacheKey(Request $request): string
    {
        $params = $request->only(['customer_id', 'date_from', 'date_to', 'page', 'per_page']);
        // v2: 增加 items 明细返回（用于前端重量兜底计算），版本号从 2 起步确保旧缓存失效
        $version = Cache::get('delivery_orders:list:version', 2);
        if ($version < 2) {
            $version = 2;
            Cache::forever('delivery_orders:list:version', 2);
        }
        return 'delivery_orders:list:v' . $version . ':' . md5(serialize($params));
    }

    /**
     * 为发货单自动创建报价单
     */
    protected function createQuotationForOrder(DeliveryOrder $order, array $freightData, array $otherFeesDetail): void
    {
        $vehicleTypeName = null;
        if ($order->vehicle_type_id) {
            $vehicle = VehicleType::find($order->vehicle_type_id);
            $vehicleTypeName = $vehicle?->name;
        }

        // 计算运输周期
        $cycle = TransportCycle::where('is_active', true)
            ->where(function ($query) use ($order) {
                $query->where(function ($q) use ($order) {
                    $q->where('province_code', $order->province_code)
                      ->where('city_code', $order->city_code);
                })->orWhere(function ($q) use ($order) {
                    $q->where('province_code', $order->province_code)
                      ->whereNull('city_code');
                });
            })
            ->orderByDesc('created_at')
            ->first();

        $days = $cycle?->cycle_days ?? 3;
        $deliveryDate = $order->delivery_date?->format('Y-m-d') ?? now()->format('Y-m-d');

        $goodsNames = collect($order->items ?? [])->pluck('goods_name')->filter()->implode(', ');

        Quotation::create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'customer_name' => $order->customer_name,
            'sales_person' => $order->sales_person,
            'contact_name' => $order->contact_name,
            'contact_phone' => $order->contact_phone,
            'province' => $order->province,
            'province_code' => $order->province_code,
            'city' => $order->city,
            'city_code' => $order->city_code,
            'district' => $order->district,
            'district_code' => $order->district_code,
            'detail_address' => $order->detail_address,
            'vehicle_type_id' => $order->vehicle_type_id,
            'vehicle_type_name' => $vehicleTypeName,
            'goods_name' => $goodsNames,
            'source_order_no' => $order->source_order_no,
            'delivery_date' => $order->delivery_date,
            'charge_weight' => $freightData['charge_weight'] ?? $order->total_weight,
            'actual_weight' => $order->total_weight,
            'volume_weight' => $order->total_volume,
            'freight_amount' => $freightData['freight_amount'] ?? 0,
            'other_fees_total' => $freightData['other_fees_total'] ?? 0,
            'other_fees' => $otherFeesDetail,
            'total_amount' => $freightData['total_amount'] ?? ($freightData['freight_amount'] ?? 0),
            'final_amount' => $freightData['total_amount'] ?? ($freightData['freight_amount'] ?? 0),
            'transport_cycle_days' => $days,
            'estimated_arrival_date' => date('Y-m-d', strtotime($deliveryDate . " +{$days} days")),
            'status' => 'confirmed',
            'version' => 1,
            'created_by' => Auth::id(),
        ]);

        // 保持 merge_status 为默认值 'none'，以便该发货单仍可进入合并计费流程
    }

    /**
     * 清除列表缓存
     */
    protected function clearListCache(): void
    {
        // 递增版本号，使所有列表缓存键失效（兼容不支持缓存标签的驱动）
        $currentVersion = Cache::get('delivery_orders:list:version', 2);
        Cache::forever('delivery_orders:list:version', $currentVersion + 1);

        // 使用标签清除（如果使用Redis）
        if (config('cache.default') === 'redis') {
            $this->queryOptimizer->clearCache('delivery_orders:list');
        }
    }

    /**
     * 获取省份列表
     */
    public function provinces()
    {
        try {
            $provinces = Province::orderBy('code')->get(['code', 'name']);
            
            return response()->json([
                'success' => true,
                'data' => $provinces,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch provinces: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => '获取省份列表失败',
            ], 500);
        }
    }

    /**
     * 获取城市列表
     */
    public function cities(Request $request)
    {
        try {
            $provinceCode = $request->input('province_code');
            
            $query = City::orderBy('code');
            
            if ($provinceCode) {
                $query->where('province_code', $provinceCode);
            }
            
            $cities = $query->get(['code', 'name', 'province_code']);
            
            return response()->json([
                'success' => true,
                'data' => $cities,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch cities: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => '获取城市列表失败',
            ], 500);
        }
    }

    /**
     * 获取区县列表
     */
    public function districts(Request $request)
    {
        try {
            $cityCode = $request->input('city_code');
            $provinceCode = $request->input('province_code');
            
            $query = District::orderBy('code');
            
            if ($cityCode) {
                $query->where('city_code', $cityCode);
            }
            
            if ($provinceCode) {
                $query->where('province_code', $provinceCode);
            }
            
            $districts = $query->get(['code', 'name', 'city_code', 'province_code']);
            
            return response()->json([
                'success' => true,
                'data' => $districts,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch districts: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => '获取区县列表失败',
            ], 500);
        }
    }

    /**
     * 检查发货单号是否已存在
     */
    public function checkOrderNo(Request $request)
    {
        $orderNo = $request->input('order_no');
        $excludeId = $request->input('exclude_id');

        if (empty($orderNo)) {
            return response()->json([
                'success' => false,
                'message' => '单号不能为空',
            ], 422);
        }

        $query = DeliveryOrder::where('order_no', $orderNo);
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        $existing = $query->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'exists' => true,
                'message' => '该单号已存在，不允许重复录入',
                'data' => [
                    'order_no' => $orderNo,
                    'existing_order' => [
                        'id' => $existing->id,
                        'created_at' => $existing->created_at,
                    ],
                ],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'exists' => false,
        ]);
    }
}
