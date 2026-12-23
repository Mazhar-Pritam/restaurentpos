<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\StorefrontReservationService as Svc;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(private Svc $service)
    {
    }

    /** কোন কোন সময় খালি: ?date=2026-12-25&guests=4 */
    public function availability(Request $request)
    {
        $data = $request->validate([
            'date'   => ['required', 'date_format:Y-m-d'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.Svc::MAX_GUESTS],
        ]);

        try {
            $slots = $this->service->slots(Carbon::parse($data['date']), (int) $data['guests']);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['slots' => $slots]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date'   => ['required', 'date_format:Y-m-d'],
            'time'   => ['required', 'date_format:H:i'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.Svc::MAX_GUESTS],
            'note'   => ['nullable', 'string', 'max:120'],
            // ইমেইলে খোলা অ্যাকাউন্টে ফোন নেই, তখন বুকিংয়ের সময় ফোন লাগে
            'phone'  => [$request->attributes->get('web_account')->phone ? 'nullable' : 'required', 'regex:/^01[3-9][0-9]{8}$/'],
        ], ['phone.required' => 'Please enter a mobile number so we can reach you about your booking.',
            'phone.regex'    => 'Enter a valid mobile number (01XXXXXXXXX).']);

        try {
            $res = $this->service->book($request->attributes->get('web_account'), $data);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($this->present($res), 201);
    }

    public function index(Request $request)
    {
        $rows = Reservation::with('table')
            ->where('web_account_id', $request->attributes->get('web_account')->id)
            ->orderByDesc('reserved_at')
            ->limit(30)
            ->get()
            ->map(fn ($r) => $this->present($r));

        return response()->json($rows);
    }

    /** শুধু নিজের, এবং শুধু Booked অবস্থায় বাতিল করা যায় */
    public function cancel(Request $request, int $id)
    {
        $res = Reservation::where('web_account_id', $request->attributes->get('web_account')->id)->findOrFail($id);

        if ($res->status !== 'booked') {
            return response()->json(['message' => 'Only a booking that is still waiting can be cancelled.'], 422);
        }

        $res->forceFill(['status' => 'cancelled'])->save();

        return response()->json($this->present($res->load('table')));
    }

    private function present(Reservation $r): array
    {
        return [
            'id'          => $r->id,
            'reserved_at' => Carbon::parse($r->reserved_at)->toIso8601String(),
            'guests'      => (int) $r->guests,
            'status'      => $r->status,
            'table'       => $r->table?->name,
            'note'        => $r->note,
        ];
    }
}
