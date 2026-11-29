<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model
{
    use HasFactory, SoftDeletes;

    // একটা বুকিং টেবিলটা কত মিনিট আটকে রাখে (একই টেবিলে এর মধ্যে আরেকটা বুকিং হবে না)
    public const SLOT_MINUTES = 90;

    public const STATUSES = [
        'booked'    => 'Booked',
        'seated'    => 'Seated',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'no_show'   => 'No-show',
    ];

    // কোন স্ট্যাটাস থেকে কোন স্ট্যাটাসে যাওয়া যায়
    public const TRANSITIONS = [
        'booked' => ['seated', 'cancelled', 'no_show'],
        'seated' => ['completed'],
    ];

    protected $fillable = ['table_id', 'customer_id', 'name', 'phone', 'guests', 'reserved_at', 'status', 'note', 'user_id'];

    protected $casts = [
        'reserved_at' => 'datetime',
        'guests'      => 'integer',
    ];

    public function table()
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id')->withTrashed();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
