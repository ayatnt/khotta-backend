<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * جلب جميع التصنيفات مع عدد المنتجات المتاحة في كل قسم
     */
    public function index(): JsonResponse
    {
        $categories = Category::withCount(['products' => function ($query) {
            $query->where('is_active', true);
        }])
        ->get()
        ->map(function ($cat) {
            return [
                'id'       => $cat->id,
                'name_ar'  => $cat->name_ar,
                'name_en'  => $cat->name_en,
                'slug'     => $cat->slug,
                'icon'     => $cat->icon,
                'count'    => $cat->products_count,
            ];
        });

        // إرجاع الاستجابة باستخدام دالة لارافيل المباشرة
        return response()->json([
            'success' => true,
            'message' => 'تم جلب التصنيفات بنجاح',
            'data'    => $categories,
        ], 200);
    }

    /**
     * جلب تفاصيل تصنيف محدد مع منتجاته
     */
    public function show(string $slug): JsonResponse
    {
        $category = Category::where('slug', $slug)
            ->with(['products' => function ($query) {
                $query->where('is_active', true);
            }])
            ->first();

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'التصنيف المطلوب غير موجود',
                'data'    => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم جلب بيانات التصنيف بنجاح',
            'data'    => $category,
        ], 200);
    }
}