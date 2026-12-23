<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * تسجيل حساب جديد (FR-1.1)
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'phone'    => 'required|string|max:20|unique:users',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'phone'    => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role'     => 'customer',
        ]);

        // إصدار Sanctum Token للجلسة
        $token = $user->createToken('zaad_auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء الحساب بنجاح',
            'data'    => [
                'user'  => $user->load('addresses'),
                'token' => $token,
            ]
        ], 201);
    }

    /**
     * تسجيل الدخول بالبريد أو رقم الجوال (FR-1.2)
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'loginId'  => 'required|string',
            'password' => 'required|string',
        ]);

        // البحث عبر البريد الإلكتروني أو رقم الجوال
        $user = User::where('email', $request->loginId)
            ->orWhere('phone', $request->loginId)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة، يرجى التأكد والمحاولة مجدداً',
                'errors'  => null,
            ], 401);
        }

        $token = $user->createToken('zaad_auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح',
            'data'    => [
                'user'  => $user->load('addresses'),
                'token' => $token,
            ]
        ], 200);
    }

    /**
     * تسجيل الخروج وإلغاء التوكن (FR-1.2)
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الخروج بنجاح',
            'data'    => null,
        ], 200);
    }

    /**
     * جلب بيانات الملف الشخصي (FR-1.4)
     */
    public function profile(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'تم جلب البيانات بنجاح',
            'data'    => $request->user()->load('addresses'),
        ], 200);
    }

    /**
     * تعديل بيانات الملف الشخصي (FR-1.4)
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'required|string|unique:users,phone,' . $user->id,
        ]);

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث البيانات الشخصية بنجاح',
            'data'    => $user,
        ], 200);
    }

    /**
     * إضافة عنوان توصيل جديد للمستخدم (FR-1.4)
     */
    public function addAddress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'city'       => 'required|string',
            'district'   => 'required|string',
            'street'     => 'required|string',
            'notes'      => 'nullable|string',
            'is_default' => 'boolean',
        ]);

        if (!empty($validated['is_default']) && $validated['is_default']) {
            $request->user()->addresses()->update(['is_default' => false]);
        }

        $address = $request->user()->addresses()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ العنوان بنجاح',
            'data'    => $address,
        ], 201);
    }
}