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
 * 运费计算完成事件
 */
class FreightCalculationCompleted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * 计算结果数据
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
            new Channel('freight-calculation'),
        ];

        // 广播到关联的用户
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
        return 'freight.calculation.completed';
    }

    /**
     * 获取广播的数据
     */
    public function broadcastWith(): array
    {
        return [
            'order_ids' => $this->data['order_ids'] ?? [],
            'success_count' => $this->data['success_count'] ?? 0,
            'fail_count' => $this->data['fail_count'] ?? 0,
            'results' => $this->data['results'] ?? [],
            'timestamp' => now()->toDateTimeString(),
        ];
    }
}
