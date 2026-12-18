<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'ocr' => [
        // OCR引擎: baidu, tencent, aliyun, paddle, tesseract, easyocr, mock
        'engine' => env('OCR_ENGINE', 'mock'),
        
        // 本地OCR引擎配置 (paddle, tesseract, easyocr, mock)
        'local_engine' => env('OCR_LOCAL_ENGINE', 'mock'),
        
        // 百度OCR配置
        'baidu' => [
            'api_key' => env('OCR_BAIDU_API_KEY'),
            'secret_key' => env('OCR_BAIDU_SECRET_KEY'),
        ],
        
        // 腾讯OCR配置
        'tencent' => [
            'secret_id' => env('OCR_TENCENT_SECRET_ID'),
            'secret_key' => env('OCR_TENCENT_SECRET_KEY'),
        ],
        
        // 阿里云OCR配置
        'aliyun' => [
            'access_key_id' => env('OCR_ALIYUN_ACCESS_KEY_ID'),
            'access_key_secret' => env('OCR_ALIYUN_ACCESS_KEY_SECRET'),
        ],
        
        // 文件大小限制 (KB)
        'max_file_size' => env('OCR_MAX_FILE_SIZE', 10240),
    ],
];
