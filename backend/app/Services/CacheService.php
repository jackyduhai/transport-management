<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 缓存服务
 * 提供统一的缓存管理接口，支持多级缓存和智能缓存策略
 */
class CacheService
{
    /**
     * 缓存配置
     */
    protected $config;

    /**
     * 缓存标签
     */
    protected $tags = [];

    public function __construct()
    {
        $this->config = config('cache');
    }

    /**
     * 获取缓存值
     *
     * @param string $key 缓存键
     * @param mixed $default 默认值
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        try {
            $value = Cache::get($key, $default);
            
            if ($value !== $default) {
                Log::debug('Cache hit', ['key' => $key]);
            } else {
                Log::debug('Cache miss', ['key' => $key]);
            }
            
            return $value;
        } catch (\Exception $e) {
            Log::warning('Cache get error', ['key' => $key, 'error' => $e->getMessage()]);
            return $default;
        }
    }

    /**
     * 设置缓存值
     *
     * @param string $key 缓存键
     * @param mixed $value 缓存值
     * @param int|null $ttl 过期时间（秒）
     * @return bool
     */
    public function set(string $key, $value, ?int $ttl = null): bool
    {
        try {
            $ttl = $ttl ?? $this->config['ttl']['default'] ?? 3600;
            
            Cache::put($key, $value, $ttl);
            
            Log::debug('Cache set', ['key' => $key, 'ttl' => $ttl]);
            
            return true;
        } catch (\Exception $e) {
            Log::warning('Cache set error', ['key' => $key, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     *  remember 模式获取缓存
     *
     * @param string $key 缓存键
     * @param callable $callback 回调函数
     * @param int|null $ttl 过期时间（秒）
     * @return mixed
     */
    public function remember(string $key, callable $callback, ?int $ttl = null)
    {
        $ttl = $ttl ?? $this->config['ttl']['default'] ?? 3600;
        
        return Cache::remember($key, $ttl, function () use ($callback, $key) {
            $startTime = microtime(true);
            $value = $callback();
            $duration = (microtime(true) - $startTime) * 1000;
            
            Log::debug('Cache miss - data loaded', [
                'key' => $key,
                'duration_ms' => round($duration, 2),
            ]);
            
            return $value;
        });
    }

    /**
     * 删除缓存
     *
     * @param string $key 缓存键
     * @return bool
     */
    public function delete(string $key): bool
    {
        try {
            Cache::forget($key);
            Log::debug('Cache deleted', ['key' => $key]);
            return true;
        } catch (\Exception $e) {
            Log::warning('Cache delete error', ['key' => $key, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 批量删除缓存
     *
     * @param array $keys 缓存键数组
     * @return bool
     */
    public function deleteMultiple(array $keys): bool
    {
        try {
            foreach ($keys as $key) {
                Cache::forget($key);
            }
            
            Log::debug('Multiple caches deleted', ['count' => count($keys)]);
            return true;
        } catch (\Exception $e) {
            Log::warning('Cache delete multiple error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 按标签清除缓存
     *
     * @param string $tag 标签名称
     * @return bool
     */
    public function flushByTag(string $tag): bool
    {
        try {
            $tags = $this->config['tags'][$tag] ?? [$tag];
            
            foreach ($tags as $cacheTag) {
                // 使用标签清除缓存（需要支持标签的缓存驱动，如Redis）
                if (Cache::getStore() instanceof \Illuminate\Cache\TaggedCache) {
                    Cache::tags($cacheTag)->flush();
                }
            }
            
            Log::info('Cache flushed by tag', ['tag' => $tag, 'related_tags' => $tags]);
            return true;
        } catch (\Exception $e) {
            Log::warning('Cache flush by tag error', ['tag' => $tag, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 清除所有缓存
     *
     * @return bool
     */
    public function flush(): bool
    {
        try {
            Cache::flush();
            Log::info('All cache flushed');
            return true;
        } catch (\Exception $e) {
            Log::warning('Cache flush error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 获取缓存统计信息
     *
     * @return array
     */
    public function getStats(): array
    {
        try {
            // 这里可以根据不同的缓存驱动获取统计信息
            $stats = [
                'driver' => config('cache.default'),
                'prefix' => $this->config['prefix'] ?? '',
                'memory_usage' => memory_get_usage(true),
                'peak_memory' => memory_get_peak_usage(true),
            ];
            
            return $stats;
        } catch (\Exception $e) {
            Log::warning('Cache stats error', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * 生成缓存键
     *
     * @param string $type 缓存类型
     * @param array $params 参数
     * @return string
     */
    public function generateKey(string $type, array $params = []): string
    {
        $key = $type;
        
        if (!empty($params)) {
            $key .= ':' . md5(serialize($params));
        }
        
        return $key;
    }

    /**
     * 获取带业务前缀的缓存键
     *
     * @param string $key 原始键
     * @param string $prefix 业务前缀
     * @return string
     */
    public function getPrefixedKey(string $key, string $prefix = ''): string
    {
        $basePrefix = $this->config['prefix'] ?? '';
        
        if ($prefix) {
            return $basePrefix . $prefix . ':' . $key;
        }
        
        return $basePrefix . $key;
    }

    /**
     * 缓存数据字典
     *
     * @param string $type 字典类型
     * @param callable $callback 数据获取回调
     * @return mixed
     */
    public function rememberDictionary(string $type, callable $callback)
    {
        $key = $this->getPrefixedKey('dict:' . $type);
        $ttl = $this->config['ttl']['dictionary'] ?? 3600;
        
        return $this->remember($key, $callback, $ttl);
    }

    /**
     * 清除数据字典缓存
     *
     * @param string|null $type 字典类型，null表示清除所有
     * @return bool
     */
    public function clearDictionary(?string $type = null): bool
    {
        if ($type) {
            return $this->delete($this->getPrefixedKey('dict:' . $type));
        }
        
        // 清除所有字典缓存
        return $this->flushByTag('dictionary');
    }

    /**
     * 缓存API响应
     *
     * @param string $endpoint API端点
     * @param array $params 请求参数
     * @param callable $callback 数据获取回调
     * @param int|null $ttl 过期时间
     * @return mixed
     */
    public function rememberApiResponse(string $endpoint, array $params, callable $callback, ?int $ttl = null)
    {
        $key = $this->generateKey('api:' . $endpoint, $params);
        $ttl = $ttl ?? $this->config['ttl']['api_response'] ?? 60;
        
        return $this->remember($key, $callback, $ttl);
    }

    /**
     * 清除API响应缓存
     *
     * @param string|null $endpoint API端点，null表示清除所有
     * @return bool
     */
    public function clearApiResponse(?string $endpoint = null): bool
    {
        if ($endpoint) {
            // 这里需要实现按前缀删除缓存的逻辑
            return true;
        }
        
        return $this->flushByTag('api');
    }

    /**
     * 原子递增
     *
     * @param string $key 缓存键
     * @param int $value 递增值
     * @return int
     */
    public function increment(string $key, int $value = 1): int
    {
        try {
            return Cache::increment($key, $value);
        } catch (\Exception $e) {
            Log::warning('Cache increment error', ['key' => $key, 'error' => $e->getMessage()]);
            return 0;
        }
    }

    /**
     * 原子递减
     *
     * @param string $key 缓存键
     * @param int $value 递减值
     * @return int
     */
    public function decrement(string $key, int $value = 1): int
    {
        try {
            return Cache::decrement($key, $value);
        } catch (\Exception $e) {
            Log::warning('Cache decrement error', ['key' => $key, 'error' => $e->getMessage()]);
            return 0;
        }
    }

    /**
     * 设置缓存永不过期
     *
     * @param string $key 缓存键
     * @param mixed $value 缓存值
     * @return bool
     */
    public function forever(string $key, $value): bool
    {
        try {
            Cache::forever($key, $value);
            Log::debug('Cache set forever', ['key' => $key]);
            return true;
        } catch (\Exception $e) {
            Log::warning('Cache forever error', ['key' => $key, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 检查缓存是否存在
     *
     * @param string $key 缓存键
     * @return bool
     */
    public function has(string $key): bool
    {
        return Cache::has($key);
    }

    /**
     * 获取并删除缓存
     *
     * @param string $key 缓存键
     * @param mixed $default 默认值
     * @return mixed
     */
    public function pull(string $key, $default = null)
    {
        try {
            $value = Cache::pull($key, $default);
            Log::debug('Cache pulled', ['key' => $key]);
            return $value;
        } catch (\Exception $e) {
            Log::warning('Cache pull error', ['key' => $key, 'error' => $e->getMessage()]);
            return $default;
        }
    }
}
