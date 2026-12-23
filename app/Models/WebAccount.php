<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WebAccount extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'password', 'address'];

    protected $hidden = ['password'];

    protected $casts = ['password' => 'hashed'];

    public function addresses()
    {
        return $this->hasMany(WebAddress::class);
    }

    public function tokens()
    {
        return $this->hasMany(WebAccountToken::class);
    }

    /** নতুন টোকেন বানায়; আসল টোকেন শুধু এই একবারই পাওয়া যায়, ডেটাবেসে শুধু hash থাকে */
    public function issueToken(): string
    {
        $plain = Str::random(60);
        $this->tokens()->create(['token_hash' => hash('sha256', $plain)]);

        return $plain;
    }
}
