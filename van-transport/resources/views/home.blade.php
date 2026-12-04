@extends('layouts.app')

@section('title', 'Home - PUP Lopez Van Transport')

@section('content')
<div class="space-y-8">
    <!-- 1. Hero + Quick Trip Search -->
    <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-7 space-y-4">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                    PUP Lopez Student Commuter Guide
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-900 leading-tight">
                    Find Your Van Stop &amp; Reserve a Seat Around Lopez, Quezon
                </h1>
                <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-2xl">
                    Check van schedules, fares, and real-time seat availability across Lopez pickup hubs. Reserve your seat up to {{ $maxDays }} days ahead with your commuter account.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a
                        href="{{ route('map') }}"
                        class="inline-flex items-center px-4 py-2.5 rounded-xl bg-amber-500 text-white font-semibold text-sm hover:bg-amber-600 active:bg-amber-700 transition shadow-xs"
                    >
                        Explore Map &amp; Stops &rarr;
                    </a>
                    @auth
                        @if (auth()->user()->isStudent())
                            <a
                                href="{{ route('reservations.my') }}"
                                class="inline-flex items-center px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold text-sm hover:bg-slate-50 transition shadow-2xs"
                            >
                                My Reservations
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            <!-- Quick Trip Search Action -->
            <div class="lg:col-span-5 bg-slate-50 rounded-2xl p-5 border border-slate-200">
                <h2 class="text-sm font-bold text-slate-900 mb-1">Quick Trip Search</h2>
                <p class="text-xs text-slate-500 mb-4">Find departures for {{ $todayFormatted }} or up to {{ $maxDays }} days ahead.</p>

                <div class="space-y-3">
                    <div>
                        <label for="home-date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Travel Date
                        </label>
                        <input
                            type="date"
                            id="home-date"
                            name="date"
                            value="{{ $today }}"
                            min="{{ $today }}"
                            max="{{ $maxDate }}"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden cursor-pointer"
                        >
                    </div>

                    <a
                        id="home-search-link"
                        href="{{ route('search', ['date' => $today]) }}"
                        class="w-full inline-flex justify-center items-center gap-2 px-4 py-3 rounded-xl bg-amber-500 text-white font-bold text-sm hover:bg-amber-600 active:bg-amber-700 transition shadow-xs"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Search All Trips &amp; Routes &rarr;</span>
                    </a>
                </div>

                <p class="text-2xs text-slate-400 mt-2.5 text-center">
                    Browse every route and schedule for your chosen date.
                </p>
            </div>
        </div>
    </section>

    <!-- 2. Live Service Snapshot -->
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <span class="text-xs uppercase font-semibold tracking-wider text-slate-400 block">Active Van Stops</span>
                <span class="text-2xl font-black text-slate-900 mt-1 block">{{ $stopsCount }}</span>
                <a href="{{ route('map') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-700 mt-1 inline-block">View on map &rarr;</a>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl">
                📍
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <span class="text-xs uppercase font-semibold tracking-wider text-slate-400 block">Active Schedules</span>
                <span class="text-2xl font-black text-slate-900 mt-1 block">{{ $totalRoutes }}</span>
                <a href="{{ route('search') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-700 mt-1 inline-block">Browse all routes &rarr;</a>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-xl">
                🚐
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <span class="text-xs uppercase font-semibold tracking-wider text-slate-400 block">Trips Operating Today</span>
                <span class="text-2xl font-black text-emerald-700 mt-1 block">{{ $todayTripsCount }}</span>
                <span class="text-xs text-slate-500 mt-1 block">{{ $upcomingTrips->count() }} still open for booking</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl">
                🕒
            </div>
        </div>
    </section>

    <!-- 3. Upcoming Departures Today -->
    <section class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Next Vans Leaving Today</h2>
                <p class="text-xs text-slate-500">
                    Upcoming trips still accepting reservations (closes {{ $cutoffMinutes }} minutes before departure).
                </p>
            </div>
            <a href="{{ route('search', ['date' => $today]) }}" class="text-xs font-semibold text-amber-600 hover:text-amber-700">
                View all today's trips &rarr;
            </a>
        </div>

        @if ($activeTodayReservation)
            <div class="mb-4">
                @include('reservations.partials.date-limit-notice', [
                    'reservation' => $activeTodayReservation,
                    'dateLabel' => 'today',
                ])
            </div>
        @endif

        @if ($upcomingTrips->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center bg-slate-50/50">
                <div class="text-2xl mb-1">🌙</div>
                <h3 class="text-sm font-bold text-slate-700">No Upcoming Departures Left Today</h3>
                <p class="text-xs text-slate-500 mt-1">
                    All trips for today have already departed or passed the {{ $cutoffMinutes }}-minute booking cutoff. You can still reserve for tomorrow or up to {{ $maxDays }} days ahead.
                </p>
                <a href="{{ route('search', ['date' => \Carbon\Carbon::parse($today)->addDay()->toDateString()]) }}" class="mt-3 inline-flex items-center px-3.5 py-1.5 rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 transition">
                    Browse Tomorrow's Trips &rarr;
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($upcomingTrips as $trip)
                    <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/40 hover:border-amber-300 transition flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                    {{ $trip->formatted_departure_time }}
                                </span>
                                <span class="text-sm font-extrabold text-emerald-700">
                                    ₱{{ number_format((float) $trip->fare, 2) }}
                                </span>
                            </div>

                            <h3 class="font-bold text-base text-slate-900 mt-2.5">{{ $trip->destination }}</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Boarding at
                                <a href="{{ route('stops.show', ['stop' => $trip->stop_id, 'date' => $today]) }}" class="font-medium text-slate-700 hover:text-amber-600 underline underline-offset-2">
                                    {{ $trip->stop->name }}
                                </a>
                            </p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-200/80 flex items-center justify-between">
                            @if ($trip->seats_left > 0)
                                <span class="text-xs font-semibold text-emerald-700">
                                    {{ $trip->seats_left }} / {{ $trip->capacity }} seats left
                                </span>
                                @if ($activeTodayReservation)
                                    <button
                                        type="button"
                                        disabled
                                        title="You already hold an active reservation for today"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 text-slate-500 text-xs font-medium cursor-not-allowed"
                                    >
                                        {{ $activeTodayReservation->trip_id === $trip->id ? 'Reserved by You' : 'Reserved Today' }}
                                    </button>
                                @else
                                    <a
                                        href="{{ route('trips.reserve', ['trip' => $trip->id, 'date' => $today]) }}"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg bg-amber-500 text-white text-xs font-semibold hover:bg-amber-600 transition shadow-2xs"
                                    >
                                        Reserve Seat
                                    </a>
                                @endif
                            @else
                                <span class="text-xs font-semibold text-rose-700">Fully Booked</span>
                                <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-400 text-xs font-medium">Full</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- 4. Popular Destinations & Starting Fares -->
    @if ($popularDestinations->isNotEmpty())
        <section class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Popular Destinations &amp; Starting Fares</h2>
                    <p class="text-xs text-slate-500">Click any destination to view matching trips and schedules.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($popularDestinations as $item)
                    <a
                        href="{{ route('search', ['destination' => $item['destination'], 'date' => $today]) }}"
                        class="group flex items-center justify-between p-4 rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-amber-50/50 hover:border-amber-300 transition"
                    >
                        <div>
                            <div class="font-bold text-sm text-slate-900 group-hover:text-amber-700 transition">
                                {{ $item['destination'] }}
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $item['trips_count'] }} scheduled {{ $item['trips_count'] === 1 ? 'route' : 'routes' }}
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-2xs uppercase tracking-wider font-semibold text-slate-400 block">From</span>
                            <span class="font-extrabold text-sm text-emerald-700">₱{{ number_format($item['min_fare'], 2) }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <!-- 5. How It Works & Commuter Rules -->
    <section class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
        <div class="mb-5">
            <h2 class="text-lg font-bold text-slate-900">How Seat Reservation Works</h2>
            <p class="text-xs text-slate-500">Simple commuter guidelines for PUP Lopez students.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-xl bg-slate-50 p-4 border border-slate-200/80">
                <div class="w-8 h-8 rounded-lg bg-amber-500 text-white font-bold text-sm flex items-center justify-center mb-3">1</div>
                <h3 class="font-bold text-sm text-slate-900">Find Your Stop or Route</h3>
                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                    Use the <a href="{{ route('map') }}" class="text-amber-600 font-semibold hover:underline">Map &amp; Stops</a> page to check nearby pickup terminals or search directly by destination.
                </p>
            </div>

            <div class="rounded-xl bg-slate-50 p-4 border border-slate-200/80">
                <div class="w-8 h-8 rounded-lg bg-amber-500 text-white font-bold text-sm flex items-center justify-center mb-3">2</div>
                <h3 class="font-bold text-sm text-slate-900">Reserve 1 Seat Online</h3>
                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                    Enter only your name and Philippine mobile number to get a 6-character code. Book up to {{ $maxDays }} days ahead and at least {{ $cutoffMinutes }} minutes before departure.
                </p>
            </div>

            <div class="rounded-xl bg-slate-50 p-4 border border-slate-200/80">
                <div class="w-8 h-8 rounded-lg bg-amber-500 text-white font-bold text-sm flex items-center justify-center mb-3">3</div>
                <h3 class="font-bold text-sm text-slate-900">Arrive Early &amp; Pay at Boarding</h3>
                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                    Show your 6-character code at the stop 15 minutes prior and pay the fare to the operator. Changed plans?
                    @auth
                        @if (auth()->user()->isStudent())
                            Release your seat anytime on <a href="{{ route('reservations.my') }}" class="text-amber-600 font-semibold hover:underline">My Reservations</a>.
                        @else
                            Reservations are managed from student accounts.
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="text-amber-600 font-semibold hover:underline">Log in</a> to release your seat from My Reservations.
                    @endauth
                </p>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dateInput = document.getElementById('home-date');
    const searchLink = document.getElementById('home-search-link');

    if (!dateInput || !searchLink) {
        return;
    }

    const searchBaseUrl = @json(route('search'));

    function syncSearchLink() {
        const url = new URL(searchBaseUrl, window.location.origin);
        url.searchParams.set('date', dateInput.value);
        searchLink.href = url.toString();
    }

    dateInput.addEventListener('change', syncSearchLink);
    syncSearchLink();
});
</script>
@endpush
