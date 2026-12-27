<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Rider;
use Illuminate\Http\Request;

/** রাইডারদের তালিকা। মোছা যায় না (পুরনো ডেলিভারির হিসাব ঠিক রাখতে); বন্ধ করতে Active টিক তুলে দাও। */
class RiderController extends Controller
{
    public function index()
    {
        $riders = Rider::orderByDesc('is_active')->orderBy('name')->get();
        $busy = Order::whereNotNull('rider_id')->whereIn('status', ['cooking', 'ready'])
            ->selectRaw('rider_id, COUNT(*) as c')->groupBy('rider_id')->pluck('c', 'rider_id');

        return view('riders.index', compact('riders', 'busy'));
    }

    public function store(Request $request)
    {
        Rider::create($this->data($request) + ['is_active' => true]);

        return back()->with('success', 'Rider added.');
    }

    public function update(Request $request, Rider $rider)
    {
        $rider->update($this->data($request) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Rider updated.');
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'name'  => ['required', 'string', 'max:80'],
            'phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
        ], ['phone.regex' => 'Enter a valid mobile number (01XXXXXXXXX).']);
    }
}
