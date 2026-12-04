@php
    $dateLabel = $dateLabel ?? 'this date';
    $reservedTrip = $reservation->trip;
    $reservedStop = $reservedTrip?->stop;
    $reservedTime = $reservedTrip?->departure_time
        ? \Carbon\Carbon::parse($reservedTrip->departure_time)->format('h:i A')
        : null;
@endphp

<div class="rounded-xl border border-amber-300 bg-amber-50/90 p-4 text-amber-950 shadow-2xs" role="status">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold uppercase tracking-wider bg-amber-200/80 text-amber-900">
                    1 Booking Per Date Limit
                </span>
                <span class="font-mono text-xs font-bold text-amber-900">
                    Code: {{ $reservation->code }}
                </span>
                @if ($reservation->seat_number)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-white/80 border border-amber-200 text-amber-900">
                        Seat {{ $reservation->seat_number }}
                    </span>
                @endif
            </div>

            <p class="text-xs sm:text-sm font-bold text-amber-950">
                You already have an active reservation for {{ $dateLabel }}.
            </p>

            <p class="text-xs text-amber-900/90 leading-relaxed">
                You cannot reserve another seat on any trip for this date unless you cancel your existing reservation first.
            </p>
        </div>

        <a
            href="{{ route('reservations.my') }}"
            class="shrink-0 inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 transition shadow-2xs"
        >
            My Reservations &rarr;
        </a>
    </div>
</div>
