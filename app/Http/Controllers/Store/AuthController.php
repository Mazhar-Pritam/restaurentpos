<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\WebAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    private const PHONE = '/^01[3-9][0-9]{8}$/';

    /** ফোন বা ইমেইল, যেকোনো একটা (বা দুটোই) দিয়ে অ্যাকাউন্ট খোলা যায় */
    public function register(Request $request)
    {
        $request->merge($this->clean($request));

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'phone'    => ['nullable', 'required_without:email', 'regex:'.self::PHONE, 'unique:web_accounts,phone'],
            'email'    => ['nullable', 'required_without:phone', 'email', 'max:150', 'unique:web_accounts,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'phone.required_without' => 'Enter a mobile number or an email address.',
            'email.required_without' => 'Enter a mobile number or an email address.',
            'phone.regex'            => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
            'phone.unique'           => 'This phone number already has an account. Please log in.',
            'email.unique'           => 'This email already has an account. Please log in.',
        ]);

        $account = WebAccount::create($data);

        return response()->json(['token' => $account->issueToken(), 'account' => $account], 201);
    }

    /** login = মোবাইল নম্বর অথবা ইমেইল (পুরনো ক্লায়েন্টের জন্য phone ফিল্ডও চলে) */
    public function login(Request $request)
    {
        $data = $request->validate([
            'login'    => ['required_without:phone', 'nullable', 'string', 'max:150'],
            'phone'    => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $id    = trim($data['login'] ?? $data['phone'] ?? '');
        $query = str_contains($id, '@')
            ? WebAccount::where('email', strtolower($id))
            : WebAccount::where('phone', $id);

        $account = $query->first();

        if (! $account || ! Hash::check($data['password'], $account->password)) {
            return response()->json(['message' => 'Phone/email or password is wrong.'], 422);
        }

        return response()->json(['token' => $account->issueToken(), 'account' => $account]);
    }

    public function logout(Request $request)
    {
        $request->attributes->get('web_token')->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        return response()->json($request->attributes->get('web_account'));
    }

    /**
     * নাম, ইমেইল, ফোন বদল। ফোন ও ইমেইল দুটোই লগইনের পরিচয়, তাই এদের যেকোনোটা বদলাতে বর্তমান পাসওয়ার্ড লাগে
     * (কেউ খোলা অবস্থায় পেয়ে অ্যাকাউন্ট দখল করতে না পারে)। অন্তত একটা ফোন বা ইমেইল থাকতেই হবে।
     */
    public function update(Request $request)
    {
        $account = $request->attributes->get('web_account');
        $request->merge($this->clean($request));

        $data = $request->validate([
            'name'             => ['required', 'string', 'max:100'],
            'email'            => ['nullable', 'required_without:phone', 'email', 'max:150', Rule::unique('web_accounts', 'email')->ignore($account->id)],
            'phone'            => ['nullable', 'required_without:email', 'regex:'.self::PHONE, Rule::unique('web_accounts', 'phone')->ignore($account->id)],
            'current_password' => ['nullable', 'string'],
        ], [
            'phone.required_without' => 'Keep at least a mobile number or an email.',
            'email.required_without' => 'Keep at least a mobile number or an email.',
            'phone.regex'            => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
            'phone.unique'           => 'Another account already uses this phone number.',
            'email.unique'           => 'Another account already uses this email.',
        ]);

        $changed = ($data['phone'] ?? null) !== $account->phone || ($data['email'] ?? null) !== $account->email;

        if ($changed && (empty($data['current_password']) || ! Hash::check($data['current_password'], $account->password))) {
            return response()->json([
                'message' => 'To change your phone or email, enter your current password.',
                'errors'  => ['current_password' => ['Current password is required and must be correct.']],
            ], 422);
        }

        $account->update([
            'name'  => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
        ]);

        return response()->json($account->fresh());
    }

    /** পাসওয়ার্ড বদল: বর্তমান পাসওয়ার্ড লাগে, আর অন্য সব ডিভাইসে লগআউট হয়ে যায় */
    public function password(Request $request)
    {
        $account = $request->attributes->get('web_account');
        $token   = $request->attributes->get('web_token');

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $account->password)) {
            return response()->json([
                'message' => 'Your current password is wrong.',
                'errors'  => ['current_password' => ['Your current password is wrong.']],
            ], 422);
        }

        $account->update(['password' => $data['password']]);
        $account->tokens()->where('id', '!=', $token->id)->delete();

        return response()->json(['message' => 'Password changed. Other devices were logged out.']);
    }

    /** ফাঁকা স্ট্রিং null হয়, ইমেইল ছোট হাতের অক্ষরে সাজানো হয় (A@x.com আর a@x.com একই) */
    private function clean(Request $request): array
    {
        $phone = trim((string) $request->input('phone', ''));
        $email = strtolower(trim((string) $request->input('email', '')));

        return ['phone' => $phone !== '' ? $phone : null, 'email' => $email !== '' ? $email : null];
    }
}
