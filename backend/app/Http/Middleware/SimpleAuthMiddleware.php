<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SimpleAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // 使用 Laravel Sanctum 标准认证
        if (!Auth::guard('sanctum')->check()) {
            return response()->json([
                'success' => false,
                'message' => '未登录或登录已过期，请重新登录'
            ], 401);
        }

        // 将默认 guard 切换为 sanctum，确保后续 Auth::id() 等调用能拿到当前用户
        Auth::shouldUse('sanctum');

        return $next($request);
    }
}
