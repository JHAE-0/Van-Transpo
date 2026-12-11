<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Role;
use App\Models\Trip;
use App\Models\User;
use App\Services\TextBeeSmsService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReservationController extends Controller
{
    /**
     * Unambiguous alphabet excluding 0, O, 1, I.
     */
    private const CODE_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const CODE_LENGTH = 6;

    public function __construct(private readonly TextBeeSmsService $smsService) {}

    /**
     * Show reservation form for a trip and date.
     */
    public function create(Request $request, Trip $trip): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStudent() || ! $user->phone) {
            return redirect()->route('stops.show', $trip->stop_id)
                ->with('error', 'Only student accounts with a mobile number can reserve seats.');
        }

        $timezone = 'Asia/Manila';
        $today = now()->setTimezone($timezone)->startOfDay();
        $maxDays = config('transport.max_days_ahead', 7);
        $maxDate = $today->copy()->addDays($maxDays);

        $selectedDateStr = $request->query('date', $today->toDateString());
        try {
            $travelDate = Carbon::parse($selectedDateStr, $timezone)->startOfDay();
        } catch (\Throwable $e) {
            $travelDate = $today->copy();
        }

        if ($travelDate->isBefore($today) || $travelDate->isAfter($maxDate)) {
            return redirect()->route('stops.show', $trip->stop_id)
                ->with('error', "Travel date must be between {$today->format('M j')} and {$maxDate->format('M j, Y')}.");
        }

        if (! $trip->is_active) {
            return redirect()->route('stops.show', $trip->stop_id)
                ->with('error', 'This trip schedule is currently inactive.');
        }

        $isoWeekday = (int) $travelDate->format('N');
        if (! $trip->runsOnWeekday($isoWeekday)) {
            return redirect()->route('stops.show', $trip->stop_id)
                ->with('error', "This trip does not operate on {$travelDate->format('l')}s.");
        }

        if ($trip->isPastCutoff($travelDate)) {
            return redirect()->route('stops.show', $trip->stop_id)
                ->with('error', 'Reservations for this departure have already closed (cutoff is 15 minutes prior to departure).');
        }

        $seatsLeft = $trip->seatsLeftForDate($travelDate);
        if ($seatsLeft <= 0) {
            return redirect()->route('stops.show', $trip->stop_id)
                ->with('error', 'This trip is fully booked for the selected travel date.');
        }

        $existingDateReservation = $user->activeReservationForDate($travelDate);

        $occupiedSeats = Reservation::query()
            ->where('trip_id', $trip->id)
            ->where('travel_date', $travelDate->toDateString())
            ->whereIn('status', Reservation::OCCUPIED_STATUSES)
            ->whereNotNull('seat_number')
            ->pluck('seat_number')
            ->map(fn ($seat) => (int) $seat)
            ->all();

        $trip->load(['stop', 'destinationRecord', 'operatingDays']);

        return view('reservations.reserve', [
            'trip' => $trip,
            'user' => $user,
            'travelDate' => $travelDate,
            'travelDateStr' => $travelDate->toDateString(),
            'seatsLeft' => $seatsLeft,
            'occupiedSeats' => $occupiedSeats,
            'existingDateReservation' => $existingDateReservation,
        ]);
    }

    /**
     * Store a newly created reservation with lock to prevent overbooking.
     */
    public function store(Request $request, Trip $trip): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStudent() || ! $user->phone) {
            return back()->with('error', 'Only student accounts with a mobile number can reserve seats.');
        }

        $timezone = 'Asia/Manila';
        $today = now()->setTimezone($timezone)->startOfDay();
        $maxDays = config('transport.max_days_ahead', 7);
        $maxDate = $today->copy()->addDays($maxDays);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'seat_number' => ['required', 'integer', 'min:1', 'max:'.$trip->capacity],
        ]);

        $travelDate = Carbon::parse($validated['date'], $timezone)->startOfDay();
        $travelDateStr = $travelDate->toDateString();
        $seatNumber = (int) $validated['seat_number'];

        if ($travelDate->isBefore($today) || $travelDate->isAfter($maxDate)) {
            return back()->withInput()->with('error', "Travel date must be between {$today->format('M j')} and {$maxDate->format('M j, Y')}.");
        }

        try {
            $reservation = DB::transaction(function () use ($trip, $user, $travelDate, $travelDateStr, $seatNumber) {
                // Lock the student row first so concurrent bookings across different trips serialize cleanly.
                User::where('id', $user->id)->lockForUpdate()->firstOrFail();

                // Lock the trip row to serialize concurrent reservations for this trip
                /** @var Trip $lockedTrip */
                $lockedTrip = Trip::with(['destinationRecord', 'operatingDays'])->where('id', $trip->id)->lockForUpdate()->firstOrFail();

                if (! $lockedTrip->is_active) {
                    throw new \DomainException('This trip schedule is currently inactive.');
                }

                $isoWeekday = (int) $travelDate->format('N');
                if (! $lockedTrip->runsOnWeekday($isoWeekday)) {
                    throw new \DomainException("This trip does not operate on {$travelDate->format('l')}s.");
                }

                if ($lockedTrip->isPastCutoff($travelDate)) {
                    throw new \DomainException('Reservations for this departure have closed (cutoff is 15 minutes before departure).');
                }

                // Count occupied reservations under lock
                $activeReservationsCount = Reservation::where('trip_id', $lockedTrip->id)
                    ->where('travel_date', $travelDateStr)
                    ->whereIn('status', Reservation::OCCUPIED_STATUSES)
                    ->count();

                if ($activeReservationsCount >= $lockedTrip->capacity) {
                    throw new \DomainException('Sorry, this trip has reached full capacity for the selected date.');
                }

                // Expired bookings for the date no longer block rebooking; release them first
                // so the one-active-per-user-per-date unique index allows the new reservation.
                $activeReservationsForDate = Reservation::with(['trip.destinationRecord'])
                    ->where('user_id', $user->id)
                    ->where('travel_date', $travelDateStr)
                    ->whereIn('status', Reservation::OCCUPIED_STATUSES)
                    ->get();

                // Enforce one active reservation per student per travel date across all trips and seats.
                // Determine the blocker before mutating any status, since isExpired() only
                // applies while the reservation is still active.
                $existingActiveReservation = $activeReservationsForDate
                    ->first(fn (Reservation $reservation) => ! $reservation->isExpired());

                $activeReservationsForDate
                    ->filter(fn (Reservation $reservation) => $reservation->isExpired())
                    ->each(function (Reservation $reservation) {
                        $reservation->status = 'no_show';
                        $reservation->save();
                    });

                if ($existingActiveReservation) {
                    if ($existingActiveReservation->trip_id === $lockedTrip->id) {
                        throw new \DomainException('You already hold an active reservation for this trip on the selected travel date.');
                    }

                    $existingDestination = $existingActiveReservation->trip?->destination;
                    $tripHint = $existingDestination ? " ({$existingDestination}, Code: {$existingActiveReservation->code})" : '';

                    throw new \DomainException("You already hold an active reservation for {$travelDate->format('M j, Y')}{$tripHint}. Cancel it from My Reservations before reserving another seat on this date.");
                }

                if ($seatNumber > $lockedTrip->capacity) {
                    throw new \DomainException('That seat is no longer available for this trip.');
                }

                $hasSeatConflict = Reservation::where('trip_id', $lockedTrip->id)
                    ->where('travel_date', $travelDateStr)
                    ->whereIn('status', Reservation::OCCUPIED_STATUSES)
                    ->where('seat_number', $seatNumber)
                    ->lockForUpdate()
                    ->exists();

                if ($hasSeatConflict) {
                    throw new \DomainException("Seat {$seatNumber} is already taken. Please choose another seat.");
                }

                $code = $this->generateUniqueCode();

                return Reservation::create([
                    'trip_id' => $lockedTrip->id,
                    'user_id' => $user->id,
                    'travel_date' => $travelDateStr,
                    'code' => $code,
                    'status' => 'active',
                    'seat_number' => $seatNumber,
                ]);
            });
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if (str_contains($e->getMessage(), 'reservations_unique_active_seat')) {
                return back()->withInput()->with('error', 'That seat was just taken. Please choose another seat.');
            }

            if (str_contains($e->getMessage(), 'reservations_one_active_per_user_date')) {
                return back()->withInput()->with('error', "You already hold an active reservation for {$travelDate->format('M j, Y')}. Cancel it from My Reservations before reserving another seat on this date.");
            }

            if (str_contains($e->getMessage(), 'reservations_one_active_per')) {
                return back()->withInput()->with('error', 'You already hold an active reservation for this trip on the selected travel date.');
            }

            return back()->withInput()->with('error', 'A reservation error occurred. Please try again.');
        }

        $reservation->setRelation('user', $user);
        $trip->load(['stop', 'destinationRecord']);

        $receiptData = $this->buildReceiptData($reservation);
        $smsSent = $this->sendReceiptSms($reservation, $receiptData);
        $hasSmsKey = filled(config('services.textbee.key'));

        $successMessage = match (true) {
            $hasSmsKey && $smsSent => "Your seat has been successfully reserved! An SMS receipt with code {$reservation->code} has been sent to {$reservation->contact_number}.",
            $hasSmsKey && ! $smsSent => 'Your seat has been successfully reserved, though we could not send the SMS receipt right now. Please save your code below.',
            default => 'Your seat has been successfully reserved!',
        };

        // Store confirmation data in session flash (not guessable by URL)
        return redirect()->route('reservations.confirmation')->with([
            'confirmed_reservation' => $receiptData,
            'success' => $successMessage,
        ]);
    }

    /**
     * Show confirmation page from flash session only.
     */
    public function confirmation(): View|RedirectResponse
    {
        $confirmed = session('confirmed_reservation');

        if (! $confirmed) {
            return redirect()->route('reservations.my')
                ->with('error', 'No recent reservation confirmation found in your session. You can view your reservations anytime from your account.');
        }

        return view('reservations.confirmation', [
            'reservation' => $confirmed,
            'isReceiptView' => false,
        ]);
    }

    /**
     * Show the receipt for a reservation belonging to the authenticated student.
     */
    public function receipt(Request $request, Reservation $reservation): View
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);

        return view('reservations.confirmation', [
            'reservation' => $this->buildReceiptData($reservation),
            'isReceiptView' => true,
        ]);
    }

    /**
     * Show the authenticated student's reservations.
     */
    public function myReservations(Request $request): View
    {
        $user = $request->user();

        $reservations = Reservation::with(['user', 'trip.stop', 'trip.destinationRecord'])
            ->where('user_id', $user->id)
            ->orderBy('travel_date')
            ->get();

        return view('reservations.my_reservations', $this->reservationsViewData($reservations, $user));
    }

    /**
     * Legacy lookup endpoint kept for bookmarked links.
     */
    public function lookupForm(): RedirectResponse
    {
        return redirect()->route('reservations.my');
    }

    /**
     * Cancel an active reservation belonging to the authenticated student.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $code = strtoupper(trim($validated['code']));

        $reservation = Reservation::with('trip')
            ->where('code', $code)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $reservation) {
            return back()->with('error', 'Reservation not found on your account.');
        }

        if ($reservation->status === 'cancelled') {
            return back()->with('error', 'This reservation has already been cancelled.');
        }

        if ($reservation->status === 'no_show') {
            return back()->with('error', 'This reservation is marked as no-show and cannot be cancelled.');
        }

        if ($reservation->status === 'boarded') {
            return back()->with('error', 'This reservation is already marked as boarded and cannot be cancelled.');
        }

        if ($reservation->isExpired()) {
            return back()->with('error', 'This reservation has expired because the scheduled departure time has already passed.');
        }

        $reservation->status = 'cancelled';
        $reservation->save();

        return redirect()->route('reservations.my')
            ->with('success', "Reservation {$reservation->code} has been successfully cancelled. Your seat has been released.");
    }

    /**
     * Build the shared view data for the My Reservations page.
     *
     * @param  Collection<int, Reservation>  $reservations
     * @return array<string, mixed>
     */
    private function reservationsViewData(Collection $reservations, User $user): array
    {
        $upcoming = $reservations
            ->filter(fn (Reservation $reservation) => $reservation->status === 'active' && ! $reservation->isExpired())
            ->sortBy(fn (Reservation $reservation) => $reservation->travel_date->toDateString().' '.($reservation->trip?->departure_time ?? ''))
            ->values();

        $past = $reservations
            ->filter(fn (Reservation $reservation) => $reservation->status !== 'active' || $reservation->isExpired())
            ->sortByDesc(fn (Reservation $reservation) => $reservation->travel_date->toDateString().' '.($reservation->trip?->departure_time ?? ''))
            ->values();

        return [
            'reservations' => $reservations,
            'upcomingReservations' => $upcoming,
            'pastReservations' => $past,
            'user' => $user,
        ];
    }

    /**
     * Build the receipt/confirmation payload for a reservation, including terminal operator numbers.
     *
     * @return array<string, mixed>
     */
    private function buildReceiptData(Reservation $reservation): array
    {
        $reservation->loadMissing(['user', 'trip.stop', 'trip.destinationRecord']);
        $trip = $reservation->trip;
        $stop = $trip?->stop;

        $operatorContacts = [];
        if ($stop) {
            $operatorContacts = $stop->operators()
                ->forRole(Role::OPERATOR)
                ->where('users.is_active', true)
                ->orderBy('users.first_name')
                ->orderBy('users.last_name')
                ->get(['users.id', 'users.first_name', 'users.middle_initial', 'users.last_name', 'users.phone'])
                ->map(fn (User $operator) => [
                    'name' => $operator->name,
                    'phone' => filled($operator->phone) ? $operator->phone : '09*********',
                ])
                ->values()
                ->all();
        }

        return [
            'id' => $reservation->id,
            'code' => $reservation->code,
            'name' => $reservation->name,
            'contact_number' => $reservation->contact_number,
            'seat_number' => $reservation->seat_number,
            'status' => $reservation->status,
            'is_expired' => $reservation->isExpired(),
            'destination' => $trip?->destination ?? '—',
            'stop_name' => $stop?->name ?? '—',
            'travel_date' => $reservation->travel_date->format('l, F j, Y'),
            'departure_time' => $trip ? Carbon::parse($trip->departure_time)->format('h:i A') : '—',
            'fare' => number_format((float) ($trip?->fare ?? 0), 2),
            'operator_contacts' => $operatorContacts,
        ];
    }

    /**
     * Send an SMS receipt containing the reservation code and trip summary.
     *
     * @param  array<string, mixed>  $receiptData
     */
    private function sendReceiptSms(Reservation $reservation, array $receiptData): bool
    {
        $operatorPhones = collect($receiptData['operator_contacts'] ?? [])
            ->pluck('phone')
            ->filter()
            ->unique()
            ->implode(', ');

        $lines = [
            'PUP Lopez Van Reservation Confirmed!',
            "Code: {$receiptData['code']}",
            "Seat: {$receiptData['seat_number']}",
            "Destination: {$receiptData['destination']}",
            "Stop: {$receiptData['stop_name']}",
            "Schedule: {$receiptData['travel_date']} at {$receiptData['departure_time']}",
            "Fare: PHP {$receiptData['fare']}",
        ];

        if ($operatorPhones !== '') {
            $lines[] = "Operator Contact: {$operatorPhones}";
        }

        $lines[] = 'Arrive 15 mins before departure.';

        return $this->smsService->send(
            $reservation->contact_number,
            implode("\n", $lines),
            'Reservation receipt'
        );
    }

    /**
     * Generate unambiguous 6-character unique code.
     */
    private function generateUniqueCode(): string
    {
        $alphabet = self::CODE_ALPHABET;
        $maxIdx = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= $alphabet[random_int(0, $maxIdx)];
            }

            if (! Reservation::where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Failed to generate a unique reservation code. Please try again.');
    }
}
