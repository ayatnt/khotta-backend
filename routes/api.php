<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\AdminController;

/*
|--------------------------------------------------------------------------
| API Routes - منصة زاد (Zaad Project)
|--------------------------------------------------------------------------
*/

// مسار فحص الاتصال والتأكد من عمل السيرفر (Health Check)
Route::get('/health', function () {
    return response()->json([
        'status'  => 'ok',
        'message' => 'خادم زاد يعمل بكفاءة 🥗',
        'time'    => now()->toDateTimeString(),
    ]);
});

// =========================================================================
// 1. المسارات العامة (Public Routes - لا تتطلب تسجيل الدخول)
// =========================================================================

// المصادقة
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']); // FR-1.1
    Route::post('/login', [AuthController::class, 'login']);       // FR-1.2
});

// تصفح التصنيفات والمنتجات
Route::get('/categories', [CategoryController::class, 'index']);       // FR-2.1
Route::get('/categories/{slug}', [CategoryController::class, 'show']);
Route::get('/products', [ProductController::class, 'index']);          // FR-2.2 - FR-2.5
Route::get('/products/{id}', [ProductController::class, 'show']);      // FR-2.2

// التحقق من صلاحية كود الخصم قبل الدفع
Route::post('/coupons/validate', [CouponController::class, 'validateCoupon']); // FR-3.5


// =========================================================================
// 2. المسارات المحمية للعملاء المسجلين (Protected Routes - عبر توكن Sanctum)
// =========================================================================

Route::middleware('auth:sanctum')->group(function () {

    // إدارة الحساب والملف الشخصي والعناوين (FR-1.4)
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);      // FR-1.2
        Route::get('/profile', [AuthController::class, 'profile']);     // FR-1.4
        Route::put('/profile', [AuthController::class, 'updateProfile']);// FR-1.4
        Route::post('/addresses', [AuthController::class, 'addAddress']); // FR-1.4
    });

    // إدارة سلة التسوق (FR-3.1 إلى FR-3.4)
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'index']);             // جلب محتويات السلة
        Route::post('/', [CartController::class, 'store']);            // إضافة منتج للسلة
        Route::put('/{productId}', [CartController::class, 'update']); // تعديل كمية
        Route::delete('/{productId}', [CartController::class, 'destroy']); // حذف منتج
        Route::delete('/', [CartController::class, 'clear']);          // تفريغ كامل السلة
    });

    // إدارة الطلبات والدفع (FR-4 و FR-5)
    Route::prefix('orders')->group(function () {
        Route::post('/', [OrderController::class, 'store']);           // إنشاء طلب ودفع (FR-4)
        Route::get('/', [OrderController::class, 'index']);            // سجل طلبات العميل (FR-1.5)
        Route::get('/{id}', [OrderController::class, 'show']);         // تفاصيل وتتبع الطلب (FR-5.1)
    });
    

    // =====================================================================
    // 3. مسارات لوحة تحكم الإدارة (Admin Panel - FR-6)
    // =====================================================================
    Route::prefix('admin')->group(function () {
        Route::get('/overview', [AdminController::class, 'overview']);                     // تقارير المبيعات (FR-6.6)
        Route::patch('/products/{id}/stock', [AdminController::class, 'updateStock']);      // تعديل المخزون (FR-6.2)
        Route::patch('/orders/{id}/status', [AdminController::class, 'updateOrderStatus']);// تحديث حالة الطلب (FR-6.3)
    });

    // حماية مسارات لوحة التحكم بحيث لا يدخلها إلا من كان دوره 'admin' فقط
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/overview', [AdminController::class, 'overview']);
    Route::patch('/products/{id}/stock', [AdminController::class, 'updateStock']);
    Route::patch('/orders/{id}/status', [AdminController::class, 'updateOrderStatus']);
});
});
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    // الإحصائيات
    Route::get('/overview', [AdminController::class, 'overview']);
    Route::get('/analytics', [AdminController::class, 'analytics']); // مسار الشارتات

    // إدارة المنتجات
    Route::post('/products', [AdminController::class, 'storeProduct']);
    Route::delete('/products/{id}', [AdminController::class, 'deleteProduct']);
    Route::patch('/products/{id}/stock', [AdminController::class, 'updateStock']);

    // إدارة المستخدمين والصلاحيات
    Route::get('/users', [AdminController::class, 'getUsers']);
    Route::patch('/users/{id}/role', [AdminController::class, 'updateUserRole']);
    Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);

    // الطلبات
    Route::patch('/orders/{id}/status', [AdminController::class, 'updateOrderStatus']);
});