<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Cache Store
    |--------------------------------------------------------------------------
    |
    | This option controls the default cache connection that gets used while
    | using this caching library. This connection is used when another is
    | not explicitly specified when executing a given caching function.
    |
    */

    'default' => env('CACHE_STORE', 'file'),

    /*
    |--------------------------------------------------------------------------
    | Cache Stores
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the cache "stores" for your application as
    | well as their drivers. You may even define multiple stores for the
    | same cache driver to group types of items stored in your caches.
    |
    */

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'database' => [
            'driver' => 'database',
            'table' => 'cache',
            'connection' => null,
            'lock_connection' => null,
        ],

        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/data'),
        ],

        'memcached' => [
            'driver' => 'memcached',
            'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),
            'sasl' => [
                env('MEMCACHED_USERNAME'),
                env('MEMCACHED_PASSWORD'),
            ],
            'options' => [
                // Memcached::OPT_CONNECT_TIMEOUT => 2000,
            ],
            'servers' => [
                [
                    'host' => env('MEMCACHED_HOST', '127.0.0.1'),
                    'port' => env('MEMCACHED_PORT', 11211),
                    'weight' => 100,
                ],
            ],
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'cache',
            'lock_connection' => 'default',
        ],

        'dynamodb' => [
            'driver' => 'dynamodb',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),
            'endpoint' => env('DYNAMODB_ENDPOINT'),
        ],

        'octane' => [
            'driver' => 'octane',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Key Prefix
    |--------------------------------------------------------------------------
    |
    | When utilizing the APC, database, memcached, Redis, or DynamoDB cache
    | stores there might be other applications using the same cache. For
    | that reason, you may prefix every cache key to avoid collisions.
    |
    */

    'prefix' => env('CACHE_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_cache_'),

    /*
    |--------------------------------------------------------------------------
    | 自定义缓存配置
    |--------------------------------------------------------------------------
    |
    | 针对特定业务场景的缓存配置
    |
    */

    'ttl' => [
        // 数据字典缓存时间（秒）
        'dictionary' => env('CACHE_TTL_DICTIONARY', 3600),
        // 报价规则缓存时间（秒）
        'pricing_rule' => env('CACHE_TTL_PRICING_RULE', 1800),
        // 运费计算结果缓存时间（秒）
        'freight_calculation' => env('CACHE_TTL_FREIGHT_CALCULATION', 300),
        // 发货单列表缓存时间（秒）
        'delivery_order_list' => env('CACHE_TTL_DELIVERY_ORDER_LIST', 60),
        // 用户会话缓存时间（秒）
        'user_session' => env('CACHE_TTL_USER_SESSION', 7200),
        // API响应缓存时间（秒）
        'api_response' => env('CACHE_TTL_API_RESPONSE', 60),
        // OCR识别结果缓存时间（秒）
        'ocr_result' => env('CACHE_TTL_OCR_RESULT', 86400),
    ],

    /*
    |--------------------------------------------------------------------------
    | 缓存标签配置
    |--------------------------------------------------------------------------
    |
    | 用于批量清除缓存的标签定义
    |
    */

    'tags' => [
        'pricing' => ['pricing_rules', 'quotations', 'freight_rules'],
        'orders' => ['delivery_orders', 'order_items'],
        'customers' => ['customers', 'customer_addresses'],
        'system' => ['dictionaries', 'regions', 'users'],
    ],

];
