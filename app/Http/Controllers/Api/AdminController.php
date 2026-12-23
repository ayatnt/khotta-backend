<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AdminController extends Controller
{
    /**
     * 1. المؤشرات الإجمالية السريعة (FR-6.6)
     */
    public function overview(): JsonResponse
    {
        $todaySales = Order::whereDate('created_at', today())
            ->where('payment_status', 'paid')
            ->sum('total');

        $todayOrdersCount = Order::whereDate('created_at', today())->count();
        $lowStockCount = Product::where('stock_qty', '<=', 5)->count();
        $totalCustomers = User::where('role', 'customer')->count();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب الإحصائيات بنجاح',
            'data'    => [
                'today_sales'        => (float) $todaySales,
                'today_orders_count' => $todayOrdersCount,
                'low_stock_count'    => $lowStockCount,
                'total_customers'    => $totalCustomers,
            ]
        ], 200);
    }

    /**
     * 2. بيانات الرسوم البيانية والشارتات لآخر 7 أيام
     */
    public function analytics(): JsonResponse
    {
        $salesLast7Days = Order::where('created_at', '>=', now()->subDays(6))
            ->where('payment_status', 'paid')
            ->selectRaw('DATE(created_at) as date, SUM(total) as total_sales, COUNT(id) as orders_count')
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->get();

        $ordersByStatus = Order::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return response()->json([
            'success' => true,
            'message' => 'تم جلب بيانات التحليلات بنجاح',
            'data'    => [
                'sales_chart'  => $salesLast7Days,
                'status_chart' => $ordersByStatus,
            ]
        ], 200);
    }

    /**
     * 3. جلب جميع طلبات المتجر مع تفاصيل العملاء (FR-6.3)
     */
    public function getOrders(): JsonResponse
    {
        $orders = Order::with(['user', 'address', 'items.product'])
            ->latest()
            ->get()
            ->map(function ($order) {
                return [
                    'id'             => $order->id,
                    'customer_name'  => $order->user ? $order->user->name : 'عميل زائر',
                    'customer_phone' => $order->user ? $order->user->phone : '-',
                    'address'        => $order->address ? "{$order->address->city} - {$order->address->district}" : '-',
                    'total'          => (float) $order->total,
                    'status'         => $order->status,
                    'payment_method' => $order->payment_method,
                    'payment_status' => $order->payment_status,
                    'items_count'    => $order->items->sum('quantity'),
                    'created_at'     => $order->created_at->format('Y-m-d H:i'),
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $orders,
        ], 200);
    }

    /**
     * 4. تحديث حالة الطلب (FR-6.3)
     */
    public function updateOrderStatus(Request $request, $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:received,processing,on_the_way,delivered,cancelled',
        ]);

        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث حالة الطلب بنجاح',
            'data'    => $order,
        ], 200);
    }

    /**
     * 5. إدارة المستخدمين والصلاحيات (FR-6.5)
     */
    public function getUsers(): JsonResponse
    {
        $users = User::select('id', 'name', 'email', 'phone', 'role', 'created_at')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $users,
        ], 200);
    }

    public function updateUserRole(Request $request, $id): JsonResponse
    {
        $request->validate([
            'role' => 'required|in:customer,admin,delivery',
        ]);

        $user = User::findOrFail($id);

        if ($user->id === $request->user()->id && $request->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكنك إلغاء صلاحية الإدارة عن حسابك الحالي!',
            ], 422);
        }

        $user->update(['role' => $request->role]);

        return response()->json([
            'success' => true,
            'message' => "تم تعديل صلاحية المستخدم إلى: {$request->role}",
            'data'    => $user,
        ], 200);
    }

    public function deleteUser(Request $request, $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكنك حذف حسابك الشخصي!',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف المستخدم بنجاح',
        ], 200);
    }

    /**
     * 6. إدارة المنتجات: إضافة وحذف وتعديل المخزون (FR-6.1 & FR-6.2)
     */
    public function storeProduct(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'sku'         => 'required|string|unique:products,sku',
            'unit'        => 'required|string',
            'price'       => 'required|numeric|min:0',
            'stock_qty'   => 'required|integer|min:0',
            'category_id' => 'required|exists:categories,id',
            'image'       => 'required|string|url',
            'description' => 'nullable|string',
        ]);

        $product = Product::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'تمت إضافة المنتج بنجاح',
            'data'    => $product,
        ], 201);
    }

    public function deleteProduct($id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف المنتج بنجاح من المتجر',
        ], 200);
    }

    public function updateStock(Request $request, $id): JsonResponse
    {
        $request->validate([
            'stock_qty' => 'required|integer|min:0',
        ]);

        $product = Product::findOrFail($id);
        $product->update(['stock_qty' => $request->stock_qty]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث المخزون بنجاح',
            'data'    => $product,
        ], 200);
    }

    /**
     * 7. إدارة الكوبونات ومناطق التوصيل (FR-6.4 & FR-6.7)
     */
    public function getCoupons(): JsonResponse
    {
        $coupons = Coupon::latest()->get();
        return response()->json(['success' => true, 'data' => $coupons], 200);
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'      => 'required|string|unique:coupons,code',
            'type'      => 'required|in:percentage,fixed',
            'value'     => 'required|numeric|min:0',
            'min_total' => 'nullable|numeric|min:0',
        ]);

        $coupon = Coupon::create($validated);
        return response()->json(['success' => true, 'message' => 'تم إنشاء الكوبون بنجاح', 'data' => $coupon], 201);
    }

    public function deleteCoupon($id): JsonResponse
    {
        Coupon::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'تم حذف الكوبون بنجاح'], 200);
    }

    public function getDeliveryZones(): JsonResponse
    {
        $zones = DeliveryZone::all();
        return response()->json(['success' => true, 'data' => $zones], 200);
    }
}