<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TransportCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TransportCycleController extends Controller
{
    /**
     * 运输周期列表
     */
    public function index(Request $request)
    {
        $query = TransportCycle::query();

        if ($request->filled('province_code')) {
            $query->where('province_code', $request->input('province_code'));
        }

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('province_name', 'like', "%{$keyword}%")
                    ->orWhere('city_name', 'like', "%{$keyword}%");
            });
        }

        $cycles = $query->orderBy('province_code')
            ->orderBy('city_code')
            ->paginate($request->input('per_page', 20));

        return response()->json([
            'data' => $cycles->items(),
            'meta' => [
                'current_page' => $cycles->currentPage(),
                'last_page' => $cycles->lastPage(),
                'per_page' => $cycles->perPage(),
                'total' => $cycles->total(),
            ],
        ]);
    }

    /**
     * 创建运输周期
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'province_code' => 'required|string|max:20',
            'province_name' => 'required|string|max:50',
            'city_code' => 'required|string|max:20',
            'city_name' => 'required|string|max:50',
            'cycle_days' => 'required|integer|min:1|max:365',
            'is_active' => 'boolean',
            'remark' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => '参数校验失败',
                'errors' => $validator->errors(),
            ], 422);
        }

        $exists = TransportCycle::withTrashed()
            ->where('province_code', $request->input('province_code'))
            ->where('city_code', $request->input('city_code'))
            ->first();

        if ($exists) {
            if ($exists->trashed()) {
                $exists->restore();
                $exists->update($validator->validated());
                return response()->json([
                    'message' => '运输周期已恢复并更新',
                    'data' => $exists,
                ]);
            }
            return response()->json([
                'message' => '该城市运输周期已存在',
            ], 409);
        }

        $cycle = TransportCycle::create($validator->validated());

        return response()->json([
            'message' => '创建成功',
            'data' => $cycle,
        ], 201);
    }

    /**
     * 运输周期详情
     */
    public function show(string $id)
    {
        $cycle = TransportCycle::findOrFail($id);
        return response()->json([
            'data' => $cycle,
        ]);
    }

    /**
     * 更新运输周期
     */
    public function update(Request $request, string $id)
    {
        $cycle = TransportCycle::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'province_code' => 'required|string|max:20',
            'province_name' => 'required|string|max:50',
            'city_code' => 'required|string|max:20',
            'city_name' => 'required|string|max:50',
            'cycle_days' => 'required|integer|min:1|max:365',
            'is_active' => 'boolean',
            'remark' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => '参数校验失败',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $exists = TransportCycle::where('province_code', $validated['province_code'])
            ->where('city_code', $validated['city_code'])
            ->where('id', '!=', $id)
            ->first();

        if ($exists) {
            return response()->json([
                'message' => '该城市运输周期已存在',
            ], 409);
        }

        $cycle->update($validated);

        return response()->json([
            'message' => '更新成功',
            'data' => $cycle,
        ]);
    }

    /**
     * 删除运输周期
     */
    public function destroy(string $id)
    {
        $cycle = TransportCycle::findOrFail($id);
        $cycle->delete();

        return response()->json([
            'message' => '删除成功',
        ]);
    }

    /**
     * 查询指定城市的运输周期
     */
    public function lookup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'province_code' => 'required|string|max:20',
            'city_code' => 'required|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => '参数校验失败',
                'errors' => $validator->errors(),
            ], 422);
        }

        $cycle = TransportCycle::findByRegion(
            $request->input('province_code'),
            $request->input('city_code')
        );

        return response()->json([
            'data' => $cycle,
            'cycle_days' => $cycle ? $cycle->cycle_days : null,
        ]);
    }

    /**
     * 批量更新运输周期
     */
    public function batchUpdate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array',
            'items.*.province_code' => 'required|string|max:20',
            'items.*.province_name' => 'required|string|max:50',
            'items.*.city_code' => 'required|string|max:20',
            'items.*.city_name' => 'required|string|max:50',
            'items.*.cycle_days' => 'required|integer|min:1|max:365',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => '参数校验失败',
                'errors' => $validator->errors(),
            ], 422);
        }

        $items = $request->input('items');
        $created = 0;
        $updated = 0;

        foreach ($items as $item) {
            $cycle = TransportCycle::withTrashed()
                ->where('province_code', $item['province_code'])
                ->where('city_code', $item['city_code'])
                ->first();

            if ($cycle) {
                if ($cycle->trashed()) {
                    $cycle->restore();
                }
                $cycle->update([
                    'province_name' => $item['province_name'],
                    'city_name' => $item['city_name'],
                    'cycle_days' => $item['cycle_days'],
                    'is_active' => true,
                ]);
                $updated++;
            } else {
                TransportCycle::create([
                    'province_code' => $item['province_code'],
                    'province_name' => $item['province_name'],
                    'city_code' => $item['city_code'],
                    'city_name' => $item['city_name'],
                    'cycle_days' => $item['cycle_days'],
                    'is_active' => true,
                ]);
                $created++;
            }
        }

        return response()->json([
            'message' => '批量更新成功',
            'data' => [
                'created' => $created,
                'updated' => $updated,
            ],
        ]);
    }
}
