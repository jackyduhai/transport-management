<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\OrderItem;
use App\Models\PricingRule;
use App\Models\Quotation;
use App\Models\QuotationHistory;
use App\Models\TransportCycle;
use App\Models\VehicleType;
use App\Services\FreightCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuotationController extends Controller
{
    protected $calculationService;

    public function __construct(FreightCalculationService $calculationService)
    {
        $this->calculationService = $calculationService;
    }

    /**
     * 报价单列表
     */
    public function index(Request $request)
    {
        $query = Quotation::with(['order.items']);

        // 关键词（报价单号/发货单号/客户名称/订单号）
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('quotation_no', 'like', "%{$keyword}%")
                  ->orWhere('source_order_no', 'like', "%{$keyword}%")
                  ->orWhere('customer_name', 'like', "%{$keyword}%")
                  ->orWhereHas('order', function ($sq) use ($keyword) {
                      $sq->where('order_no', 'like', "%{$keyword}%");
                  });
            });
        }

        // 报价状态
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // 发票状态
        if ($request->filled('invoice_status')) {
            $query->where('invoice_status', $request->input('invoice_status'));
        }

        // 客户
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        // 销售
        if ($request->filled('sales_person')) {
            $query->where('sales_person', $request->input('sales_person'));
        }

        // 车型
        if ($request->filled('vehicle_type_id')) {
            $query->where('vehicle_type_id', $request->input('vehicle_type_id'));
        }

        // 省市区
        if ($request->filled('province_code')) {
            $query->where('province_code', $request->input('province_code'));
        }
        if ($request->filled('city_code')) {
            $query->where('city_code', $request->input('city_code'));
        }
        if ($request->filled('district_code')) {
            $query->where('district_code', $request->input('district_code'));
        }

        // 联系人/电话
        if ($request->filled('contact_name')) {
            $query->where('contact_name', 'like', '%' . $request->input('contact_name') . '%');
        }
        if ($request->filled('contact_phone')) {
            $query->where('contact_phone', 'like', '%' . $request->input('contact_phone') . '%');
        }

        // 商品名称
        if ($request->filled('goods_name')) {
            $goodsName = $request->input('goods_name');
            $query->where(function ($q) use ($goodsName) {
                $q->where('goods_name', 'like', "%{$goodsName}%")
                  ->orWhereHas('order.items', function ($sq) use ($goodsName) {
                      $sq->where('goods_name', 'like', "%{$goodsName}%");
                  });
            });
        }

        // 发货日期范围
        if ($request->filled('date_from')) {
            $query->whereDate('delivery_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('delivery_date', '<=', $request->input('date_to'));
        }

        // 排序
        $query->orderByDesc('created_at');

        $perPage = $request->input('per_page', 20);
        $paginator = $query->paginate($perPage);

        $items = $paginator->items();
        $data = array_map([$this, 'formatQuotation'], $items);

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $data,
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * 格式化报价单数据（兼容前端展示）
     */
    protected function formatQuotation(Quotation $quotation)
    {
        $order = $quotation->order;
        $orderData = null;

        if ($order) {
            $orderData = [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'source_order_no' => $order->source_order_no,
                'delivery_date' => $order->delivery_date,
                'sales_name' => $order->sales_person,
                'sales_person' => $order->sales_person,
                'contact_name' => $order->contact_name,
                'contact_phone' => $order->contact_phone,
                'customer' => [
                    'id' => $order->customer_id,
                    'name' => $order->customer_name,
                ],
                'total_weight' => $order->total_weight,
                'total_quantity' => $order->total_quantity,
                'freight_amount' => $order->freight_amount,
                'items' => $order->items ? $order->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'goods_name' => $item->goods_name,
                        'quantity' => $item->quantity,
                        'unit_weight' => $item->unit_weight,
                        'total_weight' => $item->total_weight,
                    ];
                }) : [],
            ];
        }

        $otherFees = $quotation->other_fees ?? [];
        $otherFeesDetails = collect($otherFees)->map(function ($fee) {
            return [
                'fee_name' => $fee['fee_name'] ?? ($fee['name'] ?? ''),
                'fee_type_id' => $fee['fee_type_id'] ?? ($fee['rule_key'] ?? ''),
                'rule_key' => $fee['rule_key'] ?? ($fee['fee_type_id'] ?? ''),
                'fee_rule_id' => $fee['fee_rule_id'] ?? '',
                'unit_price' => $fee['unit_price'] ?? 0,
                'quantity' => $fee['quantity'] ?? 1,
                'amount' => $fee['amount'] ?? 0,
            ];
        })->values()->all();

        return [
            'id' => $quotation->id,
            'quotation_no' => $quotation->quotation_no,
            'order_id' => $quotation->order_id,
            'merge_group_id' => $quotation->merge_group_id,
            'customer_id' => $quotation->customer_id,
            'customer_name' => $quotation->customer_name,
            'sales_name' => $quotation->sales_person,
            'sales_person' => $quotation->sales_person,
            'contact_name' => $quotation->contact_name,
            'contact_phone' => $quotation->contact_phone,
            'province' => $quotation->province,
            'province_code' => $quotation->province_code,
            'city' => $quotation->city,
            'city_code' => $quotation->city_code,
            'district' => $quotation->district,
            'district_code' => $quotation->district_code,
            'detail_address' => $quotation->detail_address,
            'vehicle_type_id' => $quotation->vehicle_type_id,
            'vehicle_type_name' => $quotation->vehicle_type_name,
            'goods_name' => $quotation->goods_name,
            'source_order_no' => $quotation->source_order_no,
            'delivery_date' => $quotation->delivery_date,
            'invoice_status' => $quotation->invoice_status,
            'invoice_date' => $quotation->invoice_date,
            'charge_weight' => $quotation->charge_weight,
            'actual_weight' => $quotation->actual_weight,
            'volume_weight' => $quotation->volume_weight,
            'freight_amount' => $quotation->freight_amount,
            'other_fees_total' => $quotation->other_fees_total,
            'other_fees' => $otherFees,
            'other_fees_details' => $otherFeesDetails,
            'total_amount' => $quotation->total_amount,
            'final_amount' => $quotation->final_amount,
            'status' => $quotation->status,
            'version' => $quotation->version,
            'remark' => $quotation->remark,
            'transport_cycle_days' => $quotation->transport_cycle_days,
            'estimated_arrival_date' => $quotation->estimated_arrival_date,
            'created_at' => $quotation->created_at,
            'updated_at' => $quotation->updated_at,
            'order' => $orderData,
        ];
    }

    /**
     * 计算运费
     */
    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'province' => 'required|string',
            'weight' => 'required|numeric|min:0',
            'volume' => 'required|numeric|min:0',
            'packaging_fee' => 'nullable|numeric|min:0',
            'insurance_fee' => 'nullable|numeric|min:0',
            'upstairs_fee' => 'nullable|numeric|min:0',
        ]);

        $customer = Customer::find($validated['customer_id']);

        $result = $this->calculationService->calculate([
            'customer_id' => $validated['customer_id'],
            'customer_level' => $customer->customer_level ?? null,
            'province' => $validated['province'],
            'actual_weight' => $validated['weight'],
            'volume' => $validated['volume'],
            'packaging_fee' => $validated['packaging_fee'] ?? 0,
            'insurance_fee' => $validated['insurance_fee'] ?? 0,
            'upstairs_fee' => $validated['upstairs_fee'] ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    /**
     * 创建报价单
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'nullable|exists:orders,id',
            'merge_group_id' => 'nullable|exists:order_merge_groups,id',
            'customer_id' => 'required_without:order_id|nullable|exists:customers,id',
            'customer_name' => 'required|string|max:100',
            'quotation_no' => 'nullable|string|max:50',
            'sales_person' => 'nullable|string|max:50',
            'contact_name' => 'nullable|string|max:50',
            'contact_phone' => 'nullable|string|max:20',
            'province' => 'nullable|string|max:50',
            'province_code' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:50',
            'city_code' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:50',
            'district_code' => 'nullable|string|max:20',
            'detail_address' => 'nullable|string|max:255',
            'vehicle_type_id' => 'nullable|exists:vehicle_types,id',
            'vehicle_type_name' => 'nullable|string|max:100',
            'goods_name' => 'nullable|string|max:255',
            'source_order_no' => 'nullable|string|max:50',
            'delivery_date' => 'nullable|date',
            'rule_id' => 'nullable|exists:pricing_rules,id',
            'charge_weight' => 'required|numeric|min:0',
            'actual_weight' => 'required|numeric|min:0',
            'volume_weight' => 'nullable|numeric|min:0',
            'freight_details' => 'nullable|array',
            'other_fees' => 'nullable|array',
            'other_fees_total' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'freight_amount' => 'required|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'final_amount' => 'required|numeric|min:0',
            'transport_cycle_days' => 'nullable|integer',
            'estimated_arrival_date' => 'nullable|date',
            'remark' => 'nullable|string',
            'status' => 'nullable|string|in:draft,confirmed,cancelled',
        ]);

        try {
            DB::beginTransaction();

            // 如果关联了发货单，自动补充发货单相关字段
            if (!empty($validated['order_id'])) {
                $order = DeliveryOrder::findOrFail($validated['order_id']);
                $validated['customer_id'] = $order->customer_id;
                $validated['customer_name'] = $order->customer_name;
                $validated['sales_person'] = $validated['sales_person'] ?? $order->sales_person;
                $validated['contact_name'] = $validated['contact_name'] ?? $order->contact_name;
                $validated['contact_phone'] = $validated['contact_phone'] ?? $order->contact_phone;
                $validated['province'] = $validated['province'] ?? $order->province;
                $validated['province_code'] = $validated['province_code'] ?? $order->province_code;
                $validated['city'] = $validated['city'] ?? $order->city;
                $validated['city_code'] = $validated['city_code'] ?? $order->city_code;
                $validated['district'] = $validated['district'] ?? $order->district;
                $validated['district_code'] = $validated['district_code'] ?? $order->district_code;
                $validated['detail_address'] = $validated['detail_address'] ?? $order->detail_address;
                $validated['vehicle_type_id'] = $validated['vehicle_type_id'] ?? $order->vehicle_type_id;
                $validated['delivery_date'] = $validated['delivery_date'] ?? $order->delivery_date;
                $validated['source_order_no'] = $validated['source_order_no'] ?? $order->source_order_no;

                if (empty($validated['transport_cycle_days'])) {
                    $transportCycle = $this->calculateTransportCycle(
                        $order->delivery_date?->format('Y-m-d'),
                        $validated['province_code'] ?? $order->province_code,
                        $validated['city_code'] ?? $order->city_code
                    );
                    $validated['transport_cycle_days'] = $transportCycle['transport_cycle_days'] ?? null;
                    $validated['estimated_arrival_date'] = $transportCycle['estimated_arrival_date'] ?? null;
                }

                $order->update(['merge_status' => 'quoted']);
            } else {
                // 快速报价：根据省市区自动计算运输周期
                if (empty($validated['transport_cycle_days']) && !empty($validated['province_code'])) {
                    $transportCycle = $this->calculateTransportCycle(
                        $validated['delivery_date'] ?? now()->format('Y-m-d'),
                        $validated['province_code'],
                        $validated['city_code'] ?? null
                    );
                    $validated['transport_cycle_days'] = $transportCycle['transport_cycle_days'] ?? null;
                    $validated['estimated_arrival_date'] = $transportCycle['estimated_arrival_date'] ?? null;
                }
            }

            if (!empty($validated['vehicle_type_id']) && empty($validated['vehicle_type_name'])) {
                $vehicle = VehicleType::find($validated['vehicle_type_id']);
                $validated['vehicle_type_name'] = $vehicle?->name;
            }

            $quotation = Quotation::create($validated + [
                'status' => $validated['status'] ?? 'draft',
                'version' => 1,
                'created_by' => Auth::id(),
            ]);

            // 记录创建历史
            QuotationHistory::create([
                'quotation_id' => $quotation->id,
                'version' => 1,
                'operation_type' => 'create',
                'operation_data' => $quotation->toArray(),
                'diff_data' => [],
                'operated_by' => Auth::id(),
                'operated_at' => now(),
                'remark' => '创建报价单',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '报价创建成功',
                'data' => $this->formatQuotation($quotation->load(['order.items'])),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '创建失败: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 查看报价单详情
     */
    public function show($id)
    {
        $quotation = Quotation::with(['order.items', 'rule', 'mergeGroup'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $this->formatQuotation($quotation),
        ]);
    }

    /**
     * 更新报价单（随时可修改，无状态限制）
     */
    public function update(Request $request, $id)
    {
        $quotation = Quotation::findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:100',
            'sales_person' => 'nullable|string|max:50',
            'contact_name' => 'nullable|string|max:50',
            'contact_phone' => 'nullable|string|max:20',
            'province' => 'nullable|string|max:50',
            'province_code' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:50',
            'city_code' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:50',
            'district_code' => 'nullable|string|max:20',
            'detail_address' => 'nullable|string|max:255',
            'vehicle_type_id' => 'nullable|exists:vehicle_types,id',
            'vehicle_type_name' => 'nullable|string|max:100',
            'goods_name' => 'nullable|string|max:255',
            'source_order_no' => 'nullable|string|max:50',
            'delivery_date' => 'nullable|date',
            'charge_weight' => 'nullable|numeric|min:0',
            'actual_weight' => 'nullable|numeric|min:0',
            'volume_weight' => 'nullable|numeric|min:0',
            'freight_details' => 'nullable|array',
            'other_fees' => 'nullable|array',
            'other_fees_total' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'freight_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'final_amount' => 'nullable|numeric|min:0',
            'transport_cycle_days' => 'nullable|integer',
            'estimated_arrival_date' => 'nullable|date',
            'remark' => 'nullable|string',
            'status' => 'nullable|string|in:draft,confirmed,cancelled',
            'invoice_status' => 'nullable|string|in:invoiced,uninvoiced',
            'invoice_date' => 'nullable|date',
        ]);

        try {
            DB::beginTransaction();

            // 保存旧数据用于对比
            $oldData = $quotation->toArray();

            // 只更新非 null 字段
            $updateData = array_filter($validated, function ($value) {
                return $value !== null;
            });

            if (!empty($updateData['vehicle_type_id']) && !isset($updateData['vehicle_type_name'])) {
                $vehicle = VehicleType::find($updateData['vehicle_type_id']);
                if ($vehicle) {
                    $updateData['vehicle_type_name'] = $vehicle->name;
                }
            }

            // 如果未指定运输周期，根据关联发货单或省市区自动重新计算
            if (!isset($updateData['transport_cycle_days'])) {
                $order = $quotation->order;
                if ($order) {
                    $transportCycle = $this->calculateTransportCycle(
                        $order->delivery_date?->format('Y-m-d'),
                        $updateData['province_code'] ?? $order->province_code,
                        $updateData['city_code'] ?? $order->city_code
                    );
                    $updateData['transport_cycle_days'] = $transportCycle['transport_cycle_days'] ?? null;
                    $updateData['estimated_arrival_date'] = $transportCycle['estimated_arrival_date'] ?? null;
                }
            }

            $quotation->update($updateData);
            $quotation->increment('version');
            $quotation->refresh();

            // 计算差异
            $diffData = $this->calculateDiff($oldData, $quotation->toArray());

            // 记录修改历史
            QuotationHistory::create([
                'quotation_id' => $quotation->id,
                'version' => $quotation->version,
                'operation_type' => 'update',
                'operation_data' => $quotation->toArray(),
                'diff_data' => $diffData,
                'operated_by' => Auth::id(),
                'operated_at' => now(),
                'remark' => $request->input('update_remark', '修改报价单'),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '报价更新成功',
                'data' => $this->formatQuotation($quotation->load(['order.items'])),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '更新失败: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 删除报价单
     */
    public function destroy($id)
    {
        $quotation = Quotation::findOrFail($id);

        try {
            DB::beginTransaction();

            // 删除历史由 Quotation 模型的 deleting 事件统一记录，避免重复和 operated_by 为空
            $quotation->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '报价删除成功',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '删除失败: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 批量设置发票状态
     */
    public function batchInvoice(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:quotations,id',
            'invoice_status' => 'required|in:invoiced,uninvoiced',
            'invoice_date' => 'nullable|date',
        ]);

        try {
            DB::beginTransaction();

            $updateData = [
                'invoice_status' => $validated['invoice_status'],
            ];

            if ($validated['invoice_status'] === 'invoiced') {
                $updateData['invoice_date'] = $validated['invoice_date'] ?? now()->format('Y-m-d');
            } else {
                $updateData['invoice_date'] = null;
            }

            Quotation::whereIn('id', $validated['ids'])->update($updateData);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '发票状态更新成功',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '更新失败: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 计算运输周期
     */
    protected function calculateTransportCycle(?string $deliveryDate, ?string $provinceCode, ?string $cityCode)
    {
        if (empty($deliveryDate)) {
            $deliveryDate = now()->format('Y-m-d');
        }

        $cycle = TransportCycle::where('is_active', true)
            ->where(function ($query) use ($provinceCode, $cityCode) {
                $query->where(function ($q) use ($provinceCode, $cityCode) {
                    $q->where('province_code', $provinceCode)
                      ->where('city_code', $cityCode);
                })->orWhere(function ($q) use ($provinceCode) {
                    $q->where('province_code', $provinceCode)
                      ->whereNull('city_code');
                });
            })
            ->orderByDesc('created_at')
            ->first();

        $days = $cycle?->cycle_days ?? 3;

        return [
            'transport_cycle_days' => $days,
            'estimated_arrival_date' => date('Y-m-d', strtotime($deliveryDate . " +{$days} days")),
            'has_transport_cycle_config' => !is_null($cycle),
        ];
    }

    /**
     * 计算差异
     */
    protected function calculateDiff(array $oldData, array $newData)
    {
        $diff = [];
        $fields = [
            'charge_weight', 'actual_weight', 'volume_weight', 'freight_amount',
            'other_fees_total', 'discount_amount', 'total_amount', 'final_amount',
            'transport_cycle_days', 'estimated_arrival_date', 'status', 'remark',
            'invoice_status', 'invoice_date',
        ];

        foreach ($fields as $field) {
            $oldValue = $oldData[$field] ?? null;
            $newValue = $newData[$field] ?? null;

            if ($oldValue != $newValue) {
                $diff[$field] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        return $diff;
    }

    /**
     * 报价单历史版本
     */
    public function history($id)
    {
        $quotation = Quotation::findOrFail($id);
        $histories = $quotation->histories()
            ->with('operator')
            ->orderByDesc('version')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $histories,
        ]);
    }

    /**
     * 重新计算报价单金额
     */
    public function recalculate($id)
    {
        $quotation = Quotation::findOrFail($id);
        $order = $quotation->order;

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => '关联发货单不存在，无法重算',
            ], 422);
        }

        $oldData = $quotation->toArray();

        try {
            DB::beginTransaction();

            $freightData = [
                'province' => $order->province_code ?? $order->province,
                'city' => $order->city_code ?? $order->city,
                'district' => $order->district_code ?? $order->district,
                'vehicle_type_id' => $order->vehicle_type_id,
                'items' => $order->items->map(function ($item) {
                    return [
                        'goods_name' => $item->goods_name,
                        'total_weight' => $item->total_weight ?? $item->quantity,
                        'is_free_freight' => $item->is_free_freight,
                    ];
                })->toArray(),
                'other_fees' => [],
            ];

            $freightResult = $this->calculationService->calculate($freightData);

            if (!$freightResult['success']) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => $freightResult['message'] ?? '重算失败',
                ], 422);
            }

            $newData = [
                'charge_weight' => $freightResult['data']['charge_weight'] ?? $order->total_weight,
                'actual_weight' => $order->total_weight,
                'volume_weight' => $order->total_volume,
                'freight_amount' => $freightResult['data']['freight_amount'] ?? 0,
                'other_fees_total' => $freightResult['data']['other_fees_total'] ?? 0,
                'total_amount' => $freightResult['data']['total_amount'] ?? ($freightResult['data']['freight_amount'] ?? 0),
                'final_amount' => $freightResult['data']['total_amount'] ?? ($freightResult['data']['freight_amount'] ?? 0),
            ];

            $quotation->update($newData);

            $diff = $this->calculateDiff($oldData, $newData);

            QuotationHistory::create([
                'quotation_id' => $quotation->id,
                'version' => ($quotation->version ?? 1) + 1,
                'operation_type' => 'recalculate',
                'operation_data' => $newData,
                'diff_data' => $diff,
                'operated_by' => Auth::id(),
                'operated_at' => now(),
                'remark' => '系统自动重算',
            ]);

            $quotation->increment('version');

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '重算成功',
                'data' => [
                    'quotation' => $quotation,
                    'diff' => $diff,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '重算失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 导出报价单 Excel
     */
    public function exportExcel($id)
    {
        $quotation = Quotation::with('order.items')->findOrFail($id);

        $data = [
            'quotation_no' => $quotation->quotation_no,
            'customer_name' => $quotation->customer_name,
            'delivery_date' => $quotation->delivery_date,
            'province' => $quotation->province,
            'city' => $quotation->city,
            'district' => $quotation->district,
            'vehicle_type_name' => $quotation->vehicle_type_name,
            'charge_weight' => $quotation->charge_weight,
            'freight_amount' => $quotation->freight_amount,
            'other_fees_total' => $quotation->other_fees_total,
            'total_amount' => $quotation->total_amount,
            'final_amount' => $quotation->final_amount,
            'status' => $quotation->status,
            'items' => $quotation->order ? $quotation->order->items : [],
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
