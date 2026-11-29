<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /* ============================== Sales ============================== */
    public function sales(Request $request)
    {
        [$from, $to, $base] = $this->range($request);

        $orders = Order::whereBetween('created_at', [$from, $to]);

        $totals = (clone $orders)->selectRaw(
            'COUNT(*) as cnt, COALESCE(SUM(subtotal),0) as subtotal, COALESCE(SUM(discount_amount),0) as discount, '
            .'COALESCE(SUM(vat_amount),0) as vat, COALESCE(SUM(total),0) as total'
        )->first();

        $returns = SalesReturn::whereBetween('created_at', [$from, $to])
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(refund_amount),0) as refund')->first();

        $daily = (clone $orders)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as cnt, SUM(subtotal) as subtotal, SUM(discount_amount) as discount, SUM(vat_amount) as vat, SUM(total) as total')
            ->groupBy('d')->orderBy('d')->get();

        $byMethod = (clone $orders)
            ->selectRaw('payment_method, COUNT(*) as cnt, SUM(total) as total')
            ->groupBy('payment_method')->orderByDesc('total')->get();

        $byType = (clone $orders)
            ->selectRaw('type, COUNT(*) as cnt, SUM(total) as total')
            ->groupBy('type')->get();

        $topItems = OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.created_at', [$from, $to])
            ->selectRaw('order_items.item_name, SUM(order_items.quantity) as qty, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.item_name')
            ->orderByDesc('qty')->limit(10)->get();

        $gross = (float) $totals->total;
        $net   = round($gross - (float) $returns->refund, 2);
        $avg   = $totals->cnt > 0 ? $gross / $totals->cnt : 0;

        return view('reports.sales', compact('totals', 'returns', 'daily', 'byMethod', 'byType', 'topItems', 'net', 'avg') + $base);
    }

    /* ============================ Purchases ============================ */
    public function purchases(Request $request)
    {
        [$from, $to, $base] = $this->range($request);

        $purchases = Purchase::with(['supplier', 'returns'])
            ->whereBetween('purchase_date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $bySupplier = $purchases->groupBy('supplier_id')->map(function ($rows) {
            return [
                'supplier' => $rows->first()->supplier?->name ?? '—',
                'count'    => $rows->count(),
                'total'    => round($rows->sum(fn ($p) => (float) $p->total_amount), 2),
                'returned' => round($rows->sum(fn ($p) => $p->returned_amount), 2),
                'paid'     => round($rows->sum(fn ($p) => (float) $p->paid_amount - $p->refunded_amount), 2),
                'due'      => round($rows->sum(fn ($p) => $p->due), 2),
            ];
        })->sortByDesc('total')->values();

        $summary = [
            'count'    => $purchases->count(),
            'total'    => $bySupplier->sum('total'),
            'returned' => $bySupplier->sum('returned'),
            'paid'     => $bySupplier->sum('paid'),
            'due'      => $bySupplier->sum('due'),
        ];

        $topIngredients = PurchaseItem::join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->join('ingredients', 'ingredients.id', '=', 'purchase_items.ingredient_id')
            ->whereNull('purchases.deleted_at')
            ->whereBetween('purchases.purchase_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('ingredients.name, ingredients.unit, SUM(purchase_items.quantity) as qty, SUM(purchase_items.line_total) as amount')
            ->groupBy('ingredients.id', 'ingredients.name', 'ingredients.unit')
            ->orderByDesc('amount')->limit(10)->get();

        return view('reports.purchases', compact('bySupplier', 'summary', 'topIngredients') + $base);
    }

    /* ============================ Inventory ============================ */
    public function inventory(Request $request)
    {
        [$from, $to, $base] = $this->range($request);

        $ingredients = Ingredient::orderBy('name')->get();

        $bought = PurchaseItem::join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->whereNull('purchases.deleted_at')
            ->whereBetween('purchases.purchase_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('purchase_items.ingredient_id, SUM(purchase_items.quantity) as qty')
            ->groupBy('purchase_items.ingredient_id')->pluck('qty', 'ingredient_id');

        $wasted = StockAdjustment::where('direction', 'out')->where('reason', '!=', 'count_correction')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('ingredient_id, SUM(quantity) as qty')
            ->groupBy('ingredient_id')->pluck('qty', 'ingredient_id');

        // বিক্রির জন্য খরচ হওয়া (রেসিপি থেকে); পুনরায় স্টকে ফেরত যাওয়া অংশ বাদ
        $used = [];
        OrderItem::whereHas('order', fn ($q) => $q->whereNull('deleted_at')->whereBetween('created_at', [$from, $to]))
            ->whereNotNull('consumption')->select(['id', 'consumption'])->cursor()
            ->each(function ($item) use (&$used): void {
                foreach ($item->consumption ?? [] as $c) {
                    $used[$c['ingredient_id']] = ($used[$c['ingredient_id']] ?? 0) + (float) $c['quantity'];
                }
            });

        SalesReturnItem::whereHas('salesReturn', fn ($q) => $q->whereBetween('created_at', [$from, $to]))
            ->whereNotNull('restocked')->select(['id', 'restocked'])->cursor()
            ->each(function ($item) use (&$used): void {
                foreach ($item->restocked ?? [] as $c) {
                    $used[$c['ingredient_id']] = ($used[$c['ingredient_id']] ?? 0) - (float) $c['quantity'];
                }
            });

        $rows = $ingredients->map(function ($ing) use ($bought, $wasted, $used) {
            $stock = (float) $ing->stock_quantity;

            return [
                'name'    => $ing->name.($ing->trashed() ? ' (deleted)' : ''),
                'unit'    => $ing->unit,
                'stock'   => $stock,
                'avg'     => (float) $ing->average_cost,
                'value'   => round($stock * (float) $ing->average_cost, 2),
                'bought'  => (float) ($bought[$ing->id] ?? 0),
                'used'    => max((float) ($used[$ing->id] ?? 0), 0),
                'wasted'  => (float) ($wasted[$ing->id] ?? 0),
                'low'     => $ing->is_active && ! $ing->trashed() && $stock <= (float) $ing->reorder_level,
            ];
        })->sortByDesc('value')->values();

        $totalValue = round($rows->sum('value'), 2);
        $lowCount   = $rows->where('low', true)->count();

        $wasteLoss = (float) StockAdjustment::where('direction', 'out')->where('reason', '!=', 'count_correction')
            ->whereBetween('created_at', [$from, $to])->sum(DB::raw('quantity * unit_cost'));

        return view('reports.inventory', compact('rows', 'totalValue', 'lowCount', 'wasteLoss') + $base);
    }

    /* =========================== Profit & Loss ========================== */
    public function profitLoss(Request $request)
    {
        [$from, $to, $base] = $this->range($request);

        $orders = Order::whereBetween('created_at', [$from, $to]);

        $sold = (clone $orders)->selectRaw('COALESCE(SUM(subtotal - discount_amount),0) as revenue, COALESCE(SUM(vat_amount),0) as vat')->first();

        $ret = SalesReturn::whereBetween('created_at', [$from, $to])
            ->selectRaw('COALESCE(SUM(subtotal - discount_amount),0) as revenue, COALESCE(SUM(vat_amount),0) as vat')->first();

        $revenue = round((float) $sold->revenue - (float) $ret->revenue, 2);
        $vat     = round((float) $sold->vat - (float) $ret->vat, 2);

        // বিক্রিত পণ্যের খরচ (রেসিপি অনুযায়ী); ফেরত + restock হলে খরচ বাদ
        $cogsSold = (float) OrderItem::whereHas('order', fn ($q) => $q->whereNull('deleted_at')->whereBetween('created_at', [$from, $to]))
            ->sum(DB::raw('quantity * unit_cost'));

        $cogsBack = (float) SalesReturnItem::whereHas('salesReturn', fn ($q) => $q->where('restock', true)->whereBetween('created_at', [$from, $to]))
            ->sum(DB::raw('quantity * unit_cost'));

        $cogs        = round($cogsSold - $cogsBack, 2);
        $grossProfit = round($revenue - $cogs, 2);

        $waste = round((float) StockAdjustment::where('direction', 'out')->where('reason', '!=', 'count_correction')
            ->whereBetween('created_at', [$from, $to])->sum(DB::raw('quantity * unit_cost')), 2);

        $expenses = Expense::whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderByDesc('total')->get();
        $expenseTotal = round((float) $expenses->sum('total'), 2);

        $netProfit = round($grossProfit - $waste - $expenseTotal, 2);
        $margin    = $revenue > 0 ? round($netProfit / $revenue * 100, 1) : null;

        return view('reports.profit_loss', compact(
            'revenue', 'vat', 'cogs', 'grossProfit', 'waste', 'expenses', 'expenseTotal', 'netProfit', 'margin'
        ) + $base);
    }

    /* ============================== helpers ============================= */
    /** @return array{0: Carbon, 1: Carbon, 2: array} */
    private function range(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : now()->startOfMonth();
        $to   = $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : now()->endOfDay();

        $presets = [
            'Today'      => [now()->toDateString(), now()->toDateString()],
            'Last 7 days' => [now()->subDays(6)->toDateString(), now()->toDateString()],
            'This month' => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            'Last month' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'This year'  => [now()->startOfYear()->toDateString(), now()->toDateString()],
        ];

        return [$from, $to, ['from' => $from, 'to' => $to, 'presets' => $presets]];
    }
}
