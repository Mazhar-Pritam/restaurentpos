<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Rider;
use App\Models\WebAccount;
use App\Models\WebPayment;
use App\Services\StorefrontOrderService;
use App\Services\StorefrontPaymentService;
use DomainException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Throwable;

/**
 * ডেমোর জন্য ডেটা: ডেলিভারি জোন, কুপন, রাইডার, ওয়েব কাস্টমার ও কয়েক দিনের ওয়েব অর্ডার।
 * কেবল ডেমো/টেস্ট ডেটাবেসে চালাও। অর্ডারগুলো আসল OrderService দিয়ে হয়, তাই স্টক কমে।
 * যতবার চালাও ডুপ্লিকেট হয় না: জোন/কুপন/রাইডার আগে থাকলে বাদ, ওয়েব অর্ডার আগে থাকলে নতুন অর্ডার বানানো হয় না।
 */
class WebDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (DeliveryZone::count() === 0) {
            foreach ([
                ['Agrabad', 50, 300, 1000], ['GEC Circle', 60, 250, 1200],
                ['Nasirabad', 80, 400, null], ['Halishahar', 100, 500, null],
            ] as $i => [$name, $fee, $min, $free]) {
                DeliveryZone::create(['name' => $name, 'fee' => $fee, 'min_order' => $min, 'free_over' => $free, 'is_active' => true, 'sort' => $i]);
            }
        }

        Coupon::firstOrCreate(['code' => 'WELCOME10'], [
            'description' => '10% off your first order', 'type' => 'percent', 'value' => 10, 'min_order' => 300,
            'max_discount' => 100, 'applies_to' => 'any', 'per_user_limit' => 1, 'first_order_only' => true, 'is_active' => true,
        ]);
        Coupon::firstOrCreate(['code' => 'FLAT50'], [
            'description' => '৳50 off orders over ৳500', 'type' => 'fixed', 'value' => 50, 'min_order' => 500,
            'applies_to' => 'any', 'per_user_limit' => null, 'first_order_only' => false, 'is_active' => true,
        ]);

        foreach ([['Rakib Hasan', '01711000101'], ['Sumon Das', '01711000102'], ['Imran Ali', '01711000103']] as [$n, $p]) {
            Rider::firstOrCreate(['phone' => $p], ['name' => $n, 'is_active' => true]);
        }
        $riders = Rider::active()->pluck('id')->all();

        $names = ['Nusrat Jahan', 'Tanvir Ahmed', 'Farhana Akter', 'Sabbir Hossain', 'Mim Chowdhury', 'Arif Rahman', 'Tasnim Sultana', 'Rafi Uddin'];
        $accounts = [];
        foreach ($names as $i => $n) {
            $accounts[] = WebAccount::firstOrCreate(['phone' => '0172000010'.$i], [
                'name' => $n, 'email' => 'demo'.$i.'@example.com', 'password' => 'demo1234', 'address' => 'Demo address '.($i + 1).', Chattogram',
            ]);
        }

        if (Order::where('source', 'web')->exists()) {
            $this->command?->warn('Web orders already exist, so no demo orders were added.');

            return;
        }

        $menu = MenuItem::where('is_active', true)->get();
        if ($menu->isEmpty()) {
            $this->command?->warn('No active menu items found. Add your menu first, then run this seeder again.');

            return;
        }

        $orders   = app(StorefrontOrderService::class);
        $payments = app(StorefrontPaymentService::class);
        $zones    = DeliveryZone::active()->get();
        $total    = 30;
        $made     = 0;

        for ($i = 0; $i < $total; $i++) {
            $acc  = $accounts[array_rand($accounts)];
            $type = random_int(1, 100) <= 70 ? 'delivery' : 'takeaway';
            $zone = $zones->random();

            $data = [
                'type'             => $type,
                'delivery_phone'   => $acc->phone,
                'delivery_address' => $type === 'delivery' ? ($acc->address ?: 'Demo road, Chattogram') : null,
                'delivery_zone_id' => $type === 'delivery' ? $zone->id : null,
                'note'             => null,
                'coupon_code'      => null,
                'items'            => $menu->random(min($menu->count(), random_int(1, 3)))
                    ->map(fn ($m) => ['menu_item_id' => $m->id, 'quantity' => random_int(1, 3)])->values()->all(),
            ];
            if ($type === 'delivery' && $zone->min_order > 0) {
                $data['items'][0]['quantity'] += 4;   // জোনের ন্যূনতম অর্ডার পার হওয়ার সম্ভাবনা বাড়াতে
            }

            $order = null;
            foreach ([random_int(1, 100) <= 25 ? 'WELCOME10' : null, null] as $code) {
                try {
                    $order = $orders->place($acc, ['coupon_code' => $code] + $data);
                    break;
                } catch (DomainException) {
                    continue;   // কুপন বা ন্যূনতম অর্ডার না মিললে কুপন ছাড়া আবার
                } catch (Throwable $e) {
                    report($e);
                    break;
                }
            }
            if (! $order) {
                continue;
            }

            // সময় ছড়িয়ে দেওয়া: পুরনো অর্ডার আগে; শেষ দুটো এখনো চলমান (cooking/ready) যাতে Deliveries পেজে কিছু দেখা যায়
            $daysAgo = 13 - intdiv($i * 14, $total);
            $when    = now()->subDays($daysAgo)->setTime(random_int(11, 21), random_int(0, 59));
            $status  = $i === $total - 1 ? 'cooking' : ($i === $total - 2 && $type === 'delivery' ? 'ready' : 'completed');
            if ($status !== 'completed') {
                $when = now()->subMinutes(random_int(5, 25));
            }

            $fill = ['created_at' => $when, 'updated_at' => $when, 'status' => $status];
            if ($type === 'delivery' && $riders) {
                $fill['rider_id']          = $riders[array_rand($riders)];
                $fill['rider_assigned_at'] = $when;
            }

            if (random_int(1, 100) <= 35) {
                $card = ['BKASH-BKash', 'NAGAD-Nagad', 'VISA-Dutch Bangla'][random_int(0, 2)];
                $fill['payment_method'] = $payments->posMethod($card);
                WebPayment::create([
                    'web_account_id' => $acc->id, 'order_id' => $order->id, 'tran_id' => 'DEMO'.strtoupper(Str::random(14)),
                    'amount' => $order->total, 'status' => 'paid', 'payload' => [], 'card_type' => $card, 'paid_at' => $when,
                ]);
            }

            $order->forceFill($fill)->save();
            $made++;
        }

        $this->command?->info("Demo data ready: {$made} web orders, zones, coupons (WELCOME10, FLAT50), riders. Demo customers log in with phone 01720000100..01720000107 and password demo1234.");
    }
}
