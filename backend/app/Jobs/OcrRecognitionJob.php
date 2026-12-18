<?php

namespace App\Jobs;

use App\Models\DeliveryOrder;
use App\Services\OcrService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * OCR识别队列任务
 * 用于异步处理图片识别，提高系统响应速度
 */
class OcrRecognitionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * 任务超时时间（秒）
     */
    public $timeout = 300;

    /**
     * 任务最大尝试次数
     */
    public $tries = 3;

    /**
     * 任务失败前等待的秒数
     */
    public $backoff = [30, 60, 120];

    /**
     * 图片路径
     */
    protected $imagePath;

    /**
     * 发货单ID（可选，用于关联更新）
     */
    protected $deliveryOrderId;

    /**
     * 缓存键
     */
    protected $cacheKey;

    /**
     * 创建任务实例
     */
    public function __construct(string $imagePath, ?int $deliveryOrderId = null)
    {
        $this->imagePath = $imagePath;
        $this->deliveryOrderId = $deliveryOrderId;
        $this->cacheKey = 'ocr_result:' . md5($imagePath);
        
        // 设置队列优先级
        $this->onQueue('ocr_recognition');
    }

    /**
     * 执行任务
     */
    public function handle(OcrService $ocrService): void
    {
        $startTime = microtime(true);
        
        try {
            Log::info('OCR识别任务开始', [
                'image_path' => $this->imagePath,
                'delivery_order_id' => $this->deliveryOrderId,
                'attempt' => $this->attempts(),
                'cache_key' => $this->cacheKey,
                'version' => '2026-03-19-v4',
            ]);

            // 执行OCR识别（不再使用缓存）
            $result = $ocrService->recognize($this->imagePath);

            if (!$result['success']) {
                throw new \Exception('OCR识别失败: ' . $result['message']);
            }

            // 处理识别结果
            $this->processResult($result);

            $duration = (microtime(true) - $startTime) * 1000;
            Log::info('OCR识别任务完成', [
                'image_path' => $this->imagePath,
                'duration_ms' => round($duration, 2),
                'attempt' => $this->attempts(),
            ]);

        } catch (\Exception $e) {
            Log::error('OCR识别任务失败', [
                'image_path' => $this->imagePath,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);
            
            // 如果还有重试次数，抛出异常让队列重试
            if ($this->attempts() < $this->tries) {
                throw $e;
            }
            
            // 记录最终失败
            $this->recordFailure($e);
        }
    }

    /**
     * 处理识别结果
     */
    protected function processResult(array $result): void
    {
        // 如果有关联的发货单，更新发货单数据
        if ($this->deliveryOrderId) {
            $deliveryOrder = DeliveryOrder::find($this->deliveryOrderId);
            if ($deliveryOrder && !empty($result['data'])) {
                $this->updateDeliveryOrder($deliveryOrder, $result['data']);
            }
        }

        // 触发识别完成事件
        event(new \App\Events\OcrRecognitionCompleted([
            'image_path' => $this->imagePath,
            'delivery_order_id' => $this->deliveryOrderId,
            'data' => $result['data'] ?? null,
        ]));
    }

    /**
     * 更新发货单数据
     */
    protected function updateDeliveryOrder(DeliveryOrder $deliveryOrder, array $data): void
    {
        $updateData = [];

        // 映射识别字段到发货单字段
        $fieldMappings = [
            'delivery_date' => 'delivery_date',
            'source_order_no' => 'source_order_no',
            'customer_name' => 'customer_name',
            'receiver_name' => 'receiver_name',
            'contact_phone' => 'contact_phone',
            'province' => 'province',
            'city' => 'city',
            'district' => 'district',
            'address' => 'address',
            'sales_person' => 'sales_person',
        ];

        foreach ($fieldMappings as $ocrField => $dbField) {
            if (!empty($data[$ocrField])) {
                $updateData[$dbField] = $data[$ocrField];
            }
        }

        if (!empty($updateData)) {
            $deliveryOrder->update($updateData);
            Log::info('发货单数据已更新', [
                'delivery_order_id' => $this->deliveryOrderId,
                'updated_fields' => array_keys($updateData),
            ]);
        }
    }

    /**
     * 记录失败信息
     */
    protected function recordFailure(\Exception $e): void
    {
        // 记录到失败日志表
        \App\Models\OperationLog::create([
            'type' => 'ocr_failure',
            'operator' => 'system',
            'content' => json_encode([
                'image_path' => $this->imagePath,
                'delivery_order_id' => $this->deliveryOrderId,
                'error' => $e->getMessage(),
                'attempts' => $this->attempts(),
            ]),
        ]);
    }

    /**
     * 任务失败处理
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('OCR识别任务最终失败', [
            'image_path' => $this->imagePath,
            'delivery_order_id' => $this->deliveryOrderId,
            'error' => $exception->getMessage(),
        ]);
    }

    /**
     * 获取缓存键（供外部查询使用）
     */
    public function getCacheKey(): string
    {
        return $this->cacheKey;
    }
}
