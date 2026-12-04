@extends('layouts.app')

@section('title', 'Reserve Seat: ' . $trip->destination . ' - PUP Lopez Van Transport')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Back Navigation -->
    <div>
        <a href="{{ route('stops.show', ['stop' => $trip->stop_id, 'date' => $travelDateStr]) }}" class="inline-flex items-center text-xs font-semibold text-slate-500 hover:text-slate-800 transition">
            &larr; Back to {{ $trip->stop->name }}
        </a>
    </div>

    <!-- Trip Summary Card -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
        <div class="flex items-start justify-between border-b border-slate-100 pb-4 mb-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 mb-1">
                    Seat Reservation
                </span>
                <h1 class="text-2xl font-bold text-slate-900">Trip to {{ $trip->destination }}</h1>
                <p class="text-sm text-slate-500 mt-0.5">Boarding at <strong class="text-slate-700">{{ $trip->stop->name }}</strong></p>
            </div>
            <div class="text-right">
                <span class="text-xs uppercase font-semibold text-slate-400 block">Fare</span>
                <span class="text-xl font-bold text-emerald-700">₱{{ number_format((float) $trip->fare, 2) }}</span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm bg-slate-50/70 rounded-xl p-4 border border-slate-100">
            <div>
                <span class="text-xs text-slate-500 uppercase tracking-wider block font-semibold">Travel Date</span>
                <span class="font-bold text-slate-900">{{ $travelDate->format('M j, Y') }}</span>
                <span class="text-xs text-slate-500 block">{{ $travelDate->format('l') }}</span>
            </div>
            <div>
                <span class="text-xs text-slate-500 uppercase tracking-wider block font-semibold">Departure Time</span>
                <span class="font-bold text-slate-900">{{ Carbon\Carbon::parse($trip->departure_time)->format('h:i A') }}</span>
                <span class="text-xs text-slate-500 block">Cutoff: 15 mins prior</span>
            </div>
            <div>
                <span class="text-xs text-slate-500 uppercase tracking-wider block font-semibold">Seats Remaining</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded font-bold text-xs bg-emerald-100 text-emerald-800 mt-0.5">
                    {{ $seatsLeft }} of {{ $trip->capacity }} available
                </span>
            </div>
        </div>
    </div>

    <!-- Reservation Form -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
        <h2 class="text-lg font-bold text-slate-900 mb-1">Reserve as {{ $user->name }}</h2>
        <p class="text-xs text-slate-500 mb-5">
            This seat will be linked to your account. Each reservation secures <strong>one (1) seat</strong>.
        </p>

        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 mb-5 space-y-2">
            <div class="flex justify-between text-sm">
                <span class="text-slate-500">Passenger</span>
                <span class="font-bold text-slate-900">{{ $user->name }}</span>
            </div>
            <div class="flex justify-between text-sm">
                <span class="text-slate-500">Mobile Number</span>
                <span class="font-mono font-bold text-slate-900">{{ $user->phone }}</span>
            </div>
        </div>

        @if ($existingDateReservation)
            <div class="mb-5">
                @include('reservations.partials.date-limit-notice', [
                    'reservation' => $existingDateReservation,
                    'dateLabel' => $travelDate->format('M j, Y'),
                ])
            </div>
        @endif

        <form action="{{ route('trips.reserve.store', $trip->id) }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="date" value="{{ $travelDateStr }}">

            <!-- Seat Selection -->
            @include('reservations.partials.van-seat-map', [
                'trip' => $trip,
                'occupiedSeats' => $occupiedSeats,
                'seatSelectionDisabled' => $existingDateReservation !== null,
            ])

            <!-- Short Privacy Notice -->
            <div class="rounded-xl bg-amber-50/70 border border-amber-200/80 p-4 text-xs text-amber-900 leading-relaxed">
                <div class="flex items-start space-x-2">
                    <span class="text-base leading-none">🔒</span>
                    <div>
                        <strong class="font-bold">Privacy Notice:</strong>
                        Your account name and mobile number are used for this reservation and the driver's boarding manifest. Your details are never shared or used for marketing.
                    </div>
                </div>
            </div>

            <div class="pt-2">
                @if ($existingDateReservation)
                    <button
                        type="submit"
                        disabled
                        class="w-full inline-flex justify-center items-center px-5 py-3 rounded-xl bg-slate-200 text-slate-500 font-bold text-sm cursor-not-allowed"
                    >
                        Reservation Limit Reached for This Date
                    </button>
                @else
                    <button
                        type="submit"
                        class="w-full inline-flex justify-center items-center px-5 py-3 rounded-xl bg-amber-500 text-white font-bold text-sm hover:bg-amber-600 active:bg-amber-700 transition shadow-xs cursor-pointer"
                    >
                        Confirm & Reserve 1 Seat (₱{{ number_format((float) $trip->fare, 2) }})
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const seatRadios = document.querySelectorAll('input[name="seat_number"]');
    const seatLabel = document.querySelector('[data-seat-label]');

    if (!seatRadios.length || !seatLabel) {
        return;
    }

    function updateSelectedSeat() {
        const checked = document.querySelector('input[name="seat_number"]:checked');
        seatLabel.textContent = checked ? `Seat ${checked.value}` : 'None';
    }

    seatRadios.forEach(function (radio) {
        radio.addEventListener('change', updateSelectedSeat);
    });

    updateSelectedSeat();
});
</script>
@endpush
