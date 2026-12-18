<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VehicleType;
use Illuminate\Http\Request;

class VehicleTypeController extends Controller
{
    /**
     * 获取车型列表
     */
    public function index(Request $request)
    {
        $query = VehicleType::query();

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->has('is_preset')) {
            $query->where('is_preset', $request->boolean('is_preset'));
        }

        $vehicleTypes = $query->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $vehicleTypes,
        ]);
    }

    /**
     * 创建车型
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:vehicle_types,code',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_preset'] = false;
        $validated['is_active'] = true;

        $vehicleType = VehicleType::create($validated);

        return response()->json([
            'success' => true,
            'message' => '车型创建成功',
            'data' => $vehicleType,
        ], 201);
    }

    /**
     * 获取车型详情
     */
    public function show($id)
    {
        $vehicleType = VehicleType::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $vehicleType,
        ]);
    }

    /**
     * 更新车型
     */
    public function update(Request $request, $id)
    {
        $vehicleType = VehicleType::findOrFail($id);

        // 预设车型不允许修改 code
        if ($vehicleType->is_preset) {
            $validated = $request->validate([
                'name' => 'sometimes|string|max:100',
                'description' => 'nullable|string|max:500',
                'is_active' => 'sometimes|boolean',
                'sort_order' => 'nullable|integer|min:0',
            ]);
        } else {
            $validated = $request->validate([
                'code' => 'sometimes|string|max:50|unique:vehicle_types,code,' . $id,
                'name' => 'sometimes|string|max:100',
                'description' => 'nullable|string|max:500',
                'is_active' => 'sometimes|boolean',
                'sort_order' => 'nullable|integer|min:0',
            ]);
        }

        $vehicleType->update($validated);

        return response()->json([
            'success' => true,
            'message' => '车型更新成功',
            'data' => $vehicleType,
        ]);
    }

    /**
     * 删除车型
     */
    public function destroy($id)
    {
        $vehicleType = VehicleType::findOrFail($id);

        // 预设车型不允许删除
        if ($vehicleType->is_preset) {
            return response()->json([
                'success' => false,
                'message' => '预设车型不能删除',
            ], 422);
        }

        // 检查是否有关联的发货单
        if ($vehicleType->deliveryOrders()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => '该车型已被使用，无法删除',
            ], 422);
        }

        $vehicleType->delete();

        return response()->json([
            'success' => true,
            'message' => '车型删除成功',
        ]);
    }

    /**
     * 获取启用的车型列表
     */
    public function getActiveTypes()
    {
        $vehicleTypes = VehicleType::active()
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $vehicleTypes,
        ]);
    }

    /**
     * 初始化预设车型
     */
    public function initPresetTypes()
    {
        $presetTypes = [
            ['code' => 'NORMAL', 'name' => '常温车', 'description' => '普通货物运输', 'sort_order' => 1],
            ['code' => 'INSULATED', 'name' => '保温车', 'description' => '需要保温的货物', 'sort_order' => 2],
            ['code' => 'REFRIGERATED', 'name' => '冷藏车', 'description' => '需要冷藏的货物', 'sort_order' => 3],
            ['code' => 'SPECIAL', 'name' => '专车', 'description' => '专车专送服务', 'sort_order' => 4],
        ];

        foreach ($presetTypes as $type) {
            VehicleType::firstOrCreate(
                ['code' => $type['code']],
                array_merge($type, [
                    'is_preset' => true,
                    'is_active' => true,
                ])
            );
        }

        return response()->json([
            'success' => true,
            'message' => '预设车型初始化成功',
        ]);
    }
}
