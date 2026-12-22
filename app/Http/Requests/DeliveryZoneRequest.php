<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'      => ['required', 'string', 'max:80'],
            'fee'       => ['required', 'numeric', 'min:0', 'max:99999'],
            'min_order' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'free_over' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'sort'      => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if ($key === null) {
            $data['min_order'] = $data['min_order'] ?? 0;
            $data['sort']      = $data['sort'] ?? 0;
        }

        return $data;
    }
}
