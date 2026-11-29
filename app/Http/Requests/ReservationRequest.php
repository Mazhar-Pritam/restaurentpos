<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $reservedAt = ['required', 'date'];

        // নতুন বুকিংয়ে অতীতের সময় নয় (১৫ মিনিট ছাড় দেওয়া আছে)
        if ($this->isMethod('post')) {
            $reservedAt[] = 'after:'.now()->subMinutes(15)->format('Y-m-d H:i:s');
        }

        return [
            'table_id'    => ['required', Rule::exists('restaurant_tables', 'id')->where(fn ($q) => $q->whereNull('deleted_at')->where('is_active', 1))],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'name'        => ['required', 'string', 'max:255'],
            'phone'       => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{5,30}$/'],
            'guests'      => ['required', 'integer', 'min:1', 'max:100'],
            'reserved_at' => $reservedAt,
            'note'        => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'table_id.required'  => 'Please choose a table.',
            'reserved_at.after'  => 'The reservation time cannot be in the past.',
            'phone.regex'        => 'Phone number may contain digits, spaces, + and - only.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v): void {
            if ($v->errors()->hasAny(['table_id', 'reserved_at', 'guests'])) {
                return;
            }

            $table = RestaurantTable::find($this->input('table_id'));
            if ($table && (int) $this->input('guests') > (int) $table->capacity) {
                $v->errors()->add('guests', 'Table '.$table->name.' seats only '.$table->capacity.' guests.');
            }

            $at   = Carbon::parse($this->input('reserved_at'));
            $slot = Reservation::SLOT_MINUTES;
            $current = $this->route('reservation');

            $clash = Reservation::where('table_id', $this->input('table_id'))
                ->whereIn('status', ['booked', 'seated'])
                ->where('reserved_at', '>', $at->copy()->subMinutes($slot))
                ->where('reserved_at', '<', $at->copy()->addMinutes($slot))
                ->when($current, fn ($q) => $q->where('id', '!=', $current->id))
                ->exists();

            if ($clash) {
                $v->errors()->add('table_id', 'This table already has a booking around that time (each booking holds a table for '.$slot.' minutes).');
            }
        });
    }
}
