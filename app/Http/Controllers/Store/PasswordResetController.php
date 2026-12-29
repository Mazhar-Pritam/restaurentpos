<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\WebAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** পাসওয়ার্ড ভুলে গেলে ইমেইলে একবার-ব্যবহারযোগ্য লিংক। শুধু ইমেইল থাকা অ্যাকাউন্টে কাজ করে। */
class PasswordResetController extends Controller
{
    public function forgot(Request $request)
    {
        $data  = $request->validate(['email' => ['required', 'email', 'max:150']]);
        $email = strtolower(trim($data['email']));

        $account = WebAccount::where('email', $email)->first();

        if ($account) {
            $plain = Str::random(64);
            DB::table('web_password_resets')->where('email', $email)->delete();   // পুরনো লিংক বাতিল
            DB::table('web_password_resets')->insert([
                'email'      => $email,
                'token_hash' => hash('sha256', $plain),
                'expires_at' => now()->addMinutes(config('storefront.reset_minutes', 60)),
                'created_at' => now(),
            ]);

            $link = config('storefront.url').'/reset-password?'.http_build_query(['token' => $plain, 'email' => $email]);
            $name = e($account->name);
            $mins = (int) config('storefront.reset_minutes', 60);

            try {
                Mail::html(
                    "<p>Hi {$name},</p><p>We got a request to reset your password. Click the link below to choose a new one. It works once and expires in {$mins} minutes.</p>"
                    ."<p><a href=\"{$link}\">Reset my password</a></p><p>If you did not ask for this, you can ignore this email.</p>",
                    fn ($m) => $m->to($email)->subject('Reset your password')
                );
            } catch (Throwable $e) {
                report($e);   // মেইল না গেলেও গ্রাহককে একই উত্তর দেওয়া হয়
            }
        }

        // অ্যাকাউন্ট আছে কি না বাইরে থেকে বোঝা যাবে না
        return response()->json(['message' => 'If an account with that email exists, we have sent a reset link. Please check your inbox.']);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email', 'max:150'],
            'token'    => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ]);
        $email = strtolower(trim($data['email']));

        $row = DB::table('web_password_resets')
            ->where('email', $email)
            ->where('token_hash', hash('sha256', $data['token']))
            ->where('expires_at', '>', now())
            ->first();
        $account = $row ? WebAccount::where('email', $email)->first() : null;

        if (! $account) {
            return response()->json(['message' => 'This reset link is invalid or has expired. Please request a new one.'], 422);
        }

        DB::transaction(function () use ($account, $email, $data) {
            $account->update(['password' => $data['password']]);
            $account->tokens()->delete();                                     // সব ডিভাইস থেকে লগআউট
            DB::table('web_password_resets')->where('email', $email)->delete(); // লিংক একবারই চলে
        });

        return response()->json(['message' => 'Your password has been changed. You can log in now.']);
    }
}
