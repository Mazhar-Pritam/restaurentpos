<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\WebPayment;
use App\Services\StorefrontPaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private StorefrontPaymentService $payments)
    {
    }

    // ---- গেটওয়ে থেকে ব্রাউজার ঘুরে আসে (POST), তারপর ওয়েবসাইটের ফলাফল পেজে পাঠানো হয় ----

    public function success(Request $request)
    {
        $tran = (string) $request->input('tran_id');
        $this->payments->finalize($tran, $request->input('val_id'));

        return $this->back($tran);
    }

    public function fail(Request $request)
    {
        $tran = (string) $request->input('tran_id');
        $this->payments->markUnpaid($tran, 'failed', 'The payment failed at the gateway.');

        return $this->back($tran);
    }

    public function cancel(Request $request)
    {
        $tran = (string) $request->input('tran_id');
        $this->payments->markUnpaid($tran, 'cancelled', 'The customer cancelled the payment.');

        return $this->back($tran);
    }

    /** গেটওয়ের সার্ভার থেকে সার্ভারে খবর (ব্রাউজার বন্ধ হয়ে গেলেও আসে)। লোকালহোস্টে আসে না, তাতে সমস্যা নেই। */
    public function ipn(Request $request)
    {
        $this->payments->finalize((string) $request->input('tran_id'), $request->input('val_id'));

        return response('OK');
    }

    private function back(string $tran)
    {
        return redirect()->away(config('sslcommerz.frontend_url').'/payment/result?'.http_build_query(['tran_id' => $tran]));
    }

    // ---- লগইন করা কাস্টমার নিজের পেমেন্টের অবস্থা দেখে ----

    public function show(Request $request, string $tranId)
    {
        $p = WebPayment::where('tran_id', $tranId)
            ->where('web_account_id', $request->attributes->get('web_account')->id)
            ->firstOrFail();

        return response()->json([
            'tran_id'  => $p->tran_id,
            'status'   => $p->status,
            'amount'   => (float) $p->amount,
            'order_id' => $p->order_id,
        ]);
    }
}
