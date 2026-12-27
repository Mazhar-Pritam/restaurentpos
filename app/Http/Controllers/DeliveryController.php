<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Rider;
use Illuminate\Http\Request;

/**
 * ডেলিভারি অর্ডারে রাইডার বসানো। নতুন কোনো স্ট্যাটাস নেই: ওয়েবসাইটে Ready = "On the way", Completed = "Delivered"।
 * Delivered করতে বিদ্যমান orders.status রুটই ব্যবহার হয়।
 */
class DeliveryController extends Controller
{
    public function index()
    {
        $orders = Order::where('type', 'delivery')->whereIn('status', ['cooking', 'ready'])
            ->orderBy('id')->get();
        $riders = Rider::active()->orderBy('name')->get();
        $deliveredToday = Order::where('type', 'delivery')->where('status', 'completed')
            ->whereDate('updated_at', today())->count();

        return view('deliveries.index', compact('orders', 'riders', 'deliveredToday'));
    }

    public function assign(Request $request, Order $order)
    {
        abort_unless($order->type === 'delivery', 422, 'Only delivery orders can have a rider.');
        abort_if($order->status === 'completed', 422, 'This order is already delivered.');

        $data = $request->validate(['rider_id' => ['nullable', 'exists:riders,id']]);
        $rider = isset($data['rider_id']) ? Rider::active()->find($data['rider_id']) : null;
        if (isset($data['rider_id']) && ! $rider) {
            return back()->with('error', 'That rider is not active.');
        }

        $order->forceFill([
            'rider_id'          => $rider?->id,
            'rider_assigned_at' => $rider ? now() : null,
        ])->save();

        return back()->with('success', $rider ? $order->order_no.' assigned to '.$rider->name.'.' : $order->order_no.' rider removed.');
    }
}
