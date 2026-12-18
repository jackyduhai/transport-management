<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * 性能监控服务
 * 用于监控系统性能指标，记录慢查询和性能瓶颈
 */
class PerformanceMonitorService
{
    /**
     * 查询日志
     */
    protected $queryLog = [];

    /**
     * 性能指标
     */
    protected $metrics = [];

    /**
     * 是否启用监控
     */
    protected $enabled;

    /**
     * 慢查询阈值（毫秒）
     */
    protected $slowQueryThreshold;

    /**
     * 慢接口阈值（毫秒）
     */
    protected $slowApiThreshold;

    public function __construct()
    {
        $this->enabled = config('app.debug') || config('monitoring.enabled', false);
        $this->slowQueryThreshold = config('monitoring.slow_query_threshold', 100);
        $this->slowApiThreshold = config('monitoring.slow_api_threshold', 500);
    }

    /**
     * 开始监控
     */
    public function start(): void
    {
        if (!$this->enabled) {
            return;
        }

        $this->metrics['start_time'] = microtime(true);
        $this->metrics['start_memory'] = memory_get_usage(true);
        
        // 启用查询日志
        DB::enableQueryLog();
    }

    /**
     * 结束监控并记录结果
     */
    public function end(string $context = 'default'): array
    {
        if (!$this->enabled) {
            return [];
        }

        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        
        $duration = ($endTime - $this->metrics['start_time']) * 1000;
        $memoryUsed = $endMemory - $this->metrics['start_memory'];
        $peakMemory = memory_get_peak_usage(true);
        
        // 获取查询日志
        $queries = DB::getQueryLog();
        $queryCount = count($queries);
        $queryTime = array_sum(array_column($queries, 'time'));
        
        $report = [
            'context' => $context,
            'duration_ms' => round($duration, 2),
            'memory_used_bytes' => $memoryUsed,
            'memory_used_mb' => round($memoryUsed / 1024 / 1024, 2),
            'peak_memory_bytes' => $peakMemory,
            'peak_memory_mb' => round($peakMemory / 1024 / 1024, 2),
            'query_count' => $queryCount,
            'query_time_ms' => round($queryTime, 2),
            'queries' => $queries,
        ];

        // 记录慢操作
        if ($duration > $this->slowApiThreshold) {
            $this->logSlowOperation($report);
        }

        // 记录慢查询
        $this->logSlowQueries($queries);

        // 保存到缓存（用于实时监控）
        $this->saveMetrics($report);

        Log::debug('Performance metrics', $report);

        return $report;
    }

    /**
     * 监控数据库查询
     *
     * @param string $query 查询语句
     * @param array $bindings 绑定参数
     * @param float $time 执行时间（毫秒）
     */
    public function logQuery(string $query, array $bindings, float $time): void
    {
        if (!$this->enabled) {
            return;
        }

        $this->queryLog[] = [
            'query' => $query,
            'bindings' => $bindings,
            'time' => $time,
            'timestamp' => now()->toDateTimeString(),
        ];

        // 记录慢查询
        if ($time > $this->slowQueryThreshold) {
            Log::warning('Slow query detected', [
                'query' => $query,
                'bindings' => $bindings,
                'time_ms' => round($time, 2),
            ]);
        }
    }

    /**
     * 记录慢操作
     */
    protected function logSlowOperation(array $report): void
    {
        Log::warning('Slow operation detected', [
            'context' => $report['context'],
            'duration_ms' => $report['duration_ms'],
            'query_count' => $report['query_count'],
            'memory_used_mb' => $report['memory_used_mb'],
        ]);

        // 可以在这里发送告警通知
        $this->sendAlert('slow_operation', $report);
    }

    /**
     * 记录慢查询
     */
    protected function logSlowQueries(array $queries): void
    {
        $slowQueries = array_filter($queries, function ($query) {
            return $query['time'] > $this->slowQueryThreshold;
        });

        if (!empty($slowQueries)) {
            Log::warning('Slow queries summary', [
                'count' => count($slowQueries),
                'queries' => $slowQueries,
            ]);
        }
    }

    /**
     * 保存性能指标
     */
    protected function saveMetrics(array $report): void
    {
        $key = 'performance_metrics:' . date('Y-m-d-H');
        
        $metrics = Cache::get($key, []);
        $metrics[] = [
            'timestamp' => now()->toDateTimeString(),
            'context' => $report['context'],
            'duration_ms' => $report['duration_ms'],
            'query_count' => $report['query_count'],
            'memory_used_mb' => $report['memory_used_mb'],
        ];

        // 只保留最近100条记录
        if (count($metrics) > 100) {
            $metrics = array_slice($metrics, -100);
        }

        Cache::put($key, $metrics, 86400); // 缓存24小时
    }

    /**
     * 获取性能统计
     *
     * @param string $period 统计周期（hour/day/week）
     * @return array
     */
    public function getStats(string $period = 'hour'): array
    {
        $key = 'performance_metrics:' . date('Y-m-d-H');
        $metrics = Cache::get($key, []);

        if (empty($metrics)) {
            return [
                'count' => 0,
                'avg_duration_ms' => 0,
                'max_duration_ms' => 0,
                'avg_query_count' => 0,
                'max_query_count' => 0,
            ];
        }

        $durations = array_column($metrics, 'duration_ms');
        $queryCounts = array_column($metrics, 'query_count');

        return [
            'count' => count($metrics),
            'avg_duration_ms' => round(array_sum($durations) / count($durations), 2),
            'max_duration_ms' => max($durations),
            'min_duration_ms' => min($durations),
            'avg_query_count' => round(array_sum($queryCounts) / count($queryCounts), 2),
            'max_query_count' => max($queryCounts),
            'min_query_count' => min($queryCounts),
        ];
    }

    /**
     * 获取系统资源使用情况
     *
     * @return array
     */
    public function getSystemResources(): array
    {
        $resources = [
            'memory' => [
                'usage_bytes' => memory_get_usage(true),
                'usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'peak_bytes' => memory_get_peak_usage(true),
                'peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
                'limit' => ini_get('memory_limit'),
            ],
            'time' => [
                'current' => now()->toDateTimeString(),
                'timezone' => config('app.timezone'),
            ],
        ];

        // 获取CPU和负载信息（Linux系统）
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            $resources['cpu'] = [
                'load_1min' => $load[0],
                'load_5min' => $load[1],
                'load_15min' => $load[2],
            ];
        }

        // 获取磁盘使用情况
        $resources['disk'] = [
            'free_space_gb' => round(disk_free_space('/') / 1024 / 1024 / 1024, 2),
            'total_space_gb' => round(disk_total_space('/') / 1024 / 1024 / 1024, 2),
        ];

        return $resources;
    }

    /**
     * 监控API请求
     *
     * @param string $endpoint API端点
     * @param array $params 请求参数
     * @param float $duration 执行时间（毫秒）
     * @param int $statusCode HTTP状态码
     */
    public function logApiRequest(string $endpoint, array $params, float $duration, int $statusCode): void
    {
        if (!$this->enabled) {
            return;
        }

        $logData = [
            'endpoint' => $endpoint,
            'params' => $params,
            'duration_ms' => round($duration, 2),
            'status_code' => $statusCode,
            'timestamp' => now()->toDateTimeString(),
        ];

        // 记录慢API
        if ($duration > $this->slowApiThreshold) {
            Log::warning('Slow API request', $logData);
        }

        // 保存API统计
        $this->saveApiMetrics($endpoint, $duration, $statusCode);
    }

    /**
     * 保存API性能指标
     */
    protected function saveApiMetrics(string $endpoint, float $duration, int $statusCode): void
    {
        $key = 'api_metrics:' . $endpoint . ':' . date('Y-m-d');
        
        $metrics = Cache::get($key, [
            'count' => 0,
            'total_duration' => 0,
            'success_count' => 0,
            'error_count' => 0,
        ]);

        $metrics['count']++;
        $metrics['total_duration'] += $duration;
        
        if ($statusCode >= 200 && $statusCode < 300) {
            $metrics['success_count']++;
        } else {
            $metrics['error_count']++;
        }

        Cache::put($key, $metrics, 86400 * 7); // 缓存7天
    }

    /**
     * 获取API性能统计
     *
     * @param string $endpoint API端点
     * @return array
     */
    public function getApiStats(string $endpoint): array
    {
        $key = 'api_metrics:' . $endpoint . ':' . date('Y-m-d');
        $metrics = Cache::get($key, [
            'count' => 0,
            'total_duration' => 0,
            'success_count' => 0,
            'error_count' => 0,
        ]);

        return [
            'endpoint' => $endpoint,
            'request_count' => $metrics['count'],
            'avg_duration_ms' => $metrics['count'] > 0 
                ? round($metrics['total_duration'] / $metrics['count'], 2) 
                : 0,
            'success_rate' => $metrics['count'] > 0 
                ? round(($metrics['success_count'] / $metrics['count']) * 100, 2) 
                : 0,
            'error_rate' => $metrics['count'] > 0 
                ? round(($metrics['error_count'] / $metrics['count']) * 100, 2) 
                : 0,
        ];
    }

    /**
     * 发送告警
     */
    protected function sendAlert(string $type, array $data): void
    {
        // 这里可以实现邮件、短信、钉钉等告警通知
        // 例如：
        // - 发送邮件给管理员
        // - 发送钉钉消息
        // - 记录到告警日志表

        Log::info('Performance alert sent', [
            'type' => $type,
            'data' => $data,
        ]);
    }

    /**
     * 生成性能报告
     *
     * @param string $startDate 开始日期
     * @param string $endDate 结束日期
     * @return array
     */
    public function generateReport(string $startDate, string $endDate): array
    {
        $report = [
            'period' => [
                'start' => $startDate,
                'end' => $endDate,
            ],
            'summary' => [],
            'slow_queries' => [],
            'slow_apis' => [],
            'recommendations' => [],
        ];

        // 这里可以实现更详细的报告生成逻辑
        // 例如：
        // - 统计慢查询TOP10
        // - 统计慢API TOP10
        // - 生成优化建议

        return $report;
    }

    /**
     * 重置监控数据
     */
    public function reset(): void
    {
        $this->queryLog = [];
        $this->metrics = [];
        DB::flushQueryLog();
    }
}
