<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerDepartment;
use App\Models\DeliveryOrder;
use App\Models\OrderMergeGroup;
use App\Models\OrderMergeGroupItem;
use App\Models\Quotation;
use App\Models\TransportCycle;
use App\Services\FreightCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderMergeGroupController extends Controller
{
    protected FreightCalculationService $freightService;

    public function __construct(FreightCalculationService $freightService)
    {
        $this->freightService = $freightService;
    }

    /**
     * 合并组列表
     */
    public function index(Request $request)
    {
        $query = OrderMergeGroup::query();

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('merge_no', 'like', "%{$keyword}%")
                    ->orWhere('customer_name', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $perPage = $request->input('per_page', 20);
        $groups = $query->with(['items.order', 'quotation'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $groups,
        ]);
    }

    /**
     * 获取可合并的发货单列表
     */
    public function availableOrders(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|string|exists:customers,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '参数校验失败',
                'errors' => $validator->errors(),
            ], 422);
        }

        $customerId = $request->input('customer_id');

        $query = DeliveryOrder::where('customer_id', $customerId)
            ->where('merge_status', 'none');

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('order_no', 'like', "%{$keyword}%")
                    ->orWhere('source_order_no', 'like', "%{$keyword}%")
                    ->orWhere('contact_name', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('delivery_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('delivery_date', '<=', $request->date_to);
        }

        $orders = $query->with(['customerDepartment', 'items'])
            ->orderBy('delivery_date', 'desc')
            ->get();

        // 修复重量：如果有商品明细，优先从 items 重新汇总（避免 total_weight 脏数据）
        // 注意：quantity 字段本身就是商品总重量（kg），不需要乘单重
        foreach ($orders as $order) {
            if ($order->items && $order->items->count() > 0) {
                $itemWeight = $order->items->sum('total_weight');
                // 第二层：用 quantity（数量字段本身就是总重量）
                if ($itemWeight == 0) {
                    $itemWeight = $order->items->sum('quantity');
                }
                // 第三层：如果还是 0，尝试用 unit_weight × pieces（兼容性兜底）
                if ($itemWeight == 0) {
                    $itemWeight = $order->items->sum(function ($item) {
                        return (float)($item->unit_weight ?? 0) * (int)($item->pieces ?? 0);
                    });
                }
                if ($itemWeight > 0) {
                    $order->total_weight = $itemWeight;
                }
                $order->total_quantity = $order->items->sum('quantity') ?: $order->items->sum('pieces');
            }
        }

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /**
     * 预览合并计费结果
     */
    public function preview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|string|exists:customers,id',
            'order_ids' => 'required|array|min:2',
            'order_ids.*' => 'exists:orders,id',
            'vehicle_type_id' => 'nullable|string',
            'province_code' => 'nullable|string|max:20',
            'city_code' => 'nullable|string|max:20',
            'district_code' => 'nullable|string|max:20',
            'detail_address' => 'nullable|string|max:255',
            'other_fees' => 'nullable|array',
            'other_fees.*.rule_id' => 'required_with:other_fees|string',
            'other_fees.*.quantity' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '参数校验失败',
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->calculateMerge($request);

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data'],
        ]);
    }

    /**
     * 创建合并组并生成报价单
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|string|exists:customers,id',
            'order_ids' => 'required|array|min:2',
            'order_ids.*' => 'exists:orders,id',
            'vehicle_type_id' => 'nullable|string',
            'province_code' => 'nullable|string|max:20',
            'city_code' => 'nullable|string|max:20',
            'district_code' => 'nullable|string|max:20',
            'detail_address' => 'nullable|string|max:255',
            'other_fees' => 'nullable|array',
            'other_fees.*.rule_id' => 'required_with:other_fees|string',
            'other_fees.*.quantity' => 'nullable|numeric|min:0',
            'remark' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '参数校验失败',
                'errors' => $validator->errors(),
            ], 422);
        }

        $customerId = $request->input('customer_id');
        $orderIds = $request->input('order_ids');

        // 检查订单是否都属于同一客户且未合并
        $orders = DeliveryOrder::whereIn('id', $orderIds)
            ->where('customer_id', $customerId)
            ->where('merge_status', 'none')
            ->with('customerDepartment')
            ->get();

        if ($orders->count() !== count($orderIds)) {
            return response()->json([
                'success' => false,
                'message' => '所选订单包含已合并或非当前客户的订单',
            ], 422);
        }

        $customer = Customer::findOrFail($customerId);

        // 计算合并结果
        $result = $this->calculateMerge($request);

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        $calcData = $result['data'];

        try {
            DB::beginTransaction();

            // 确定合并目标地址
            $firstOrder = $orders->first();
            $provinceCode = $request->input('province_code') ?? $firstOrder->province_code;
            $cityCode = $request->input('city_code') ?? $firstOrder->city_code;
            $districtCode = $request->input('district_code') ?? $firstOrder->district_code;
            $detailAddress = $request->input('detail_address') ?? $firstOrder->detail_address;

            // 创建合并组
            $mergeGroup = OrderMergeGroup::create([
                'customer_id' => $customerId,
                'customer_name' => $customer->customer_name,
                'province_code' => $provinceCode,
                'city_code' => $cityCode,
                'district_code' => $districtCode,
                'detail_address' => $detailAddress,
                'total_weight' => $calcData['total_weight'],
                'total_quantity' => $calcData['total_quantity'],
                'total_volume' => $calcData['total_volume'],
                'vehicle_type_id' => $request->input('vehicle_type_id') ?? $firstOrder->vehicle_type_id,
                'vehicle_type_name' => $calcData['vehicle_type_name'] ?? null,
                'freight_amount' => $calcData['freight_amount'],
                'other_fees_total' => $calcData['other_fees_total'],
                'total_amount' => $calcData['total_amount'],
                'status' => 'confirmed',
                'match_type' => 'manual',
                'remark' => $request->input('remark'),
                'creator_id' => Auth::id(),
            ]);

            // 创建合并组明细
            $sequence = 1;
            foreach ($orders as $order) {
                OrderMergeGroupItem::create([
                    'merge_group_id' => $mergeGroup->id,
                    'order_id' => $order->id,
                    'order_no' => $order->order_no,
                    'customer_department_id' => $order->customer_department_id,
                    'department_name' => $order->department,
                    'weight' => $order->total_weight,
                    'quantity' => $order->total_quantity,
                    'volume' => $order->total_volume,
                    'sequence' => $sequence++,
                ]);

                // 更新订单合并状态
                $order->update([
                    'merge_status' => 'merged',
                    'merge_group_id' => $mergeGroup->id,
                ]);
            }

            // 计算运输周期（按合并目标地址）
            $transportCycle = $this->calculateTransportCycle(
                $firstOrder->delivery_date?->format('Y-m-d'),
                $provinceCode,
                $cityCode
            );

            // 生成统一报价单
            $quotation = Quotation::create([
                'merge_group_id' => $mergeGroup->id,
                'customer_id' => $customerId,
                'customer_name' => $customer->customer_name,
                'charge_weight' => $calcData['charge_weight'],
                'actual_weight' => $calcData['total_weight'],
                'volume_weight' => $calcData['total_volume'],
                'freight_amount' => $calcData['freight_amount'],
                'other_fees_total' => $calcData['other_fees_total'],
                'other_fees' => $calcData['other_fees_details'] ?? null,
                'total_amount' => $calcData['total_amount'],
                'final_amount' => $calcData['total_amount'],
                'freight_details' => $calcData['freight_details'] ?? null,
                'transport_cycle_days' => $transportCycle['transport_cycle_days'] ?? null,
                'estimated_arrival_date' => $transportCycle['estimated_arrival_date'] ?? null,
                'status' => 'confirmed',
                'version' => 1,
                'created_by' => Auth::id(),
            ]);

            // 更新合并组关联的报价单
            $mergeGroup->update(['quotation_id' => $quotation->id]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '合并计费成功',
                'data' => $mergeGroup->load(['items.order', 'quotation']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '合并计费失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 合并组详情
     */
    public function show($id)
    {
        $group = OrderMergeGroup::with(['items.order', 'quotation', 'customer'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $group,
        ]);
    }

    /**
     * 取消合并
     */
    public function destroy($id)
    {
        $group = OrderMergeGroup::findOrFail($id);

        if ($group->status === 'invoiced') {
            return response()->json([
                'success' => false,
                'message' => '已开票的合并组不能取消',
            ], 422);
        }

        try {
            DB::beginTransaction();

            // 恢复原始订单状态
            DeliveryOrder::where('merge_group_id', $group->id)
                ->update([
                    'merge_status' => 'none',
                    'merge_group_id' => null,
                ]);

            // 删除关联报价单
            if ($group->quotation_id) {
                Quotation::where('id', $group->quotation_id)->delete();
            }

            // 删除合并组明细
            OrderMergeGroupItem::where('merge_group_id', $group->id)->delete();

            // 删除合并组
            $group->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '合并已取消',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '取消合并失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 计算合并计费
     */
    protected function calculateMerge(Request $request): array
    {
        $customerId = $request->input('customer_id');
        $orderIds = $request->input('order_ids');
        $vehicleTypeId = $request->input('vehicle_type_id');
        $otherFees = $request->input('other_fees', []);

        $orders = DeliveryOrder::whereIn('id', $orderIds)
            ->where('customer_id', $customerId)
            ->where('merge_status', 'none')
            ->with('items')
            ->get();

        if ($orders->count() !== count($orderIds)) {
            return [
                'success' => false,
                'message' => '所选订单包含已合并或非当前客户的订单',
            ];
        }

        if ($orders->count() < 2) {
            return [
                'success' => false,
                'message' => '至少需要选择 2 个发货单进行合并',
            ];
        }

        // 修复重量：如果有商品明细，优先从 items 重新汇总（避免 total_weight 脏数据）
        foreach ($orders as $order) {
            if ($order->items && $order->items->count() > 0) {
                $itemWeight = $order->items->sum('total_weight');
                // 第二层：用 quantity（数量字段本身就是总重量）
                if ($itemWeight == 0) {
                    $itemWeight = $order->items->sum('quantity');
                }
                // 第三层：unit_weight × pieces（兼容性兜底）
                if ($itemWeight == 0) {
                    $itemWeight = $order->items->sum(function ($item) {
                        return (float)($item->unit_weight ?? 0) * (int)($item->pieces ?? 0);
                    });
                }
                if ($itemWeight > 0) {
                    $order->total_weight = $itemWeight;
                }
                $order->total_quantity = $order->items->sum('quantity') ?: $order->items->sum('pieces');
                $order->total_volume = $order->items->sum('total_volume');
            }
        }

        // 合并统计
        $totalWeight = $orders->sum('total_weight');
        $totalQuantity = $orders->sum('total_quantity');
        $totalVolume = $orders->sum('total_volume');

        // 合并费用：直接汇总各订单已有费用，不再重新计价
        $totalFreightAmount = round($orders->sum('freight_amount'), 2);
        $totalOtherFees = round($orders->sum('other_fees_amount'), 2);
        $totalPackagingFee = round($orders->sum('packaging_fee'), 2);
        $totalInsuranceFee = round($orders->sum('insurance_fee'), 2);
        $totalUpstairsFee = round($orders->sum('upstairs_fee'), 2);
        $totalCustomFees = 0;
        foreach ($orders as $order) {
            $fees = $order->custom_fees ?? [];
            if (is_array($fees)) {
                foreach ($fees as $fee) {
                    $totalCustomFees += (float)($fee['amount'] ?? 0);
                }
            }
        }
        $totalAmount = $totalFreightAmount + $totalOtherFees + $totalPackagingFee + $totalInsuranceFee + $totalUpstairsFee + $totalCustomFees;

        // 确定计费地址
        $firstOrder = $orders->first();
        $provinceCode = $request->input('province_code') ?? $firstOrder->province_code;
        $cityCode = $request->input('city_code') ?? $firstOrder->city_code;
        $districtCode = $request->input('district_code') ?? $firstOrder->district_code;

        // 确定车型
        if (!$vehicleTypeId) {
            $vehicleTypeId = $firstOrder->vehicle_type_id;
        }

        $resultData = [
            'customer_id' => $customerId,
            'customer_name' => Customer::find($customerId)->customer_name ?? '',
            'order_count' => $orders->count(),
            'orders' => $orders,
            'total_weight' => round($totalWeight, 3),
            'total_quantity' => (int) $totalQuantity,
            'total_volume' => round($totalVolume, 6),
            'charge_weight' => round($totalWeight, 3),
            'province_code' => $provinceCode,
            'city_code' => $cityCode,
            'district_code' => $districtCode,
            'vehicle_type_id' => $vehicleTypeId,
            'vehicle_type_name' => optional($firstOrder->vehicleType)->name,
            'freight_amount' => $totalFreightAmount,
            'other_fees_total' => $totalOtherFees,
            'other_fees_details' => [],
            'total_amount' => round($totalAmount, 2),
            'freight_details' => [
                'pricing_type' => 'sum',
                'unit_price' => 0,
                'fixed_price' => 0,
            ],
        ];

        return [
            'success' => true,
            'data' => $resultData,
        ];
    }

    /**
     * 计算运输周期和预计到达日期
     */
    protected function calculateTransportCycle(?string $deliveryDate, ?string $provinceCode, ?string $cityCode): array
    {
        $cycleDays = null;
        $estimatedArrivalDate = null;

        if ($provinceCode && $cityCode) {
            $cycle = TransportCycle::findByRegion($provinceCode, $cityCode);
            if ($cycle) {
                $cycleDays = $cycle->cycle_days;
            }
        }

        if ($cycleDays && $deliveryDate) {
            try {
                $estimatedArrivalDate = date('Y-m-d', strtotime($deliveryDate . ' +' . $cycleDays . ' days'));
            } catch (\Exception $e) {
                $estimatedArrivalDate = null;
            }
        }

        return [
            'transport_cycle_days' => $cycleDays,
            'estimated_arrival_date' => $estimatedArrivalDate,
        ];
    }
}
