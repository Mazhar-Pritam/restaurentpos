<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CashRegisterSession extends Model
{
    protected $fillable = [
        'status', 'opened_at', 'opening_cash', 'opened_by', 'closed_at', 'cash_sales', 'cash_refunds',
        'cash_expenses', 'cash_supplier_payments', 'expected_cash', 'counted_cash', 'difference', 'closed_by', 'note',
    ];

    protected $casts = [
        'opened_at'     => 'datetime',
        'closed_at'     => 'datetime',
        'opening_cash'  => 'decimal:2',
        'cash_sales'    => 'decimal:2',
        'cash_refunds'  => 'decimal:2',
        'cash_expenses' => 'decimal:2',
        'cash_supplier_payments' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'counted_cash'  => 'decimal:2',
        'difference'    => 'decimal:2',
    ];

    public function opener()
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /**
     * এই সেশনের সময়ে (খোলা থেকে বন্ধ/এখন) ক্যাশ কত ঢুকল ও বেরোল।
     * বন্ধ সেশনে জমা করা সংখ্যাই দেখানো হয়।
     */
    public function summary(): array
    {
        if (! $this->isOpen()) {
            return [
                'cash_sales'    => (float) $this->cash_sales,
                'cash_refunds'  => (float) $this->cash_refunds,
                'cash_expenses' => (float) $this->cash_expenses,
                'cash_supplier_payments' => (float) $this->cash_supplier_payments,
                'expected_cash' => (float) $this->expected_cash,
            ];
        }

        return self::compute($this->opened_at, now(), (float) $this->opening_cash);
    }

    public static function compute(Carbon $from, Carbon $to, float $opening): array
    {
        $sales = (float) Order::where('payment_method', 'cash')
            ->whereBetween('created_at', [$from, $to])->sum('total');

        $refunds = (float) SalesReturn::where('refund_method', 'cash')
            ->whereBetween('created_at', [$from, $to])->sum('refund_amount');

        $expenses = (float) Expense::where('payment_method', 'cash')
            ->whereBetween('created_at', [$from, $to])->sum('amount');

        $supplier = (float) SupplierPayment::where('method', 'cash')
            ->whereBetween('created_at', [$from, $to])->sum('amount');

        return [
            'cash_sales'    => round($sales, 2),
            'cash_refunds'  => round($refunds, 2),
            'cash_expenses' => round($expenses, 2),
            'cash_supplier_payments' => round($supplier, 2),
            'expected_cash' => round($opening + $sales - $refunds - $expenses - $supplier, 2),
        ];
    }
}
