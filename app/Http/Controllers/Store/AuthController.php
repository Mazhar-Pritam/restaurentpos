<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\WebAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'phone'    => ['required', 'regex:/^01[3-9][0-9]{8}$/', 'unique:web_accounts,phone'],
            'email'    => ['nullable', 'email', 'max:150', 'unique:web_accounts,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'address'  => ['nullable', 'string', 'max:255'],
        ], [
            'phone.regex'  => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
            'phone.unique' => 'This phone number already has an account. Please log in.',
        ]);

        $account = WebAccount::create($data);

        return response()->json(['token' => $account->issueToken(), 'account' => $account], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'phone'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $account = WebAccount::where('phone', $data['phone'])->first();

        if (! $account || ! Hash::check($data['password'], $account->password)) {
            return response()->json(['message' => 'Phone number or password is wrong.'], 422);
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

    public function update(Request $request)
    {
        $account = $request->attributes->get('web_account');

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['nullable', 'email', 'max:150', Rule::unique('web_accounts', 'email')->ignore($account->id)],
            'address'  => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $account->update($data);

        return response()->json($account->fresh());
    }
}
