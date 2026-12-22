<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $fillable = ['name', 'fee', 'min_order', 'free_over', 'is_active', 'sort'];

    protected $casts = [
        'fee'       => 'decimal:2',
        'min_order' => 'decimal:2',
        'free_over' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('name');
    }

    /** এই সাবটোটালে ডেলিভারি চার্জ কত */
    public function feeFor(float $subtotal): float
    {
        if ($this->free_over !== null && $subtotal >= (float) $this->free_over) {
            return 0.0;
        }

        return (float) $this->fee;
    }
}
