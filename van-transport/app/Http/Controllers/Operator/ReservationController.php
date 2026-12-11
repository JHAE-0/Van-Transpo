<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        $timezone = 'Asia/Manila';
        $today = now()->setTimezone($timezone)->startOfDay();

        $trips = Trip::with(['stop', 'destinationRecord', 'operatingDays'])
            ->forTerminal($terminal->id)
            ->where('is_active', true)
            ->orderBy('departure_time')
            ->get();

        $selectedTripId = $request->query('trip_id');
        $selectedDateStr = $request->query('date', $today->toDateString());

        try {
            $selectedDate = Carbon::parse($selectedDateStr, $timezone)->startOfDay();
        } catch (\Throwable $e) {
            $selectedDate = $today->copy();
        }

        $selectedTrip = null;
        $reservations = collect();
        $occupiedSeats = [];
        $seatOccupants = [];

        if ($selectedTripId) {
            $selectedTrip = Trip::with(['stop', 'destinationRecord', 'operatingDays'])
                ->forTerminal($terminal->id)
                ->find($selectedTripId);

            if ($selectedTrip) {
                $reservations = Reservation::with('user')
                    ->where('trip_id', $selectedTrip->id)
                    ->where('travel_date', $selectedDate->toDateString())
                    ->orderBy('seat_number')
                    ->orderBy('created_at')
                    ->get();

                $occupiedSeats = $reservations
                    ->whereIn('status', Reservation::OCCUPIED_STATUSES)
                    ->whereNotNull('seat_number')
                    ->pluck('seat_number')
                    ->map(fn ($seat) => (int) $seat)
                    ->values()
                    ->all();

                $seatOccupants = $reservations
                    ->whereIn('status', Reservation::OCCUPIED_STATUSES)
                    ->whereNotNull('seat_number')
                    ->mapWithKeys(fn (Reservation $reservation) => [
                        (int) $reservation->seat_number => $reservation->name,
                    ])
                    ->all();
            }
        }

        $occupiedCounts = Reservation::query()
            ->whereIn('trip_id', $trips->pluck('id'))
            ->where('travel_date', $selectedDate->toDateString())
            ->whereIn('status', Reservation::OCCUPIED_STATUSES)
            ->selectRaw('trip_id, count(*) as aggregate')
            ->groupBy('trip_id')
            ->pluck('aggregate', 'trip_id');

        $trips->each(function (Trip $trip) use ($occupiedCounts) {
            $occupied = (int) ($occupiedCounts[$trip->id] ?? 0);
            $trip->occupied_count = $occupied;
            $trip->available_count = max(0, $trip->capacity - $occupied);
        });

        $overviewTrips = $trips
            ->filter(fn (Trip $trip) => $trip->runsOnWeekday((int) $selectedDate->format('N')))
            ->values();

        return view('operator.reservations.index', [
            'terminal' => $terminal,
            'trips' => $trips,
            'overviewTrips' => $overviewTrips,
            'selectedTrip' => $selectedTrip,
            'selectedTripId' => $selectedTripId,
            'selectedDate' => $selectedDate->toDateString(),
            'selectedDateCarbon' => $selectedDate,
            'reservations' => $reservations,
            'occupiedSeats' => $occupiedSeats,
            'seatOccupants' => $seatOccupants,
        ]);
    }

    public function updateStatus(Request $request, Reservation $reservation): RedirectResponse
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        $reservation->loadMissing(['trip.destinationRecord', 'trip.operatingDays', 'user']);
        abort_if($reservation->trip === null || $reservation->trip->stop_id !== $terminal->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'in:active,boarded,cancelled,no_show'],
        ]);

        $targetOccupiesSeat = in_array($validated['status'], Reservation::OCCUPIED_STATUSES, true);
        $currentlyOccupiesSeat = in_array($reservation->status, Reservation::OCCUPIED_STATUSES, true);

        if ($targetOccupiesSeat && ! $currentlyOccupiesSeat) {
            $trip = $reservation->trip;

            $activeCount = Reservation::where('trip_id', $reservation->trip_id)
                ->where('travel_date', $reservation->travel_date)
                ->whereIn('status', Reservation::OCCUPIED_STATUSES)
                ->count();

            if ($activeCount >= $trip->capacity) {
                return back()->with('error', 'Cannot restore: this trip is already at full capacity for that date.');
            }

            if ($reservation->user_id !== null) {
                $hasAnotherActiveOnDate = Reservation::where('user_id', $reservation->user_id)
                    ->where('travel_date', $reservation->travel_date)
                    ->whereIn('status', Reservation::OCCUPIED_STATUSES)
                    ->where('id', '!=', $reservation->id)
                    ->exists();

                if ($hasAnotherActiveOnDate) {
                    return back()->with('error', 'Cannot restore: this student already holds another active reservation for that travel date.');
                }
            }

            if ($reservation->seat_number === null) {
                $reservation->seat_number = $this->firstAvailableSeat($trip, $reservation->travel_date);
            }

            if ($reservation->seat_number === null) {
                return back()->with('error', 'Cannot restore: no seat is available for that trip and date.');
            }

            $seatTaken = Reservation::where('trip_id', $reservation->trip_id)
                ->where('travel_date', $reservation->travel_date)
                ->whereIn('status', Reservation::OCCUPIED_STATUSES)
                ->where('seat_number', $reservation->seat_number)
                ->where('id', '!=', $reservation->id)
                ->exists();

            if ($seatTaken) {
                return back()->with('error', "Cannot restore: seat {$reservation->seat_number} is already taken.");
            }
        }

        try {
            $reservation->status = $validated['status'];
            $reservation->save();
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if (str_contains($e->getMessage(), 'reservations_one_active_per_user_date')) {
                return back()->with('error', 'Cannot restore: this student already holds another active reservation for that travel date.');
            }

            if (str_contains($e->getMessage(), 'reservations_unique_active_seat')) {
                return back()->with('error', 'Cannot restore: that seat was just taken. Choose another seat.');
            }

            throw $e;
        }

        return back()->with('success', "Reservation {$reservation->code} status updated to '{$reservation->status}'.");
    }

    private function firstAvailableSeat(Trip $trip, Carbon|string $travelDate): ?int
    {
        $dateStr = $travelDate instanceof Carbon ? $travelDate->toDateString() : $travelDate;

        $occupied = Reservation::where('trip_id', $trip->id)
            ->where('travel_date', $dateStr)
            ->whereIn('status', Reservation::OCCUPIED_STATUSES)
            ->whereNotNull('seat_number')
            ->pluck('seat_number')
            ->map(fn ($seat) => (int) $seat)
            ->all();

        for ($seat = 1; $seat <= $trip->capacity; $seat++) {
            if (! in_array($seat, $occupied, true)) {
                return $seat;
            }
        }

        return null;
    }
}
