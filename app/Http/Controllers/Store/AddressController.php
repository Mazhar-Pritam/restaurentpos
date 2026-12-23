<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\WebAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AddressController extends Controller
{
    private const MAX = 10;

    public function index(Request $request)
    {
        $rows = $request->attributes->get('web_account')->addresses()
            ->orderByDesc('is_default')->orderBy('id')->get()
            ->map(fn ($a) => $this->present($a));

        return response()->json($rows);
    }

    public function store(Request $request)
    {
        $account = $request->attributes->get('web_account');

        if ($account->addresses()->count() >= self::MAX) {
            return response()->json(['message' => 'You can save up to '.self::MAX.' addresses. Delete one first.'], 422);
        }

        $data = $this->validated($request);

        $address = DB::transaction(function () use ($account, $data) {
            // প্রথম ঠিকানা নিজে থেকেই ডিফল্ট
            $makeDefault = ! empty($data['is_default']) || ! $account->addresses()->exists();
            if ($makeDefault) {
                $account->addresses()->update(['is_default' => false]);
            }

            return $account->addresses()->create(array_merge($data, ['is_default' => $makeDefault]));
        });

        return response()->json($this->present($address), 201);
    }

    public function update(Request $request, int $id)
    {
        $account = $request->attributes->get('web_account');
        $address = $account->addresses()->findOrFail($id);   // অন্যের ঠিকানা হলে 404
        $data    = $this->validated($request);

        DB::transaction(function () use ($account, $address, $data) {
            if (! empty($data['is_default'])) {
                $account->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }
            // ডিফল্ট ঠিকানার টিক তুলে দিলেও অন্য একটাকে ডিফল্ট না করা পর্যন্ত এটাই ডিফল্ট থাকে
            $address->update(array_merge($data, ['is_default' => $address->is_default || ! empty($data['is_default'])]));
        });

        return response()->json($this->present($address->fresh()));
    }

    public function destroy(Request $request, int $id)
    {
        $account = $request->attributes->get('web_account');
        $address = $account->addresses()->findOrFail($id);
        $wasDefault = $address->is_default;
        $address->delete();

        // ডিফল্ট মুছলে বাকিদের একটাকে ডিফল্ট করা হয়
        if ($wasDefault) {
            $account->addresses()->orderBy('id')->first()?->update(['is_default' => true]);
        }

        return response()->json(['message' => 'Address deleted.']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'label'            => ['required', 'string', 'max:30'],
            'phone'            => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
            'delivery_zone_id' => ['nullable', Rule::exists('delivery_zones', 'id')->where('is_active', 1)],
            'address'          => ['required', 'string', 'max:150'],
            'is_default'       => ['nullable', 'boolean'],
        ], [
            'phone.regex' => 'Enter a valid mobile number (01XXXXXXXXX).',
        ]);
    }

    private function present(WebAddress $a): array
    {
        return [
            'id'               => $a->id,
            'label'            => $a->label,
            'phone'            => $a->phone,
            'delivery_zone_id' => $a->delivery_zone_id,
            'address'          => $a->address,
            'is_default'       => (bool) $a->is_default,
        ];
    }
}
