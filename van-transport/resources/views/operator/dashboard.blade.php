@extends('layouts.operator')

@section('title', 'Operator Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-800 mb-1">
                {{ $terminal->name }}
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Operator Dashboard</h1>
            <p class="text-xs text-slate-500 mt-1">
                {{ $today->format('l, F j, Y') }} &middot; {{ $terminal->description ?: 'Terminal boarding schedule' }}
            </p>
        </div>
    </div>

    <!-- Reservations & Boarding Summary -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Reservations &amp; Boarding</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ $today->format('l') }}'s passenger summary</p>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-2xs font-semibold uppercase tracking-wider text-slate-500">Total Bookings</p>
                <p class="mt-1 text-2xl font-bold text-slate-800">{{ $totalBookings }}</p>
                <p class="text-2xs text-slate-400">All reservations today</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-2xs font-semibold uppercase tracking-wider text-slate-500">Trips Today</p>
                <p class="mt-1 text-2xl font-bold text-slate-800">{{ $todayTrips->count() }}</p>
                <p class="text-2xs text-slate-400">Scheduled departures</p>
            </div>

            <a href="{{ route('operator.reservations.index') }}" class="group rounded-xl border border-amber-200 bg-amber-50 p-4 transition hover:border-amber-300 hover:bg-amber-100">
                <p class="text-2xs font-semibold uppercase tracking-wider text-amber-700">Seats Left</p>
                <p class="mt-1 text-2xl font-bold text-amber-800">{{ $seatsLeft }}</p>
                <p class="text-2xs font-semibold text-amber-700 group-hover:underline">View boarding lists &rarr;</p>
            </a>

            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <p class="text-2xs font-semibold uppercase tracking-wider text-emerald-700">Seats Occupied</p>
                <p class="mt-1 text-2xl font-bold text-emerald-800">{{ $occupiedBookings }}</p>
                <p class="text-2xs text-emerald-700">Active &amp; boarded of {{ $totalCapacity }}</p>
            </div>
        </div>
    </div>

    <!-- Today's Operating Trips Table -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Today's Operating Trips</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ $today->format('l') }}'s departures from your terminal</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                {{ $todayTrips->count() }} scheduled
            </span>
        </div>

        @if ($todayTrips->isEmpty())
            <div class="text-center py-8 text-slate-500 text-sm">
                No active trips are scheduled to operate today.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead>
                        <tr class="text-xs uppercase font-semibold tracking-wider text-slate-400 bg-slate-50/60">
                            <th class="py-3 px-4">Departure</th>
                            <th class="py-3 px-4">Destination</th>
                            <th class="py-3 px-4">Fare</th>
                            <th class="py-3 px-4">Bookings</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($todayTrips as $trip)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3 px-4 font-bold text-slate-900">
                                    {{ Carbon\Carbon::parse($trip->departure_time)->format('h:i A') }}
                                </td>
                                <td class="py-3 px-4 font-semibold text-slate-800">
                                    {{ $trip->destination }}
                                </td>
                                <td class="py-3 px-4 font-bold text-emerald-700">
                                    ₱{{ number_format((float) $trip->fare, 2) }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-slate-900">{{ $trip->active_reservations_count }}</span>
                                    <span class="text-xs text-slate-400">/ {{ $trip->capacity }} seats</span>
                                </td>
                                <td class="py-3 px-4">
                                    @if ($trip->is_past_cutoff)
                                        <span class="px-2 py-0.5 rounded text-2xs font-semibold bg-slate-100 text-slate-600">Departed / Cutoff</span>
                                    @elseif ($trip->seats_left === 0)
                                        <span class="px-2 py-0.5 rounded text-2xs font-semibold bg-rose-100 text-rose-700">Full</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-2xs font-semibold bg-emerald-100 text-emerald-800">{{ $trip->seats_left }} left</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a
                                        href="{{ route('operator.reservations.index', ['trip_id' => $trip->id, 'date' => $dateStr]) }}"
                                        class="inline-flex items-center px-3 py-1 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 font-semibold text-xs transition border border-amber-200"
                                    >
                                        Boarding List &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
