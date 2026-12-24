<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\WebAccount;
use DomainException;

class CouponService
{
    public static function normalize(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    public function find(string $code, bool $lock = false): ?Coupon
    {
        $q = Coupon::where('code', self::normalize($code));

        return ($lock ? $q->lockForUpdate() : $q)->first();
    }

    /** কার্টের খাবারের সাবটোটাল, দাম সবসময় ডেটাবেস থেকে (ব্রাউজারের দাম বিশ্বাস করা হয় না) */
    public function subtotalOf(array $items): float
    {
        $prices = MenuItem::whereIn('id', collect($items)->pluck('menu_item_id'))->pluck('price', 'id');

        return round(collect($items)->sum(fn ($i) => (float) ($prices[$i['menu_item_id']] ?? 0) * (int) $i['quantity']), 2);
    }

    /**
     * কুপন এই অর্ডারে চলবে কি না যাচাই করে ছাড়ের অঙ্ক দেয়। না চললে DomainException (কারণসহ)।
     *
     * @return array{amount: float, order_type: string, order_value: float}
     *   order_type/order_value হলো OrderService-এর discount_type (percent|flat) ও discount_value
     */
    public function evaluate(Coupon $c, WebAccount $account, float $subtotal, string $orderType): array
    {
        if (! $c->is_active) {
            throw new DomainException('This coupon is not active.');
        }
        if ($c->starts_at && now()->lt($c->starts_at)) {
            throw new DomainException('This coupon is not valid yet. It starts on '.$c->starts_at->format('d M Y, h:i A').'.');
        }
        if ($c->expires_at && now()->gt($c->expires_at)) {
            throw new DomainException('This coupon has expired.');
        }
        if ($c->applies_to !== 'any' && $c->applies_to !== $orderType) {
            throw new DomainException('This coupon works for '.($c->applies_to === 'delivery' ? 'delivery' : 'pickup').' orders only.');
        }
        if ($subtotal + 0.005 < (float) $c->min_order) {
            throw new DomainException('Add ৳'.number_format((float) $c->min_order - $subtotal, 0).' more food to use this coupon (minimum order ৳'.number_format((float) $c->min_order, 0).').');
        }
        if ($c->usage_limit !== null && $c->usedCount() >= $c->usage_limit) {
            throw new DomainException('This coupon has been fully used.');
        }
        if ($c->per_user_limit !== null
            && $c->redemptions()->where('web_account_id', $account->id)->whereHas('order')->count() >= $c->per_user_limit) {
            throw new DomainException('You have already used this coupon.');
        }
        if ($c->first_order_only && Order::where('web_account_id', $account->id)->exists()) {
            throw new DomainException('This coupon is for your first order only.');
        }

        if ($c->type === 'percent') {
            $raw    = round($subtotal * (float) $c->value / 100, 2);
            $capped = $c->max_discount !== null && $raw > (float) $c->max_discount;
            $amount = $capped ? (float) $c->max_discount : $raw;
            // ঊর্ধ্বসীমা না লাগলে OrderService-কে % হিসেবেই দেওয়া হয়, তাই বিলে "Discount (10%)" দেখায়
            $orderType  = $capped ? 'flat' : 'percent';
            $orderValue = $capped ? $amount : (float) $c->value;
        } else {
            $amount     = min((float) $c->value, $subtotal);
            $orderType  = 'flat';
            $orderValue = $amount;
        }

        $amount = round(min($amount, $subtotal), 2);
        if ($amount <= 0) {
            throw new DomainException('This coupon gives no discount on your order.');
        }

        return ['amount' => $amount, 'order_type' => $orderType, 'order_value' => $orderValue];
    }
}
