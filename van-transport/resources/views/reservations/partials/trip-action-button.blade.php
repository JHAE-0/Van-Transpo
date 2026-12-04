@php
    $fullWidth = $fullWidth ?? false;
    $baseClass = $fullWidth ? 'w-full inline-flex justify-center items-center px-3.5 py-2' : 'inline-flex items-center px-3.5 py-1.5';
@endphp

@if ($trip->is_available)
    @if ($activeReservationForDate)
        <button
            type="button"
            disabled
            title="You already hold an active reservation for this travel date"
            class="{{ $baseClass }} rounded-xl bg-slate-100 text-slate-500 font-medium text-xs cursor-not-allowed"
        >
            {{ $activeReservationForDate->trip_id === $trip->id ? 'Reserved by You' : '1 Booking / Date Limit' }}
        </button>
    @else
        <a
            href="{{ route('trips.reserve', ['trip' => $trip->id, 'date' => $selectedDate]) }}"
            class="{{ $baseClass }} rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 active:bg-amber-700 transition shadow-2xs"
        >
            Reserve Seat
        </a>
    @endif
@else
    <button disabled class="{{ $baseClass }} rounded-xl bg-slate-100 text-slate-400 font-medium text-xs cursor-not-allowed">
        Unavailable
    </button>
@endif
