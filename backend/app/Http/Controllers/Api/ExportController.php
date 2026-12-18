<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\DataExportJob;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Product;
use App\Models\Quotation;
use App\Services\CacheService;
use App\Services\PerformanceMonitorService;
use App\Services\OrderNoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class ExportController extends Controller
{
    protected $cacheService;
    protected $performanceMonitor;

    public function __construct(
        CacheService $cacheService,
        PerformanceMonitorService $performanceMonitor
    ) {
        $this->cacheService = $cacheService;
        $this->performanceMonitor = $performanceMonitor;
    }

    /**
     * 异步导出数据
     */
    public function exportAsync(Request $request)
    {
        $this->performanceMonitor->start();

        $validator = Validator::make($request->all(), [
            'type' => 'required|in:delivery_orders,customers,pricing_rules,quotations,products',
            'format' => 'in:excel,pdf',
            'parameters' => 'array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '验证失败',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $type = $request->input('type');
            $format = $request->input('format', 'excel');
            $parameters = $request->input('parameters', []);
            $userId = auth()->id() ?? 0;
            $fileName = $type . '_' . date('YmdHis') . '.' . ($format === 'excel' ? 'xlsx' : 'pdf');

            // 创建导出任务
            $job = new DataExportJob($type, $parameters, $userId, $fileName);
            dispatch($job);

            $metrics = $this->performanceMonitor->end('export_async');

            return response()->json([
                'success' => true,
                'message' => '导出任务已提交',
                'data' => [
                    'job_id' => $job->getCacheKey(),
                    'file_name' => $fileName,
                    'query_time_ms' => $metrics['duration_ms'] ?? 0,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '导出任务提交失败：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 获取导出进度
     */
    public function getExportProgress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'job_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '验证失败',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $jobId = $request->input('job_id');
            $progress = $this->cacheService->get($jobId);

            if (!$progress) {
                return response()->json([
                    'success' => false,
                    'message' => '未找到导出任务'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $progress
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '获取进度失败：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 下载导出的文件
     */
    public function downloadExport(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'job_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '验证失败',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $jobId = $request->input('job_id');
            $progress = $this->cacheService->get($jobId);

            if (!$progress || $progress['status'] !== 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => '文件尚未准备好'
                ], 400);
            }

            $filePath = $progress['result']['file_path'] ?? null;

            if (!$filePath || !Storage::exists($filePath)) {
                return response()->json([
                    'success' => false,
                    'message' => '文件不存在'
                ], 404);
            }

            return Storage::download($filePath, $progress['result']['file_name'] ?? 'export.xlsx');

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '下载失败：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 导出客户数据（同步版本，小数据量）
     */
    public function exportCustomers(Request $request)
    {
        $this->performanceMonitor->start();

        $format = $request->input('format', 'excel');

        // 使用缓存
        $cacheKey = 'export:customers:' . md5(serialize($request->all()));
        $cached = $this->cacheService->get($cacheKey);

        if ($cached) {
            return response()->json($cached);
        }

        $customers = Customer::with('defaultAddress')->get();

        $result = $format === 'excel'
            ? $this->exportCustomersExcel($customers)
            : $this->exportCustomersPdf($customers);

        // 缓存结果（5分钟）
        $this->cacheService->set($cacheKey, $result, 300);

        $metrics = $this->performanceMonitor->end('export_customers');

        return response()->json(array_merge($result, [
            'query_time_ms' => $metrics['duration_ms'] ?? 0,
        ]));
    }

    /**
     * 导出产品数据（同步版本，小数据量）
     */
    public function exportProducts(Request $request)
    {
        $this->performanceMonitor->start();

        $format = $request->input('format', 'excel');

        // 使用缓存
        $cacheKey = 'export:products:' . md5(serialize($request->all()));
        $cached = $this->cacheService->get($cacheKey);

        if ($cached) {
            return response()->json($cached);
        }

        $products = Product::all();

        $result = $format === 'excel'
            ? $this->exportProductsExcel($products)
            : $this->exportProductsPdf($products);

        // 缓存结果（5分钟）
        $this->cacheService->set($cacheKey, $result, 300);

        $metrics = $this->performanceMonitor->end('export_products');

        return response()->json(array_merge($result, [
            'query_time_ms' => $metrics['duration_ms'] ?? 0,
        ]));
    }

    /**
     * 导出发货单（同步版本，小数据量）
     */
    public function exportOrders(Request $request)
    {
        $this->performanceMonitor->start();

        $format = $request->input('format', 'excel');

        // 使用缓存
        $cacheKey = 'export:orders:' . md5(serialize($request->all()));
        $cached = $this->cacheService->get($cacheKey);

        if ($cached) {
            return response()->json($cached);
        }

        $query = DeliveryOrder::with(['customer', 'items']);

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // 限制导出数量，大数据量使用异步导出
        $orders = $query->limit(1000)->get();

        // 修复重量：从 items 重新汇总，避免 total_weight 脏数据
        foreach ($orders as $order) {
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

        $result = $format === 'excel'
            ? $this->exportOrdersExcel($orders)
            : $this->exportOrdersPdf($orders);

        // 缓存结果（5分钟）
        $this->cacheService->set($cacheKey, $result, 300);

        $metrics = $this->performanceMonitor->end('export_orders');

        return response()->json(array_merge($result, [
            'query_time_ms' => $metrics['duration_ms'] ?? 0,
            'record_count' => $orders->count(),
        ]));
    }

    /**
     * 导出报价单（PDF）
     */
    public function exportQuotation($id)
    {
        $this->performanceMonitor->start();

        // 使用缓存
        $cacheKey = 'export:quotation:' . $id;
        $cached = $this->cacheService->get($cacheKey);

        if ($cached && Storage::exists($cached['file_path'])) {
            return Storage::download($cached['file_path'], $cached['file_name']);
        }

        $quotation = Quotation::with(['order.customer', 'order.items', 'rule'])->findOrFail($id);

        $pdf = PDF::loadView('exports.quotation', ['quotation' => $quotation]);

        $fileName = "quotation_{$quotation->quotation_no}.pdf";

        $metrics = $this->performanceMonitor->end('export_quotation');

        return $pdf->download($fileName);
    }

    /**
     * 导出客户Excel
     */
    protected function exportCustomersExcel($customers)
    {
        $data = $customers->map(function ($customer) {
            return [
                '客户编码' => $customer->customer_code,
                '客户名称' => $customer->customer_name,
                '联系电话' => $customer->contact_phone,
                '客户等级' => $this->getCustomerLevelText($customer->customer_level),
                '所属区域' => $customer->region,
                '默认地址' => $customer->defaultAddress?->full_address ?? '-',
                '状态' => $customer->is_active ? '启用' : '禁用',
                '创建时间' => $customer->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return [
            'success' => true,
            'data' => $data,
            'filename' => 'customers_' . date('YmdHis') . '.xlsx',
        ];
    }

    /**
     * 导出客户PDF
     */
    protected function exportCustomersPdf($customers)
    {
        $pdf = PDF::loadView('exports.customers', ['customers' => $customers]);
        return $pdf->download('customers_' . date('YmdHis') . '.pdf');
    }

    /**
     * 导出产品Excel
     */
    protected function exportProductsExcel($products)
    {
        $data = $products->map(function ($product) {
            return [
                '产品编码' => $product->product_code,
                '产品名称' => $product->product_name,
                'SKU' => $product->sku ?? '-',
                '分类' => $product->category ?? '-',
                '单位重量(kg)' => $product->unit_weight,
                '单位体积(m³)' => $product->unit_volume,
                '规格' => $product->specification ?? '-',
                '状态' => $product->is_active ? '启用' : '禁用',
                '创建时间' => $product->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return [
            'success' => true,
            'data' => $data,
            'filename' => 'products_' . date('YmdHis') . '.xlsx',
        ];
    }

    /**
     * 导出产品PDF
     */
    protected function exportProductsPdf($products)
    {
        $pdf = PDF::loadView('exports.products', ['products' => $products]);
        return $pdf->download('products_' . date('YmdHis') . '.pdf');
    }

    /**
     * 导出发货单Excel
     */
    protected function exportOrdersExcel($orders)
    {
        $data = $orders->map(function ($order) {
            return [
                '订单号' => OrderNoService::normalize($order->order_no) ?? $order->order_no,
                '客户名称' => $order->customer->customer_name,
                '目的地' => "{$order->province}{$order->city}{$order->district}",
                '总重量(kg)' => $order->total_weight,
                '总体积(m³)' => $order->total_volume,
                '总件数' => $order->total_quantity,
                '包装费' => $order->packaging_fee,
                '保险费' => $order->insurance_fee,
                '上楼费' => $order->upstairs_fee,
                '状态' => $this->getOrderStatusText($order->status),
                '创建时间' => $order->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return [
            'success' => true,
            'data' => $data,
            'filename' => 'orders_' . date('YmdHis') . '.xlsx',
        ];
    }

    /**
     * 导出发货单PDF
     */
    protected function exportOrdersPdf($orders)
    {
        $pdf = PDF::loadView('exports.orders', ['orders' => $orders]);
        return $pdf->download('orders_' . date('YmdHis') . '.pdf');
    }

    /**
     * 获取客户等级文本
     */
    protected function getCustomerLevelText($level)
    {
        $map = [
            'regular' => '普通客户',
            'vip' => 'VIP客户',
            'enterprise' => '大客户',
        ];
        return $map[$level] ?? $level;
    }

    /**
     * 获取订单状态文本
     */
    protected function getOrderStatusText($status)
    {
        $map = [
            'pending' => '待处理',
            'confirmed' => '已确认',
            'shipped' => '已发货',
            'delivered' => '已送达',
            'completed' => '已完成',
            'cancelled' => '已取消',
        ];
        return $map[$status] ?? $status;
    }
}
