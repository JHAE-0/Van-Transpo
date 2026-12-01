<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Stop;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $timezone = 'Asia/Manila';
        $today = now()->setTimezone($timezone)->startOfDay();
        $dateStr = $today->toDateString();
        $isoWeekday = (int) $today->format('N');

        // Today's operating trips
        $trips = Trip::with(['stop'])
            ->where('is_active', true)
            ->orderBy('departure_time')
            ->get();

        $todayTrips = $trips->filter(function (Trip $trip) use ($isoWeekday) {
            return $trip->runsOnWeekday($isoWeekday);
        })->map(function (Trip $trip) use ($dateStr, $today) {
            $trip->active_reservations_count = $trip->reservations()
                ->where('travel_date', $dateStr)
                ->where('status', 'active')
                ->count();
            $trip->seats_left = max(0, $trip->capacity - $trip->active_reservations_count);
            $trip->is_past_cutoff = $trip->isPastCutoff($today);
            return $trip;
        });

        $totalStops = Stop::count();
        $totalRoutes = Trip::where('is_active', true)->count();
        $todayReservationsCount = Reservation::where('travel_date', $dateStr)
            ->where('status', 'active')
            ->count();

        return view('admin.dashboard', [
            'today' => $today,
            'dateStr' => $dateStr,
            'todayTrips' => $todayTrips,
            'totalStops' => $totalStops,
            'totalRoutes' => $totalRoutes,
            'todayReservationsCount' => $todayReservationsCount,
        ]);
    }
}
