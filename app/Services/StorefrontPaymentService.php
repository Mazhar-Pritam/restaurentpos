<?php

namespace App\Services;

use App\Models\Order;
use App\Models\WebAccount;
use App\Models\WebPayment;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * অনলাইন পেমেন্টের নিয়ম: অর্ডার আগে তৈরি হয় না। চেকআউটের তথ্য web_payments-এ রেখে গেটওয়েতে পাঠানো হয়;
 * গেটওয়ে নিজে যাচাই করে "টাকা এসেছে" বললে তবেই POS-এর OrderService দিয়ে অর্ডার তৈরি হয় (স্টক কমে, কিচেনে যায়)।
 */
class StorefrontPaymentService
{
    public function __construct(private StorefrontOrderService $orders, private SslCommerzService $gateway)
    {
    }

    /** অর্ডারটা আসলে বসালে মোট কত হবে, তা বসিয়ে দেখে ফেরত নেওয়া হয় (কিছুই থেকে যায় না) */
    public function quote(WebAccount $account, array $data): float
    {
        DB::beginTransaction();
        try {
            return (float) $this->orders->place($account, $data)->total;
        } finally {
            DB::rollBack();
        }
    }

    /** @return array{0: WebPayment, 1: string} [পেমেন্ট, গেটওয়ে URL] */
    public function start(WebAccount $account, array $data): array
    {
        if (! $this->gateway->enabled()) {
            throw new DomainException('Online payment is not available right now. Please choose cash on delivery.');
        }

        $total = $this->quote($account, $data);   // স্টক, জোন, কুপন সবই এখানে যাচাই হয়ে যায়
        if ($total < 10) {
            throw new DomainException('Online payment needs an order total of at least ৳10.');
        }

        $payment = WebPayment::create([
            'web_account_id' => $account->id,
            'tran_id'        => 'WEB'.strtoupper(Str::random(18)),
            'amount'         => $total,
            'status'         => 'pending',
            'payload'        => $data,
        ]);

        try {
            $url = $this->gateway->createSession($payment, $account, $data);
        } catch (DomainException $e) {
            $payment->update(['status' => 'failed', 'failure_reason' => $e->getMessage()]);
            throw $e;
        }

        return [$payment, $url];
    }

    /** ফেরত আসা fail/cancel; শুধু এখনো pending থাকলেই বদলায় */
    public function markUnpaid(string $tranId, string $status, string $reason): void
    {
        WebPayment::where('tran_id', $tranId)->where('status', 'pending')
            ->update(['status' => $status, 'failure_reason' => $reason]);
    }

    /**
     * success callback ও IPN দুটোই এখানে আসে; যতবারই আসুক অর্ডার একবারই হয়।
     * callback-এর কোনো মান বিশ্বাস করা হয় না, গেটওয়েকে val_id দিয়ে সরাসরি জিজ্ঞেস করা হয়।
     */
    public function finalize(string $tranId, ?string $valId): ?WebPayment
    {
        $payment = WebPayment::where('tran_id', $tranId)->first();
        if (! $payment) {
            return null;
        }
        if (in_array($payment->status, ['paid', 'needs_review', 'refunded'], true) || ! $valId) {
            return $payment;
        }

        $res = $this->gateway->validate($valId);
        if (! $res) {
            return $payment;   // যাচাই করা যায়নি; IPN আবার আসবে
        }

        if (! in_array($res['status'] ?? '', ['VALID', 'VALIDATED'], true)) {
            $this->markUnpaid($tranId, 'failed', 'Gateway did not confirm the payment ('.($res['status'] ?? 'no status').').');

            return $payment->fresh();
        }

        if (($res['tran_id'] ?? null) !== $payment->tran_id
            || abs((float) ($res['amount'] ?? 0) - (float) $payment->amount) > 0.01
            || ($res['currency_type'] ?? 'BDT') !== 'BDT') {
            $payment->update(['status' => 'failed', 'failure_reason' => 'Gateway data did not match (amount '.($res['amount'] ?? '?').' vs '.$payment->amount.').']);

            return $payment->fresh();
        }

        return DB::transaction(function () use ($payment, $valId, $res) {
            $payment = WebPayment::whereKey($payment->id)->lockForUpdate()->first();   // একসাথে দুটো callback এলে একটাই চলবে
            if (in_array($payment->status, ['paid', 'needs_review', 'refunded'], true)) {
                return $payment;
            }

            $paidInfo = [
                'val_id'       => $valId,
                'bank_tran_id' => $res['bank_tran_id'] ?? null,
                'card_type'    => isset($res['card_type']) ? Str::limit($res['card_type'], 60, '') : null,
                'paid_at'      => now(),
            ];

            $order = null;
            $reason = null;
            try {
                $order = DB::transaction(function () use ($payment) {
                    $o = $this->orders->place($payment->account, $payment->payload);
                    if (abs((float) $o->total - (float) $payment->amount) > 0.01) {
                        throw new DomainException('The order total changed to ৳'.number_format((float) $o->total, 2).' after payment started.');
                    }

                    return $o;
                });
            } catch (DomainException $e) {
                $reason = $e->getMessage();
            } catch (Throwable $e) {
                report($e);
                $reason = 'Unexpected error while creating the order.';
            }

            if (! $order) {
                // টাকা এসেছে কিন্তু অর্ডার হয়নি (যেমন এর মধ্যে স্টক শেষ): স্টাফ POS-এর পেমেন্ট পেজে দেখে ফেরত দেবে
                $payment->update($paidInfo + ['status' => 'needs_review', 'failure_reason' => Str::limit($reason, 250, '')]);

                return $payment;
            }

            $order->forceFill([
                'payment_method' => $this->posMethod($paidInfo['card_type']),
                'note'           => Str::limit(trim($order->note.' | PAID ONLINE', ' |'), 250, ''),
            ])->save();

            $payment->update($paidInfo + ['status' => 'paid', 'order_id' => $order->id, 'failure_reason' => null]);

            return $payment;
        });
    }

    /** গেটওয়ের card_type থেকে POS-এর "Paid by" মান; ক্যাশ নয়, তাই ক্যাশ রেজিস্টারে ঢোকে না */
    private function posMethod(?string $cardType): string
    {
        $keys = array_keys(Order::PAYMENT_METHODS);
        $t    = strtolower((string) $cardType);

        foreach (['bkash', 'nagad', 'rocket'] as $wallet) {
            if (str_contains($t, $wallet) && in_array($wallet, $keys, true)) {
                return $wallet;
            }
        }
        foreach (['card', 'online', 'bank', 'mobile'] as $k) {
            if (in_array($k, $keys, true)) {
                return $k;
            }
        }
        foreach ($keys as $k) {
            if ($k !== 'cash') {
                return $k;
            }
        }

        return 'cash';
    }
}
