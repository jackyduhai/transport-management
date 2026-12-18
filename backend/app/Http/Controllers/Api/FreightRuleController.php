<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FreightRule;
use App\Models\VehicleType;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\FreightRulesExport;

class FreightRuleController extends Controller
{
    /**
     * 获取运费规则矩阵
     */
    public function index(Request $request)
    {
        $query = FreightRule::with('vehicleType');

        if ($request->has('region_code')) {
            $query->where('region_code', $request->region_code);
        }

        if ($request->has('vehicle_type_id')) {
            $query->where('vehicle_type_id', $request->vehicle_type_id);
        }

        if ($request->has('pricing_type')) {
            $query->where('pricing_type', $request->pricing_type);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage = $request->input('per_page', 50);
        $rules = $query->orderBy('region_code')
            ->orderBy('vehicle_type_id')
            ->paginate($perPage);

        // 获取所有区域和车型，构建矩阵
        $regions = FreightRule::select('region_code', 'region_name', 'region_level')
            ->distinct()
            ->orderBy('region_code')
            ->get();

        $vehicleTypes = VehicleType::active()
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'rules' => $rules,
                'regions' => $regions,
                'vehicle_types' => $vehicleTypes,
            ],
        ]);
    }

    /**
     * 获取运费规则矩阵（表格展示用）
     */
    public function getMatrix(Request $request)
    {
        $vehicleTypes = VehicleType::active()
            ->orderBy('sort_order')
            ->get();

        $regionCode = $request->input('region_code');

        $query = FreightRule::with('vehicleType')
            ->where('is_active', true);

        if ($regionCode) {
            $query->where('region_code', 'like', $regionCode . '%');
        }

        $rules = $query->get()
            ->groupBy('region_code');

        $matrix = [];
        foreach ($rules as $regionCode => $regionRules) {
            $row = [
                'region_code' => $regionCode,
                'region_name' => $regionRules->first()->region_name,
                'region_level' => $regionRules->first()->region_level,
            ];

            foreach ($vehicleTypes as $type) {
                $rule = $regionRules->firstWhere('vehicle_type_id', $type->id);
                $row[$type->code] = $rule ? [
                    'id' => $rule->id,
                    'pricing_type' => $rule->pricing_type,
                    'price' => $rule->price,
                ] : null;
            }

            $matrix[] = $row;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'matrix' => $matrix,
                'vehicle_types' => $vehicleTypes,
            ],
        ]);
    }

    /**
     * 创建运费规则
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'region_code' => 'required|string|max:20',
            'region_name' => 'required|string|max:100',
            'region_level' => 'required|in:province,city,district',
            'vehicle_type_id' => 'required|string|exists:vehicle_types,id',
            'pricing_type' => 'required|in:unit_price,fixed_price',
            'price' => 'required|numeric|min:0',
            'currency' => 'nullable|string|max:10',
            'effective_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:effective_date',
        ]);

        $validated['currency'] = $validated['currency'] ?? 'CNY';
        $validated['is_active'] = true;

        // 检查是否已存在相同区域和车型的规则
        $existingRule = FreightRule::where('region_code', $validated['region_code'])
            ->where('vehicle_type_id', $validated['vehicle_type_id'])
            ->where('is_active', true)
            ->first();

        if ($existingRule) {
            // 更新现有规则
            $existingRule->update($validated);
            $rule = $existingRule;
            $message = '运费规则更新成功';
        } else {
            $rule = FreightRule::create($validated);
            $message = '运费规则创建成功';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $rule->load('vehicleType'),
        ], 201);
    }

    /**
     * 获取运费规则详情
     */
    public function show($id)
    {
        $rule = FreightRule::with('vehicleType')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $rule,
        ]);
    }

    /**
     * 更新运费规则
     */
    public function update(Request $request, $id)
    {
        $rule = FreightRule::findOrFail($id);

        $validated = $request->validate([
            'region_code' => 'sometimes|string|max:20',
            'region_name' => 'sometimes|string|max:100',
            'region_level' => 'sometimes|in:province,city,district',
            'vehicle_type_id' => 'sometimes|string|exists:vehicle_types,id',
            'pricing_type' => 'sometimes|in:unit_price,fixed_price',
            'price' => 'sometimes|numeric|min:0',
            'currency' => 'nullable|string|max:10',
            'is_active' => 'sometimes|boolean',
            'effective_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:effective_date',
        ]);

        $rule->update($validated);

        return response()->json([
            'success' => true,
            'message' => '运费规则更新成功',
            'data' => $rule->load('vehicleType'),
        ]);
    }

    /**
     * 删除运费规则
     */
    public function destroy($id)
    {
        $rule = FreightRule::findOrFail($id);
        $rule->delete();

        return response()->json([
            'success' => true,
            'message' => '运费规则删除成功',
        ]);
    }

    /**
     * 批量打折
     */
    public function batchDiscount(Request $request)
    {
        $validated = $request->validate([
            'region_codes' => 'required|array|min:1',
            'region_codes.*' => 'string',
            'vehicle_type_ids' => 'required|array|min:1',
            'vehicle_type_ids.*' => 'string|exists:vehicle_types,id',
            'discount_rate' => 'required|numeric|min:0.1|max:1.0',
        ]);

        $count = FreightRule::batchDiscount(
            $validated['region_codes'],
            $validated['vehicle_type_ids'],
            $validated['discount_rate']
        );

        return response()->json([
            'success' => true,
            'message' => "批量打折成功，共更新 {$count} 条规则",
            'data' => ['updated_count' => $count],
        ]);
    }

    /**
     * 批量指定价格
     */
    public function batchSetPrice(Request $request)
    {
        $validated = $request->validate([
            'region_codes' => 'required|array|min:1',
            'region_codes.*' => 'string',
            'vehicle_type_ids' => 'required|array|min:1',
            'vehicle_type_ids.*' => 'string|exists:vehicle_types,id',
            'pricing_type' => 'required|in:unit_price,fixed_price',
            'price' => 'required|numeric|min:0',
        ]);

        $count = FreightRule::batchSetPrice(
            $validated['region_codes'],
            $validated['vehicle_type_ids'],
            $validated['pricing_type'],
            $validated['price']
        );

        return response()->json([
            'success' => true,
            'message' => "批量指定价格成功，共更新 {$count} 条规则",
            'data' => ['updated_count' => $count],
        ]);
    }

    /**
     * 导出运费规则
     */
    public function export(Request $request)
    {
        $query = FreightRule::with('vehicleType')
            ->where('is_active', true);

        if ($request->has('region_code')) {
            $query->where('region_code', $request->region_code);
        }

        if ($request->has('vehicle_type_id')) {
            $query->where('vehicle_type_id', $request->vehicle_type_id);
        }

        $rules = $query->orderBy('region_code')
            ->orderBy('vehicle_type_id')
            ->get();

        $filename = 'freight_rules_' . date('YmdHis') . '.xlsx';

        return Excel::download(new FreightRulesExport($rules), $filename);
    }

    /**
     * 查询运费
     */
    public function queryFreight(Request $request)
    {
        $validated = $request->validate([
            'region_code' => 'required|string',
            'vehicle_type_id' => 'required|string|exists:vehicle_types,id',
            'weight' => 'required|numeric|min:0',
        ]);

        $rule = FreightRule::active()
            ->where('region_code', $validated['region_code'])
            ->where('vehicle_type_id', $validated['vehicle_type_id'])
            ->first();

        if (!$rule) {
            // 尝试向上匹配（区->市->省）
            $regionCode = $validated['region_code'];
            $attempts = [
                substr($regionCode, 0, 4) . '00', // 市
                substr($regionCode, 0, 2) . '0000', // 省
            ];

            foreach ($attempts as $code) {
                $rule = FreightRule::active()
                    ->where('region_code', $code)
                    ->where('vehicle_type_id', $validated['vehicle_type_id'])
                    ->first();

                if ($rule) {
                    break;
                }
            }
        }

        if (!$rule) {
            return response()->json([
                'success' => false,
                'message' => '未找到匹配的运费规则',
            ], 404);
        }

        // 计算运费
        if ($rule->pricing_type === 'unit_price') {
            $freightAmount = $validated['weight'] * $rule->price;
        } else {
            $freightAmount = $rule->price;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'rule' => $rule,
                'weight' => $validated['weight'],
                'freight_amount' => round($freightAmount, 2),
            ],
        ]);
    }
}
