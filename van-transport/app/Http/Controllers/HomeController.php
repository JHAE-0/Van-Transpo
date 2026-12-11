<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Stop;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $timezone = 'Asia/Manila';
        $today = now()->setTimezone($timezone)->startOfDay();
        $todayStr = $today->toDateString();
        $maxDays = config('transport.max_days_ahead', 7);
        $cutoffMinutes = config('transport.cutoff_minutes', 15);
        $maxDate = $today->copy()->addDays($maxDays);
        $todayIsoWeekday = (int) $today->format('N');

        $stopsCount = Stop::count();

        $activeTrips = Trip::with(['stop', 'destinationRecord', 'operatingDays'])
            ->where('is_active', true)
            ->orderBy('departure_time')
            ->get();

        $todayTrips = $activeTrips->filter(fn (Trip $trip) => $trip->runsOnWeekday($todayIsoWeekday));

        $activeCountsByTrip = Reservation::query()
            ->selectRaw('trip_id, COUNT(*) as aggregate')
            ->where('travel_date', $todayStr)
            ->whereIn('status', Reservation::OCCUPIED_STATUSES)
            ->groupBy('trip_id')
            ->pluck('aggregate', 'trip_id');

        $upcomingTrips = $todayTrips
            ->filter(fn (Trip $trip) => ! $trip->isPastCutoff($today))
            ->map(function (Trip $trip) use ($activeCountsByTrip) {
                $booked = (int) ($activeCountsByTrip[$trip->id] ?? 0);
                $trip->seats_left = max(0, $trip->capacity - $booked);

                return $trip;
            })
            ->take(5)
            ->values();

        $popularDestinations = $activeTrips
            ->groupBy('destination')
            ->map(function ($group, $destination) {
                return [
                    'destination' => $destination,
                    'min_fare' => (float) $group->min('fare'),
                    'trips_count' => $group->count(),
                ];
            })
            ->sortByDesc('trips_count')
            ->take(6)
            ->values();

        $activeTodayReservation = $request->user()?->activeReservationForDate($todayStr);

        return view('home', [
            'today' => $todayStr,
            'todayFormatted' => $today->format('l, F j, Y'),
            'maxDate' => $maxDate->toDateString(),
            'maxDays' => $maxDays,
            'cutoffMinutes' => $cutoffMinutes,
            'stopsCount' => $stopsCount,
            'totalRoutes' => $activeTrips->count(),
            'todayTripsCount' => $todayTrips->count(),
            'upcomingTrips' => $upcomingTrips,
            'popularDestinations' => $popularDestinations,
            'activeTodayReservation' => $activeTodayReservation,
        ]);
    }

    public function map(Request $request)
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

        $stops = Stop::withCount(['trips' => function ($q) {
            $q->where('is_active', true);
        }])->orderBy('name')->get();

        return view('map', [
            'today' => $today->toDateString(),
            'maxDate' => $maxDate->toDateString(),
            'selectedDate' => $selectedDate->toDateString(),
            'stops' => $stops,
            'mapCenter' => config('transport.map_center'),
        ]);
    }
}
