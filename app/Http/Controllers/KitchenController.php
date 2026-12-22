<?php

namespace App\Http\Controllers;

use App\Models\Order;

class KitchenController extends Controller
{
    /** কিচেন ডিসপ্লে: চলমান (cooking) ও তৈরি (ready) অর্ডার, পুরনোটা আগে */
    public function index()
    {
        $orders = Order::with(['items', 'table'])
            ->whereIn('status', ['cooking', 'ready'])
            ->orderBy('created_at')
            ->get();

        return view('kitchen.index', [
            'cooking' => $orders->where('status', 'cooking')->values(),
            'ready'   => $orders->where('status', 'ready')->values(),
        ]);
    }
}
