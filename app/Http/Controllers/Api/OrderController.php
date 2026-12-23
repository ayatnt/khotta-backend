<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Coupon;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id'     => 'required|exists:addresses,id',
            'delivery_slot'  => 'required|string',
            'payment_method' => 'required|in:card,apple_pay,cod',
            'coupon_code'    => 'nullable|string',
        ]);

        $user = $request->user();
        $cartItems = CartItem::where('user_id', $user->id)->with('product')->get();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'سلتك فارغة، لا يمكن إتمام الطلب',
            ], 400);
        }

        try {
            $order = DB::transaction(function () use ($validated, $user, $cartItems) {
                $subtotal = 0;

                foreach ($cartItems as $item) {
                    if ($item->quantity > $item->product->stock_qty) {
                        throw new \Exception("عذراً، المنتج ({$item->product->name}) لم يعد يتوفر منه سوى {$item->product->stock_qty} فقط");
                    }
                    $subtotal += ($item->product->price * $item->quantity);
                }

                $discount = 0;
                if (!empty($validated['coupon_code'])) {
                    $coupon = Coupon::where('code', strtoupper($validated['coupon_code']))->first();
                    if ($coupon && $coupon->isValidFor($subtotal)) {
                        $discount = $coupon->type === 'percentage'
                            ? ($subtotal * ($coupon->value / 100))
                            : $coupon->value;
                        $coupon->increment('times_used');
                    }
                }

                $deliveryFee = 12.00;
                $taxableAmount = max(0, $subtotal - $discount);
                $tax = $taxableAmount * 0.15;
                $total = $taxableAmount + $tax + $deliveryFee;

                $orderId = 'ORD-' . random_int(100000, 999999);

                $order = Order::create([
                    'id'             => $orderId,
                    'user_id'        => $user->id,
                    'address_id'     => $validated['address_id'],
                    'subtotal'       => $subtotal,
                    'discount'       => $discount,
                    'tax'            => $tax,
                    'delivery_fee'   => $deliveryFee,
                    'total'          => $total,
                    'status'         => 'processing',
                    'delivery_slot'  => $validated['delivery_slot'],
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => $validated['payment_method'] === 'cod' ? 'pending' : 'paid',
                ]);

                foreach ($cartItems as $item) {
                    OrderItem::create([
                        'order_id'   => $order->id,
                        'product_id' => $item->product_id,
                        'quantity'   => $item->quantity,
                        'unit_price' => $item->product->price,
                    ]);

                    $item->product->decrement('stock_qty', $item->quantity);
                }

                Payment::create([
                    'order_id'     => $order->id,
                    'method'       => $validated['payment_method'],
                    'provider_ref' => 'REF-' . uniqid(),
                    'amount'       => $total,
                    'status'       => $order->payment_status,
                    'paid_at'      => $order->payment_status === 'paid' ? now() : null,
                ]);

                CartItem::where('user_id', $user->id)->delete();

                return $order;
            });

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء الطلب بنجاح',
                'data'    => $order->load(['items.product', 'address']),
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with(['items.product'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب سجل الطلبات بنجاح',
            'data'    => $orders,
        ], 200);
    }

    public function show($id): JsonResponse
    {
        $order = Order::with(['items.product', 'address', 'payment'])->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'الطلب غير موجود',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم جلب تفاصيل الطلب بنجاح',
            'data'    => $order,
        ], 200);
    }
}