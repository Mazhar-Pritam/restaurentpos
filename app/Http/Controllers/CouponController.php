<?php

namespace App\Http\Controllers;

use App\Http\Requests\CouponRequest;
use App\Models\Coupon;

/** POS-এর কুপন ম্যানেজার। কুপন মোছা যায় না (পুরনো অর্ডারের হিসাব ঠিক রাখতে); বন্ধ করতে Active টিক তুলে দাও। */
class CouponController extends Controller
{
    public function index()
    {
        $coupons = Coupon::withCount(['redemptions as used' => fn ($q) => $q->whereHas('order')])
            ->withSum(['redemptions as saved' => fn ($q) => $q->whereHas('order')], 'amount')
            ->orderByDesc('is_active')->orderByDesc('id')->get();

        return view('coupons.index', compact('coupons'));
    }

    public function create()
    {
        return view('coupons.create', ['coupon' => new Coupon([
            'type' => 'percent', 'applies_to' => 'any', 'min_order' => 0, 'per_user_limit' => 1, 'is_active' => true,
        ])]);
    }

    public function store(CouponRequest $request)
    {
        Coupon::create($request->validated());

        return redirect()->route('coupons.index')->with('success', 'Coupon saved.');
    }

    public function edit(Coupon $coupon)
    {
        return view('coupons.edit', compact('coupon'));
    }

    public function update(CouponRequest $request, Coupon $coupon)
    {
        $coupon->update($request->validated());

        return redirect()->route('coupons.index')->with('success', 'Coupon updated.');
    }
}
