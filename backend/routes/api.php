<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\DeliveryOrderController;
use App\Http\Controllers\Api\PricingRuleController;
use App\Http\Controllers\Api\QuotationController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\VehicleTypeController;
use App\Http\Controllers\Api\FreightRuleController;
use App\Http\Controllers\Api\TransportCycleController;
use App\Http\Controllers\Api\CustomerDepartmentController;
use App\Http\Controllers\Api\OrderMergeGroupController;
use App\Http\Controllers\Api\OtherFeeRuleController;
use App\Http\Controllers\Api\OcrController;
use App\Http\Controllers\Api\OcrConfigController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ReceiptComparisonController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// 测试路由
Route::get('/test', function () {
    return response()->json(['status' => 'ok', 'message' => 'API is working']);
});

// 公开路由
Route::post('/login', [AuthController::class, 'login']);

// 需要认证的路由 - 临时使用简单token验证
Route::middleware(\App\Http\Middleware\SimpleAuthMiddleware::class)->group(function () {

    // 用户相关
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // 客户管理
    Route::apiResource('customers', CustomerController::class);
    Route::get('/customers/{id}/addresses', [CustomerController::class, 'addresses']);
    Route::post('/customers/{id}/addresses', [CustomerController::class, 'storeAddress']);
    Route::get('/customers/{id}/departments', [CustomerDepartmentController::class, 'index']);
    Route::post('/customers/{id}/departments', [CustomerDepartmentController::class, 'store']);
    Route::post('/customers/{id}/departments/sync', [CustomerDepartmentController::class, 'sync']);
    Route::put('/customers/{id}/departments/{departmentId}', [CustomerDepartmentController::class, 'update']);
    Route::delete('/customers/{id}/departments/{departmentId}', [CustomerDepartmentController::class, 'destroy']);

    // 合并计费管理（自定义路由需放在 apiResource 之前，避免被资源路由覆盖）
    Route::get('/order-merge-groups/available-orders', [OrderMergeGroupController::class, 'availableOrders']);
    Route::post('/order-merge-groups/preview', [OrderMergeGroupController::class, 'preview']);
    Route::apiResource('order-merge-groups', OrderMergeGroupController::class);

    // 产品管理
    Route::apiResource('products', ProductController::class);

    // 发货单管理
    Route::apiResource('delivery-orders', DeliveryOrderController::class);
    Route::get('/check-order-no', [DeliveryOrderController::class, 'checkOrderNo']);
    Route::post('/delivery-orders/calculate-freight', [DeliveryOrderController::class, 'calculateFreight']);
    Route::post('/delivery-orders/{id}/calculate', [DeliveryOrderController::class, 'calculate']);
    Route::post('/delivery-orders/{id}/generate-quotation', [DeliveryOrderController::class, 'generateQuotation']);
    Route::post('/delivery-orders/batch-calculate', [DeliveryOrderController::class, 'batchCalculate']);
    Route::post('/delivery-orders/batch-update', [DeliveryOrderController::class, 'batchUpdate']);

    // 车型管理
    Route::apiResource('vehicle-types', VehicleTypeController::class);

    // 运费规则管理
    Route::get('/freight-rules/matrix', [FreightRuleController::class, 'getMatrix']);
    Route::apiResource('freight-rules', FreightRuleController::class);
    Route::post('/freight-rules/batch-discount', [FreightRuleController::class, 'batchDiscount']);
    Route::post('/freight-rules/batch-set-price', [FreightRuleController::class, 'batchSetPrice']);
    Route::get('/freight-rules/export', [FreightRuleController::class, 'export']);

    // 运输周期管理
    Route::apiResource('transport-cycles', TransportCycleController::class);
    Route::post('/transport-cycles/batch-update', [TransportCycleController::class, 'batchUpdate']);
    Route::get('/transport-cycles/lookup', [TransportCycleController::class, 'lookup']);

    // 其他费用规则管理
    Route::apiResource('other-fee-rules', OtherFeeRuleController::class);

    // OCR识别（本地开源方案）- 优化版本支持异步处理
    Route::get('/ocr/status', [OcrController::class, 'getStatus']);
    Route::post('/ocr/upload-and-recognize', [OcrController::class, 'uploadAndRecognize']);
    Route::post('/ocr/re-recognize', [OcrController::class, 'reRecognize']);
    Route::post('/ocr/delete-image', [OcrController::class, 'deleteImage']);
    Route::post('/ocr/save-calibrated', [OcrController::class, 'saveCalibratedResult']);
    Route::get('/ocr/recognition-result', [OcrController::class, 'getRecognitionResult']);

    // 报价单管理
    Route::apiResource('quotations', QuotationController::class);
    Route::get('/quotations/{id}/history', [QuotationController::class, 'history']);
    Route::post('/quotations/{id}/recalculate', [QuotationController::class, 'recalculate']);
    Route::post('/quotations/batch-invoice', [QuotationController::class, 'batchInvoice']);
    Route::get('/quotations/export/excel', [QuotationController::class, 'exportExcel']);

    // 回执单对比
    Route::get('/receipt-comparison', [ReceiptComparisonController::class, 'index']);
    Route::put('/receipt-comparison/{id}', [ReceiptComparisonController::class, 'update']);

    // 导出功能 - 支持异步导出
    Route::get('/export/customers', [ExportController::class, 'exportCustomers']);
    Route::get('/export/products', [ExportController::class, 'exportProducts']);
    Route::get('/export/delivery-orders', [ExportController::class, 'exportOrders']);
    Route::get('/export/quotations', [ExportController::class, 'exportQuotation']);
    Route::post('/export/async', [ExportController::class, 'exportAsync']);
    Route::get('/export/progress', [ExportController::class, 'getExportProgress']);
    Route::get('/export/download', [ExportController::class, 'downloadExport']);

    // 报表统计
    Route::get('/reports/dashboard', [ReportController::class, 'dashboard']);
    Route::get('/reports/freight-trend', [ReportController::class, 'freightTrend']);
    Route::get('/reports/region-distribution', [ReportController::class, 'regionDistribution']);
    Route::get('/reports/customer-ranking', [ReportController::class, 'customerRanking']);
    Route::get('/reports/rule-usage', [ReportController::class, 'ruleUsage']);
    Route::get('/reports/monthly-summary', [ReportController::class, 'monthlySummary']);

    // 地址数据
    Route::get('/regions/provinces', [DeliveryOrderController::class, 'provinces']);
    Route::get('/regions/cities', [DeliveryOrderController::class, 'cities']);
    Route::get('/regions/districts', [DeliveryOrderController::class, 'districts']);

    // 性能监控接口（仅管理员）
    Route::middleware('role:admin')->group(function () {
        Route::get('/monitoring/stats', [\App\Http\Controllers\Api\MonitoringController::class, 'stats']);
        Route::get('/monitoring/system-resources', [\App\Http\Controllers\Api\MonitoringController::class, 'systemResources']);
        Route::get('/monitoring/api-stats', [\App\Http\Controllers\Api\MonitoringController::class, 'apiStats']);
    
        // OCR配置管理（仅管理员）
        Route::get('/ocr-config', [OcrConfigController::class, 'show']);
        Route::put('/ocr-config', [OcrConfigController::class, 'update']);
        Route::post('/ocr-config/test', [OcrConfigController::class, 'test']);
        Route::get('/ocr-config/logs', [OcrConfigController::class, 'logs']);
    
        // 用户管理（仅管理员）
        Route::apiResource('users', UserController::class);
        Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
    });
});
