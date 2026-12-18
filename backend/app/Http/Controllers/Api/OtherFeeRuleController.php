<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OtherFeeRule;
use Illuminate\Http\Request;

class OtherFeeRuleController extends Controller
{
    /**
     * 获取费用规则列表
     */
    public function index(Request $request)
    {
        $query = OtherFeeRule::query();

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->has('is_preset')) {
            $query->where('is_preset', $request->boolean('is_preset'));
        }

        if ($request->has('pricing_type')) {
            $query->where('pricing_type', $request->pricing_type);
        }

        $rules = $query->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rules,
        ]);
    }

    /**
     * 创建费用规则
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'fee_code' => 'required|string|max:50|unique:other_fee_rules,fee_code',
            'fee_name' => 'required|string|max:100',
            'pricing_type' => 'required|in:per_time,per_weight,per_quantity,per_batch',
            'unit_price' => 'required|numeric|min:0',
            'unit' => 'required|string|max:20',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_preset'] = false;
        $validated['is_active'] = true;

        $rule = OtherFeeRule::create($validated);

        return response()->json([
            'success' => true,
            'message' => '费用规则创建成功',
            'data' => $rule,
        ], 201);
    }

    /**
     * 获取费用规则详情
     */
    public function show($id)
    {
        $rule = OtherFeeRule::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $rule,
        ]);
    }

    /**
     * 更新费用规则
     */
    public function update(Request $request, $id)
    {
        $rule = OtherFeeRule::findOrFail($id);

        // 预设费用项只允许修改价格和启用状态
        if ($rule->is_preset) {
            $validated = $request->validate([
                'unit_price' => 'sometimes|numeric|min:0',
                'is_active' => 'sometimes|boolean',
                'sort_order' => 'nullable|integer|min:0',
            ]);
        } else {
            $validated = $request->validate([
                'fee_code' => 'sometimes|string|max:50|unique:other_fee_rules,fee_code,' . $id,
                'fee_name' => 'sometimes|string|max:100',
                'pricing_type' => 'sometimes|in:per_time,per_weight,per_quantity,per_batch',
                'unit_price' => 'sometimes|numeric|min:0',
                'unit' => 'sometimes|string|max:20',
                'is_active' => 'sometimes|boolean',
                'sort_order' => 'nullable|integer|min:0',
            ]);
        }

        $rule->update($validated);

        return response()->json([
            'success' => true,
            'message' => '费用规则更新成功',
            'data' => $rule,
        ]);
    }

    /**
     * 删除费用规则
     */
    public function destroy($id)
    {
        $rule = OtherFeeRule::findOrFail($id);

        // 预设费用项不允许删除
        if ($rule->is_preset) {
            return response()->json([
                'success' => false,
                'message' => '预设费用项不能删除',
            ], 422);
        }

        $rule->delete();

        return response()->json([
            'success' => true,
            'message' => '费用规则删除成功',
        ]);
    }

    /**
     * 获取启用的费用规则列表
     */
    public function getActiveRules()
    {
        $rules = OtherFeeRule::active()
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rules,
        ]);
    }

    /**
     * 计算费用
     */
    public function calculateFee(Request $request)
    {
        $validated = $request->validate([
            'rule_id' => 'required|string|exists:other_fee_rules,id',
            'quantity' => 'required|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
        ]);

        $rule = OtherFeeRule::findOrFail($validated['rule_id']);

        if (!$rule->is_active) {
            return response()->json([
                'success' => false,
                'message' => '该费用规则已禁用',
            ], 422);
        }

        $fee = $rule->calculateFee(
            $validated['quantity'],
            $validated['weight'] ?? 0
        );

        return response()->json([
            'success' => true,
            'data' => [
                'rule' => $rule,
                'quantity' => $validated['quantity'],
                'weight' => $validated['weight'] ?? 0,
                'fee' => round($fee, 2),
            ],
        ]);
    }

    /**
     * 初始化预设费用项
     */
    public function initPresetFees()
    {
        $presetFees = [
            [
                'fee_code' => 'UNLOADING',
                'fee_name' => '卸货费',
                'pricing_type' => 'per_time',
                'unit_price' => 50,
                'unit' => '次',
                'sort_order' => 1,
            ],
            [
                'fee_code' => 'DELIVERY',
                'fee_name' => '送货费',
                'pricing_type' => 'per_time',
                'unit_price' => 30,
                'unit' => '次',
                'sort_order' => 2,
            ],
            [
                'fee_code' => 'TRANSFER',
                'fee_name' => '中转费',
                'pricing_type' => 'per_time',
                'unit_price' => 20,
                'unit' => '次',
                'sort_order' => 3,
            ],
            [
                'fee_code' => 'RETURN_TANK',
                'fee_name' => '返空罐',
                'pricing_type' => 'per_time',
                'unit_price' => 15,
                'unit' => '次',
                'sort_order' => 4,
            ],
            [
                'fee_code' => 'WORKBENCH',
                'fee_name' => '上工作台',
                'pricing_type' => 'per_time',
                'unit_price' => 10,
                'unit' => '次',
                'sort_order' => 5,
            ],
            [
                'fee_code' => 'RETURN_PALLET',
                'fee_name' => '返塑料托盘',
                'pricing_type' => 'per_time',
                'unit_price' => 5,
                'unit' => '次',
                'sort_order' => 6,
            ],
        ];

        foreach ($presetFees as $fee) {
            OtherFeeRule::firstOrCreate(
                ['fee_code' => $fee['fee_code']],
                array_merge($fee, [
                    'is_preset' => true,
                    'is_active' => true,
                ])
            );
        }

        return response()->json([
            'success' => true,
            'message' => '预设费用项初始化成功',
        ]);
    }
}
