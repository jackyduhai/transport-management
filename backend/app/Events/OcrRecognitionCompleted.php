<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OCR识别完成事件
 */
class OcrRecognitionCompleted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * 识别结果数据
     */
    public $data;

    /**
     * 创建事件实例
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * 获取事件广播的频道
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new Channel('ocr-recognition'),
        ];

        // 如果有指定用户，也广播到用户私有频道
        if (!empty($this->data['user_id'])) {
            $channels[] = new PrivateChannel('user.' . $this->data['user_id']);
        }

        return $channels;
    }

    /**
     * 获取广播的事件名称
     */
    public function broadcastAs(): string
    {
        return 'ocr.recognition.completed';
    }

    /**
     * 获取广播的数据
     */
    public function broadcastWith(): array
    {
        return [
            'image_path' => $this->data['image_path'] ?? null,
            'delivery_order_id' => $this->data['delivery_order_id'] ?? null,
            'data' => $this->data['data'] ?? null,
            'timestamp' => now()->toDateTimeString(),
        ];
    }
}
