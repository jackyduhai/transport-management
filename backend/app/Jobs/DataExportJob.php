<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

/**
 * 数据导出队列任务
 * 用于异步处理大数据量导出，避免阻塞用户操作
 */
class DataExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * 任务超时时间（秒）
     */
    public $timeout = 600;

    /**
     * 任务最大尝试次数
     */
    public $tries = 2;

    /**
     * 导出类型
     */
    protected $exportType;

    /**
     * 导出参数
     */
    protected $parameters;

    /**
     * 用户ID
     */
    protected $userId;

    /**
     * 导出文件名称
     */
    protected $fileName;

    /**
     * 缓存键
     */
    protected $cacheKey;

    /**
     * 创建任务实例
     *
     * @param string $exportType 导出类型
     * @param array $parameters 导出参数
     * @param int $userId 用户ID
     * @param string $fileName 文件名称
     */
    public function __construct(string $exportType, array $parameters, int $userId, string $fileName)
    {
        $this->exportType = $exportType;
        $this->parameters = $parameters;
        $this->userId = $userId;
        $this->fileName = $fileName;
        $this->cacheKey = 'export_progress:' . md5($exportType . $userId . time());
        
        // 设置队列优先级
        $this->onQueue('data_export');
    }

    /**
     * 执行任务
     */
    public function handle(): void
    {
        $startTime = microtime(true);
        
        try {
            Log::info('数据导出任务开始', [
                'export_type' => $this->exportType,
                'user_id' => $this->userId,
                'file_name' => $this->fileName,
            ]);

            // 初始化进度
            $this->updateProgress(0, '准备导出...');

            // 根据导出类型执行不同的导出逻辑
            $result = match($this->exportType) {
                'delivery_orders' => $this->exportDeliveryOrders(),
                'customers' => $this->exportCustomers(),
                'pricing_rules' => $this->exportPricingRules(),
                'quotations' => $this->exportQuotations(),
                default => throw new \Exception('未知的导出类型: ' . $this->exportType),
            };

            $duration = (microtime(true) - $startTime) * 1000;
            
            Log::info('数据导出任务完成', [
                'export_type' => $this->exportType,
                'user_id' => $this->userId,
                'file_name' => $this->fileName,
                'duration_ms' => round($duration, 2),
            ]);

            // 更新进度为完成
            $this->updateProgress(100, '导出完成', 'completed', $result);

            // 发送通知
            $this->sendNotification('success', '数据导出完成', "文件 {$this->fileName} 已成功导出");

        } catch (\Exception $e) {
            Log::error('数据导出任务失败', [
                'export_type' => $this->exportType,
                'user_id' => $this->userId,
                'error' => $e->getMessage(),
            ]);

            // 更新进度为失败
            $this->updateProgress(0, '导出失败: ' . $e->getMessage(), 'failed');

            // 发送通知
            $this->sendNotification('error', '数据导出失败', $e->getMessage());

            throw $e;
        }
    }

    /**
     * 导出发货单数据
     */
    protected function exportDeliveryOrders(): array
    {
        $this->updateProgress(10, '查询发货单数据...');

        $query = \App\Models\DeliveryOrder::query()
            ->with(['customer', 'items']);

        // 应用筛选条件
        if (!empty($this->parameters['start_date'])) {
            $query->whereDate('delivery_date', '>=', $this->parameters['start_date']);
        }
        if (!empty($this->parameters['end_date'])) {
            $query->whereDate('delivery_date', '<=', $this->parameters['end_date']);
        }
        if (!empty($this->parameters['customer_id'])) {
            $query->where('customer_id', $this->parameters['customer_id']);
        }
        if (!empty($this->parameters['status'])) {
            $query->where('status', $this->parameters['status']);
        }

        $totalCount = $query->count();
        $this->updateProgress(20, "找到 {$totalCount} 条记录，开始导出...");

        // 分批处理，避免内存溢出
        $batchSize = 1000;
        $processedCount = 0;
        $data = [];

        $query->chunk($batchSize, function ($orders) use (&$data, &$processedCount, $totalCount) {
            foreach ($orders as $order) {
                $data[] = [
                    '发货单号' => $order->order_no,
                    '源订单号' => $order->source_order_no,
                    '客户名称' => $order->customer->name ?? '',
                    '发货日期' => $order->delivery_date,
                    '收货人' => $order->receiver_name,
                    '联系电话' => $order->contact_phone,
                    '省份' => $order->province,
                    '城市' => $order->city,
                    '详细地址' => $order->address,
                    '运费' => $order->freight_amount,
                    '总金额' => $order->total_amount,
                    '状态' => $this->getStatusText($order->status),
                    '创建时间' => $order->created_at,
                ];
            }

            $processedCount += $orders->count();
            $progress = 20 + intval(($processedCount / $totalCount) * 70);
            $this->updateProgress($progress, "已处理 {$processedCount}/{$totalCount} 条记录...");
        });

        $this->updateProgress(90, '生成Excel文件...');

        // 生成Excel文件
        $export = new \App\Exports\GenericExport($data);
        $filePath = 'exports/' . $this->fileName;
        Excel::store($export, $filePath, 'local');

        return [
            'file_path' => $filePath,
            'file_name' => $this->fileName,
            'record_count' => $totalCount,
        ];
    }

    /**
     * 导出客户数据
     */
    protected function exportCustomers(): array
    {
        $this->updateProgress(10, '查询客户数据...');

        $query = \App\Models\Customer::query();

        if (!empty($this->parameters['level'])) {
            $query->where('level', $this->parameters['level']);
        }
        if (!empty($this->parameters['status'])) {
            $query->where('status', $this->parameters['status']);
        }

        $customers = $query->get();
        $totalCount = $customers->count();

        $this->updateProgress(50, '处理客户数据...');

        $data = [];
        foreach ($customers as $customer) {
            $data[] = [
                '客户编号' => $customer->code,
                '客户名称' => $customer->name,
                '客户简称' => $customer->short_name,
                '客户等级' => $this->getCustomerLevelText($customer->level),
                '联系人' => $customer->contact_person,
                '联系电话' => $customer->contact_phone,
                '邮箱' => $customer->email,
                '地址' => $customer->address,
                '状态' => $customer->status ? '启用' : '禁用',
                '创建时间' => $customer->created_at,
            ];
        }

        $this->updateProgress(90, '生成Excel文件...');

        $export = new \App\Exports\GenericExport($data);
        $filePath = 'exports/' . $this->fileName;
        Excel::store($export, $filePath, 'local');

        return [
            'file_path' => $filePath,
            'file_name' => $this->fileName,
            'record_count' => $totalCount,
        ];
    }

    /**
     * 导出报价规则数据
     */
    protected function exportPricingRules(): array
    {
        $this->updateProgress(10, '查询报价规则数据...');

        $rules = \App\Models\PricingRule::with(['province', 'city'])->get();
        $totalCount = $rules->count();

        $this->updateProgress(50, '处理报价规则数据...');

        $data = [];
        foreach ($rules as $rule) {
            $data[] = [
                '省份' => $rule->province->name ?? '',
                '城市' => $rule->city->name ?? '',
                '车型' => $rule->vehicle_type_name,
                '起步价' => $rule->base_price,
                '起步重量' => $rule->base_weight,
                '续重单价' => $rule->unit_price,
                '生效日期' => $rule->effective_date,
                '失效日期' => $rule->expiry_date,
                '状态' => $rule->is_active ? '启用' : '禁用',
            ];
        }

        $this->updateProgress(90, '生成Excel文件...');

        $export = new \App\Exports\GenericExport($data);
        $filePath = 'exports/' . $this->fileName;
        Excel::store($export, $filePath, 'local');

        return [
            'file_path' => $filePath,
            'file_name' => $this->fileName,
            'record_count' => $totalCount,
        ];
    }

    /**
     * 导出报价记录数据
     */
    protected function exportQuotations(): array
    {
        $this->updateProgress(10, '查询报价记录数据...');

        $query = \App\Models\Quotation::query()
            ->with(['customer', 'user']);

        if (!empty($this->parameters['start_date'])) {
            $query->whereDate('created_at', '>=', $this->parameters['start_date']);
        }
        if (!empty($this->parameters['end_date'])) {
            $query->whereDate('created_at', '<=', $this->parameters['end_date']);
        }

        $quotations = $query->get();
        $totalCount = $quotations->count();

        $this->updateProgress(50, '处理报价记录数据...');

        $data = [];
        foreach ($quotations as $quotation) {
            $data[] = [
                '报价单号' => $quotation->quotation_no,
                '客户名称' => $quotation->customer->name ?? '',
                '省份' => $quotation->province,
                '城市' => $quotation->city,
                '车型' => $quotation->vehicle_type,
                '计费重量' => $quotation->charge_weight,
                '运费' => $quotation->freight_amount,
                '其他费用' => $quotation->other_fees,
                '总金额' => $quotation->total_amount,
                '报价人' => $quotation->user->name ?? '',
                '报价时间' => $quotation->created_at,
            ];
        }

        $this->updateProgress(90, '生成Excel文件...');

        $export = new \App\Exports\GenericExport($data);
        $filePath = 'exports/' . $this->fileName;
        Excel::store($export, $filePath, 'local');

        return [
            'file_path' => $filePath,
            'file_name' => $this->fileName,
            'record_count' => $totalCount,
        ];
    }

    /**
     * 更新导出进度
     */
    protected function updateProgress(int $percentage, string $message, string $status = 'processing', ?array $result = null): void
    {
        $progress = [
            'status' => $status,
            'percentage' => $percentage,
            'message' => $message,
            'updated_at' => now()->toDateTimeString(),
        ];

        if ($result) {
            $progress['result'] = $result;
        }

        Cache::put($this->cacheKey, $progress, 3600); // 缓存1小时
    }

    /**
     * 发送通知
     */
    protected function sendNotification(string $type, string $title, string $message): void
    {
        // 这里可以实现站内信、邮件或短信通知
        // 例如：Notification::send($user, new ExportNotification($type, $title, $message));
        
        Log::info('发送导出通知', [
            'user_id' => $this->userId,
            'type' => $type,
            'title' => $title,
        ]);
    }

    /**
     * 获取状态文本
     */
    protected function getStatusText(string $status): string
    {
        $statusMap = [
            'pending' => '待处理',
            'confirmed' => '已确认',
            'shipped' => '已发货',
            'delivered' => '已送达',
            'completed' => '已完成',
            'cancelled' => '已取消',
        ];

        return $statusMap[$status] ?? $status;
    }

    /**
     * 获取客户等级文本
     */
    protected function getCustomerLevelText(string $level): string
    {
        $levelMap = [
            'vip' => 'VIP客户',
            'normal' => '普通客户',
            'potential' => '潜在客户',
        ];

        return $levelMap[$level] ?? $level;
    }

    /**
     * 任务失败处理
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('数据导出任务最终失败', [
            'export_type' => $this->exportType,
            'user_id' => $this->userId,
            'error' => $exception->getMessage(),
        ]);
    }

    /**
     * 获取缓存键（供外部查询进度使用）
     */
    public function getCacheKey(): string
    {
        return $this->cacheKey;
    }
}
