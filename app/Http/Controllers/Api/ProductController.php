<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::active()->with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('category_slug')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category_slug);
            });
        }

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('name', 'LIKE', "%{$term}%")
                  ->orWhere('description', 'LIKE', "%{$term}%");
            });
        }

        if ($request->boolean('discounts_only')) {
            $query->discounted();
        }

        match ($request->get('sort')) {
            'price-low'  => $query->orderBy('price', 'asc'),
            'price-high' => $query->orderBy('price', 'desc'),
            'rating'     => $query->withAvg('reviews', 'rating')->orderByDesc('reviews_avg_rating'),
            default      => $query->orderByDesc('is_featured')->latest(),
        };

        $products = $query->get()->map(function ($p) {
            return [
                'id'             => $p->id,
                'sku'            => $p->sku,
                'name'           => $p->name,
                'description'    => $p->description,
                'price'          => (float) $p->price,
                'oldPrice'       => $p->old_price ? (float) $p->old_price : null,
                'unit'           => $p->unit,
                'stock_qty'      => $p->stock_qty,
                'category_id'    => $p->category_id,
                'image'          => $p->image,
                'is_active'      => $p->is_active,
                'is_featured'    => $p->is_featured,
                'rating'         => round($p->reviews()->avg('rating') ?? 4.8, 1),
                'reviews_count'  => $p->reviews()->count(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'تم جلب المنتجات بنجاح',
            'data'    => $products,
        ], 200);
    }

    public function show($id): JsonResponse
    {
        $product = Product::active()->with(['category', 'reviews.user'])->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'المنتج المطلوب غير متوفر',
                'data'    => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم جلب بيانات المنتج بنجاح',
            'data'    => [
                'id'             => $product->id,
                'sku'            => $product->sku,
                'name'           => $product->name,
                'description'    => $product->description,
                'price'          => (float) $product->price,
                'oldPrice'       => $product->old_price ? (float) $product->old_price : null,
                'unit'           => $product->unit,
                'stock_qty'      => $product->stock_qty,
                'category_id'    => $product->category_id,
                'image'          => $product->image,
                'rating'         => round($product->reviews()->avg('rating') ?? 5.0, 1),
                'reviews_count'  => $product->reviews()->count(),
                'reviews'        => $product->reviews->take(5),
            ]
        ], 200);
    }
}