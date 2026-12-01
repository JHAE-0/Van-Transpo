@extends('layouts.app')

@section('title', 'Search Van Trips - PUP Lopez')

@section('content')
<div class="space-y-6">
    <!-- Search Filter Form -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Search Van Routes &amp; Trips</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Filter scheduled departures across Lopez van stops by destination, boarding hub, time of day, or travel date.
                </p>
            </div>
            @if ($hasFilters)
                <a href="{{ route('search', ['date' => $selectedDate]) }}" class="text-xs font-semibold text-slate-500 hover:text-amber-600 self-start sm:self-auto">
                    Reset filters
                </a>
            @endif
        </div>

        <form action="{{ route('search') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-4">
                <label for="destination" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Destination
                </label>
                <input
                    type="text"
                    id="destination"
                    name="destination"
                    value="{{ $destination }}"
                    placeholder="e.g. Lucena, Daet, Gumaca..."
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="stop_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Boarding Stop
                </label>
                <select
                    id="stop_id"
                    name="stop_id"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
                    <option value="">All Lopez Stops</option>
                    @foreach ($stops as $stop)
                        <option value="{{ $stop->id }}" {{ $selectedStopId === $stop->id ? 'selected' : '' }}>
                            {{ $stop->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="time_slot" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Time Slot
                </label>
                <select
                    id="time_slot"
                    name="time_slot"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
                    <option value="">Any Time</option>
                    <option value="morning" {{ $timeSlot === 'morning' ? 'selected' : '' }}>Morning (&lt; 12 PM)</option>
                    <option value="afternoon" {{ $timeSlot === 'afternoon' ? 'selected' : '' }}>Afternoon (12–5 PM)</option>
                    <option value="evening" {{ $timeSlot === 'evening' ? 'selected' : '' }}>Evening (5 PM+)</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="search-date" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Travel Date
                </label>
                <input
                    type="date"
                    id="search-date"
                    name="date"
                    value="{{ $selectedDate }}"
                    min="{{ $today }}"
                    max="{{ $maxDate }}"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden cursor-pointer"
                >
            </div>

            <div class="sm:col-span-2 lg:col-span-1 flex items-end">
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-4 py-2 rounded-xl bg-amber-500 text-white font-semibold text-sm hover:bg-amber-600 active:bg-amber-700 transition shadow-xs cursor-pointer"
                >
                    Filter
                </button>
            </div>
        </form>

        @if ($popularDestinations->isNotEmpty())
            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-slate-400">Popular:</span>
                @foreach ($popularDestinations as $destOption)
                    <a
                        href="{{ route('search', ['destination' => $destOption, 'date' => $selectedDate]) }}"
                        class="px-2.5 py-1 rounded-lg border text-xs font-medium transition {{ $destination === $destOption ? 'bg-amber-50 border-amber-300 text-amber-800 font-semibold' : 'bg-slate-50 border-slate-200 text-slate-600 hover:border-amber-300 hover:text-amber-700' }}"
                    >
                        {{ $destOption }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Results Section -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    @if ($destination !== '')
                        Trips to "{{ $destination }}" on {{ $selectedDateCarbon->format('l, M j, Y') }}
                    @else
                        All Operating Trips on {{ $selectedDateCarbon->format('l, M j, Y') }}
                    @endif
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Showing active schedules matching your selected date and filters.
                </p>
            </div>

            <span class="self-start sm:self-auto text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                {{ $results->count() }} {{ $results->count() === 1 ? 'trip' : 'trips' }} found
            </span>
        </div>

        @if ($results->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center bg-slate-50/50">
                <div class="text-3xl mb-2">🚫</div>
                <h3 class="text-sm font-bold text-slate-700">No Trips Found</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                    We couldn't find any active trips matching your filters on {{ $selectedDateCarbon->format('l, F j') }}.
                </p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('search', ['date' => $selectedDate]) }}" class="px-3 py-1.5 bg-amber-500 text-white rounded-lg text-xs font-semibold hover:bg-amber-600 transition">
                        Show All Trips on This Date
                    </a>
                    <a href="{{ route('map', ['date' => $selectedDate]) }}" class="px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-600 hover:border-amber-300 hover:text-amber-700 transition">
                        View Stops Map
                    </a>
                </div>
            </div>
        @else
            <!-- Mobile Card View -->
            <div class="space-y-3 sm:hidden">
                @foreach ($results as $trip)
                    <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-base text-slate-900">{{ $trip->destination }}</div>
                                <a href="{{ route('stops.show', ['stop' => $trip->stop_id, 'date' => $selectedDate]) }}" class="text-xs text-slate-600 underline underline-offset-2 hover:text-amber-600">
                                    {{ $trip->stop->name }}
                                </a>
                            </div>
                            <span class="font-extrabold text-sm text-emerald-700 shrink-0">
                                ₱{{ number_format((float) $trip->fare, 2) }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between text-xs text-slate-600">
                            <span class="font-semibold text-slate-800">🕒 {{ $trip->formatted_departure_time }}</span>
                            @if ($trip->is_available)
                                <span class="px-2 py-0.5 rounded-full font-semibold bg-emerald-100 text-emerald-800">
                                    {{ $trip->seats_left }} / {{ $trip->capacity }} left
                                </span>
                            @elseif ($trip->is_past_cutoff)
                                <span class="px-2 py-0.5 rounded-full font-medium bg-slate-100 text-slate-600">Past Cutoff</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full font-medium bg-rose-100 text-rose-700">Fully Booked</span>
                            @endif
                        </div>

                        <div>
                            @if ($trip->is_available)
                                <a
                                    href="{{ route('trips.reserve', ['trip' => $trip->id, 'date' => $selectedDate]) }}"
                                    class="w-full inline-flex justify-center items-center px-3.5 py-2 rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 transition shadow-2xs"
                                >
                                    Reserve Seat
                                </a>
                            @else
                                <button disabled class="w-full inline-flex justify-center items-center px-3.5 py-2 rounded-xl bg-slate-100 text-slate-400 font-medium text-xs cursor-not-allowed">
                                    Unavailable
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Desktop Table View -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead>
                        <tr class="text-xs uppercase font-semibold tracking-wider text-slate-400 bg-slate-50/60">
                            <th class="py-3 px-4">Destination</th>
                            <th class="py-3 px-4">Boarding Stop</th>
                            <th class="py-3 px-4">Departure Time</th>
                            <th class="py-3 px-4">Fare</th>
                            <th class="py-3 px-4">Seats Left</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($results as $trip)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-4 px-4 font-bold text-slate-900">
                                    {{ $trip->destination }}
                                </td>
                                <td class="py-4 px-4">
                                    <a
                                        href="{{ route('stops.show', ['stop' => $trip->stop_id, 'date' => $selectedDate]) }}"
                                        class="font-medium text-slate-800 hover:text-amber-600 transition underline underline-offset-2"
                                    >
                                        {{ $trip->stop->name }}
                                    </a>
                                </td>
                                <td class="py-4 px-4 text-slate-700 font-medium">
                                    {{ $trip->formatted_departure_time }}
                                </td>
                                <td class="py-4 px-4 font-bold text-emerald-700">
                                    ₱{{ number_format((float) $trip->fare, 2) }}
                                </td>
                                <td class="py-4 px-4">
                                    @if ($trip->is_available)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                            {{ $trip->seats_left }} / {{ $trip->capacity }} seats left
                                        </span>
                                    @elseif ($trip->is_past_cutoff)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                            Past Cutoff
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-100 text-rose-700">
                                            Fully Booked
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right">
                                    @if ($trip->is_available)
                                        <a
                                            href="{{ route('trips.reserve', ['trip' => $trip->id, 'date' => $selectedDate]) }}"
                                            class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 active:bg-amber-700 transition shadow-2xs"
                                        >
                                            Reserve Seat
                                        </a>
                                    @else
                                        <button disabled class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-slate-100 text-slate-400 font-medium text-xs cursor-not-allowed">
                                            Unavailable
                                        </button>
                                    @endif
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
