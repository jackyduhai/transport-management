<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\OcrRecognitionJob;
use App\Services\CacheService;
use App\Services\OcrService;
use App\Services\PerformanceMonitorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class OcrController extends Controller
{
    protected $ocrService;
    protected $cacheService;
    protected $performanceMonitor;

    public function __construct(
        OcrService $ocrService,
        CacheService $cacheService,
        PerformanceMonitorService $performanceMonitor
    ) {
        $this->ocrService = $ocrService;
        $this->cacheService = $cacheService;
        $this->performanceMonitor = $performanceMonitor;
    }

    /**
     * 获取OCR引擎状态
     */
    public function getStatus()
    {
        $status = $this->ocrService->getEngineStatus();

        return response()->json([
            'success' => true,
            'data' => $status
        ]);
    }

    /**
     * 上传并识别发货单照片（本地OCR）- 异步版本
     */
    public function uploadAndRecognize(Request $request)
    {
        $this->performanceMonitor->start();

        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpeg,png,jpg|max:10240', // 最大10MB
            'async' => 'nullable|string', // 是否异步处理
            'delivery_order_id' => 'nullable|integer', // 关联的发货单ID
        ], [
            'image.required' => '请上传图片',
            'image.image' => '上传的文件必须是图片',
            'image.mimes' => '图片格式必须是 jpeg, png, jpg',
            'image.max' => '图片大小不能超过10MB',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '验证失败',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $file = $request->file('image');
            $asyncParam = $request->input('async', 'true');
            $async = filter_var($asyncParam, FILTER_VALIDATE_BOOLEAN); // 默认异步处理
            $deliveryOrderId = $request->input('delivery_order_id');

            // 生成文件名
            $filename = 'delivery_orders/ocr/' . date('Y/m/d') . '/' . uniqid() . '.' . $file->getClientOriginalExtension();

            // 存储文件
            $path = $file->storeAs('public', $filename);
            $storagePath = str_replace('public/', '', $path);

            \Log::info('OCR上传处理-代码版本', ['version' => '2026-03-19-v8', 'async' => $async, 'storagePath' => $storagePath]);
            
            if ($async) {
                // 异步处理：将任务推送到队列
                $job = new OcrRecognitionJob($storagePath, $deliveryOrderId);
                dispatch($job);

                $metrics = $this->performanceMonitor->end('ocr_upload_async');

                return response()->json([
                    'success' => true,
                    'message' => '图片已上传，正在进行识别处理',
                    'data' => [
                        'image_url' => Storage::url($storagePath),
                        'image_path' => $storagePath,
                        'job_id' => $job->getCacheKey(),
                        'async' => true,
                        'query_time_ms' => $metrics['duration_ms'] ?? 0,
                    ]
                ]);
            } else {
                // 同步处理：直接调用OCR服务
                $recognitionResult = $this->ocrService->recognize($storagePath);

                if (!$recognitionResult['success']) {
                    Storage::delete($storagePath);
                    return response()->json([
                        'success' => false,
                        'message' => $recognitionResult['message']
                    ], 500);
                }

                // 验证识别结果
                $validation = $this->ocrService->validateRecognitionResult($recognitionResult['data']);

                $metrics = $this->performanceMonitor->end('ocr_upload_sync');

                return response()->json([
                    'success' => true,
                    'message' => '本地识别成功',
                    'data' => [
                        'image_url' => Storage::url($storagePath),
                        'image_path' => $storagePath,
                        'recognition_result' => $recognitionResult['data'],
                        'validation' => $validation,
                        'engine' => $recognitionResult['engine'] ?? 'local',
                        'needs_calibration' => $validation['needs_calibration'],
                        'async' => false,
                        'query_time_ms' => $metrics['duration_ms'] ?? 0,
                        'raw_result' => $recognitionResult['raw_result'] ?? [],
                        'baidu_ocr_raw' => $recognitionResult['raw_result'] ?? []
                    ]
                ]);
            }

        } catch (\Exception $e) {
            \Log::error('OCR上传处理失败: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $request->file('image') ? $request->file('image')->getClientOriginalName() : 'unknown'
            ]);
            return response()->json([
                'success' => false,
                'message' => '处理失败：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 获取异步识别结果
     */
    public function getRecognitionResult(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => '异步识别已禁用，请使用同步识别'
        ], 400);
    }

    /**
     * 重新识别已上传的图片
     */
    public function reRecognize(Request $request)
    {
        $this->performanceMonitor->start();

        $validator = Validator::make($request->all(), [
            'image_path' => 'required|string',
            'async' => 'boolean',
            'delivery_order_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '验证失败',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $imagePath = $request->input('image_path');
            $async = $request->boolean('async', false);
            $deliveryOrderId = $request->input('delivery_order_id');

            if ($async) {
                // 异步处理
                $job = new OcrRecognitionJob($imagePath, $deliveryOrderId);
                dispatch($job);

                $metrics = $this->performanceMonitor->end('ocr_re_recognize_async');

                return response()->json([
                    'success' => true,
                    'message' => '已提交重新识别任务',
                    'data' => [
                        'job_id' => $job->getCacheKey(),
                        'async' => true,
                        'query_time_ms' => $metrics['duration_ms'] ?? 0,
                    ]
                ]);
            } else {
                // 同步处理
                $recognitionResult = $this->ocrService->recognize($imagePath);

                if (!$recognitionResult['success']) {
                    return response()->json([
                        'success' => false,
                        'message' => $recognitionResult['message']
                    ], 500);
                }

                // 验证识别结果
                $validation = $this->ocrService->validateRecognitionResult($recognitionResult['data']);

                $metrics = $this->performanceMonitor->end('ocr_re_recognize_sync');

                return response()->json([
                    'success' => true,
                    'message' => '重新识别成功',
                    'data' => [
                        'recognition_result' => $recognitionResult['data'],
                        'validation' => $validation,
                        'engine' => $recognitionResult['engine'] ?? 'local',
                        'needs_calibration' => $validation['needs_calibration'],
                        'async' => false,
                        'query_time_ms' => $metrics['duration_ms'] ?? 0,
                    ]
                ]);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '处理失败：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 删除上传的图片
     */
    public function deleteImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image_path' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '验证失败',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $imagePath = $request->input('image_path');

            if (Storage::exists($imagePath)) {
                Storage::delete($imagePath);

                return response()->json([
                    'success' => true,
                    'message' => '图片删除成功'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => '图片不存在'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '删除失败：' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 保存校准后的识别结果
     */
    public function saveCalibratedResult(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image_path' => 'required|string',
            'calibrated_data' => 'required|array',
            'delivery_order_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '验证失败',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $imagePath = $request->input('image_path');
            $calibratedData = $request->input('calibrated_data');
            $deliveryOrderId = $request->input('delivery_order_id');

            // 获取原始识别结果
            $cacheKey = 'ocr_result:' . md5($imagePath);
            $originalResult = $this->cacheService->get($cacheKey);

            // 保存校准记录
            $calibrationRecord = [
                'image_path' => $imagePath,
                'original_data' => $originalResult['data'] ?? null,
                'calibrated_data' => $calibratedData,
                'delivery_order_id' => $deliveryOrderId,
                'calibrated_at' => now()->toDateTimeString(),
                'calibrated_by' => auth()->id(),
            ];

            // 记录到校准历史表（如果有的话）
            // CalibrationHistory::create($calibrationRecord);

            // 更新缓存为校准后的数据
            if ($originalResult) {
                $originalResult['data'] = $calibratedData;
                $originalResult['is_calibrated'] = true;
                $this->cacheService->set($cacheKey, $originalResult, config('cache.ttl.ocr_result', 86400));
            }

            // 如果有关联的发货单，更新发货单数据
            if ($deliveryOrderId) {
                $deliveryOrder = \App\Models\DeliveryOrder::find($deliveryOrderId);
                if ($deliveryOrder) {
                    $updateData = [];
                    $fieldMappings = [
                        'delivery_date' => 'delivery_date',
                        'source_order_no' => 'source_order_no',
                        'customer_name' => 'customer_name',
                        'receiver_name' => 'receiver_name',
                        'contact_phone' => 'contact_phone',
                        'province' => 'province',
                        'city' => 'city',
                        'district' => 'district',
                        'address' => 'address',
                        'sales_person' => 'sales_person',
                    ];

                    foreach ($fieldMappings as $calibratedField => $dbField) {
                        if (!empty($calibratedData[$calibratedField])) {
                            $updateData[$dbField] = $calibratedData[$calibratedField];
                        }
                    }

                    if (!empty($updateData)) {
                        $deliveryOrder->update($updateData);
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => '校准结果已保存',
                'data' => [
                    'calibrated_data' => $calibratedData,
                    'delivery_order_id' => $deliveryOrderId,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '保存失败：' . $e->getMessage()
            ], 500);
        }
    }
}
