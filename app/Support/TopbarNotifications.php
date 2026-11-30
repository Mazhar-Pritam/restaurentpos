<?php

namespace App\Support;

use App\Models\CashRegisterSession;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Reservation;
use App\Models\User;

/** টপবারের ঘণ্টায় কী কী দেখাবে, ইউজারের পারমিশন অনুযায়ী */
class TopbarNotifications
{
    /** @return array{count: int, items: array<int, array{icon: string, label: string, count: int, url: string}>} */
    public static function for(?User $user): array
    {
        $items = [];

        if (! $user) {
            return ['count' => 0, 'items' => []];
        }

        if ($user->can('kitchen.view')) {
            $n = Order::whereIn('status', ['cooking', 'ready'])->count();
            if ($n > 0) {
                $items[] = ['icon' => 'bi-fire', 'label' => 'Orders in the kitchen', 'count' => $n, 'url' => route('kitchen')];
            }
        }

        if ($user->can('ingredients.view')) {
            $n = Ingredient::where('is_active', true)
                ->where(fn ($q) => $q->whereColumn('stock_quantity', '<=', 'reorder_level')->orWhere('stock_quantity', '<=', 0))
                ->count();
            if ($n > 0) {
                $items[] = ['icon' => 'bi-exclamation-triangle', 'label' => 'Low or out of stock', 'count' => $n, 'url' => route('low-stock')];
            }
        }

        if ($user->can('reservations.view')) {
            $n = Reservation::whereDate('reserved_at', now()->toDateString())->where('status', 'booked')->count();
            if ($n > 0) {
                $items[] = ['icon' => 'bi-calendar-check', 'label' => 'Reservations waiting today', 'count' => $n, 'url' => route('reservations.index')];
            }
        }

        if ($user->can('supplier_payments.view')) {
            $n = Purchase::with('returns')->get()->filter(fn ($p) => $p->due > 0.005)->count();
            if ($n > 0) {
                $items[] = ['icon' => 'bi-cash-coin', 'label' => 'Unpaid supplier invoices', 'count' => $n, 'url' => route('supplier-payments.index')];
            }
        }

        if ($user->can('register.view')) {
            $stale = CashRegisterSession::where('status', 'open')->where('opened_at', '<', now()->startOfDay())->count();
            if ($stale > 0) {
                $items[] = ['icon' => 'bi-cash-stack', 'label' => 'Cash register open since before today', 'count' => $stale, 'url' => route('cash-register.index')];
            }
        }

        return ['count' => count($items), 'items' => $items];
    }
}
