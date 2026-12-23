<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CouponController extends Controller
{
    public function validateCoupon(Request $request): JsonResponse
    {
        $request->validate([
            'code'     => 'required|string',
            'subtotal' => 'required|numeric|min:0',
        ]);

        $coupon = Coupon::where('code', strtoupper($request->code))->first();

        if (!$coupon) {
            return response()->json([
                'success' => false,
                'message' => 'كود الخصم غير صحيح أو منتهي الصلاحية',
            ], 404);
        }

        if (!$coupon->isValidFor((float) $request->subtotal)) {
            return response()->json([
                'success' => false,
                'message' => "الحد الأدنى لتطبيق هذا الكود هو {$coupon->min_total} ر.س",
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تفعيل الكوبون بنجاح',
            'data'    => [
                'code'      => $coupon->code,
                'type'      => $coupon->type,
                'value'     => (float) $coupon->value,
                'min_total' => (float) $coupon->min_total,
            ]
        ], 200);
    }
}
