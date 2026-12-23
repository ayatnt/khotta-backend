<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cartItems = CartItem::where('user_id', $request->user()->id)
            ->with('product')
            ->get()
            ->map(function ($item) {
                return [
                    'id'       => $item->id,
                    'quantity' => $item->quantity,
                    'product'  => [
                        'id'        => $item->product->id,
                        'name'      => $item->product->name,
                        'price'     => (float) $item->product->price,
                        'oldPrice'  => (float) $item->product->old_price,
                        'unit'      => $item->product->unit,
                        'image'     => $item->product->image,
                        'stock_qty' => $item->product->stock_qty,
                    ]
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'تم جلب السلة بنجاح',
            'data'    => $cartItems,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $existing = CartItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        $currentQty = $existing ? $existing->quantity : 0;
        $totalRequested = $currentQty + $validated['quantity'];

        if ($totalRequested > $product->stock_qty) {
            return response()->json([
                'success' => false,
                'message' => "عذراً، أقصى كمية متوفرة في المخزون هي {$product->stock_qty}",
                'errors'  => null,
            ], 422);
        }

        if ($existing) {
            $existing->update(['quantity' => $totalRequested]);
        } else {
            CartItem::create([
                'user_id'    => $request->user()->id,
                'product_id' => $product->id,
                'quantity'   => $validated['quantity'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'تمت إضافة المنتج إلى السلة بنجاح',
            'data'    => null,
        ], 200);
    }

    public function update(Request $request, $productId): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:0',
        ]);

        $product = Product::findOrFail($productId);
        $cartItem = CartItem::where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->first();

        if (!$cartItem) {
            return response()->json([
                'success' => false,
                'message' => 'العنصر غير موجود في السلة',
            ], 404);
        }

        if ($validated['quantity'] === 0) {
            $cartItem->delete();
            return response()->json([
                'success' => true,
                'message' => 'تم حذف المنتج من السلة',
            ], 200);
        }

        if ($validated['quantity'] > $product->stock_qty) {
            return response()->json([
                'success' => false,
                'message' => "الكمية المطلوبة تتجاوز المخزون المتاح ({$product->stock_qty})",
            ], 422);
        }

        $cartItem->update(['quantity' => $validated['quantity']]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الكمية بنجاح',
        ], 200);
    }

    public function destroy(Request $request, $productId): JsonResponse
    {
        CartItem::where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'تمت إزالة المنتج من السلة',
        ], 200);
    }

    public function clear(Request $request): JsonResponse
    {
        CartItem::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم تفريغ السلة بالكامل',
        ], 200);
    }
}