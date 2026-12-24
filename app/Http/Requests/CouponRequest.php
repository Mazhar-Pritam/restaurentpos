<?php

namespace App\Http\Requests;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code'             => strtoupper(trim((string) $this->input('code'))),
            'first_order_only' => $this->boolean('first_order_only'),
            'is_active'        => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('coupon')?->id;

        return [
            'code'           => ['required', 'regex:/^[A-Z0-9_-]{3,30}$/', Rule::unique('coupons', 'code')->ignore($id)],
            'description'    => ['nullable', 'string', 'max:120'],
            'type'           => ['required', Rule::in(array_keys(Coupon::TYPES))],
            'value'          => ['required', 'numeric', 'gt:0', 'max:999999', $this->input('type') === 'percent' ? 'max:100' : 'max:999999'],
            'max_discount'   => ['nullable', 'numeric', 'gt:0', 'max:999999'],
            'min_order'      => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'applies_to'     => ['required', Rule::in(array_keys(Coupon::APPLIES_TO))],
            'starts_at'      => ['nullable', 'date'],
            'expires_at'     => ['nullable', 'date', 'after:starts_at'],
            'usage_limit'    => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'first_order_only' => ['boolean'],
            'is_active'      => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex'         => 'Use 3–30 letters, numbers, - or _ (no spaces).',
            'code.unique'        => 'This code already exists.',
            'expires_at.after'   => 'The end date must be after the start date.',
        ];
    }

    public function validated($key = null, $default = null)
    {
        $d = parent::validated($key, $default);
        if ($key === null) {
            $d['min_order']    = $d['min_order'] ?? 0;
            // সর্বোচ্চ ছাড় শুধু % কুপনে অর্থবহ
            if (($d['type'] ?? null) !== 'percent') {
                $d['max_discount'] = null;
            }
        }

        return $d;
    }
}
