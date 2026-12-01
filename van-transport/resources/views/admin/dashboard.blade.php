@extends('layouts.admin')

@section('title', 'Admin Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Overview</h1>
            <p class="text-xs text-slate-500 mt-1">
                Monitoring today's van operations in Lopez: <strong>{{ $today->format('l, F j, Y') }}</strong>
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.trips.create') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 transition shadow-2xs">
                + Add Trip
            </a>
            <a href="{{ route('admin.stops.create') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition shadow-2xs">
                + Add Stop
            </a>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 block">Total Stops</span>
                    <span class="text-2xl font-black text-slate-900 mt-1 block">{{ $totalStops }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg">
                    📍
                </div>
            </div>
            <a href="{{ route('admin.stops.index') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-700 mt-3 inline-block">
                Manage stops &rarr;
            </a>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 block">Active Trip Routes</span>
                    <span class="text-2xl font-black text-slate-900 mt-1 block">{{ $totalRoutes }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-lg">
                    🚐
                </div>
            </div>
            <a href="{{ route('admin.trips.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 mt-3 inline-block">
                View all routes &rarr;
            </a>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 block">Today's Active Reservations</span>
                    <span class="text-2xl font-black text-emerald-700 mt-1 block">{{ $todayReservationsCount }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg">
                    🎟️
                </div>
            </div>
            <a href="{{ route('admin.reservations.index', ['date' => $dateStr]) }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 mt-3 inline-block">
                View boarding lists &rarr;
            </a>
        </div>
    </div>

    <!-- Today's Operating Trips Table -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Today's Operating Trips</h2>
                <p class="text-xs text-slate-500 mt-0.5">Schedules active on {{ $today->format('l') }}s</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                {{ $todayTrips->count() }} scheduled
            </span>
        </div>

        @if ($todayTrips->isEmpty())
            <div class="text-center py-8 text-slate-500 text-sm">
                No active trips scheduled to operate today.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead>
                        <tr class="text-xs uppercase font-semibold tracking-wider text-slate-400 bg-slate-50/60">
                            <th class="py-3 px-4">Departure</th>
                            <th class="py-3 px-4">Destination</th>
                            <th class="py-3 px-4">Boarding Stop</th>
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
                                <td class="py-3 px-4 text-slate-600 text-xs">
                                    {{ $trip->stop->name }}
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
                                        href="{{ route('admin.reservations.index', ['trip_id' => $trip->id, 'date' => $dateStr]) }}"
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
