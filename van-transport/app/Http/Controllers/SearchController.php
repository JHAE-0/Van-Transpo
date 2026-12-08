<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Stop;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $timezone = 'Asia/Manila';
        $today = now()->setTimezone($timezone)->startOfDay();
        $maxDays = config('transport.max_days_ahead', 7);
        $maxDate = $today->copy()->addDays($maxDays);

        $selectedDateStr = $request->query('date', $today->toDateString());
        try {
            $selectedDate = Carbon::parse($selectedDateStr, $timezone)->startOfDay();
            if ($selectedDate->isBefore($today) || $selectedDate->isAfter($maxDate)) {
                $selectedDate = $today->copy();
            }
        } catch (\Throwable $e) {
            $selectedDate = $today->copy();
        }

        $dateStr = $selectedDate->toDateString();
        $isoWeekday = (int) $selectedDate->format('N');
        $destination = trim((string) $request->query('destination', ''));
        $stopId = $request->query('stop_id');
        $stopId = is_numeric($stopId) ? (int) $stopId : null;
        $timeSlot = (string) $request->query('time_slot', '');
        if (! in_array($timeSlot, ['morning', 'afternoon', 'evening'], true)) {
            $timeSlot = '';
        }

        $query = Trip::with(['stop', 'destinationRecord', 'operatingDays'])
            ->where('is_active', true)
            ->orderBy('departure_time');

        if ($destination !== '') {
            $query->whereHas('destinationRecord', function ($destQuery) use ($destination) {
                $destQuery->where('name', 'ILIKE', "%{$destination}%");
            });
        }

        if ($stopId !== null) {
            $query->where('stop_id', $stopId);
        }

        if ($timeSlot === 'morning') {
            $query->where('departure_time', '<', '12:00:00');
        } elseif ($timeSlot === 'afternoon') {
            $query->where('departure_time', '>=', '12:00:00')
                ->where('departure_time', '<', '17:00:00');
        } elseif ($timeSlot === 'evening') {
            $query->where('departure_time', '>=', '17:00:00');
        }

        $trips = $query->get();

        $results = $trips->filter(function ($trip) use ($isoWeekday) {
            return $trip->runsOnWeekday($isoWeekday);
        })->map(function ($trip) use ($dateStr, $selectedDate) {
            $trip->seats_left = $trip->seatsLeftForDate($dateStr);
            $trip->is_past_cutoff = $trip->isPastCutoff($selectedDate);
            $trip->is_available = $trip->seats_left > 0 && ! $trip->is_past_cutoff;

            return $trip;
        })->values();

        $stops = Stop::orderBy('name')->get();
        $popularDestinations = Destination::whereHas('trips', function ($tripQuery) {
            $tripQuery->where('is_active', true);
        })
            ->orderBy('name')
            ->limit(6)
            ->pluck('name');

        $activeReservationForDate = $request->user()?->activeReservationForDate($dateStr);

        return view('search', [
            'destination' => $destination,
            'selectedStopId' => $stopId,
            'timeSlot' => $timeSlot,
            'hasFilters' => $destination !== '' || $stopId !== null || $timeSlot !== '',
            'results' => $results,
            'stops' => $stops,
            'popularDestinations' => $popularDestinations,
            'today' => $today->toDateString(),
            'maxDate' => $maxDate->toDateString(),
            'selectedDate' => $dateStr,
            'selectedDateCarbon' => $selectedDate,
            'activeReservationForDate' => $activeReservationForDate,
        ]);
    }
}
