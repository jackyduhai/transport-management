<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\PricingRule;
use App\Models\Product;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * 仪表盘统计数据
     */
    public function dashboard(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));

        // 客户统计
        $customerStats = [
            'total' => Customer::count(),
            'active' => Customer::where('is_active', true)->count(),
            'new_this_month' => Customer::whereMonth('created_at', now()->month)->count(),
        ];

        // 订单统计
        $orderStats = [
            'total' => DeliveryOrder::whereBetween('created_at', [$dateFrom, $dateTo])->count(),
            'draft' => DeliveryOrder::where('status', 'draft')->count(),
            'confirmed' => DeliveryOrder::where('status', 'confirmed')->count(),
            'shipped' => DeliveryOrder::where('status', 'shipped')->count(),
            'completed' => DeliveryOrder::where('status', 'completed')->count(),
        ];

        // 运费统计
        $freightStats = Quotation::whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'confirmed')
            ->select(
                DB::raw('COUNT(*) as total_quotations'),
                DB::raw('SUM(final_amount) as total_amount'),
                DB::raw('SUM(freight_amount) as total_freight'),
                DB::raw('SUM(other_fees_total) as total_other_fees'),
                DB::raw('AVG(final_amount) as avg_amount')
            )
            ->first();

        // 产品统计
        $productStats = [
            'total' => Product::count(),
            'active' => Product::where('is_active', true)->count(),
        ];

        // 最近活动
        $recentOrders = DeliveryOrder::with('customer')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $recentQuotations = Quotation::with(['order.customer'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'customer_stats' => $customerStats,
                'order_stats' => $orderStats,
                'freight_stats' => $freightStats,
                'product_stats' => $productStats,
                'recent_orders' => $recentOrders,
                'recent_quotations' => $recentQuotations,
            ],
        ]);
    }

    /**
     * 运费趋势分析
     */
    public function freightTrend(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));
        $groupBy = $request->input('group_by', 'day'); // day, week, month

        $query = Quotation::whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'confirmed');

        if ($groupBy === 'day') {
            $data = $query->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(final_amount) as amount')
            )
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date')
                ->get();
        } elseif ($groupBy === 'week') {
            $data = $query->select(
                DB::raw('YEARWEEK(created_at) as week'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(final_amount) as amount')
            )
                ->groupBy(DB::raw('YEARWEEK(created_at)'))
                ->orderBy('week')
                ->get();
        } else {
            $data = $query->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(final_amount) as amount')
            )
                ->groupBy(DB::raw('DATE_FORMAT(created_at, "%Y-%m")'))
                ->orderBy('month')
                ->get();
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * 区域分布统计
     */
    public function regionDistribution(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));

        $data = DeliveryOrder::whereBetween('created_at', [$dateFrom, $dateTo])
            ->select(
                'province',
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total_weight) as total_weight'),
                DB::raw('SUM(total_volume) as total_volume')
            )
            ->groupBy('province')
            ->orderByDesc('order_count')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * 客户贡献排行
     */
    public function customerRanking(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));
        $limit = $request->input('limit', 10);

        $data = Quotation::whereBetween('quotations.created_at', [$dateFrom, $dateTo])
            ->where('quotations.status', 'confirmed')
            ->join('delivery_orders', 'quotations.order_id', '=', 'delivery_orders.id')
            ->join('customers', 'delivery_orders.customer_id', '=', 'customers.id')
            ->select(
                'customers.id',
                'customers.customer_name',
                'customers.customer_level',
                DB::raw('COUNT(*) as quotation_count'),
                DB::raw('SUM(quotations.final_amount) as total_amount'),
                DB::raw('AVG(quotations.final_amount) as avg_amount')
            )
            ->groupBy('customers.id', 'customers.customer_name', 'customers.customer_level')
            ->orderByDesc('total_amount')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * 报价规则使用统计
     */
    public function ruleUsageStats(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));

        $data = Quotation::whereBetween('created_at', [$dateFrom, $dateTo])
            ->whereNotNull('rule_id')
            ->join('pricing_rules', 'quotations.rule_id', '=', 'pricing_rules.id')
            ->select(
                'pricing_rules.id',
                'pricing_rules.rule_name',
                'pricing_rules.rule_code',
                DB::raw('COUNT(*) as usage_count'),
                DB::raw('SUM(quotations.freight_amount) as total_freight')
            )
            ->groupBy('pricing_rules.id', 'pricing_rules.rule_name', 'pricing_rules.rule_code')
            ->orderByDesc('usage_count')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * 月度汇总报表
     */
    public function monthlySummary(Request $request)
    {
        $year = $request->input('year', now()->year);

        $data = [];
        for ($month = 1; $month <= 12; $month++) {
            $startDate = "{$year}-" . str_pad($month, 2, '0', STR_PAD_LEFT) . '-01';
            $endDate = date('Y-m-t', strtotime($startDate));

            $orderCount = DeliveryOrder::whereBetween('created_at', [$startDate, $endDate])->count();

            $freightStats = Quotation::whereBetween('created_at', [$startDate, $endDate])
                ->where('status', 'confirmed')
                ->select(
                    DB::raw('COUNT(*) as quotation_count'),
                    DB::raw('SUM(final_amount) as total_amount')
                )
                ->first();

            $data[] = [
                'month' => $month,
                'month_name' => $month . '月',
                'order_count' => $orderCount,
                'quotation_count' => $freightStats->quotation_count ?? 0,
                'total_amount' => $freightStats->total_amount ?? 0,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
