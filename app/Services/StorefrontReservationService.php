<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\Setting;
use App\Models\WebAccount;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ওয়েবসাইট থেকে টেবিল বুকিং। নিয়ম POS-এর Reservations-এর মতোই:
 * টেবিলে জায়গা থাকতে হবে, এবং একই টেবিলে আগে-পরে ৯০ মিনিটের মধ্যে অন্য বুকিং থাকা চলবে না।
 * টেবিল ক্যাশিয়ার/স্টাফ ঠিক করেন না, সিস্টেম নিজে সবচেয়ে ছোট উপযুক্ত খালি টেবিলটা বেছে নেয়।
 */
class StorefrontReservationService
{
    public const SLOT = 90;          // মিনিট: একটা বুকিং কতক্ষণ টেবিল আটকায়
    public const STEP = 30;          // মিনিট: সময়ের ধাপ
    public const LEAD = 60;          // মিনিট: কমপক্ষে এত আগে বুকিং দিতে হবে
    public const MAX_DAYS = 30;      // কত দিন আগে পর্যন্ত বুকিং
    public const MAX_GUESTS = 20;

    public static function open(): string
    {
        return Setting::get('open_time', '11:00');
    }

    public static function close(): string
    {
        return Setting::get('close_time', '22:00');
    }

    /** টেবিলের বসার সংখ্যার কলামের নাম (প্রজেক্টে capacity বা seats যেটাই থাকুক) */
    private function capacityColumn(): ?string
    {
        foreach (['capacity', 'seats', 'seat_count', 'guests'] as $col) {
            if (Schema::hasColumn('restaurant_tables', $col)) {
                return $col;
            }
        }

        return null;
    }

    private function tablesFor(int $guests): Collection
    {
        $col = $this->capacityColumn();

        return RestaurantTable::where('is_active', true)->get()
            ->filter(fn ($t) => $col === null || (int) $t->{$col} >= $guests)
            ->sortBy(fn ($t) => $col ? (int) $t->{$col} : 0)   // ছোট টেবিল আগে, বড়গুলো বড় দলের জন্য থাকে
            ->values();
    }

    private function bookingsAround(Carbon $from, Carbon $to, Collection $tableIds): Collection
    {
        return Reservation::whereIn('table_id', $tableIds)
            ->whereIn('status', ['booked', 'seated'])
            ->whereBetween('reserved_at', [$from->copy()->subMinutes(self::SLOT), $to->copy()->addMinutes(self::SLOT)])
            ->get(['id', 'table_id', 'reserved_at'])
            ->groupBy('table_id');
    }

    private function isFree($bookings, int $tableId, Carbon $at): bool
    {
        foreach ($bookings->get($tableId, collect()) as $b) {
            if (abs(Carbon::parse($b->reserved_at)->diffInMinutes($at, false)) < self::SLOT) {
                return false;
            }
        }

        return true;
    }

    public function earliest(): Carbon
    {
        return now()->addMinutes(self::LEAD);
    }

    public function validateDate(Carbon $date): void
    {
        if ($date->lt(now()->startOfDay()) || $date->gt(now()->addDays(self::MAX_DAYS)->endOfDay())) {
            throw new DomainException('Please choose a date within the next '.self::MAX_DAYS.' days.');
        }
    }

    /** [['time' => '12:30', 'available' => true], ...] */
    public function slots(Carbon $date, int $guests): array
    {
        $this->validateDate($date);

        $tables = $this->tablesFor($guests);
        $start  = Carbon::parse($date->toDateString().' '.self::open());
        $last   = Carbon::parse($date->toDateString().' '.self::close())->subMinutes(self::SLOT);
        $min    = $this->earliest();

        $bookings = $tables->isEmpty()
            ? collect()
            : $this->bookingsAround($start, $last, $tables->pluck('id'));

        $out = [];
        for ($t = $start->copy(); $t->lte($last); $t->addMinutes(self::STEP)) {
            $ok = $t->gte($min) && $tables->contains(fn ($tb) => $this->isFree($bookings, $tb->id, $t));
            $out[] = ['time' => $t->format('H:i'), 'available' => $ok];
        }

        return $out;
    }

    public function book(WebAccount $account, array $data): Reservation
    {
        return DB::transaction(function () use ($account, $data) {
            $at = Carbon::parse($data['date'].' '.$data['time']);
            $this->validateDate($at);

            $start = Carbon::parse($at->toDateString().' '.self::open());
            $last  = Carbon::parse($at->toDateString().' '.self::close())->subMinutes(self::SLOT);
            if ($at->lt($start) || $at->gt($last) || $at->minute % self::STEP !== 0) {
                throw new DomainException('Please pick a time between '.$start->format('h:i A').' and '.$last->format('h:i A').'.');
            }
            if ($at->lt($this->earliest())) {
                throw new DomainException('Bookings need at least '.self::LEAD.' minutes notice.');
            }

            // একই সময়ে দুজন একই টেবিল না পায়, তাই টেবিলগুলো লক করে দেখা হয়
            $col = $this->capacityColumn();
            RestaurantTable::where('is_active', true)->lockForUpdate()->get();
            $tables   = $this->tablesFor((int) $data['guests']);
            $bookings = $tables->isEmpty() ? collect() : $this->bookingsAround($at, $at, $tables->pluck('id'));
            $table    = $tables->first(fn ($tb) => $this->isFree($bookings, $tb->id, $at));

            if (! $table) {
                throw new DomainException('Sorry, no table is free for '.$data['guests'].' guests at that time. Please try another time.');
            }

            $res = new Reservation();
            $res->forceFill([
                'table_id'       => $table->id,
                'customer_id'    => null,
                'web_account_id' => $account->id,
                'name'           => $account->name,
                'phone'          => $data['phone'] ?? $account->phone,
                'guests'         => (int) $data['guests'],
                'reserved_at'    => $at,
                'status'         => 'booked',
                'note'           => $data['note'] ?? null,
                'user_id'        => null,
            ])->save();

            return $res->load('table');
        });
    }
}
