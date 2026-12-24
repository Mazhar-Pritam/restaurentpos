<?php

namespace App\Http\Controllers;

use App\Models\WebPayment;
use Illuminate\Http\Request;

/** ওয়েবসাইটের অনলাইন পেমেন্টের তালিকা। কিছু মোছা যায় না; "paid, order not placed" হলে ফেরত দিয়ে Refunded চিহ্নিত করা যায়। */
class WebPaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = WebPayment::with(['account', 'order'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('tran_id', 'like', '%'.trim($request->input('q')).'%'))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $attention = WebPayment::where('status', 'needs_review')->count();

        return view('web_payments.index', compact('payments', 'attention'));
    }

    public function refund(Request $request, WebPayment $web_payment)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:200']]);

        abort_unless($web_payment->status === 'needs_review', 422, 'Only "paid, order not placed" payments can be marked refunded.');

        $web_payment->update(['status' => 'refunded', 'admin_note' => $data['admin_note']]);

        return back()->with('success', 'Marked as refunded.');
    }
}
