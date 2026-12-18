<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerDepartment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerDepartmentController extends Controller
{
    /**
     * 获取客户的部门列表
     */
    public function index(Request $request, $customerId)
    {
        $customer = Customer::findOrFail($customerId);

        $departments = CustomerDepartment::where('customer_id', $customerId)
            ->where('is_active', true)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $departments,
        ]);
    }

    /**
     * 创建客户部门
     */
    public function store(Request $request, $customerId)
    {
        $customer = Customer::findOrFail($customerId);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'contact_person' => 'nullable|string|max:50',
            'contact_phone' => 'nullable|string|max:20',
            'sales_person_id' => 'nullable|string|max:50',
            'sales_person' => 'nullable|string|max:50',
            'province' => 'nullable|string|max:50',
            'province_code' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:50',
            'city_code' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:50',
            'district_code' => 'nullable|string|max:20',
            'detail_address' => 'nullable|string|max:255',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        try {
            DB::beginTransaction();

            // 如果设为默认，取消其他默认
            if (!empty($validated['is_default'])) {
                CustomerDepartment::where('customer_id', $customerId)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $department = CustomerDepartment::create(array_merge(
                $validated,
                ['customer_id' => $customerId]
            ));

            // 更新客户多部门标识
            $customer->update(['has_departments' => true]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '部门创建成功',
                'data' => $department,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '创建失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 更新客户部门
     */
    public function update(Request $request, $customerId, $id)
    {
        Customer::findOrFail($customerId);
        $department = CustomerDepartment::where('customer_id', $customerId)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'contact_person' => 'nullable|string|max:50',
            'contact_phone' => 'nullable|string|max:20',
            'sales_person_id' => 'nullable|string|max:50',
            'sales_person' => 'nullable|string|max:50',
            'province' => 'nullable|string|max:50',
            'province_code' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:50',
            'city_code' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:50',
            'district_code' => 'nullable|string|max:20',
            'detail_address' => 'nullable|string|max:255',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        try {
            DB::beginTransaction();

            // 如果设为默认，取消其他默认
            if (!empty($validated['is_default'])) {
                CustomerDepartment::where('customer_id', $customerId)
                    ->where('id', '!=', $id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $department->update($validated);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => '部门更新成功',
                'data' => $department,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '更新失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 删除客户部门
     */
    public function destroy($customerId, $id)
    {
        Customer::findOrFail($customerId);
        $department = CustomerDepartment::where('customer_id', $customerId)
            ->findOrFail($id);

        try {
            // 检查是否有关联的发货单
            $hasOrders = $department->deliveryOrders()->exists();
            if ($hasOrders) {
                return response()->json([
                    'success' => false,
                    'message' => '该部门已关联发货单，无法删除',
                ], 422);
            }

            $department->delete();

            return response()->json([
                'success' => true,
                'message' => '部门删除成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '删除失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 批量同步客户部门
     */
    public function sync(Request $request, $customerId)
    {
        $customer = Customer::findOrFail($customerId);

        $validated = $request->validate([
            'departments' => 'required|array',
            'departments.*.id' => 'nullable|string',
            'departments.*.name' => 'required|string|max:100',
            'departments.*.contact_person' => 'nullable|string|max:50',
            'departments.*.contact_phone' => 'nullable|string|max:20',
            'departments.*.sales_person_id' => 'nullable|string|max:50',
            'departments.*.sales_person' => 'nullable|string|max:50',
            'departments.*.province' => 'nullable|string|max:50',
            'departments.*.province_code' => 'nullable|string|max:20',
            'departments.*.city' => 'nullable|string|max:50',
            'departments.*.city_code' => 'nullable|string|max:20',
            'departments.*.district' => 'nullable|string|max:50',
            'departments.*.district_code' => 'nullable|string|max:20',
            'departments.*.detail_address' => 'nullable|string|max:255',
            'departments.*.is_default' => 'nullable|boolean',
            'departments.*.is_active' => 'nullable|boolean',
        ]);

        try {
            DB::beginTransaction();

            $existingIds = [];
            $hasDefault = false;

            foreach ($validated['departments'] as $index => $deptData) {
                $isDefault = $deptData['is_default'] ?? false;
                if ($isDefault) {
                    $hasDefault = true;
                }

                $data = array_merge($deptData, [
                    'customer_id' => $customerId,
                    'is_active' => $deptData['is_active'] ?? true,
                ]);

                if (!empty($deptData['id']) && !str_starts_with($deptData['id'], 'temp_')) {
                    $department = CustomerDepartment::where('customer_id', $customerId)
                        ->find($deptData['id']);
                    if ($department) {
                        $department->update($data);
                        $existingIds[] = $department->id;
                        continue;
                    }
                }

                // 新建部门
                unset($data['id']);
                $department = CustomerDepartment::create($data);
                $existingIds[] = $department->id;
            }

            // 删除未包含的部门
            CustomerDepartment::where('customer_id', $customerId)
                ->whereNotIn('id', $existingIds)
                ->delete();

            // 如果没有默认部门且存在部门，将第一个设为默认
            if (!$hasDefault && count($existingIds) > 0) {
                CustomerDepartment::where('customer_id', $customerId)
                    ->update(['is_default' => false]);
                CustomerDepartment::where('id', $existingIds[0])
                    ->update(['is_default' => true]);
            }

            // 更新客户多部门标识
            $customer->update([
                'has_departments' => count($existingIds) > 0,
            ]);

            DB::commit();

            $departments = CustomerDepartment::where('customer_id', $customerId)
                ->orderBy('is_default', 'desc')
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'message' => '部门同步成功',
                'data' => $departments,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '同步失败：' . $e->getMessage(),
            ], 500);
        }
    }
}
