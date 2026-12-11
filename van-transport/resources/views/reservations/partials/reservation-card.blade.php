@php
    $trip = $reservation->trip;
    $isExpired = $reservation->isExpired();
    $isUpcoming = $reservation->status === 'active' && !$isExpired;
    $departureIso = $trip
        ? \Carbon\Carbon::parse($reservation->travel_date->toDateString() . ' ' . $trip->departure_time, 'Asia/Manila')->toIso8601String()
        : null;
@endphp

<article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono font-black text-lg tracking-wider text-slate-900">{{ $reservation->code }}</span>

                @if ($reservation->status === 'cancelled')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-slate-100 text-slate-700">
                        Cancelled
                    </span>
                @elseif ($reservation->status === 'boarded')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-sky-100 text-sky-800">
                        Boarded
                    </span>
                @elseif ($reservation->status === 'no_show')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-rose-100 text-rose-800">
                        Marked No-Show
                    </span>
                @elseif ($isExpired)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-slate-200 text-slate-700">
                        Expired (Departed)
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-800">
                        Active Reservation
                    </span>
                @endif

                @if ($reservation->seat_number)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-800">
                        Seat {{ $reservation->seat_number }}
                    </span>
                @endif
            </div>

            <p class="text-xs text-slate-500 mt-1">
                {{ $reservation->name }} &bull; <span class="font-mono">{{ $reservation->contact_number }}</span>
            </p>
        </div>

        <div class="text-left sm:text-right shrink-0">
            <span class="text-2xs uppercase font-semibold tracking-wider text-slate-400 block">Fare</span>
            <span class="font-extrabold text-emerald-700">₱{{ number_format((float) ($trip?->fare ?? 0), 2) }}</span>
        </div>
    </div>

    @if ($isUpcoming && $departureIso)
        <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 flex items-center justify-between gap-2">
            <span class="text-xs font-semibold text-amber-800">Departs in</span>
            <span class="font-mono font-bold text-sm text-amber-900" data-countdown="{{ $departureIso }}">--</span>
        </div>
    @endif

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs bg-slate-50 rounded-xl p-4 border border-slate-100">
        <div>
            <span class="text-slate-400 uppercase font-semibold block">Destination</span>
            <span class="font-bold text-slate-800 text-sm">{{ $trip?->destination ?? '—' }}</span>
        </div>
        <div>
            <span class="text-slate-400 uppercase font-semibold block">Boarding Stop</span>
            <span class="font-bold text-slate-800 text-sm">{{ $trip?->stop?->name ?? '—' }}</span>
        </div>
        <div>
            <span class="text-slate-400 uppercase font-semibold block">Seat</span>
            <span class="font-bold text-slate-800 text-sm">{{ $reservation->seat_number ? 'Seat ' . $reservation->seat_number : '—' }}</span>
        </div>
        <div>
            <span class="text-slate-400 uppercase font-semibold block">Travel Date</span>
            <span class="font-bold text-slate-800 text-sm">{{ $reservation->travel_date->format('M j, Y') }}</span>
        </div>
        <div>
            <span class="text-slate-400 uppercase font-semibold block">Departure</span>
            <span class="font-bold text-slate-800 text-sm">
                {{ $trip ? \Carbon\Carbon::parse($trip->departure_time)->format('h:i A') : '—' }}
            </span>
        </div>
    </div>

    @if ($isUpcoming)
        <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-xs text-slate-500">
                Cannot make this trip? Cancel to release your seat for another student.
            </p>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <a
                    href="{{ route('reservations.receipt', $reservation) }}"
                    class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 rounded-xl bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold text-xs transition border border-amber-200"
                >
                    View Receipt
                </a>
                <form
                    action="{{ route('reservations.cancel') }}"
                    method="POST"
                    onsubmit="return confirm('Are you sure you want to cancel reservation {{ $reservation->code }}? This cannot be undone.');"
                >
                    @csrf
                    <input type="hidden" name="code" value="{{ $reservation->code }}">
                    <button
                        type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 active:bg-rose-200 font-semibold text-xs transition border border-rose-200 cursor-pointer"
                    >
                        Cancel Reservation
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="pt-3 border-t border-slate-100 flex justify-end">
            <a
                href="{{ route('reservations.receipt', $reservation) }}"
                class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 rounded-xl bg-slate-50 text-slate-700 hover:bg-slate-100 font-semibold text-xs transition border border-slate-200"
            >
                View Receipt
            </a>
        </div>
    @endif
</article>
