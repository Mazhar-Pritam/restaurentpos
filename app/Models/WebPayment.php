<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebPayment extends Model
{
    public const STATUSES = [
        'pending'      => 'Pending',
        'paid'         => 'Paid',
        'failed'       => 'Failed',
        'cancelled'    => 'Cancelled',
        'needs_review' => 'Paid, order not placed',
        'refunded'     => 'Refunded',
    ];

    protected $fillable = [
        'web_account_id', 'order_id', 'tran_id', 'amount', 'status', 'payload', 'val_id',
        'bank_tran_id', 'card_type', 'failure_reason', 'admin_note', 'paid_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'amount'  => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(WebAccount::class, 'web_account_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
