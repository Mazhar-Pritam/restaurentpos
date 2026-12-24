<?php

namespace App\Services;

use App\Models\WebAccount;
use App\Models\WebPayment;
use DomainException;
use Illuminate\Support\Facades\Http;
use Throwable;

/** SSLCommerz-এর সাথে কথা বলার একমাত্র জায়গা: সেশন খোলা ও লেনদেন যাচাই */
class SslCommerzService
{
    public function enabled(): bool
    {
        return filled(config('sslcommerz.store_id')) && filled(config('sslcommerz.store_password'));
    }

    private function base(): string
    {
        return config('sslcommerz.sandbox') ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
    }

    /** পেমেন্ট পেজের URL ফেরত দেয় */
    public function createSession(WebPayment $payment, WebAccount $account, array $data): string
    {
        $payload = [
            'store_id'         => config('sslcommerz.store_id'),
            'store_passwd'     => config('sslcommerz.store_password'),
            'total_amount'     => number_format((float) $payment->amount, 2, '.', ''),
            'currency'         => 'BDT',
            'tran_id'          => $payment->tran_id,
            'success_url'      => route('store.payment.success'),
            'fail_url'         => route('store.payment.fail'),
            'cancel_url'       => route('store.payment.cancel'),
            'ipn_url'          => route('store.payment.ipn'),
            'cus_name'         => $account->name ?: 'Customer',
            'cus_email'        => $account->email ?: 'customer@example.com',   // গেটওয়ে ইমেইল চায়; না থাকলে ফাঁকা মান
            'cus_add1'         => $data['delivery_address'] ?? 'Pickup',
            'cus_city'         => 'Chattogram',
            'cus_country'      => 'Bangladesh',
            'cus_phone'        => $data['delivery_phone'],
            'shipping_method'  => 'NO',
            'product_name'     => 'Food order',
            'product_category' => 'Food',
            'product_profile'  => 'general',
        ];

        try {
            $res = Http::asForm()->timeout(30)->post($this->base().'/gwprocess/v4/api.php', $payload)->json();
        } catch (Throwable $e) {
            report($e);
            throw new DomainException('Could not reach the payment gateway. Please try again.');
        }

        if (($res['status'] ?? null) !== 'SUCCESS' || empty($res['GatewayPageURL'])) {
            report(new \RuntimeException('SSLCommerz session failed: '.($res['failedreason'] ?? 'unknown')));
            throw new DomainException('The payment gateway refused the request. Please try again or choose cash on delivery.');
        }

        return $res['GatewayPageURL'];
    }

    /** callback-এর ডাটা বিশ্বাস করা যায় না; val_id দিয়ে গেটওয়েকে সরাসরি জিজ্ঞেস করা হয় */
    public function validate(string $valId): ?array
    {
        try {
            $res = Http::timeout(30)->get($this->base().'/validator/api/validationserverAPI.php', [
                'val_id'       => $valId,
                'store_id'     => config('sslcommerz.store_id'),
                'store_passwd' => config('sslcommerz.store_password'),
                'format'       => 'json',
            ])->json();
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return is_array($res) ? $res : null;
    }
}
