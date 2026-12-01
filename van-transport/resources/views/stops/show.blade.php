@extends('layouts.app')

@section('title', $stop->name . ' - Stop Details & Trips')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Back -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('map', ['date' => $selectedDate]) }}" class="inline-flex items-center text-xs font-semibold text-slate-500 hover:text-slate-800 transition">
            &larr; Back to Map &amp; All Stops
        </a>
        <a
            href="https://www.openstreetmap.org/?mlat={{ $stop->latitude }}&mlon={{ $stop->longitude }}#map=17/{{ $stop->latitude }}/{{ $stop->longitude }}"
            target="_blank"
            rel="noreferrer"
            class="inline-flex items-center gap-1 text-xs font-semibold text-amber-600 hover:text-amber-700 transition"
        >
            Open Stop in OpenStreetMap &nearr;
        </a>
    </div>

    <!-- Stop Header & Mini Map Card -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                            Van Stop
                        </span>
                        <span class="text-xs text-slate-400 font-mono">
                            Coordinates: {{ number_format($stop->latitude, 6) }}, {{ number_format($stop->longitude, 6) }}
                        </span>
                    </div>

                    <h1 class="text-2xl font-bold text-slate-900">{{ $stop->name }}</h1>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                        {{ $stop->description ?: 'No additional description provided for this van stop.' }}
                    </p>
                </div>

                <!-- Date Selector Filter -->
                <div class="mt-6 pt-6 border-t border-slate-100">
                    <form method="GET" action="{{ route('stops.show', $stop->id) }}" class="flex flex-wrap items-center gap-3">
                        <label for="stop-date-select" class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Travel Date:
                        </label>
                        <input
                            type="date"
                            id="stop-date-select"
                            name="date"
                            value="{{ $selectedDate }}"
                            min="{{ $today }}"
                            max="{{ $maxDate }}"
                            onchange="this.form.submit()"
                            class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-amber-200 focus:border-amber-500 outline-hidden cursor-pointer"
                        >
                        <span class="text-xs text-slate-500">
                            ({{ $selectedDateCarbon->format('l, F j, Y') }})
                        </span>
                    </form>
                </div>
            </div>

            <!-- Interactive Stop Map with Fullscreen Toggle -->
            <div id="mini-map-wrapper" class="relative rounded-xl overflow-hidden border border-slate-200 h-52 lg:h-full min-h-[200px]">
                <button
                    type="button"
                    id="stop-map-enlarge-btn"
                    aria-label="Enlarge map"
                    class="absolute top-3 right-3 z-[400] inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white/95 hover:bg-white text-slate-800 text-xs font-bold shadow-md border border-slate-200 transition cursor-pointer"
                >
                    <span id="stop-map-enlarge-icon" class="text-sm leading-none" aria-hidden="true">⛶</span>
                    <span id="stop-map-enlarge-label">Enlarge Map</span>
                </button>
                <div id="stop-mini-map" class="w-full h-full z-0"></div>
            </div>
        </div>
    </div>

    <!-- Scheduled Trips on this Date -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    Departures on {{ $selectedDateCarbon->format('l, M j, Y') }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Reservations hold your seat up to 15 minutes before scheduled departure.
                </p>
            </div>
            <span class="self-start sm:self-auto text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                {{ $trips->count() }} {{ $trips->count() === 1 ? 'trip' : 'trips' }} found
            </span>
        </div>

        @if ($trips->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center bg-slate-50/50">
                <div class="text-3xl mb-2">🗓️</div>
                <h3 class="text-sm font-bold text-slate-700">No Trips Scheduled for This Date</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                    There are no active van departures scheduled from {{ $stop->name }} on {{ $selectedDateCarbon->format('l') }}s.
                    @if (($otherDaysTripsCount ?? 0) > 0)
                        This stop has {{ $otherDaysTripsCount }} active {{ $otherDaysTripsCount === 1 ? 'route' : 'routes' }} operating on other days of the week — try selecting another travel date above.
                    @else
                        Please pick another date above or check other stops on the map.
                    @endif
                </p>
            </div>
        @else
            @php
                $dayMap = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
            @endphp

            <!-- Mobile Card View -->
            <div class="space-y-3 sm:hidden">
                @foreach ($trips as $trip)
                    @php
                        $days = is_array($trip->days_of_week) ? $trip->days_of_week : [];
                        $scheduleLabel = count($days) === 7 ? 'Daily' : ($days === [1,2,3,4,5] ? 'Mon–Fri' : implode(', ', array_map(fn($d) => $dayMap[$d] ?? $d, $days)));
                    @endphp
                    <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-base text-slate-900">{{ $trip->destination }}</div>
                                <span class="text-2xs font-medium text-slate-500">Schedule: {{ $scheduleLabel }}</span>
                            </div>
                            <span class="font-extrabold text-sm text-emerald-700 shrink-0">
                                ₱{{ number_format((float) $trip->fare, 2) }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between text-xs text-slate-600">
                            <span class="font-semibold text-slate-800">🕒 {{ $trip->formatted_departure_time }}</span>
                            @if ($trip->is_available)
                                <span class="px-2 py-0.5 rounded-full font-semibold bg-emerald-100 text-emerald-800">
                                    {{ $trip->seats_left }} / {{ $trip->capacity }} seats left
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
                            <th class="py-3 px-4">Departure Time</th>
                            <th class="py-3 px-4">Days</th>
                            <th class="py-3 px-4">Fare</th>
                            <th class="py-3 px-4">Availability</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($trips as $trip)
                            @php
                                $days = is_array($trip->days_of_week) ? $trip->days_of_week : [];
                                $scheduleLabel = count($days) === 7 ? 'Daily' : ($days === [1,2,3,4,5] ? 'Mon–Fri' : implode(', ', array_map(fn($d) => $dayMap[$d] ?? $d, $days)));
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-4 px-4 font-bold text-slate-900">
                                    {{ $trip->destination }}
                                </td>
                                <td class="py-4 px-4 text-slate-700 font-medium">
                                    {{ $trip->formatted_departure_time }}
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2 py-0.5 rounded text-2xs font-semibold bg-slate-100 text-slate-600">
                                        {{ $scheduleLabel }}
                                    </span>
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
                                            Past Departure Cutoff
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const stopCoords = [{{ $stop->latitude }}, {{ $stop->longitude }}];
    const stopId = {{ $stop->id }};
    const wrapper = document.getElementById('mini-map-wrapper');
    const enlargeBtn = document.getElementById('stop-map-enlarge-btn');
    const enlargeLabel = document.getElementById('stop-map-enlarge-label');
    const enlargeIcon = document.getElementById('stop-map-enlarge-icon');

    const stopMap = L.map('stop-mini-map', {
        zoomControl: true,
        dragging: true,
        scrollWheelZoom: false,
        doubleClickZoom: true,
        touchZoom: true,
        boxZoom: true,
        keyboard: true,
    }).setView(stopCoords, 15);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">OpenStreetMap</a> contributors'
    }).addTo(stopMap);

    L.marker(stopCoords)
        .addTo(stopMap)
        .bindPopup("<strong>{{ addslashes($stop->name) }}</strong><br><span class='text-xs text-slate-500'>Boarding stop</span>")
        .openPopup();

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    fetch(`{{ route('stops.json') }}?date={{ $selectedDate }}`)
        .then(res => res.json())
        .then(data => {
            (data.stops || []).forEach(stop => {
                if (stop.id === stopId) {
                    return;
                }

                L.circleMarker([stop.latitude, stop.longitude], {
                    radius: 6,
                    color: '#d97706',
                    weight: 2,
                    fillColor: '#fbbf24',
                    fillOpacity: 0.9,
                })
                    .addTo(stopMap)
                    .bindPopup(`<div class="text-xs"><strong>${escapeHtml(stop.name)}</strong><br><a href="${stop.stop_url}" class="text-amber-600 font-semibold">View stop &rarr;</a></div>`);
            });
        })
        .catch(error => console.error('Unable to load nearby stops:', error));

    let isFullscreen = false;
    const fullscreenClasses = ['fixed', 'inset-0', 'z-[1000]', 'w-screen', 'h-screen', 'm-0', 'p-0', 'rounded-none', 'border-0'];
    const wrapperRestoreClasses = ['relative', 'rounded-xl', 'border', 'border-slate-200', 'h-52', 'lg:h-full', 'min-h-[200px]'];

    function setFullscreen(enabled) {
        isFullscreen = enabled;

        if (enabled) {
            wrapper.classList.remove(...wrapperRestoreClasses);
            wrapper.classList.add(...fullscreenClasses);
            stopMap.scrollWheelZoom.enable();
            document.body.classList.add('overflow-hidden');
            enlargeLabel.textContent = 'Minimize Map';
            enlargeIcon.textContent = '⤡';
            enlargeBtn.setAttribute('aria-label', 'Minimize map');
        } else {
            wrapper.classList.remove(...fullscreenClasses);
            wrapper.classList.add(...wrapperRestoreClasses);
            stopMap.scrollWheelZoom.disable();
            document.body.classList.remove('overflow-hidden');
            enlargeLabel.textContent = 'Enlarge Map';
            enlargeIcon.textContent = '⛶';
            enlargeBtn.setAttribute('aria-label', 'Enlarge map');
        }

        // Let the browser apply the new dimensions before Leaflet recalculates tiles.
        window.setTimeout(() => stopMap.invalidateSize(), 120);
    }

    enlargeBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        setFullscreen(!isFullscreen);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isFullscreen) {
            setFullscreen(false);
        }
    });
});
</script>
@endpush
