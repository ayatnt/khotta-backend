<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * التحقق من دور المستخدم (FR-2.2 & FR-6.5)
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // 1. التأكد أن المستخدم مسجل الدخول
        if (!$request->user()) {
            return response()->json([
                'success' => false,
                'message' => 'يجب تسجيل الدخول أولاً للوصول إلى هذه الخدمة',
            ], 401);
        }

        // 2. فحص هل دور المستخدم موجود ضمن الأدوار المسموح لها
        if (!in_array($request->user()->role, $roles)) {
            return response()->json([
                'success' => false,
                'message' => 'عذراً، ليس لديك الصلاحيات الكافية للوصول إلى هذا القسم',
            ], 403); // 403 Forbidden
        }

        return $next($request);
    }
}