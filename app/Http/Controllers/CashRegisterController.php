<?php

namespace App\Http\Controllers;

use App\Models\CashRegisterSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashRegisterController extends Controller
{
    public function index()
    {
        $current = CashRegisterSession::where('status', 'open')->with('opener')->latest('id')->first();

        return view('cash_register.index', [
            'current'  => $current,
            'summary'  => $current?->summary(),
            'sessions' => CashRegisterSession::where('status', 'closed')->with(['opener', 'closer'])
                ->orderByDesc('closed_at')->paginate(10),
        ]);
    }

    public function open()
    {
        if (CashRegisterSession::where('status', 'open')->exists()) {
            return redirect()->route('cash-register.index')->with('error', 'A register is already open. Close it first.');
        }

        // আগের বন্ধ সেশনের গণনা-করা ক্যাশ ডিফল্ট হিসেবে বসে
        $suggested = CashRegisterSession::where('status', 'closed')->latest('closed_at')->value('counted_cash');

        return view('cash_register.open', ['suggested' => $suggested]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        DB::transaction(function () use ($data): void {
            if (CashRegisterSession::where('status', 'open')->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['opening_cash' => 'A register is already open. Close it first.']);
            }

            CashRegisterSession::create([
                'status'       => 'open',
                'opened_at'    => now(),
                'opening_cash' => round((float) $data['opening_cash'], 2),
                'opened_by'    => auth()->id(),
            ]);
        });

        return redirect()->route('cash-register.index')->with('success', 'Register opened.');
    }

    public function closeForm(CashRegisterSession $registerSession)
    {
        if (! $registerSession->isOpen()) {
            return redirect()->route('cash-register.show', $registerSession);
        }

        return view('cash_register.close', [
            'session' => $registerSession,
            'summary' => $registerSession->summary(),
        ]);
    }

    public function close(Request $request, CashRegisterSession $registerSession)
    {
        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'note'         => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $registerSession): void {
            $session = CashRegisterSession::whereKey($registerSession->id)->lockForUpdate()->firstOrFail();

            if (! $session->isOpen()) {
                throw ValidationException::withMessages(['counted_cash' => 'This register is already closed.']);
            }

            $closedAt = now();
            $calc     = CashRegisterSession::compute($session->opened_at, $closedAt, (float) $session->opening_cash);
            $counted  = round((float) $data['counted_cash'], 2);
            $diff     = round($counted - $calc['expected_cash'], 2);

            if (abs($diff) > 0.004 && trim((string) ($data['note'] ?? '')) === '') {
                throw ValidationException::withMessages(['note' => 'The counted cash does not match. Please write a note explaining the difference.']);
            }

            $session->update($calc + [
                'status'       => 'closed',
                'closed_at'    => $closedAt,
                'counted_cash' => $counted,
                'difference'   => $diff,
                'closed_by'    => auth()->id(),
                'note'         => $data['note'] ?? null,
            ]);
        });

        return redirect()->route('cash-register.show', $registerSession)->with('success', 'Register closed.');
    }

    public function show(CashRegisterSession $registerSession)
    {
        $registerSession->load(['opener', 'closer']);

        return view('cash_register.show', [
            'session' => $registerSession,
            'summary' => $registerSession->summary(),
        ]);
    }
}
