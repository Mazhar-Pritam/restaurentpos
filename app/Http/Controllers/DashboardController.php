<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\SalesReturn;

class DashboardController extends Controller
{
    public function index()
    {
        $todayStart = now()->startOfDay();
        $todayEnd   = now()->endOfDay();
        $monthStart = now()->startOfMonth();

        // ---- আজ ----
        $todaySales   = (float) Order::whereBetween('created_at', [$todayStart, $todayEnd])->sum('total');
        $todayOrders  = Order::whereBetween('created_at', [$todayStart, $todayEnd])->count();
        $todayRefunds = (float) SalesReturn::whereBetween('created_at', [$todayStart, $todayEnd])->sum('refund_amount');
        $activeOrders = Order::whereIn('status', ['cooking', 'ready'])->count();

        // ---- এই মাস ----
        $monthSales   = (float) Order::whereBetween('created_at', [$monthStart, $todayEnd])->sum('total');
        $monthRefunds = (float) SalesReturn::whereBetween('created_at', [$monthStart, $todayEnd])->sum('refund_amount');
        $monthNet     = round($monthSales - $monthRefunds, 2);
        $monthExpense = (float) Expense::whereBetween('expense_date', [$monthStart->toDateString(), $todayEnd->toDateString()])->sum('amount');

        // ---- গত ৭ দিনের বিক্রি (ফাঁকা দিনে ০) ----
        $from = now()->subDays(6)->startOfDay();
        $byDay = Order::whereBetween('created_at', [$from, $todayEnd])
            ->selectRaw('DATE(created_at) as d, SUM(total) as total')
            ->groupBy('d')->pluck('total', 'd');

        $chartLabels = [];
        $chartData   = [];
        for ($i = 6; $i >= 0; $i--) {
            $day           = now()->subDays($i);
            $chartLabels[] = $day->format('D d');
            $chartData[]   = round((float) ($byDay[$day->toDateString()] ?? 0), 2);
        }

        // ---- এই মাসের সেরা ৫ আইটেম ----
        $topItems = OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.created_at', [$monthStart, $todayEnd])
            ->selectRaw('order_items.item_name, SUM(order_items.quantity) as qty')
            ->groupBy('order_items.item_name')->orderByDesc('qty')->limit(5)->get();

        // ---- কম স্টক ----
        $lowBase = Ingredient::where('is_active', true)
            ->where(fn ($q) => $q->whereColumn('stock_quantity', '<=', 'reorder_level')->orWhere('stock_quantity', '<=', 0));
        $lowCount = (clone $lowBase)->count();
        $lowItems = $lowBase->orderByRaw('stock_quantity <= 0 desc')->orderByRaw('(reorder_level - stock_quantity) desc')->limit(5)->get();

        // ---- সাম্প্রতিক অর্ডার ----
        $recentOrders = Order::with('table')->orderByDesc('id')->limit(6)->get();

        // ---- আজকের রিজার্ভেশন ----
        $reservations = Reservation::with('table')
            ->whereBetween('reserved_at', [$todayStart, $todayEnd])
            ->whereIn('status', ['booked', 'seated'])
            ->orderBy('reserved_at')->limit(6)->get();

        // ---- টেবিল ----
        $tables = RestaurantTable::where('is_active', true)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('dashboard', compact(
            'todaySales', 'todayOrders', 'todayRefunds', 'activeOrders',
            'monthNet', 'monthExpense',
            'chartLabels', 'chartData', 'topItems',
            'lowCount', 'lowItems', 'recentOrders', 'reservations', 'tables'
        ));
    }
}
