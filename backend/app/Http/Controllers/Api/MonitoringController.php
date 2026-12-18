<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PerformanceMonitorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * 性能监控控制器
 * 提供系统性能监控和统计接口
 */
class MonitoringController extends Controller
{
    protected $performanceMonitor;

    public function __construct(PerformanceMonitorService $performanceMonitor)
    {
        $this->performanceMonitor = $performanceMonitor;
    }

    /**
     * 获取性能统计
     */
    public function stats(Request $request)
    {
        $period = $request->input('period', 'hour');
        
        $stats = $this->performanceMonitor->getStats($period);

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * 获取系统资源使用情况
     */
    public function systemResources()
    {
        $resources = $this->performanceMonitor->getSystemResources();

        return response()->json([
            'success' => true,
            'data' => $resources,
        ]);
    }

    /**
     * 获取API性能统计
     */
    public function apiStats(Request $request)
    {
        $endpoint = $request->input('endpoint');
        
        if ($endpoint) {
            $stats = $this->performanceMonitor->getApiStats($endpoint);
        } else {
            // 获取所有API的统计
            $stats = $this->getAllApiStats();
        }

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * 获取缓存统计
     */
    public function cacheStats()
    {
        $stats = [
            'driver' => config('cache.default'),
            'prefix' => config('cache.prefix'),
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * 清除缓存
     */
    public function clearCache(Request $request)
    {
        $tag = $request->input('tag');
        
        if ($tag) {
            // 按标签清除
            Cache::tags($tag)->flush();
            $message = "标签 '{$tag}' 的缓存已清除";
        } else {
            // 清除所有缓存
            Cache::flush();
            $message = '所有缓存已清除';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    /**
     * 获取队列状态
     */
    public function queueStatus()
    {
        // 这里可以实现队列状态监控
        // 需要根据不同的队列驱动实现
        
        $status = [
            'connection' => config('queue.default'),
            'queues' => [
                'default' => 'unknown',
                'ocr_recognition' => 'unknown',
                'freight_calculation' => 'unknown',
                'data_export' => 'unknown',
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $status,
        ]);
    }

    /**
     * 获取所有API统计
     */
    protected function getAllApiStats(): array
    {
        $endpoints = [
            'api/delivery-orders',
            'api/customers',
            'api/quotations',
            'api/ocr/upload-and-recognize',
            'api/export/async',
        ];

        $stats = [];
        foreach ($endpoints as $endpoint) {
            $stats[] = $this->performanceMonitor->getApiStats($endpoint);
        }

        return $stats;
    }
}
