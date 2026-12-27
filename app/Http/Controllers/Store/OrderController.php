<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Rider;
use App\Models\WebPayment;
use App\Services\StorefrontPaymentService;
use App\Services\StorefrontOrderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private StorefrontOrderService $service, private StorefrontPaymentService $payments)
    {
    }

    public function store(Request $request)
    {
        $account = $request->attributes->get('web_account');

        $data = $request->validate([
            'type'                 => ['required', Rule::in(['delivery', 'takeaway'])],
            'delivery_phone'       => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
            'delivery_address'     => [Rule::requiredIf(fn () => $request->input('type') === 'delivery'), 'nullable', 'string', 'max:150'],
            'delivery_zone_id'     => [Rule::requiredIf(fn () => $request->input('type') === 'delivery' && StorefrontOrderService::zonesEnabled()),
                'nullable', Rule::exists('delivery_zones', 'id')->where('is_active', 1)],
            'payment'              => ['nullable', Rule::in(['cod', 'online'])],
            'note'                 => ['nullable', 'string', 'max:60'],
            'coupon_code'          => ['nullable', 'string', 'max:30'],
            'items'                => ['required', 'array', 'min:1', 'max:40'],
            'items.*.menu_item_id' => ['required', 'distinct',
                Rule::exists('menu_items', 'id')->where(fn ($q) => $q->whereNull('deleted_at')->where('is_active', 1))],
            'items.*.quantity'     => ['required', 'integer', 'min:1', 'max:50'],
        ], [
            'delivery_phone.regex'      => 'Enter a valid mobile number (01XXXXXXXXX).',
            'delivery_address.required' => 'Please enter your delivery address.',
            'delivery_zone_id.required' => 'Please choose your delivery area.',
            'delivery_zone_id.exists'   => 'That delivery area is no longer available.',
            'items.required'            => 'Your cart is empty.',
            'items.*.menu_item_id.exists' => 'One of the items is no longer available. Please refresh the menu.',
        ]);

        $online = ($data['payment'] ?? 'cod') === 'online';
        unset($data['payment']);

        // অনলাইন পেমেন্ট: অর্ডার এখনই হয় না; গেটওয়ের URL ফেরত যায়, টাকা এলে তবেই অর্ডার তৈরি হয়
        if ($online) {
            try {
                [$payment, $url] = $this->payments->start($account, $data);
            } catch (DomainException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return response()->json(['payment' => 'online', 'redirect_url' => $url, 'tran_id' => $payment->tran_id], 200);
        }

        try {
            $order = $this->service->place($account, $data);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($this->present($order), 201);
    }

    public function index(Request $request)
    {
        $orders = Order::withCount('items')
            ->where('web_account_id', $request->attributes->get('web_account')->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn ($o) => [
                'id'          => $o->id,
                'order_no'    => $o->order_no,
                'type'        => $o->type,
                'status'      => $o->status,
                'total'       => (float) $o->total,
                'items_count' => $o->items_count,
                'created_at'  => $o->created_at->toIso8601String(),
            ]);

        return response()->json($orders);
    }

    public function show(Request $request, int $id)
    {
        // শুধু নিজের অর্ডার দেখা যাবে; অন্যের হলে 404
        $order = Order::with('items')
            ->where('web_account_id', $request->attributes->get('web_account')->id)
            ->findOrFail($id);

        return response()->json($this->present($order));
    }

    private function present(Order $o): array
    {
        return [
            'id'               => $o->id,
            'order_no'         => $o->order_no,
            'type'             => $o->type,
            'status'           => $o->status,
            'subtotal'         => (float) $o->subtotal,
            'discount_amount'  => (float) $o->discount_amount,
            'coupon_code'      => $o->coupon_code,
            'vat_amount'       => (float) $o->vat_amount,
            'delivery_fee'     => (float) $o->delivery_fee,
            'total'            => (float) $o->total,
            'payment_method'   => $o->payment_method,
            'paid_online'      => WebPayment::where('order_id', $o->id)->where('status', 'paid')->exists(),
            'delivery_phone'   => $o->delivery_phone,
            'delivery_address' => $o->delivery_address,
            'delivery_zone'    => $o->delivery_zone,
            // রাইডার শুধু খাবার রওনা দেওয়ার পর (Ready) থেকে ডেলিভারি পর্যন্ত কাস্টমারকে দেখানো হয়
            'rider'            => ($o->type === 'delivery' && $o->status === 'ready' && $o->rider_id && ($r = Rider::find($o->rider_id)))
                ? ['name' => $r->name, 'phone' => $r->phone] : null,
            'created_at'       => $o->created_at->toIso8601String(),
            'items'            => $o->items->map(fn ($i) => [
                'name'       => $i->item_name,
                'quantity'   => $i->quantity,
                'unit_price' => (float) $i->unit_price,
                'line_total' => (float) $i->line_total,
            ])->values(),
        ];
    }
}
