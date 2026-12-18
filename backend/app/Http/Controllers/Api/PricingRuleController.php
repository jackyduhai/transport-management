<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PricingRule;
use Illuminate\Http\Request;

class PricingRuleController extends Controller
{
    public function index(Request $request)
    {
        $query = PricingRule::query();

        if ($request->has('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('rule_name', 'like', "%{$keyword}%")
                    ->orWhere('rule_code', 'like', "%{$keyword}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('pricing_type')) {
            $query->where('pricing_type', $request->pricing_type);
        }

        $perPage = $request->input('per_page', 20);
        $rules = $query->orderBy('priority', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $rules,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'rule_name' => 'required|string|max:100',
            'priority' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
            'pricing_type' => 'required|in:weight,volume,piece',
            'first_weight' => 'required|numeric|min:0',
            'first_price' => 'required|numeric|min:0',
            'continued_weight' => 'required|numeric|min:0',
            'continued_price' => 'required|numeric|min:0',
            'minimum_charge' => 'required|numeric|min:0',
            'region_scope' => 'nullable|array',
            'product_types' => 'nullable|array',
            'customer_levels' => 'nullable|array',
            'weight_range_min' => 'nullable|numeric|min:0',
            'weight_range_max' => 'nullable|numeric|min:0',
            'effective_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:effective_date',
            'remark' => 'nullable|string',
        ]);

        $rule = PricingRule::create($validated);

        return response()->json([
            'success' => true,
            'message' => '规则创建成功',
            'data' => $rule,
        ], 201);
    }

    public function show($id)
    {
        $rule = PricingRule::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $rule,
        ]);
    }

    public function update(Request $request, $id)
    {
        $rule = PricingRule::findOrFail($id);

        $validated = $request->validate([
            'rule_name' => 'sometimes|string|max:100',
            'priority' => 'sometimes|integer|min:0',
            'status' => 'sometimes|in:active,inactive',
            'pricing_type' => 'sometimes|in:weight,volume,piece',
            'first_weight' => 'sometimes|numeric|min:0',
            'first_price' => 'sometimes|numeric|min:0',
            'continued_weight' => 'sometimes|numeric|min:0',
            'continued_price' => 'sometimes|numeric|min:0',
            'minimum_charge' => 'sometimes|numeric|min:0',
            'region_scope' => 'nullable|array',
            'product_types' => 'nullable|array',
            'customer_levels' => 'nullable|array',
            'weight_range_min' => 'nullable|numeric|min:0',
            'weight_range_max' => 'nullable|numeric|min:0',
            'effective_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:effective_date',
            'remark' => 'nullable|string',
        ]);

        $rule->update($validated);

        return response()->json([
            'success' => true,
            'message' => '规则更新成功',
            'data' => $rule,
        ]);
    }

    public function destroy($id)
    {
        $rule = PricingRule::findOrFail($id);
        $rule->delete();

        return response()->json([
            'success' => true,
            'message' => '规则删除成功',
        ]);
    }

    public function toggleStatus($id)
    {
        $rule = PricingRule::findOrFail($id);
        $rule->status = $rule->status === 'active' ? 'inactive' : 'active';
        $rule->save();

        return response()->json([
            'success' => true,
            'message' => '状态更新成功',
            'data' => $rule,
        ]);
    }

    public function getActiveRules()
    {
        $rules = PricingRule::active()->orderBy('priority', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $rules,
        ]);
    }
}
