<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebAddress extends Model
{
    protected $fillable = ['web_account_id', 'label', 'phone', 'delivery_zone_id', 'address', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function zone()
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }
}
