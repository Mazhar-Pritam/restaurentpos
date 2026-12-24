<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    public const TYPES      = ['percent' => 'Percent (%)', 'fixed' => 'Fixed amount (৳)'];
    public const APPLIES_TO = ['any' => 'Delivery and pickup', 'delivery' => 'Delivery only', 'takeaway' => 'Pickup only'];

    protected $fillable = [
        'code', 'description', 'type', 'value', 'min_order', 'max_discount', 'applies_to',
        'starts_at', 'expires_at', 'usage_limit', 'per_user_limit', 'first_order_only', 'is_active',
    ];

    protected $casts = [
        'value'            => 'decimal:2',
        'min_order'        => 'decimal:2',
        'max_discount'     => 'decimal:2',
        'starts_at'        => 'datetime',
        'expires_at'       => 'datetime',
        'first_order_only' => 'boolean',
        'is_active'        => 'boolean',
    ];

    public function redemptions()
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /** বাতিল (void) হওয়া অর্ডারের ব্যবহার গোনা হয় না: Order-এর soft delete এখানে কাজ করে */
    public function usedCount(): int
    {
        return $this->redemptions()->whereHas('order')->count();
    }

    public function label(): string
    {
        return $this->type === 'percent'
            ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'% off'
            : '৳'.number_format((float) $this->value, 0).' off';
    }
}
