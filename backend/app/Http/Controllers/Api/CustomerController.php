<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Province;
use App\Models\City;
use App\Models\District;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /**
     * 客户列表
     */
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->has('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('customer_name', 'like', "%{$keyword}%")
                    ->orWhere('customer_code', 'like', "%{$keyword}%")
                    ->orWhere('contact_person', 'like', "%{$keyword}%")
                    ->orWhere('sales_person', 'like', "%{$keyword}%");
            });
        }

        if ($request->has('province')) {
            $query->where('province', $request->province);
        }

        $perPage = $request->input('per_page', 20);
        $customers = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // 加载部门信息
        $customers->getCollection()->transform(function ($customer) {
            $customer->departments = $customer->departments()->where('is_active', true)->get();
            return $customer;
        });

        return response()->json([
            'success' => true,
            'data' => $customers,
        ]);
    }

    /**
     * 创建客户
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'contact_phone' => 'nullable|string|max:20',
            'contact_person' => 'nullable|string|max:50',
            'sales_person' => 'nullable|string|max:50',
            'department' => 'nullable|string|max:50',
            'province' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
            'district' => 'nullable|string|max:50',
            'detail_address' => 'nullable|string|max:255',
            'has_departments' => 'nullable|boolean',
            'remark' => 'nullable|string',
        ]);

        try {
            $customer = Customer::create($validated);

            return response()->json([
                'success' => true,
                'message' => '客户创建成功',
                'data' => $customer,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '创建失败: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 客户详情
     */
    public function show($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->departments = $customer->departments()->where('is_active', true)->get();

        return response()->json([
            'success' => true,
            'data' => $customer,
        ]);
    }

    /**
     * 更新客户
     */
    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'sometimes|required|string|max:100',
            'contact_phone' => 'nullable|string|max:20',
            'contact_person' => 'nullable|string|max:50',
            'sales_person' => 'nullable|string|max:50',
            'department' => 'nullable|string|max:50',
            'province' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
            'district' => 'nullable|string|max:50',
            'detail_address' => 'nullable|string|max:255',
            'has_departments' => 'nullable|boolean',
            'remark' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        try {
            $customer->update($validated);

            return response()->json([
                'success' => true,
                'message' => '客户更新成功',
                'data' => $customer,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '更新失败: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 删除客户
     */
    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);

        try {
            $customer->delete();

            return response()->json([
                'success' => true,
                'message' => '客户删除成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '删除失败: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 获取省市区数据
     */
    public function getRegions()
    {
        $provinces = Province::with(['cities' => function ($query) {
            $query->with('districts');
        }])->get();

        return response()->json([
            'success' => true,
            'data' => $provinces,
        ]);
    }

    /**
     * 获取省份列表
     */
    public function getProvinces()
    {
        $provinces = Province::all();

        return response()->json([
            'success' => true,
            'data' => $provinces,
        ]);
    }

    /**
     * 获取城市列表
     */
    public function getCities(Request $request)
    {
        $query = City::query();

        if ($request->has('province_code')) {
            $query->where('province_code', $request->province_code);
        }

        $cities = $query->get();

        return response()->json([
            'success' => true,
            'data' => $cities,
        ]);
    }

    /**
     * 获取区县列表
     */
    public function getDistricts(Request $request)
    {
        $query = District::query();

        if ($request->has('city_code')) {
            $query->where('city_code', $request->city_code);
        }

        $districts = $query->get();

        return response()->json([
            'success' => true,
            'data' => $districts,
        ]);
    }
}
