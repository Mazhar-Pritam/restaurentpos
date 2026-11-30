<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\SupplierPayment;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->has('from') ? $request->input('from') : now()->startOfMonth()->toDateString();
        $to   = $request->input('to');

        $query = Expense::query()
            ->when($from, fn ($q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('expense_date', '<=', $to))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->input('category')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->input('payment_method')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('paid_to', 'like', $term)->orWhere('note', 'like', $term));
            });

        $total    = (float) (clone $query)->sum('amount');
        $expenses = $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(15)->withQueryString();

        // ---- সাপ্লায়ার পেমেন্ট ও বাকি (শুধু যার পারমিশন আছে) ----
        $canSupplier       = auth()->user()?->can('supplier_payments.view') ?? false;
        $payments          = collect();
        $paymentsTotal     = 0.0;
        $dueInvoices       = collect();
        $totalDue          = 0.0;
        $categoryFiltered  = $request->filled('category');

        if ($canSupplier) {
            if (! $categoryFiltered) {
                $paymentQuery = SupplierPayment::with(['supplier', 'purchase'])
                    ->when($from, fn ($q) => $q->whereDate('paid_on', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('paid_on', '<=', $to))
                    ->when($request->filled('payment_method'), fn ($q) => $q->where('method', $request->input('payment_method')));

                $paymentsTotal = (float) (clone $paymentQuery)->sum('amount');
                $payments      = $paymentQuery->orderByDesc('paid_on')->orderByDesc('id')->limit(10)->get();
            }

            // বাকি আছে এমন সব ইনভয়েস (সময়ের ফিল্টারে নয়, মোট বকেয়া); পুরনো আগে
            $allDue = Purchase::with(['supplier', 'returns'])
                ->orderBy('purchase_date')->orderBy('id')
                ->get()
                ->filter(fn ($p) => $p->due > 0.005)
                ->values();

            $totalDue    = round($allDue->sum(fn ($p) => $p->due), 2);
            $dueInvoices = $allDue->take(10);
            $dueCount    = $allDue->count();
        }

        return view('expenses.index', [
            'expenses'         => $expenses,
            'total'            => $total,
            'from'             => $from,
            'canSupplier'      => $canSupplier,
            'payments'         => $payments,
            'paymentsTotal'    => $paymentsTotal,
            'dueInvoices'      => $dueInvoices,
            'dueCount'         => $dueCount ?? 0,
            'totalDue'         => $totalDue,
            'categoryFiltered' => $categoryFiltered,
        ]);
    }

    public function create()
    {
        return view('expenses.create', ['expense' => new Expense(['expense_date' => now(), 'payment_method' => 'cash'])]);
    }

    public function store(ExpenseRequest $request)
    {
        Expense::create($request->validated() + ['user_id' => auth()->id()]);

        return redirect()->route('expenses.index')->with('success', 'Expense saved.');
    }

    public function edit(Expense $expense)
    {
        return view('expenses.edit', compact('expense'));
    }

    public function update(ExpenseRequest $request, Expense $expense)
    {
        $expense->update($request->validated());

        return redirect()->route('expenses.index')->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Expense deleted.');
    }
}
