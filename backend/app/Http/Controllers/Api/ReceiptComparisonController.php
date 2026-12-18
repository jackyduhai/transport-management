<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeliveryOrder;
use App\Models\TransportCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceiptComparisonController extends Controller
{
    /**
     * 回执单对比列表
     */
    public function index(Request $request)
    {
        $query = DeliveryOrder::with(['items', 'vehicleType', 'quotations']);

        // 日期（发货日期）范围
        if ($request->filled('date_from')) {
            $query->whereDate('delivery_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('delivery_date', '<=', $request->input('date_to'));
        }

        // 收货单位（客户）
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }
        if ($request->filled('customer_name')) {
            $query->where('customer_name', 'like', '%' . $request->input('customer_name') . '%');
        }

        // 运输单号
        if ($request->filled('transport_no')) {
            $query->where('transport_no', 'like', '%' . $request->input('transport_no') . '%');
        }

        // 收货日期范围
        if ($request->filled('receipt_date_from')) {
            $query->whereDate('receipt_date', '>=', $request->input('receipt_date_from'));
        }
        if ($request->filled('receipt_date_to')) {
            $query->whereDate('receipt_date', '<=', $request->input('receipt_date_to'));
        }

        // 运期范围
        if ($request->filled('transport_cycle_from')) {
            $query->whereHas('quotations', function ($q) use ($request) {
                $q->where('transport_cycle_days', '>=', $request->input('transport_cycle_from'));
            });
        }
        if ($request->filled('transport_cycle_to')) {
            $query->whereHas('quotations', function ($q) use ($request) {
                $q->where('transport_cycle_days', '<=', $request->input('transport_cycle_to'));
            });
        }

        // 是否及时 / 是否货损 / 是否有回执
        if ($request->filled('is_on_time')) {
            $query->where('is_on_time', $request->boolean('is_on_time'));
        }
        if ($request->filled('is_damaged')) {
            $query->where('is_damaged', $request->boolean('is_damaged'));
        }
        if ($request->filled('has_receipt')) {
            $query->where('has_receipt', $request->boolean('has_receipt'));
        }

        // 顾客交付及时率范围（按关联报价单的 transport_cycle_days 计算）
        $onTimeRateFrom = $request->input('on_time_rate_from');
        $onTimeRateTo = $request->input('on_time_rate_to');

        // 备注
        if ($request->filled('remark')) {
            $query->where('remark', 'like', '%' . $request->input('remark') . '%');
        }

        // 回执时间范围
        if ($request->filled('receipt_time_from')) {
            $query->where('receipt_time', '>=', $request->input('receipt_time_from'));
        }
        if ($request->filled('receipt_time_to')) {
            $query->where('receipt_time', '<=', $request->input('receipt_time_to'));
        }

        // 地址筛选
        if ($request->filled('province_code')) {
            $query->where('province_code', $request->input('province_code'));
        }
        if ($request->filled('city_code')) {
            $query->where('city_code', $request->input('city_code'));
        }
        if ($request->filled('district_code')) {
            $query->where('district_code', $request->input('district_code'));
        }
        if ($request->filled('address_keyword')) {
            $keyword = $request->input('address_keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('province', 'like', "%{$keyword}%")
                  ->orWhere('city', 'like', "%{$keyword}%")
                  ->orWhere('district', 'like', "%{$keyword}%")
                  ->orWhere('detail_address', 'like', "%{$keyword}%");
            });
        }

        // 排序
        $query->orderBy('orders.created_at', 'desc');

        // 如果存在及时率筛选，先查出全部结果再内存分页
        $hasOnTimeRateFilter = $onTimeRateFrom !== null || $onTimeRateTo !== null;

        if ($hasOnTimeRateFilter) {
            $allItems = $query->get();
            $allData = array_map([$this, 'formatItem'], $allItems->all());
            $allData = array_values(array_filter($allData, function ($item) use ($onTimeRateFrom, $onTimeRateTo) {
                $rate = $item['on_time_rate'];
                if ($rate === null) {
                    return false;
                }
                if ($onTimeRateFrom !== null && $rate < (float) $onTimeRateFrom) {
                    return false;
                }
                if ($onTimeRateTo !== null && $rate > (float) $onTimeRateTo) {
                    return false;
                }
                return true;
            }));

            $perPage = (int) $request->input('per_page', 20);
            $currentPage = (int) $request->input('page', 1);
            $total = count($allData);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $currentPage = min($currentPage, $lastPage);
            $offset = ($currentPage - 1) * $perPage;
            $data = array_slice($allData, $offset, $perPage);

            return response()->json([
                'success' => true,
                'data' => [
                    'data' => $data,
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => $currentPage,
                    'last_page' => $lastPage,
                ],
            ]);
        }

        $perPage = $request->input('per_page', 20);
        $paginator = $query->paginate($perPage);
        $items = $paginator->items();
        $data = array_map([$this, 'formatItem'], $items);

        return response()->json([
            'success' => true,
            'data' => [
                'data' => array_values($data),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * 更新回执信息
     */
    public function update(Request $request, $id)
    {
        $order = DeliveryOrder::findOrFail($id);

        $validated = $request->validate([
            'transport_no' => 'nullable|string|max:50',
            'receipt_date' => 'nullable|date',
            'receipt_time' => 'nullable|date',
            'is_on_time' => 'nullable|boolean',
            'is_damaged' => 'nullable|boolean',
            'has_receipt' => 'nullable|boolean',
            'not_on_time_reason' => 'nullable|string|max:500',
            'remark' => 'nullable|string|max:1000',
        ]);

        // 自动计算是否及时
        if (isset($validated['receipt_date']) && !isset($validated['is_on_time'])) {
            $validated['is_on_time'] = $this->calculateIsOnTime($order, $validated['receipt_date']);
        }

        $order->update($validated);

        return response()->json([
            'success' => true,
            'message' => '回执信息更新成功',
            'data' => $this->formatItem($order->fresh(['items', 'vehicleType', 'quotations'])),
        ]);
    }

    /**
     * 格式化单条记录
     */
    protected function formatItem(DeliveryOrder $order): array
    {
        // 运期优先使用关联报价单中的值，其次按地址匹配运输周期规则
        $transportCycleDays = $order->quotations->first()?->transport_cycle_days ?? $this->getTransportCycleDays($order);
        $onTimeRate = $this->calculateOnTimeRate($order, $transportCycleDays);

        // 计费重量：优先使用关联报价单，否则使用模型计算属性
        $chargeWeight = $order->quotations->first()?->charge_weight ?? $order->charge_weight;

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'source_order_no' => $order->source_order_no,
            'delivery_date' => $order->delivery_date?->format('Y-m-d'),
            'customer_id' => $order->customer_id,
            'customer_name' => $order->customer_name,
            'charge_weight' => (float) $chargeWeight,
            'transport_no' => $order->transport_no,
            'receipt_date' => $order->receipt_date?->format('Y-m-d'),
            'transport_cycle_days' => $transportCycleDays,
            'is_on_time' => (bool) $order->is_on_time,
            'is_damaged' => (bool) $order->is_damaged,
            'has_receipt' => (bool) $order->has_receipt,
            'on_time_rate' => $onTimeRate,
            'not_on_time_reason' => $order->not_on_time_reason,
            'remark' => $order->remark,
            'receipt_time' => $order->receipt_time?->format('Y-m-d H:i:s'),
            'address' => $order->full_address,
            'province' => $order->province,
            'province_code' => $order->province_code,
            'city' => $order->city,
            'city_code' => $order->city_code,
            'district' => $order->district,
            'district_code' => $order->district_code,
            'detail_address' => $order->detail_address,
        ];
    }

    /**
     * 获取运期天数
     */
    protected function getTransportCycleDays(DeliveryOrder $order): ?int
    {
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

        return $cycle?->cycle_days;
    }

    /**
     * 计算顾客交付及时率
     */
    protected function calculateOnTimeRate(DeliveryOrder $order, ?int $transportCycleDays): ?float
    {
        if (!$order->delivery_date || !$order->receipt_date || !$transportCycleDays || $transportCycleDays <= 0) {
            return null;
        }

        // 实际运输天数 = 收货日期 - 发货日期（绝对值，避免 Carbon 方向差异）
        $actualDays = (int) $order->delivery_date->diffInDays($order->receipt_date, false);
        $actualDays = abs($actualDays);

        // 及时率 = 运期 / 实际天数 * 100；实际天数不短于运期时为 100（准时或提前）
        if ($actualDays <= 0) {
            return 100.0;
        }

        $rate = min(100.0, ($transportCycleDays / $actualDays) * 100);

        return round($rate, 2);
    }

    /**
     * 根据收货日期自动计算是否及时
     */
    protected function calculateIsOnTime(DeliveryOrder $order, ?string $receiptDate): bool
    {
        if (!$order->delivery_date || !$receiptDate) {
            return false;
        }

        $transportCycleDays = $order->quotations->first()?->transport_cycle_days ?? $this->getTransportCycleDays($order);
        if (!$transportCycleDays || $transportCycleDays <= 0) {
            return false;
        }

        $actualDays = (int) $order->delivery_date->diffInDays($receiptDate, false);
        return $actualDays <= $transportCycleDays;
    }
}
