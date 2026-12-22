<?php

namespace App\Http\Middleware;

use App\Models\WebAccountToken;
use Closure;
use Illuminate\Http\Request;

/** Authorization: Bearer <token> দিয়ে ওয়েবসাইটের কাস্টমার চেনে (স্টাফের session থেকে সম্পূর্ণ আলাদা) */
class AuthenticateWebAccount
{
    public function handle(Request $request, Closure $next)
    {
        $plain = $request->bearerToken();

        $token = $plain
            ? WebAccountToken::with('account')->where('token_hash', hash('sha256', $plain))->first()
            : null;

        if (! $token || ! $token->account) {
            return response()->json(['message' => 'Please log in to continue.'], 401);
        }

        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinutes(5))) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        $request->attributes->set('web_account', $token->account);
        $request->attributes->set('web_token', $token);

        return $next($request);
    }
}
