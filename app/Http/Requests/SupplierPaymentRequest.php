<?php

namespace App\Http\Requests;

use App\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'purchase_id' => ['required', Rule::exists('purchases', 'id')->whereNull('deleted_at')],
            'amount'      => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'method'      => ['required', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
            'paid_on'     => ['required', 'date', 'before_or_equal:today'],
            'note'        => ['nullable', 'string', 'max:255'],
        ];
    }
}
