<?php

namespace App\Http\Controllers\Admin;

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
        $timezone = 'Asia/Manila';
        $today = now()->setTimezone($timezone)->startOfDay();

        $trips = Trip::with('stop')->where('is_active', true)->orderBy('stop_id')->orderBy('departure_time')->get();

        $selectedTripId = $request->query('trip_id');
        $selectedDateStr = $request->query('date', $today->toDateString());

        try {
            $selectedDate = Carbon::parse($selectedDateStr, $timezone)->startOfDay();
        } catch (\Throwable $e) {
            $selectedDate = $today->copy();
        }

        $selectedTrip = null;
        $reservations = collect();

        if ($selectedTripId) {
            $selectedTrip = Trip::with('stop')->find($selectedTripId);
            if ($selectedTrip) {
                $reservations = Reservation::where('trip_id', $selectedTrip->id)
                    ->where('travel_date', $selectedDate->toDateString())
                    ->orderBy('seat_number')
                    ->orderBy('created_at')
                    ->get();
            }
        }

        return view('admin.reservations.index', [
            'trips' => $trips,
            'selectedTrip' => $selectedTrip,
            'selectedTripId' => $selectedTripId,
            'selectedDate' => $selectedDate->toDateString(),
            'selectedDateCarbon' => $selectedDate,
            'reservations' => $reservations,
        ]);
    }

    public function updateStatus(Request $request, Reservation $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,cancelled,no_show'],
        ]);

        $reservation->loadMissing('trip');

        if ($validated['status'] === 'active' && $reservation->status !== 'active') {
            $trip = $reservation->trip;

            if (! $trip) {
                return back()->with('error', 'This reservation has no trip and cannot be restored.');
            }

            $activeCount = Reservation::where('trip_id', $reservation->trip_id)
                ->where('travel_date', $reservation->travel_date)
                ->where('status', 'active')
                ->count();

            if ($activeCount >= $trip->capacity) {
                return back()->with('error', 'Cannot restore: this trip is already at full capacity for that date.');
            }

            if ($reservation->seat_number === null) {
                $reservation->seat_number = $this->firstAvailableSeat($trip, $reservation->travel_date);
            }

            if ($reservation->seat_number === null) {
                return back()->with('error', 'Cannot restore: no seat is available for that trip and date.');
            }

            $seatTaken = Reservation::where('trip_id', $reservation->trip_id)
                ->where('travel_date', $reservation->travel_date)
                ->where('status', 'active')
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
            ->where('status', 'active')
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
