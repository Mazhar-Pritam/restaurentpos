<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** টপবারের সার্চ: শুধু ইউজারের দেখার অনুমতি আছে এমন জায়গায় খোঁজে */
    public function index(Request $request)
    {
        $q    = trim((string) $request->input('q'));
        $user = $request->user();
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

        $results = [];

        if (mb_strlen($q) >= 2) {
            if ($user->can('orders.view')) {
                $results['Orders'] = Order::where('order_no', 'like', $like)->orderByDesc('id')->limit(8)->get()
                    ->map(fn ($o) => ['title' => $o->order_no, 'sub' => $o->created_at->format('d M Y, h:i A').' · ৳'.number_format($o->total, 2), 'url' => route('orders.show', $o)]);
            }
            if ($user->can('menu_items.view')) {
                $results['Menu items'] = MenuItem::where('name', 'like', $like)->orderBy('name')->limit(8)->get()
                    ->map(fn ($m) => ['title' => $m->name, 'sub' => '৳'.number_format($m->price, 2), 'url' => url('menu').'?search='.urlencode($m->name)]);
            }
            if ($user->can('tables.view')) {
                $results['Tables'] = RestaurantTable::where('name', 'like', $like)->orderBy('name')->limit(8)->get()
                    ->map(fn ($t) => ['title' => $t->name, 'sub' => ucfirst($t->status).' · '.$t->capacity.' seats', 'url' => url('tables')]);
            }
            if ($user->can('ingredients.view')) {
                $results['Ingredients'] = Ingredient::where('name', 'like', $like)->orderBy('name')->limit(8)->get()
                    ->map(fn ($i) => ['title' => $i->name, 'sub' => rtrim(rtrim(number_format($i->stock_quantity, 3, '.', ''), '0'), '.').' '.$i->unit.' in stock', 'url' => url('inventory').'?search='.urlencode($i->name)]);
            }
            if ($user->can('customers.view')) {
                $results['Customers'] = Customer::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like))
                    ->orderBy('name')->limit(8)->get()
                    ->map(fn ($c) => ['title' => $c->name, 'sub' => $c->phone, 'url' => url('customers').'?search='.urlencode($c->name)]);
            }
            if ($user->can('suppliers.view')) {
                $results['Suppliers'] = Supplier::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like))
                    ->orderBy('name')->limit(8)->get()
                    ->map(fn ($s) => ['title' => $s->name, 'sub' => $s->phone, 'url' => url('suppliers').'?search='.urlencode($s->name)]);
            }

            $results = array_filter($results, fn ($rows) => $rows->isNotEmpty());
        }

        return view('search.index', ['q' => $q, 'results' => $results, 'tooShort' => mb_strlen($q) < 2]);
    }
}
