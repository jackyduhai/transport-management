<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 查询优化服务
 * 
 * 提供数据库查询优化功能：
 * 1. 自动预加载关联模型
 * 2. 查询缓存
 * 3. 批量查询优化
 * 4. 慢查询检测
 */
class QueryOptimizerService
{
    /**
     * 自动预加载配置
     */
    protected array $eagerLoadConfig = [
        // 客户管理模块已移除，取消 customer 关联
        'DeliveryOrder' => ['items', 'quotations'],
        // 'Customer' => ['addresses'],
        'Quotation' => ['order', 'histories'],
        'OrderItem' => ['order'],
    ];

    /**
     * 缓存时间配置（秒）
     */
    protected array $cacheTTL = [
        'pricing_rules' => 3600,      // 1小时
        'vehicle_types' => 7200,      // 2小时
        'regions' => 86400,           // 24小时
        'customers_list' => 300,      // 5分钟
        'dashboard_stats' => 60,      // 1分钟
    ];

    /**
     * 应用查询优化
     *
     * @param Builder $query
     * @param string $modelName
     * @return Builder
     */
    public function optimize(Builder $query, string $modelName): Builder
    {
        // 自动预加载关联模型
        $query = $this->applyEagerLoading($query, $modelName);
        
        // 应用查询日志（开发环境）
        if (config('app.debug')) {
            $this->enableQueryLog();
        }
        
        return $query;
    }

    /**
     * 自动预加载关联模型
     *
     * @param Builder $query
     * @param string $modelName
     * @return Builder
     */
    protected function applyEagerLoading(Builder $query, string $modelName): Builder
    {
        if (isset($this->eagerLoadConfig[$modelName])) {
            $relations = $this->eagerLoadConfig[$modelName];
            
            // 检查是否已经有预加载，避免重复
            $existingEagerLoads = $query->getEagerLoads();
            $relationsToLoad = array_diff($relations, array_keys($existingEagerLoads));
            
            if (!empty($relationsToLoad)) {
                $query->with($relationsToLoad);
            }
        }
        
        return $query;
    }

    /**
     * 获取带缓存的查询结果
     *
     * @param string $cacheKey
     * @param callable $callback
     * @param string $cacheType
     * @param int|null $ttl
     * @return mixed
     */
    public function remember(string $cacheKey, callable $callback, string $cacheType = 'default', ?int $ttl = null)
    {
        $ttl = $ttl ?? ($this->cacheTTL[$cacheType] ?? 300);
        
        return Cache::remember($cacheKey, $ttl, function () use ($callback, $cacheKey) {
            $startTime = microtime(true);
            $result = $callback();
            $duration = (microtime(true) - $startTime) * 1000;
            
            if ($duration > 100) {
                Log::warning("Slow query detected in cache miss: {$cacheKey}, duration: {$duration}ms");
            }
            
            return $result;
        });
    }

    /**
     * 清除特定类型的缓存
     *
     * @param string $pattern
     * @return void
     */
    public function clearCache(string $pattern): void
    {
        // 如果使用Redis，可以使用SCAN命令
        if (config('cache.default') === 'redis') {
            $redis = Cache::getRedis();
            $prefix = config('cache.prefix');
            $iterator = null;
            
            do {
                $keys = $redis->scan($iterator, $prefix . '*' . $pattern . '*', 100);
                if ($keys) {
                    foreach ($keys as $key) {
                        Cache::forget(str_replace($prefix, '', $key));
                    }
                }
            } while ($iterator > 0);
        }
    }

    /**
     * 批量查询优化 - 使用IN替代多个OR
     *
     * @param Builder $query
     * @param string $column
     * @param array $values
     * @return Builder
     */
    public function optimizeWhereIn(Builder $query, string $column, array $values): Builder
    {
        // 如果values数量很大，分批处理
        $chunkSize = 1000;
        
        if (count($values) > $chunkSize) {
            $chunks = array_chunk($values, $chunkSize);
            $query->where(function ($q) use ($column, $chunks) {
                foreach ($chunks as $chunk) {
                    $q->orWhereIn($column, $chunk);
                }
            });
        } else {
            $query->whereIn($column, $values);
        }
        
        return $query;
    }

    /**
     * 分页查询优化 - 使用游标分页替代offset
     *
     * @param Builder $query
     * @param string $cursorColumn
     * @param mixed $cursorValue
     * @param int $perPage
     * @return array
     */
    public function cursorPaginate(Builder $query, string $cursorColumn = 'id', $cursorValue = null, int $perPage = 20): array
    {
        if ($cursorValue) {
            $query->where($cursorColumn, '>', $cursorValue);
        }
        
        $items = $query->orderBy($cursorColumn)
            ->limit($perPage + 1)
            ->get();
        
        $hasMore = $items->count() > $perPage;
        $items = $items->take($perPage);
        
        $nextCursor = $hasMore ? $items->last()->{$cursorColumn} : null;
        
        return [
            'items' => $items,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
        ];
    }

    /**
     * 统计查询优化 - 使用物化视图或缓存
     *
     * @param string $table
     * @param array $conditions
     * @param string $cacheKey
     * @return int
     */
    public function optimizedCount(string $table, array $conditions = [], string $cacheKey = ''): int
    {
        $cacheKey = $cacheKey ?: "count:{$table}:" . md5(serialize($conditions));
        
        return $this->remember($cacheKey, function () use ($table, $conditions) {
            $query = DB::table($table);
            
            foreach ($conditions as $column => $value) {
                if (is_array($value)) {
                    $query->whereIn($column, $value);
                } else {
                    $query->where($column, $value);
                }
            }
            
            return $query->count();
        }, 'dashboard_stats', 60);
    }

    /**
     * 启用查询日志
     *
     * @return void
     */
    protected function enableQueryLog(): void
    {
        DB::enableQueryLog();
    }

    /**
     * 获取并分析查询日志
     *
     * @return array
     */
    public function getQueryLog(): array
    {
        $queries = DB::getQueryLog();
        $slowQueries = [];
        $totalTime = 0;
        
        foreach ($queries as $query) {
            $time = $query['time'] ?? 0;
            $totalTime += $time;
            
            if ($time > 100) { // 超过100ms认为是慢查询
                $slowQueries[] = [
                    'query' => $query['query'],
                    'bindings' => $query['bindings'],
                    'time' => $time,
                ];
            }
        }
        
        return [
            'total_queries' => count($queries),
            'total_time' => $totalTime,
            'slow_queries' => $slowQueries,
        ];
    }

    /**
     * 优化运费规则查询 - 使用缓存
     *
     * @param string $province
     * @param string $city
     * @param string $vehicleType
     * @return array
     */
    public function getOptimizedPricingRules(string $province, string $city, string $vehicleType): array
    {
        $cacheKey = "pricing_rules:{$province}:{$city}:{$vehicleType}";
        
        return $this->remember($cacheKey, function () use ($province, $city, $vehicleType) {
            return DB::table('pricing_rules')
                ->where('province', $province)
                ->where('city', $city)
                ->where('vehicle_type', $vehicleType)
                ->where('status', 1)
                ->where(function ($q) {
                    $q->whereNull('expiry_date')
                        ->orWhere('expiry_date', '>=', now());
                })
                ->orderBy('priority', 'desc')
                ->get()
                ->toArray();
        }, 'pricing_rules');
    }

    /**
     * 批量插入优化
     *
     * @param string $table
     * @param array $data
     * @param int $chunkSize
     * @return bool
     */
    public function batchInsert(string $table, array $data, int $chunkSize = 1000): bool
    {
        if (empty($data)) {
            return true;
        }
        
        $chunks = array_chunk($data, $chunkSize);
        
        DB::beginTransaction();
        try {
            foreach ($chunks as $chunk) {
                DB::table($table)->insert($chunk);
            }
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Batch insert failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * 智能选择索引提示
     *
     * @param Builder $query
     * @param string $indexName
     * @return Builder
     */
    public function useIndex(Builder $query, string $indexName): Builder
    {
        $table = $query->getModel()->getTable();
        
        // MySQL使用FORCE INDEX
        if (config('database.default') === 'mysql') {
            $query->fromRaw("{$table} FORCE INDEX ({$indexName})");
        }
        
        return $query;
    }
}
