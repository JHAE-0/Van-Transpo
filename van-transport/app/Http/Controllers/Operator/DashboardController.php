<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        $timezone = 'Asia/Manila';
        $today = now()->setTimezone($timezone)->startOfDay();
        $dateStr = $today->toDateString();
        $isoWeekday = (int) $today->format('N');

        $todayTrips = Trip::with(['stop', 'destinationRecord', 'operatingDays'])
            ->forTerminal($terminal->id)
            ->where('is_active', true)
            ->orderBy('departure_time')
            ->get()
            ->filter(fn (Trip $trip) => $trip->runsOnWeekday($isoWeekday))
            ->map(function (Trip $trip) use ($dateStr, $today) {
                $trip->active_reservations_count = $trip->reservations()
                    ->where('travel_date', $dateStr)
                    ->whereIn('status', Reservation::OCCUPIED_STATUSES)
                    ->count();
                $trip->seats_left = max(0, $trip->capacity - $trip->active_reservations_count);
                $trip->is_past_cutoff = $trip->isPastCutoff($today);

                return $trip;
            });

        $statusCounts = Reservation::query()
            ->whereIn('trip_id', $todayTrips->pluck('id'))
            ->where('travel_date', $dateStr)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $activeBookings = (int) ($statusCounts['active'] ?? 0);
        $boardedBookings = (int) ($statusCounts['boarded'] ?? 0);
        $occupiedBookings = $activeBookings + $boardedBookings;
        $cancelledBookings = (int) ($statusCounts['cancelled'] ?? 0);
        $noShowBookings = (int) ($statusCounts['no_show'] ?? 0);
        $totalBookings = $occupiedBookings + $cancelledBookings + $noShowBookings;

        $totalCapacity = (int) $todayTrips->sum('capacity');
        $seatsLeft = max(0, $totalCapacity - $occupiedBookings);
        $occupancyRate = $totalCapacity > 0
            ? (int) round($occupiedBookings / $totalCapacity * 100)
            : 0;

        return view('operator.dashboard', [
            'terminal' => $terminal,
            'today' => $today,
            'dateStr' => $dateStr,
            'todayTrips' => $todayTrips,
            'activeBookings' => $activeBookings,
            'boardedBookings' => $boardedBookings,
            'occupiedBookings' => $occupiedBookings,
            'cancelledBookings' => $cancelledBookings,
            'noShowBookings' => $noShowBookings,
            'totalBookings' => $totalBookings,
            'totalCapacity' => $totalCapacity,
            'seatsLeft' => $seatsLeft,
            'occupancyRate' => $occupancyRate,
        ]);
    }
}
