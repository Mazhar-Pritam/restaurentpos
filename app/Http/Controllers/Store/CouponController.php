<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CouponService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function __construct(private CouponService $coupons)
    {
    }

    /** চেকআউটে "Apply" চাপলে: কুপন চলবে কি না আর কত ছাড় হবে তার হিসাব (অর্ডার তৈরি হয় না) */
    public function validateCode(Request $request)
    {
        $data = $request->validate([
            'code'                 => ['required', 'string', 'max:30'],
            'type'                 => ['required', Rule::in(['delivery', 'takeaway'])],
            'items'                => ['required', 'array', 'min:1', 'max:40'],
            'items.*.menu_item_id' => ['required', 'distinct', 'integer'],
            'items.*.quantity'     => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $coupon = $this->coupons->find($data['code']);
        if (! $coupon) {
            return response()->json(['message' => 'This coupon code is not valid.'], 422);
        }

        try {
            $result = $this->coupons->evaluate(
                $coupon,
                $request->attributes->get('web_account'),
                $this->coupons->subtotalOf($data['items']),
                $data['type'],
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'code'        => $coupon->code,
            'description' => $coupon->description,
            'label'       => $coupon->label(),
            'discount'    => $result['amount'],
        ]);
    }
}
