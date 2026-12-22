<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebAccountToken extends Model
{
    protected $fillable = ['web_account_id', 'token_hash', 'last_used_at'];

    protected $casts = ['last_used_at' => 'datetime'];

    public function account()
    {
        return $this->belongsTo(WebAccount::class, 'web_account_id');
    }
}
