<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Services\SslCommerzService;
use App\Services\StorefrontOrderService;

class MenuController extends Controller
{
    /** রেস্টুরেন্টের পাবলিক তথ্য */
    public function info()
    {
        return response()->json([
            'name'         => Setting::get('restaurant_name', 'Restaurant'),
            'address'      => Setting::get('address', ''),
            'phone'        => Setting::get('phone', ''),
            'vat_rate'     => (float) Setting::get('vat_rate', 0),
            'delivery_fee' => StorefrontOrderService::deliveryFee(),   // জোন না থাকলে এই সমান চার্জ
            'online_payment' => app(SslCommerzService::class)->enabled(),   // .env-এ চাবি না থাকলে ওয়েবসাইটে অনলাইন অপশন আসে না
            'open_time'    => Setting::get('open_time', '11:00'),
            'close_time'   => Setting::get('close_time', '22:00'),
            'zones'        => DeliveryZone::active()->get()->map(fn ($z) => [
                'id'        => $z->id,
                'name'      => $z->name,
                'fee'       => (float) $z->fee,
                'min_order' => (float) $z->min_order,
                'free_over' => $z->free_over !== null ? (float) $z->free_over : null,
            ])->values(),
        ]);
    }

    /** সক্রিয় মেনু আইটেম; max = স্টকে আর কয়টা বানানো যাবে (null = সীমা নেই) */
    public function index()
    {
        $items = MenuItem::with(['category', 'recipes.ingredient'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function ($item) {
                $max = null;
                if ($item->recipes->isNotEmpty()) {
                    $max = $item->recipes->map(function ($r) {
                        $per = (float) $r->quantity;

                        return $per > 0
                            ? (int) floor(((float) $r->ingredient->stock_quantity + 1e-9) / $per)
                            : PHP_INT_MAX;
                    })->min();
                }

                return [
                    'id'          => $item->id,
                    'name'        => $item->name,
                    'description' => $item->description ?? null,
                    'price'       => (float) $item->price,
                    'category'    => $item->category?->name ?? 'Other',
                    'image'       => $this->imageUrl($item),
                    'max'         => $max,
                ];
            })->values();

        return response()->json([
            'categories' => $items->pluck('category')->unique()->sort()->values(),
            'items'      => $items,
        ]);
    }

    /**
     * ছবির পুরো ঠিকানা (http://localhost:8000/storage/...)।
     * ওয়েবসাইট আলাদা পোর্টে (5173) চলে, তাই "/storage/..." ধরনের ছোট ঠিকানায় ছবি ভাঙে।
     * POS-এর image_url যেমনই দিক, এখানে পথটুকু নিয়ে এই সার্ভারের ঠিকানা বসানো হয়।
     */
    private function imageUrl($item): ?string
    {
        $raw = $item->image_url ?? null;

        if (! $raw) {
            $file = $item->image ?? $item->image_path ?? null;   // কলামের নাম প্রজেক্টভেদে আলাদা হতে পারে
            if (! $file) {
                return null;
            }
            $raw = preg_match('#^(https?:)?//#', $file) ? $file : '/storage/'.ltrim($file, '/');
        }

        $path = parse_url($raw, PHP_URL_PATH) ?: $raw;

        return request()->getSchemeAndHttpHost().'/'.ltrim($path, '/');
    }
}
