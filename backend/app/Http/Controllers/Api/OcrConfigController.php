<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OcrConfig;
use App\Models\OperationLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OcrConfigController extends Controller
{
    /**
     * 获取OCR配置
     */
    public function show()
    {
        $config = OcrConfig::getActiveConfig();

        if (!$config) {
            return response()->json([
                'success' => false,
                'message' => '未找到OCR配置'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'engine' => $config->engine,
                'api_key' => $config->getMaskedApiKey(),
                'secret_key' => $config->getMaskedSecretKey(),
                'is_active' => $config->is_active,
                'last_updated_at' => $config->last_updated_at?->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    /**
     * 更新OCR配置
     */
    public function update(Request $request)
    {
        // 验证请求数据
        $validator = Validator::make($request->all(), [
            'engine' => 'required|string|in:baidu,tencent,aliyun',
            'api_key' => 'required|string|min:10|max:100',
            'secret_key' => 'required|string|min:10|max:100',
        ], [
            'engine.required' => '请选择OCR引擎',
            'engine.in' => '不支持的OCR引擎类型',
            'api_key.required' => 'API密钥不能为空',
            'api_key.min' => 'API密钥格式不正确',
            'secret_key.required' => 'Secret密钥不能为空',
            'secret_key.min' => 'Secret密钥格式不正确',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '参数验证失败',
                'errors' => $validator->errors()
            ], 422);
        }

        // 获取当前配置（用于日志记录）
        $oldConfig = OcrConfig::getActiveConfig();
        $beforeData = $oldConfig ? [
            'engine' => $oldConfig->engine,
            'api_key' => $oldConfig->getMaskedApiKey(),
            'secret_key' => $oldConfig->getMaskedSecretKey(),
        ] : null;

        // 更新或创建配置
        $config = OcrConfig::updateOrCreate(
            ['engine' => $request->engine],
            [
                'api_key' => $request->api_key,
                'secret_key' => $request->secret_key,
                'is_active' => true,
                'last_updated_at' => now(),
                'updated_by' => auth()->id() ?? 0,
            ]
        );

        // 记录操作日志（如果用户已登录）
        $userId = auth()->id() ?? 0;
        if ($userId > 0) {
            OperationLog::log(
                $userId,
                'UPDATE',
                'OCR_CONFIG',
                '更新OCR密钥配置',
                $beforeData,
                [
                    'engine' => $config->engine,
                    'api_key' => $config->getMaskedApiKey(),
                    'secret_key' => $config->getMaskedSecretKey(),
                ]
            );
        }

        // 清除配置缓存，确保新配置立即生效
        cache()->forget('ocr_config');

        return response()->json([
            'success' => true,
            'message' => 'OCR配置更新成功',
            'data' => [
                'engine' => $config->engine,
                'api_key' => $config->getMaskedApiKey(),
                'secret_key' => $config->getMaskedSecretKey(),
                'last_updated_at' => $config->last_updated_at->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    /**
     * 测试OCR配置
     */
    public function test(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'engine' => 'required|string|in:baidu,tencent,aliyun',
            'api_key' => 'required|string',
            'secret_key' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '参数验证失败',
                'errors' => $validator->errors()
            ], 422);
        }

        // 根据引擎类型测试连接
        try {
            $result = match ($request->engine) {
                'baidu' => $this->testBaiduOcr($request->api_key, $request->secret_key),
                'tencent' => $this->testTencentOcr($request->api_key, $request->secret_key),
                'aliyun' => $this->testAliyunOcr($request->api_key, $request->secret_key),
                default => ['success' => false, 'message' => '不支持的OCR引擎'],
            };

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '测试失败：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 测试百度OCR连接
     */
    private function testBaiduOcr(string $apiKey, string $secretKey): array
    {
        try {
            // 使用 cURL 替代 Guzzle/HTTP 客户端
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://aip.baidubce.com/oauth/2.0/token');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => $apiKey,
                'client_secret' => $secretKey,
            ]));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $response) {
                $data = json_decode($response, true);
                if (isset($data['access_token'])) {
                    return [
                        'success' => true,
                        'message' => '百度OCR连接测试成功'
                    ];
                }
                return [
                    'success' => false,
                    'message' => '百度OCR连接测试失败：' . ($data['error_description'] ?? '未知错误')
                ];
            }

            return [
                'success' => false,
                'message' => '百度OCR连接测试失败：HTTP ' . $httpCode
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => '百度OCR连接测试失败：' . $e->getMessage()
            ];
        }
    }

    /**
     * 测试腾讯云OCR连接
     */
    private function testTencentOcr(string $apiKey, string $secretKey): array
    {
        // 实现腾讯云OCR测试逻辑
        return [
            'success' => true,
            'message' => '腾讯云OCR连接测试成功（模拟）'
        ];
    }

    /**
     * 测试阿里云OCR连接
     */
    private function testAliyunOcr(string $apiKey, string $secretKey): array
    {
        // 实现阿里云OCR测试逻辑
        return [
            'success' => true,
            'message' => '阿里云OCR连接测试成功（模拟）'
        ];
    }

    /**
     * 获取操作日志
     */
    public function logs(Request $request)
    {
        $logs = OperationLog::where('module', 'OCR_CONFIG')
            ->with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $logs
        ]);
    }
}
