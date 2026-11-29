<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservationRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        // তারিখ ঠিক না করলে আজ থেকে শুরু; তারিখের ঘর খালি করে খুঁজলে সব দেখায়
        $from = $request->has('from') ? $request->input('from') : now()->toDateString();

        $reservations = Reservation::with(['table', 'customer'])
            ->when($from, fn ($q) => $q->whereDate('reserved_at', '>=', $from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('reserved_at', '<=', $request->input('to')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->input('search').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->orderBy('reserved_at')
            ->paginate(10)
            ->withQueryString();

        return view('reservations.index', compact('reservations', 'from'));
    }

    public function create()
    {
        return view('reservations.create', $this->formData(new Reservation(['guests' => 2, 'status' => 'booked'])));
    }

    public function store(ReservationRequest $request)
    {
        Reservation::create($request->validated() + ['status' => 'booked', 'user_id' => auth()->id()]);

        return redirect()->route('reservations.index')->with('success', 'Reservation booked.');
    }

    public function edit(Reservation $reservation)
    {
        if ($reservation->status !== 'booked') {
            return redirect()->route('reservations.index')
                ->with('error', 'Only a reservation that is still "Booked" can be edited.');
        }

        return view('reservations.edit', $this->formData($reservation));
    }

    public function update(ReservationRequest $request, Reservation $reservation)
    {
        if ($reservation->status !== 'booked') {
            return redirect()->route('reservations.index')
                ->with('error', 'Only a reservation that is still "Booked" can be edited.');
        }

        $reservation->update($request->validated());

        return redirect()->route('reservations.index')->with('success', 'Reservation updated.');
    }

    public function updateStatus(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['seated', 'completed', 'cancelled', 'no_show'])],
        ]);

        $allowed = Reservation::TRANSITIONS[$reservation->status] ?? [];
        if (! in_array($data['status'], $allowed, true)) {
            return back()->with('error', 'This reservation cannot be changed from "'.Reservation::STATUSES[$reservation->status].'" to "'.Reservation::STATUSES[$data['status']].'".');
        }

        DB::transaction(function () use ($reservation, $data): void {
            $reservation->update(['status' => $data['status']]);

            if ($data['status'] === 'seated') {
                RestaurantTable::whereKey($reservation->table_id)->update(['status' => 'occupied']);
            }

            if ($data['status'] === 'completed') {
                // ওই টেবিলে চলমান অর্ডার না থাকলে টেবিল Available
                $open = Order::where('table_id', $reservation->table_id)->where('status', '!=', 'completed')->exists();
                if (! $open) {
                    RestaurantTable::whereKey($reservation->table_id)->update(['status' => 'available']);
                }
            }
        });

        return back()->with('success', 'Reservation marked '.strtolower(Reservation::STATUSES[$data['status']]).'.');
    }

    public function destroy(Reservation $reservation)
    {
        $reservation->delete();

        return redirect()->route('reservations.index')->with('success', 'Reservation deleted.');
    }

    private function formData(Reservation $reservation): array
    {
        return [
            'reservation' => $reservation,
            'tables'      => RestaurantTable::where('is_active', true)->orderBy('name')->get(),
            'customers'   => Customer::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
