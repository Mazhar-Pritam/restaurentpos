<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeliveryZoneRequest;
use App\Models\DeliveryZone;

/** ডেলিভারি জোন: মুছতে দেওয়া হয় না (পুরনো অর্ডারের হিসাব ঠিক রাখতে); বন্ধ করতে Active টিক তুলে দাও */
class DeliveryZoneController extends Controller
{
    public function index()
    {
        return view('delivery_zones.index', [
            'zones' => DeliveryZone::orderByDesc('is_active')->orderBy('sort')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('delivery_zones.create', ['zone' => new DeliveryZone(['is_active' => true, 'sort' => 0, 'min_order' => 0])]);
    }

    public function store(DeliveryZoneRequest $request)
    {
        DeliveryZone::create($request->validated());

        return redirect()->route('delivery-zones.index')->with('success', 'Delivery zone saved.');
    }

    public function edit(DeliveryZone $delivery_zone)
    {
        return view('delivery_zones.edit', ['zone' => $delivery_zone]);
    }

    public function update(DeliveryZoneRequest $request, DeliveryZone $delivery_zone)
    {
        $delivery_zone->update($request->validated());

        return redirect()->route('delivery-zones.index')->with('success', 'Delivery zone updated.');
    }
}
