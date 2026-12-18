<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    |
    | Laravel's queue API supports an assortment of back-ends via a single
    | API, giving you convenient access to each back-end using the same
    | syntax for every one. Here you may define a default connection.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'sync'),

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection information for each server that
    | is used by your application. A default configuration has been added
    | for each back-end shipped with Laravel. You are free to add more.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 90,
            'after_commit' => false,
        ],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => 'localhost',
            'queue' => 'default',
            'retry_after' => 90,
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => 90,
            'block_for' => null,
            'after_commit' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Job Batching
    |--------------------------------------------------------------------------
    |
    | The following options configure the database table that will be used to
    | store the meta information regarding job batches. This option can be
    | updated to any table name / connection that you would like to use.
    |
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    |
    | These options configure the behavior of failed queue job logging so you
    | can control which database and table are used to store the jobs that
    | have failed. You may change them to any database / table you wish.
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'failed_jobs',
    ],

    /*
    |--------------------------------------------------------------------------
    | 队列优先级配置
    |--------------------------------------------------------------------------
    |
    | 定义不同业务场景的队列优先级
    |
    */

    'priorities' => [
        // 高优先级队列（实时性要求高的任务）
        'high' => [
            'ocr_recognition',      // OCR识别
            'freight_calculation',  // 运费计算
            'order_sync',          // 订单同步
        ],
        // 中优先级队列（一般业务任务）
        'medium' => [
            'data_export',         // 数据导出
            'report_generation',   // 报表生成
            'notification_send',   // 通知发送
        ],
        // 低优先级队列（后台任务）
        'low' => [
            'data_cleanup',        // 数据清理
            'log_processing',      // 日志处理
            'cache_warmup',        // 缓存预热
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 队列超时配置
    |--------------------------------------------------------------------------
    |
    | 不同类型任务的超时时间配置（秒）
    |
    */

    'timeouts' => [
        'ocr_recognition' => 300,       // OCR识别超时时间
        'freight_calculation' => 30,    // 运费计算超时时间
        'data_export' => 600,           // 数据导出超时时间
        'report_generation' => 300,     // 报表生成超时时间
        'default' => 90,                // 默认超时时间
    ],

    /*
    |--------------------------------------------------------------------------
    | 队列重试配置
    |--------------------------------------------------------------------------
    |
    | 任务失败后的重试次数配置
    |
    */

    'retries' => [
        'ocr_recognition' => 3,
        'freight_calculation' => 2,
        'data_export' => 2,
        'report_generation' => 3,
        'default' => 3,
    ],

];
