<?php

namespace App\Http\Controllers;

use App\Models\Stop;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StopController extends Controller
{
    public function stopsJson(Request $request): JsonResponse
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

        $stops = Stop::with(['trips' => function ($q) {
            $q->with(['destinationRecord', 'operatingDays'])
                ->where('is_active', true)
                ->orderBy('departure_time');
        }])->get();

        $data = $stops->map(function (Stop $stop) use ($dateStr, $isoWeekday, $selectedDate) {
            $matchingTrips = $stop->trips->filter(function ($trip) use ($isoWeekday) {
                return $trip->runsOnWeekday($isoWeekday);
            })->map(function ($trip) use ($dateStr, $selectedDate) {
                $seatsLeft = $trip->seatsLeftForDate($dateStr);
                $isPastCutoff = $trip->isPastCutoff($selectedDate);

                return [
                    'id' => $trip->id,
                    'destination' => $trip->destination,
                    'departure_time' => $trip->departure_time,
                    'formatted_time' => Carbon::parse($trip->departure_time)->format('h:i A'),
                    'fare' => number_format((float) $trip->fare, 2),
                    'capacity' => $trip->capacity,
                    'seats_left' => $seatsLeft,
                    'is_past_cutoff' => $isPastCutoff,
                    'is_available' => $seatsLeft > 0 && ! $isPastCutoff,
                    'reserve_url' => url("/trips/{$trip->id}/reserve?date={$dateStr}"),
                ];
            })->values();

            return [
                'id' => $stop->id,
                'name' => $stop->name,
                'description' => $stop->description,
                'latitude' => (float) $stop->latitude,
                'longitude' => (float) $stop->longitude,
                'stop_url' => url("/stops/{$stop->id}?date={$dateStr}"),
                'trips_count' => $matchingTrips->count(),
                'trips' => $matchingTrips,
            ];
        });

        $activeReservation = $request->user()?->activeReservationForDate($dateStr);

        return response()->json([
            'date' => $dateStr,
            'weekday' => $selectedDate->format('l'),
            'active_reservation' => $activeReservation ? [
                'code' => $activeReservation->code,
                'trip_id' => $activeReservation->trip_id,
                'destination' => $activeReservation->trip?->destination,
                'stop_name' => $activeReservation->trip?->stop?->name,
                'formatted_time' => $activeReservation->trip
                    ? Carbon::parse($activeReservation->trip->departure_time)->format('h:i A')
                    : null,
                'seat_number' => $activeReservation->seat_number,
                'my_reservations_url' => route('reservations.my'),
            ] : null,
            'stops' => $data,
        ]);
    }

    public function show(Request $request, Stop $stop)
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

        $stop->load(['trips' => function ($q) {
            $q->with(['destinationRecord', 'operatingDays'])
                ->where('is_active', true)
                ->orderBy('departure_time');
        }]);

        $tripsForDate = $stop->trips->filter(function ($trip) use ($isoWeekday) {
            return $trip->runsOnWeekday($isoWeekday);
        })->map(function ($trip) use ($dateStr, $selectedDate) {
            $trip->seats_left = $trip->seatsLeftForDate($dateStr);
            $trip->is_past_cutoff = $trip->isPastCutoff($selectedDate);
            $trip->is_available = $trip->seats_left > 0 && ! $trip->is_past_cutoff;

            return $trip;
        });

        $activeReservationForDate = $request->user()?->activeReservationForDate($dateStr);

        return view('stops.show', [
            'stop' => $stop,
            'trips' => $tripsForDate,
            'otherDaysTripsCount' => $stop->trips->count() - $tripsForDate->count(),
            'today' => $today->toDateString(),
            'maxDate' => $maxDate->toDateString(),
            'selectedDate' => $dateStr,
            'selectedDateCarbon' => $selectedDate,
            'activeReservationForDate' => $activeReservationForDate,
        ]);
    }
}
