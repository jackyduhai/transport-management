<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

/**
 * 本地OCR识别服务
 * 基于开源方案：PaddleOCR / Tesseract OCR
 * 支持本地部署，无需调用第三方云服务
 */
class LocalOcrService
{
    /**
     * OCR引擎类型
     */
    protected $engine;

    /**
     * Python脚本路径
     */
    protected $pythonScriptPath;

    /**
     * 模型路径
     */
    protected $modelPath;

    public function __construct()
    {
        $this->engine = config('services.ocr.local_engine', 'paddle');
        $this->pythonScriptPath = storage_path('app/ocr_scripts');
        $this->modelPath = storage_path('app/ocr_models');
    }

    /**
     * 识别发货单图片
     *
     * @param string $imagePath 图片路径
     * @return array 识别结果
     */
    public function recognize(string $imagePath): array
    {
        try {
            // 检查文件是否存在（使用public磁盘）
            $fullPath = Storage::disk('public')->path($imagePath);
            
            Log::info('OCR识别 - 检查文件路径', [
                'imagePath' => $imagePath,
                'fullPath' => $fullPath,
                'exists' => file_exists($fullPath),
                'readable' => is_readable($fullPath),
                'size' => file_exists($fullPath) ? filesize($fullPath) : 0
            ]);
            
            if (!file_exists($fullPath)) {
                return [
                    'success' => false,
                    'message' => '图片文件不存在: ' . $imagePath . ' (路径: ' . $fullPath . ')',
                    'data' => null
                ];
            }
            
            if (!is_readable($fullPath)) {
                return [
                    'success' => false,
                    'message' => '图片文件不可读: ' . $imagePath,
                    'data' => null
                ];
            }

            // 根据引擎类型调用不同的识别方法
            switch ($this->engine) {
                case 'paddle':
                    $result = $this->recognizeWithPaddleOCR($fullPath);
                    break;
                case 'tesseract':
                    $result = $this->recognizeWithTesseract($fullPath);
                    break;
                case 'easyocr':
                    $result = $this->recognizeWithEasyOCR($fullPath);
                    break;
                default:
                    // 未配置本地OCR引擎，直接报错
                    return [
                        'success' => false,
                        'message' => '本地OCR引擎未配置，请先在后台配置OCR密钥或使用云OCR服务',
                        'data' => null
                    ];
            }

            // 解析识别结果
            $parsedData = $this->parseRecognitionResult($result);

            return [
                'success' => true,
                'message' => '本地识别成功',
                'data' => $parsedData,
                'raw_result' => $result,
                'engine' => $this->engine
            ];

        } catch (\Exception $e) {
            Log::error('本地OCR识别失败: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => '识别失败：' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * 使用PaddleOCR进行识别
     * 推荐方案，中文识别效果最佳
     */
    protected function recognizeWithPaddleOCR(string $imagePath): array
    {
        // 检查Python环境和PaddleOCR是否安装
        $pythonScript = $this->pythonScriptPath . '/paddle_ocr.py';
        
        // 如果脚本不存在，创建默认脚本
        if (!file_exists($pythonScript)) {
            $this->createPaddleOCRScript();
        }

        $process = new Process([
            'python3',
            $pythonScript,
            $imagePath,
            $this->modelPath
        ]);

        $process->setTimeout(60);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        $output = $process->getOutput();
        return json_decode($output, true) ?: [];
    }

    /**
     * 使用Tesseract OCR进行识别
     * 需要安装tesseract-ocr和中文语言包
     */
    protected function recognizeWithTesseract(string $imagePath): array
    {
        $tempOutput = tempnam(sys_get_temp_dir(), 'ocr_');
        
        $process = new Process([
            'tesseract',
            $imagePath,
            $tempOutput,
            '-l', 'chi_sim+eng',  // 使用中文简体和英文
            '--psm', '6',         // 假设统一的文本块
            'txt'
        ]);

        $process->setTimeout(30);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        // 读取识别结果
        $resultFile = $tempOutput . '.txt';
        $text = file_exists($resultFile) ? file_get_contents($resultFile) : '';
        
        // 清理临时文件
        @unlink($tempOutput);
        @unlink($resultFile);

        // 将文本转换为结构化数据
        return $this->structureTesseractResult($text);
    }

    /**
     * 使用EasyOCR进行识别
     * 另一个优秀的开源OCR方案
     */
    protected function recognizeWithEasyOCR(string $imagePath): array
    {
        $pythonScript = $this->pythonScriptPath . '/easyocr_recognize.py';
        
        if (!file_exists($pythonScript)) {
            $this->createEasyOCRScript();
        }

        $process = new Process([
            'python3',
            $pythonScript,
            $imagePath
        ]);

        $process->setTimeout(60);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        $output = $process->getOutput();
        return json_decode($output, true) ?: [];
    }

    /**
     * 创建PaddleOCR Python脚本
     */
    protected function createPaddleOCRScript(): void
    {
        $scriptContent = <<<'PYTHON'
#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
PaddleOCR 本地识别脚本
需要安装: pip install paddleocr paddlepaddle
"""

import sys
import json
from paddleocr import PaddleOCR

def recognize_image(image_path, model_path=None):
    """识别图片中的文字"""
    try:
        # 初始化OCR
        # use_angle_cls=True 使用方向分类器
        # lang='ch' 使用中文模型
        ocr = PaddleOCR(
            use_angle_cls=True,
            lang='ch',
            show_log=False,
            use_gpu=False  # CPU运行
        )
        
        # 识别图片
        result = ocr.ocr(image_path, cls=True)
        
        # 解析结果
        words_result = []
        for line in result[0]:
            if line:
                text = line[1][0]  # 文字内容
                confidence = line[1][1]  # 置信度
                box = line[0]  # 文字框坐标
                
                words_result.append({
                    'words': text,
                    'confidence': float(confidence),
                    'box': box
                })
        
        output = {
            'success': True,
            'words_result': words_result,
            'words_result_num': len(words_result)
        }
        
        print(json.dumps(output, ensure_ascii=False))
        
    except Exception as e:
        error_output = {
            'success': False,
            'error': str(e)
        }
        print(json.dumps(error_output, ensure_ascii=False))
        sys.exit(1)

if __name__ == '__main__':
    if len(sys.argv) < 2:
        print("Usage: python paddle_ocr.py <image_path> [model_path]")
        sys.exit(1)
    
    image_path = sys.argv[1]
    model_path = sys.argv[2] if len(sys.argv) > 2 else None
    
    recognize_image(image_path, model_path)
PYTHON;

        // 确保目录存在
        if (!is_dir($this->pythonScriptPath)) {
            mkdir($this->pythonScriptPath, 0755, true);
        }

        file_put_contents($this->pythonScriptPath . '/paddle_ocr.py', $scriptContent);
    }

    /**
     * 创建EasyOCR Python脚本
     */
    protected function createEasyOCRScript(): void
    {
        $scriptContent = <<<'PYTHON'
#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
EasyOCR 本地识别脚本
需要安装: pip install easyocr
"""

import sys
import json
import easyocr

def recognize_image(image_path):
    """识别图片中的文字"""
    try:
        # 初始化reader，支持中文和英文
        reader = easyocr.Reader(['ch_sim', 'en'], gpu=False)
        
        # 识别图片
        results = reader.readtext(image_path)
        
        # 解析结果
        words_result = []
        for (bbox, text, prob) in results:
            words_result.append({
                'words': text,
                'confidence': float(prob),
                'box': bbox
            })
        
        output = {
            'success': True,
            'words_result': words_result,
            'words_result_num': len(words_result)
        }
        
        print(json.dumps(output, ensure_ascii=False))
        
    except Exception as e:
        error_output = {
            'success': False,
            'error': str(e)
        }
        print(json.dumps(error_output, ensure_ascii=False))
        sys.exit(1)

if __name__ == '__main__':
    if len(sys.argv) < 2:
        print("Usage: python easyocr_recognize.py <image_path>")
        sys.exit(1)
    
    image_path = sys.argv[1]
    recognize_image(image_path)
PYTHON;

        if (!is_dir($this->pythonScriptPath)) {
            mkdir($this->pythonScriptPath, 0755, true);
        }

        file_put_contents($this->pythonScriptPath . '/easyocr_recognize.py', $scriptContent);
    }

    /**
     * 将Tesseract结果结构化
     */
    protected function structureTesseractResult(string $text): array
    {
        $lines = explode("\n", $text);
        $words_result = [];
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $words_result[] = [
                    'words' => $line,
                    'confidence' => 0.8  // Tesseract不返回置信度，使用默认值
                ];
            }
        }
        
        return [
            'success' => true,
            'words_result' => $words_result,
            'words_result_num' => count($words_result)
        ];
    }

    /**
     * 解析识别结果
     */
    protected function parseRecognitionResult(array $result): array
    {
        $parsed = [
            'delivery_order' => [],
            'items' => [],
            'confidence' => 0,
            'needs_calibration' => true  // 标记需要人工校准
        ];

        if (!isset($result['words_result']) || empty($result['words_result'])) {
            return $parsed;
        }

        // 计算平均置信度
        $totalConfidence = 0;
        $count = 0;

        $currentItem = [];
        $isInItemSection = false;

        foreach ($result['words_result'] as $word) {
            $text = $word['words'] ?? '';
            $confidence = $word['confidence'] ?? 0.8;
            
            $totalConfidence += $confidence;
            $count++;

            // 解析文本行
            $this->parseTextLine($text, $parsed, $currentItem, $isInItemSection);
        }

        // 处理最后一个商品
        if (!empty($currentItem)) {
            $parsed['items'][] = $currentItem;
        }

        // 计算平均置信度
        $parsed['confidence'] = $count > 0 ? $totalConfidence / $count : 0;

        // 如果置信度低于阈值，标记需要校准
        if ($parsed['confidence'] < 0.75) {
            $parsed['needs_calibration'] = true;
        }

        return $parsed;
    }

    /**
     * 字段映射
     */
    protected $fieldMappings = [
        '发货日期' => 'delivery_date',
        '日期' => 'delivery_date',
        '订单号' => 'source_order_no',
        '发货单号' => 'order_no',
        '客户' => 'customer_name',
        '客户名称' => 'customer_name',
        '客户简称' => 'customer_short_name',
        '收货人' => 'receiver_name',
        '联系人' => 'contact_person',
        '联系电话' => 'contact_phone',
        '电话' => 'contact_phone',
        '地址' => 'address',
        '省' => 'province',
        '市' => 'city',
        '区' => 'district',
        '县' => 'district',
        '详细地址' => 'detail_address',
        '存货名称' => 'goods_name',
        '产品名称' => 'goods_name',
        '商品名称' => 'goods_name',
        '品名' => 'goods_name',
        '数量' => 'quantity',
        '件数' => 'pieces',
        '单重' => 'unit_weight',
        '重量' => 'weight',
        '总重' => 'total_weight',
        '体积' => 'volume',
        '金额' => 'amount',
        '单价' => 'unit_price',
        '价格' => 'unit_price',
        '备注' => 'remark',
        '销售' => 'sales_person',
        '业务员' => 'sales_person',
        '经手人' => 'sales_person',
    ];

    /**
     * 解析单行文本
     */
    protected function parseTextLine(string $text, array &$parsed, array &$currentItem, bool &$isInItemSection): void
    {
        // 尝试匹配键值对（支持多种分隔符）
        $patterns = [
            '/^(.+?)[：:\s]+(.+)$/u',  // 中文冒号、英文冒号、空格
            '/^(.+?)\s+(.+)$/u',       // 空格分隔
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $key = trim($matches[1]);
                $value = trim($matches[2]);

                // 查找字段映射
                if (isset($this->fieldMappings[$key])) {
                    $fieldName = $this->fieldMappings[$key];
                    
                    // 判断是否是商品明细字段
                    if (in_array($fieldName, ['goods_name', 'quantity', 'pieces', 'unit_weight'])) {
                        $isInItemSection = true;
                        
                        // 如果是新商品的开始（有名称），保存当前商品
                        if ($fieldName === 'goods_name' && !empty($currentItem)) {
                            $parsed['items'][] = $currentItem;
                            $currentItem = [];
                        }
                        
                        $currentItem[$fieldName] = $value;
                    } else {
                        $isInItemSection = false;
                        $parsed['delivery_order'][$fieldName] = $value;
                    }
                }
                return;
            }
        }

        // 如果没匹配到键值对，可能是纯数值或延续文本
        if ($isInItemSection && !empty($currentItem)) {
            // 尝试提取数值
            if (preg_match('/^(\d+(?:\.\d+)?)\s*(kg|件|个|吨)?$/i', $text, $matches)) {
                $number = $matches[1];
                $unit = $matches[2] ?? '';
                
                // 根据上下文判断字段
                if (empty($currentItem['unit_weight']) && stripos($unit, 'kg') !== false) {
                    $currentItem['unit_weight'] = $number;
                } elseif (empty($currentItem['quantity'])) {
                    $currentItem['quantity'] = $number;
                }
            }
        }
    }

    /**
     * 模拟识别（开发和测试用）
     */
    protected function mockRecognize(string $imagePath): array
    {
        // 返回模拟的识别结果
        return [
            'success' => true,
            'words_result' => [
                ['words' => '发货日期：2026-03-11', 'confidence' => 0.95],
                ['words' => '订单号：SO20260311001', 'confidence' => 0.92],
                ['words' => '客户：广州科技有限公司', 'confidence' => 0.88],
                ['words' => '联系人：张三', 'confidence' => 0.90],
                ['words' => '联系电话：13800138000', 'confidence' => 0.93],
                ['words' => '地址：广东省广州市天河区', 'confidence' => 0.85],
                ['words' => '详细地址：科技园路1号', 'confidence' => 0.87],
                ['words' => '销售：李四', 'confidence' => 0.91],
                ['words' => '存货名称：产品A', 'confidence' => 0.89],
                ['words' => '数量：100', 'confidence' => 0.94],
                ['words' => '件数：10', 'confidence' => 0.93],
                ['words' => '单重：5kg', 'confidence' => 0.90],
                ['words' => '备注：保温', 'confidence' => 0.86],
            ],
            'words_result_num' => 13
        ];
    }

    /**
     * 验证识别结果
     */
    public function validateRecognitionResult(array $data): array
    {
        $errors = [];
        $warnings = [];
        $calibrationFields = [];  // 需要校准的字段

        $deliveryOrder = $data['delivery_order'] ?? [];
        $confidence = $data['confidence'] ?? 0;

        // 验证必填字段
        $requiredFields = [
            'customer_name' => '客户名称',
            'delivery_date' => '发货日期'
        ];

        foreach ($requiredFields as $field => $label) {
            if (empty($deliveryOrder[$field])) {
                $errors[] = "缺少必填字段：{$label}";
                $calibrationFields[] = $field;
            } elseif ($confidence < 0.8) {
                $warnings[] = "{$label}识别置信度较低，建议核对";
                $calibrationFields[] = $field;
            }
        }

        // 验证日期格式
        if (!empty($deliveryOrder['delivery_date'])) {
            if (!$this->isValidDate($deliveryOrder['delivery_date'])) {
                $warnings[] = "日期格式可能不正确：{$deliveryOrder['delivery_date']}，建议校准";
                $calibrationFields[] = 'delivery_date';
            }
        }

        // 验证商品明细
        $items = $data['items'] ?? [];
        if (empty($items)) {
            $warnings[] = '未识别到商品明细，请手动添加';
        } else {
            foreach ($items as $index => $item) {
                if (empty($item['goods_name'])) {
                    $errors[] = "第" . ($index + 1) . "个商品缺少名称";
                }
            }
        }

        // 验证电话号码格式
        if (!empty($deliveryOrder['contact_phone'])) {
            if (!preg_match('/^1[3-9]\d{9}$/', $deliveryOrder['contact_phone'])) {
                $warnings[] = "联系电话格式可能不正确：{$deliveryOrder['contact_phone']}";
                $calibrationFields[] = 'contact_phone';
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'calibration_fields' => array_unique($calibrationFields),
            'confidence' => $confidence,
            'needs_calibration' => !empty($calibrationFields) || $confidence < 0.8
        ];
    }

    /**
     * 验证日期格式
     */
    protected function isValidDate(string $date): bool
    {
        $formats = ['Y-m-d', 'Y/m/d', 'Y年m月d日', 'm-d', 'm/d'];
        foreach ($formats as $format) {
            $d = \DateTime::createFromFormat($format, $date);
            if ($d && $d->format($format) === $date) {
                return true;
            }
        }
        return false;
    }

    /**
     * 获取OCR引擎状态
     */
    public function getEngineStatus(): array
    {
        $status = [
            'engine' => $this->engine,
            'available' => false,
            'message' => ''
        ];

        try {
            switch ($this->engine) {
                case 'paddle':
                    $process = new Process(['python3', '-c', 'from paddleocr import PaddleOCR; print("OK")']);
                    $process->run();
                    $status['available'] = $process->isSuccessful();
                    $status['message'] = $status['available'] ? 'PaddleOCR 可用' : 'PaddleOCR 未安装';
                    break;
                    
                case 'tesseract':
                    $process = new Process(['tesseract', '--version']);
                    $process->run();
                    $status['available'] = $process->isSuccessful();
                    $status['message'] = $status['available'] ? 'Tesseract OCR 可用' : 'Tesseract OCR 未安装';
                    break;
                    
                case 'easyocr':
                    $process = new Process(['python3', '-c', 'import easyocr; print("OK")']);
                    $process->run();
                    $status['available'] = $process->isSuccessful();
                    $status['message'] = $status['available'] ? 'EasyOCR 可用' : 'EasyOCR 未安装';
                    break;
                    
                default:
                    $status['available'] = true;
                    $status['message'] = '使用模拟模式';
            }
        } catch (\Exception $e) {
            $status['message'] = '检查失败: ' . $e->getMessage();
        }

        return $status;
    }
}
