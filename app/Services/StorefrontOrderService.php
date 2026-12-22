<?php

namespace App\Services;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Setting;
use App\Models\WebAccount;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ওয়েব অর্ডার আসলে POS-এর OrderService-ই ব্যবহার হয়: স্টক চেক, রেসিপি অনুযায়ী স্টক কমানো,
 * VAT, অর্ডার নম্বর সব একই নিয়মে। তাই কিচেন ডিসপ্লে, রিপোর্ট ও ড্যাশবোর্ডে ওয়েব অর্ডার নিজে থেকেই আসে।
 */
class StorefrontOrderService
{
    public function __construct(private OrderService $orders)
    {
    }

    /** জোন সেট না থাকলে ব্যবহৃত সমান চার্জ */
    public static function deliveryFee(): float
    {
        return (float) Setting::get('delivery_fee', 60);
    }

    public static function zonesEnabled(): bool
    {
        return DeliveryZone::where('is_active', true)->exists();
    }

    public function place(WebAccount $account, array $data): Order
    {
        return DB::transaction(function () use ($account, $data) {
            $isDelivery = $data['type'] === 'delivery';

            // দাম ও মোট সার্ভারে হিসাব হয়; ব্রাউজার থেকে শুধু আইটেম ও পরিমাণ নেওয়া হয়
            $order = $this->orders->create([
                'type'           => 'takeaway',
                'payment_method' => 'cash',
                'note'           => null,
                'items'          => $data['items'],
            ], null);

            $fee      = 0.0;
            $zoneName = null;

            if ($isDelivery) {
                if (self::zonesEnabled()) {
                    $zone = DeliveryZone::where('is_active', true)->find($data['delivery_zone_id'] ?? 0);
                    if (! $zone) {
                        throw new DomainException('Please choose a delivery area.');
                    }
                    // ন্যূনতম অর্ডার ভাঙলে পুরো লেনদেন (স্টক কমানোসহ) ফেরত যায়
                    if ((float) $order->subtotal < (float) $zone->min_order) {
                        throw new DomainException('Minimum order for '.$zone->name.' is ৳'.number_format((float) $zone->min_order, 0).'.');
                    }
                    $fee      = $zone->feeFor((float) $order->subtotal);
                    $zoneName = $zone->name;
                } else {
                    $fee = self::deliveryFee();
                }
            }

            // কিচেনের KOT ও বিলে ঠিকানা যেন দেখা যায়, তাই note-এও ঢুকিয়ে দেওয়া হলো
            $note = $isDelivery
                ? 'DELIVERY: '.$data['delivery_phone'].($zoneName ? ', '.$zoneName : '').', '.$data['delivery_address']
                : 'PICKUP: '.$data['delivery_phone'];
            if (! empty($data['note'])) {
                $note .= ' | '.$data['note'];
            }

            $order->forceFill([
                'type'             => $data['type'],
                'source'           => 'web',
                'web_account_id'   => $account->id,
                'customer_name'    => $account->name,
                'delivery_phone'   => $data['delivery_phone'],
                'delivery_address' => $isDelivery ? $data['delivery_address'] : null,
                'delivery_zone'    => $zoneName,
                'delivery_fee'     => $fee,
                'total'            => round((float) $order->total + $fee, 2),
                'note'             => Str::limit($note, 250, ''),
            ])->save();

            return $order->fresh(['items']);
        });
    }
}
