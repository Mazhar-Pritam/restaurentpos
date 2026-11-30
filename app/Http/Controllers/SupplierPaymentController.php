<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierPaymentRequest;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierPaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = SupplierPayment::with(['supplier', 'purchase'])
            ->when($request->filled('supplier'), fn ($q) => $q->where('supplier_id', $request->input('supplier')))
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->input('method')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('paid_on', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('paid_on', '<=', $request->input('to')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('payment_no', 'like', $term)
                    ->orWhereHas('purchase', fn ($p) => $p->where('invoice_no', 'like', $term)));
            });

        $total    = (float) (clone $query)->sum('amount');
        $payments = $query->orderByDesc('paid_on')->orderByDesc('id')->paginate(10)->withQueryString();

        // কোন সাপ্লায়ারের কাছে কত বাকি
        $dues = $this->unpaidPurchases()->groupBy('supplier_id')->map(fn ($rows) => [
            'supplier' => $rows->first()->supplier?->name ?? '—',
            'invoices' => $rows->count(),
            'due'      => round($rows->sum(fn ($p) => $p->due), 2),
        ])->sortByDesc('due')->values();

        return view('supplier_payments.index', [
            'payments'  => $payments,
            'total'     => $total,
            'dues'      => $dues,
            'totalDue'  => round($dues->sum('due'), 2),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $purchase = null;

        if ($request->filled('purchase')) {
            $purchase = Purchase::with(['supplier', 'returns'])->findOrFail($request->input('purchase'));
        }

        return view('supplier_payments.create', [
            'purchase'  => $purchase,
            'purchases' => $purchase ? collect() : $this->unpaidPurchases(),
        ]);
    }

    public function store(SupplierPaymentRequest $request)
    {
        $payment = DB::transaction(function () use ($request) {
            $purchase = Purchase::whereKey($request->input('purchase_id'))->lockForUpdate()->firstOrFail();
            $purchase->load('returns');

            $amount = round((float) $request->input('amount'), 2);
            $due    = $purchase->due;

            if ($amount > $due + 0.005) {
                throw ValidationException::withMessages([
                    'amount' => 'This invoice has only ৳'.number_format($due, 2).' due, so you cannot pay ৳'.number_format($amount, 2).'.',
                ]);
            }

            $payment = SupplierPayment::create([
                'purchase_id' => $purchase->id,
                'supplier_id' => $purchase->supplier_id,
                'amount'      => $amount,
                'method'      => $request->input('method'),
                'paid_on'     => $request->input('paid_on'),
                'note'        => $request->input('note'),
                'user_id'     => auth()->id(),
            ]);
            $payment->update(['payment_no' => 'PAY-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT)]);

            // পুরো ইনভয়েসের মোট পরিশোধ বাড়ে, তাই Purchase পেজ ও রিপোর্ট নিজে থেকেই ঠিক দেখায়
            $purchase->update(['paid_amount' => round((float) $purchase->paid_amount + $amount, 2)]);

            return $payment;
        });

        return redirect()->route('supplier-payments.index')->with('success', 'Payment '.$payment->payment_no.' recorded.');
    }

    public function destroy(SupplierPayment $supplierPayment)
    {
        DB::transaction(function () use ($supplierPayment): void {
            $purchase = Purchase::withTrashed()->whereKey($supplierPayment->purchase_id)->lockForUpdate()->first();

            if ($purchase) {
                $purchase->update(['paid_amount' => max(0, round((float) $purchase->paid_amount - (float) $supplierPayment->amount, 2))]);
            }

            $supplierPayment->delete();
        });

        return redirect()->route('supplier-payments.index')->with('success', 'Payment deleted. The invoice due was restored.');
    }

    /** যে ইনভয়েসে এখনো বাকি আছে */
    private function unpaidPurchases()
    {
        return Purchase::with(['supplier', 'returns'])
            ->orderByDesc('purchase_date')->orderByDesc('id')
            ->get()
            ->filter(fn ($p) => $p->due > 0.005)
            ->values();
    }
}
