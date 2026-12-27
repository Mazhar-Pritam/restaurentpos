<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\WebPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** ওয়েবসাইটের অর্ডারের রিপোর্ট: কত অর্ডার, কত টাকা, কুপনে কত ছাড়, অনলাইন বনাম ক্যাশ, কোন খাবার বেশি */
class WebOrderReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);

        $from = Carbon::parse($request->input('from', now()->subDays(29)->toDateString()))->startOfDay();
        $to   = Carbon::parse($request->input('to', now()->toDateString()))->endOfDay();

        $web = fn () => Order::where('source', 'web')->whereBetween('created_at', [$from, $to]);

        $k = $web()->selectRaw("COUNT(*) AS orders, COALESCE(SUM(total),0) AS total, COALESCE(SUM(delivery_fee),0) AS fees,
            COALESCE(SUM(discount_amount),0) AS discounts,
            COALESCE(SUM(CASE WHEN type = 'delivery' THEN 1 ELSE 0 END),0) AS deliveries,
            COALESCE(SUM(CASE WHEN type = 'takeaway' THEN 1 ELSE 0 END),0) AS pickups")->first();

        $pos = Order::where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', 'web'))
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('COUNT(*) AS orders, COALESCE(SUM(total),0) AS total')->first();

        $online = WebPayment::where('status', 'paid')
            ->whereHas('order', fn ($q) => $q->whereBetween('created_at', [$from, $to]))
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(amount),0) AS total')->first();

        $daily = $web()->selectRaw('DATE(created_at) AS d, COUNT(*) AS orders, SUM(total) AS total')
            ->groupBy('d')->orderBy('d')->get();

        $coupons = Coupon::withCount(['redemptions as used' => fn ($q) => $q->whereHas('order', fn ($o) => $o->whereBetween('created_at', [$from, $to]))])
            ->withSum(['redemptions as saved' => fn ($q) => $q->whereHas('order', fn ($o) => $o->whereBetween('created_at', [$from, $to]))], 'amount')
            ->get()->filter(fn ($c) => $c->used > 0)->sortByDesc('used')->values();

        // আইটেমের টেবিলের নাম/কী মডেল থেকেই নেওয়া হয়, তাই POS-এর নাম বদলালেও ঠিক থাকে
        $rel = (new Order)->items();
        $t   = $rel->getRelated()->getTable();
        $fk  = $rel->getForeignKeyName();
        $topItems = DB::table($t)
            ->join('orders', 'orders.id', '=', "$t.$fk")
            ->where('orders.source', 'web')->whereNull('orders.deleted_at')
            ->whereBetween('orders.created_at', [$from, $to])
            ->selectRaw("$t.item_name AS name, SUM($t.quantity) AS qty, SUM($t.line_total) AS revenue")
            ->groupBy("$t.item_name")->orderByDesc('qty')->limit(8)->get();

        return view('reports.web_orders', [
            'from' => $from, 'to' => $to, 'k' => $k, 'pos' => $pos, 'online' => $online,
            'daily' => $daily, 'coupons' => $coupons, 'topItems' => $topItems,
        ]);
    }
}
