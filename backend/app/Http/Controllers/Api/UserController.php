<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * 获取用户列表
     */
    public function index(Request $request)
    {
        $query = User::query();

        // 搜索
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // 角色筛选
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        // 状态筛选
        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        $users = $query->orderBy('created_at', 'desc')
                       ->paginate($request->per_page ?? 10);

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    /**
     * 创建用户
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => '只有管理员可以创建用户',
            ], 403);
        }

        $validated = $request->validate([
            'username' => 'required|string|min:3|max:50|unique:users',
            'email' => 'nullable|email|max:100|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,operator,viewer',
            'is_active' => 'boolean',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['email'] = $validated['email'] ?? $validated['username'] . '@local.com';

        $user = User::create($validated + ['role' => $validated['role']]);

        return response()->json([
            'success' => true,
            'message' => '用户创建成功',
            'data' => $user,
        ]);
    }

    /**
     * 获取单个用户
     */
    public function show(Request $request, $id)
    {
        $user = User::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    /**
     * 更新用户
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => '只有管理员可以更新用户',
            ], 403);
        }

        $user = User::findOrFail($id);

        $validated = $request->validate([
            'email' => 'sometimes|email|max:100|unique:users,email,' . $id,
            'role' => 'sometimes|in:admin,operator,viewer',
            'is_active' => 'boolean',
        ]);

        // 如果提供了密码，则更新密码
        if ($request->has('password') && !empty($request->password)) {
            $request->validate(['password' => 'string|min:6']);
            $validated['password'] = Hash::make($request->password);
        }

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => '用户更新成功',
            'data' => $user,
        ]);
    }

    /**
     * 删除用户
     */
    public function destroy(Request $request, $id)
    {
        $currentUser = $request->user();
        if (!$currentUser || !$currentUser->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => '只有管理员可以删除用户',
            ], 403);
        }

        $user = User::findOrFail($id);

        // 不能删除自己
        if ($user->id === $currentUser->id) {
            return response()->json([
                'success' => false,
                'message' => '不能删除当前登录的用户',
            ], 400);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => '用户删除成功',
        ]);
    }

    /**
     * 重置密码
     */
    public function resetPassword(Request $request, $id)
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => '只有管理员可以重置密码',
            ], 403);
        }

        $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $user = User::findOrFail($id);
        $user->update(['password' => Hash::make($request->password)]);

        return response()->json([
            'success' => true,
            'message' => '密码重置成功',
        ]);
    }
}
