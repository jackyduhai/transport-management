<?php

namespace App\Jobs;

use App\Models\DeliveryOrder;
use App\Services\FreightCalculationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 运费计算队列任务
 * 用于异步批量计算运费，提高系统响应速度
 */
class FreightCalculationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * 任务超时时间（秒）
     */
    public $timeout = 30;

    /**
     * 任务最大尝试次数
     */
    public $tries = 2;

    /**
     * 任务失败前等待的秒数
     */
    public $backoff = [10, 30];

    /**
     * 发货单ID数组
     */
    protected $deliveryOrderIds;

    /**
     * 是否批量计算
     */
    protected $isBatch;

    /**
     * 缓存键
     */
    protected $cacheKey;

    /**
     * 创建任务实例
     *
     * @param array|int $deliveryOrderIds 发货单ID或ID数组
     */
    public function __construct($deliveryOrderIds)
    {
        $this->deliveryOrderIds = is_array($deliveryOrderIds) ? $deliveryOrderIds : [$deliveryOrderIds];
        $this->isBatch = count($this->deliveryOrderIds) > 1;
        $this->cacheKey = 'freight_calculation:' . md5(implode(',', $this->deliveryOrderIds));
        
        // 设置队列优先级
        $this->onQueue('freight_calculation');
    }

    /**
     * 执行任务
     */
    public function handle(FreightCalculationService $calculationService): void
    {
        $startTime = microtime(true);
        
        try {
            Log::info('运费计算任务开始', [
                'order_ids' => $this->deliveryOrderIds,
                'is_batch' => $this->isBatch,
                'attempt' => $this->attempts(),
            ]);

            // 获取发货单数据
            $orders = DeliveryOrder::whereIn('id', $this->deliveryOrderIds)
                ->with(['items', 'customer'])
                ->get();

            if ($orders->isEmpty()) {
                Log::warning('未找到需要计算运费的发货单', [
                    'order_ids' => $this->deliveryOrderIds,
                ]);
                return;
            }

            $results = [];
            $successCount = 0;
            $failCount = 0;

            foreach ($orders as $order) {
                try {
                    $result = $this->calculateSingleOrder($order, $calculationService);
                    $results[$order->id] = $result;
                    
                    if ($result['success']) {
                        $successCount++;
                    } else {
                        $failCount++;
                    }
                } catch (\Exception $e) {
                    Log::error('单个订单运费计算失败', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                    $failCount++;
                    $results[$order->id] = [
                        'success' => false,
                        'message' => $e->getMessage(),
                    ];
                }
            }

            // 缓存计算结果
            Cache::put($this->cacheKey, $results, config('cache.ttl.freight_calculation', 300));

            $duration = (microtime(true) - $startTime) * 1000;
            Log::info('运费计算任务完成', [
                'order_ids' => $this->deliveryOrderIds,
                'success_count' => $successCount,
                'fail_count' => $failCount,
                'duration_ms' => round($duration, 2),
                'attempt' => $this->attempts(),
            ]);

            // 触发计算完成事件
            event(new \App\Events\FreightCalculationCompleted([
                'order_ids' => $this->deliveryOrderIds,
                'results' => $results,
                'success_count' => $successCount,
                'fail_count' => $failCount,
            ]));

        } catch (\Exception $e) {
            Log::error('运费计算任务失败', [
                'order_ids' => $this->deliveryOrderIds,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);
            
            throw $e;
        }
    }

    /**
     * 计算单个订单运费
     */
    protected function calculateSingleOrder(DeliveryOrder $order, FreightCalculationService $service): array
    {
        // 准备计算数据
        $data = [
            'province' => $order->province,
            'city' => $order->city,
            'vehicle_type' => $order->vehicle_type_id,
            'customer_level' => $order->customer->level ?? 'normal',
            'charge_weight' => $order->total_weight,
            'product_type' => $order->product_type ?? 'general',
        ];

        // 执行计算
        $result = $service->calculate($data);

        // 如果计算成功，更新发货单运费
        if ($result['success'] && !empty($result['data'])) {
            $order->update([
                'freight_amount' => $result['data']['freight_amount'] ?? 0,
                'total_amount' => $result['data']['total_amount'] ?? 0,
                'calculation_details' => json_encode($result['data']),
            ]);
        }

        return $result;
    }

    /**
     * 任务失败处理
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('运费计算任务最终失败', [
            'order_ids' => $this->deliveryOrderIds,
            'error' => $exception->getMessage(),
        ]);

        // 记录失败日志
        foreach ($this->deliveryOrderIds as $orderId) {
            \App\Models\OperationLog::create([
                'type' => 'freight_calculation_failure',
                'operator' => 'system',
                'content' => json_encode([
                    'delivery_order_id' => $orderId,
                    'error' => $exception->getMessage(),
                    'attempts' => $this->attempts(),
                ]),
            ]);
        }
    }

    /**
     * 获取缓存键（供外部查询使用）
     */
    public function getCacheKey(): string
    {
        return $this->cacheKey;
    }

    /**
     * 获取任务关联的发货单ID
     */
    public function getDeliveryOrderIds(): array
    {
        return $this->deliveryOrderIds;
    }
}
