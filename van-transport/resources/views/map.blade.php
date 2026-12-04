@extends('layouts.app')

@section('title', 'Lopez Van Stops & Schedule Map - PUP Lopez')

@section('content')
<div class="space-y-6">
    <!-- Active Reservation Notice for Selected Date (populated dynamically) -->
    <div id="map-active-reservation-notice" class="hidden rounded-xl border border-amber-300 bg-amber-50/90 p-4 text-amber-950 shadow-2xs" role="status"></div>

    <!-- Side-by-Side Workspace: Controls & Stop Locator + Compact Interactive Map -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <!-- Left Container: Lopez Van Stops & Schedule Map Controls -->
        <div class="lg:col-span-5 bg-white rounded-2xl p-5 border border-slate-200 shadow-xs flex flex-col justify-between space-y-4">
            <div class="space-y-4">
                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold uppercase tracking-wider bg-amber-100 text-amber-800 mb-2">
                        Interactive Map
                    </span>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                        Lopez Van Stops &amp; Schedule Map
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1">
                        Select a travel date to view available van trips, departure times, fares, and remaining seats across Lopez stops.
                    </p>
                </div>

                <!-- Controls: Date selector & Destination Search -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div>
                        <label for="date-select" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                            Travel Date
                        </label>
                        <input
                            type="date"
                            id="date-select"
                            name="date"
                            value="{{ $selectedDate }}"
                            min="{{ $today }}"
                            max="{{ $maxDate }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden cursor-pointer"
                        >
                    </div>

                    <form action="{{ route('search') }}" method="GET" class="space-y-1.5">
                        <input type="hidden" name="date" id="search-hidden-date" value="{{ $selectedDate }}">
                        <label for="map-destination-search" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Search Destination
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                type="text"
                                id="map-destination-search"
                                name="destination"
                                placeholder="e.g. Lucena, Daet, Gumaca..."
                                class="flex-1 min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                            >
                            <button
                                type="submit"
                                class="inline-flex items-center px-4 py-2 rounded-xl bg-amber-500 text-white font-semibold text-sm hover:bg-amber-600 active:bg-amber-700 transition shadow-xs cursor-pointer shrink-0"
                            >
                                Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Compact Quick Stop Locator -->
            <div class="pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Quick Stop Locator</span>
                    <span class="text-2xs text-slate-400">Click to focus on map</span>
                </div>
                <div class="space-y-1.5 max-h-36 overflow-y-auto pr-1" id="quick-stop-list">
                    @foreach ($stops as $stop)
                        <button
                            type="button"
                            data-stop-focus="{{ $stop->id }}"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg border border-slate-200 bg-slate-50/70 hover:bg-amber-50 hover:border-amber-300 text-left transition cursor-pointer"
                        >
                            <span class="text-xs font-semibold text-slate-800 truncate pr-2">{{ $stop->name }}</span>
                            <span class="text-2xs font-medium text-slate-500 shrink-0">{{ $stop->trips_count }} routes</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Container: Compact Interactive Map with Click-to-Interact Lock -->
        <div id="map-wrapper" class="lg:col-span-7 relative bg-white rounded-2xl p-2 border border-slate-200 shadow-xs overflow-hidden transition-all">
            <!-- Loading Overlay -->
            <div id="map-loading" class="hidden absolute inset-0 z-20 bg-white/75 backdrop-blur-xs flex items-center justify-center">
                <div class="inline-flex items-center px-4 py-2 rounded-full bg-white shadow-md border border-slate-200 text-sm font-medium text-slate-700">
                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    Updating trips for selected date...
                </div>
            </div>

            <!-- Fullscreen Toggle (always available, above Leaflet controls) -->
            <button
                type="button"
                id="map-enlarge-btn"
                aria-label="Enlarge map"
                class="absolute top-4 right-4 z-[400] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/95 hover:bg-white text-slate-800 text-xs font-bold shadow-md border border-slate-200 transition cursor-pointer"
            >
                <span id="map-enlarge-icon" class="text-sm leading-none" aria-hidden="true">⛶</span>
                <span id="map-enlarge-label">Enlarge Map</span>
            </button>

            <!-- Click-to-Interact Gate Overlay (prevents scroll/hover hijacking until clicked) -->
            <button
                type="button"
                id="map-interact-overlay"
                aria-label="Click map to enable pan and zoom"
                class="absolute inset-2 z-10 rounded-xl bg-slate-900/10 hover:bg-slate-900/15 transition flex items-end justify-center p-4 cursor-pointer group"
            >
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/95 text-slate-800 text-xs font-bold shadow-md border border-slate-200 group-hover:border-amber-400 group-hover:text-amber-700 transition">
                    <span>🖱️</span>
                    <span>Click map to interact (pan, zoom &amp; view stops)</span>
                </span>
            </button>

            <!-- Floating Lock Button (shown while map is unlocked, clear of Leaflet zoom controls) -->
            <button
                type="button"
                id="map-lock-btn"
                class="hidden absolute top-4 left-14 z-[400] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900/90 hover:bg-slate-900 text-white text-xs font-semibold shadow-md cursor-pointer transition"
            >
                <span>🔒</span>
                <span>Lock Map</span>
            </button>

            <div id="van-map" class="w-full h-[340px] sm:h-[380px] lg:h-[430px] rounded-xl z-0"></div>
        </div>
    </div>

    <!-- Stops Directory Cards -->
    <div class="mt-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-slate-900">Stops Around Lopez, Quezon</h2>
            <span class="text-xs text-slate-500 font-medium">{{ $stops->count() }} stops in service</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($stops as $stop)
                <div class="bg-white rounded-xl p-5 border border-slate-200 hover:border-amber-300 transition shadow-2xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800 mb-2">
                                Stop
                            </span>
                            <span class="text-xs text-slate-400 font-mono">
                                {{ number_format($stop->latitude, 4) }}, {{ number_format($stop->longitude, 4) }}
                            </span>
                        </div>
                        <h3 class="font-bold text-base text-slate-900 mb-1">{{ $stop->name }}</h3>
                        <p class="text-xs text-slate-600 line-clamp-2 mb-4">{{ $stop->description }}</p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">
                            {{ $stop->trips_count }} registered route{{ $stop->trips_count === 1 ? '' : 's' }}
                        </span>
                        <a
                            href="{{ route('stops.show', ['stop' => $stop->id, 'date' => $selectedDate]) }}"
                            class="inline-flex items-center text-xs font-semibold text-amber-600 hover:text-amber-700"
                        >
                            View Stop &amp; Trips &rarr;
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultCenter = [{{ $mapCenter['latitude'] }}, {{ $mapCenter['longitude'] }}];
    const defaultZoom = {{ $mapCenter['zoom'] }};
    const datePicker = document.getElementById('date-select');
    const searchHiddenDate = document.getElementById('search-hidden-date');
    const loadingOverlay = document.getElementById('map-loading');
    const mapWrapper = document.getElementById('map-wrapper');
    const mapElement = document.getElementById('van-map');
    const interactOverlay = document.getElementById('map-interact-overlay');
    const lockBtn = document.getElementById('map-lock-btn');
    const enlargeBtn = document.getElementById('map-enlarge-btn');
    const enlargeLabel = document.getElementById('map-enlarge-label');
    const enlargeIcon = document.getElementById('map-enlarge-icon');

    // Initialize Leaflet Map locked by default (no hover/scroll/drag interaction until clicked)
    const map = L.map('van-map', {
        dragging: false,
        scrollWheelZoom: false,
        doubleClickZoom: false,
        touchZoom: false,
        boxZoom: false,
        keyboard: false,
    }).setView(defaultCenter, defaultZoom);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">OpenStreetMap</a> contributors'
    }).addTo(map);

    let isMapActive = false;

    function unlockMap() {
        if (isMapActive) return;
        isMapActive = true;
        map.dragging.enable();
        map.scrollWheelZoom.enable();
        map.doubleClickZoom.enable();
        map.touchZoom.enable();
        map.boxZoom.enable();
        map.keyboard.enable();
        interactOverlay.classList.add('hidden');
        lockBtn.classList.remove('hidden');
        mapWrapper.classList.add('ring-2', 'ring-amber-400', 'border-amber-400');
    }

    function lockMap() {
        if (!isMapActive) return;
        isMapActive = false;
        map.dragging.disable();
        map.scrollWheelZoom.disable();
        map.doubleClickZoom.disable();
        map.touchZoom.disable();
        map.boxZoom.disable();
        map.keyboard.disable();
        interactOverlay.classList.remove('hidden');
        lockBtn.classList.add('hidden');
        mapWrapper.classList.remove('ring-2', 'ring-amber-400', 'border-amber-400');
    }

    interactOverlay.addEventListener('click', function (e) {
        e.stopPropagation();
        unlockMap();
    });

    lockBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        lockMap();
    });

    let isMapFullscreen = false;
    let autoExpandedByPopup = false;
    let pendingPopupMinimizeTimer = null;
    let activePopupMarker = null;
    const mainElement = document.querySelector('main');
    const fullscreenClasses = ['fixed', 'inset-0', 'z-[1000]', 'w-full', 'h-full', 'm-0', 'p-0', 'rounded-none', 'border-0'];
    const wrapperRestoreClasses = ['relative', 'lg:col-span-7', 'rounded-2xl', 'p-2', 'border', 'border-slate-200'];
    const mapHeightClasses = ['h-[340px]', 'sm:h-[380px]', 'lg:h-[430px]'];
    const mapElementRestoreClasses = ['rounded-xl'];

    function setMapFullscreen(enabled) {
        if (pendingPopupMinimizeTimer) {
            clearTimeout(pendingPopupMinimizeTimer);
            pendingPopupMinimizeTimer = null;
        }

        isMapFullscreen = enabled;

        if (enabled) {
            unlockMap();
            if (mainElement) {
                mainElement.classList.remove('z-10');
                mainElement.classList.add('z-[1000]');
            }
            mapWrapper.classList.remove(...wrapperRestoreClasses);
            mapWrapper.classList.add(...fullscreenClasses);
            mapElement.classList.remove(...mapHeightClasses, ...mapElementRestoreClasses);
            mapElement.classList.add('h-full');
            document.body.classList.add('overflow-hidden');
            enlargeLabel.textContent = 'Minimize Map';
            enlargeIcon.textContent = '⤡';
            enlargeBtn.setAttribute('aria-label', 'Minimize map');
        } else {
            autoExpandedByPopup = false;
            activePopupMarker = null;
            if (mainElement) {
                mainElement.classList.remove('z-[1000]');
                mainElement.classList.add('z-10');
            }
            mapWrapper.classList.remove(...fullscreenClasses);
            mapWrapper.classList.add(...wrapperRestoreClasses);
            mapElement.classList.remove('h-full');
            mapElement.classList.add(...mapHeightClasses, ...mapElementRestoreClasses);
            document.body.classList.remove('overflow-hidden');
            enlargeLabel.textContent = 'Enlarge Map';
            enlargeIcon.textContent = '⛶';
            enlargeBtn.setAttribute('aria-label', 'Enlarge map');
        }

        // Let the browser apply the new dimensions before Leaflet recalculates tiles.
        window.setTimeout(() => {
            map.invalidateSize();
            if (enabled && activePopupMarker && activePopupMarker.isPopupOpen()) {
                map.panTo(activePopupMarker.getLatLng(), { animate: true });
                activePopupMarker.getPopup()?.update();
            }
        }, 120);
    }

    enlargeBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        if (!isMapFullscreen) {
            autoExpandedByPopup = false;
        }
        setMapFullscreen(!isMapFullscreen);
    });

    map.on('popupopen', function (e) {
        if (pendingPopupMinimizeTimer) {
            clearTimeout(pendingPopupMinimizeTimer);
            pendingPopupMinimizeTimer = null;
        }

        activePopupMarker = e.popup?._source || null;

        if (!isMapFullscreen) {
            autoExpandedByPopup = true;
            setMapFullscreen(true);
        }
    });

    map.on('popupclose', function () {
        if (!isMapFullscreen || !autoExpandedByPopup) {
            return;
        }

        pendingPopupMinimizeTimer = window.setTimeout(() => {
            pendingPopupMinimizeTimer = null;
            if (isMapFullscreen && autoExpandedByPopup) {
                setMapFullscreen(false);
            }
        }, 60);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isMapFullscreen) {
            setMapFullscreen(false);
        }
    });

    // Lock map again when user clicks outside the map container
    document.addEventListener('click', function (e) {
        if (isMapActive && !mapWrapper.contains(e.target) && !e.target.closest('[data-stop-focus]')) {
            lockMap();
        }
    });

    let markersLayer = L.layerGroup().addTo(map);
    let markersByStopId = {};
    const activeReservationNotice = document.getElementById('map-active-reservation-notice');

    function renderActiveReservationNotice(data) {
        if (!activeReservationNotice) return;

        const reservation = data.active_reservation;
        if (!reservation) {
            activeReservationNotice.classList.add('hidden');
            activeReservationNotice.innerHTML = '';
            return;
        }

        const seatBadge = reservation.seat_number
            ? `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-white/80 border border-amber-200 text-amber-900">Seat ${escapeHtml(String(reservation.seat_number))}</span>`
            : '';

        activeReservationNotice.innerHTML = `
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold uppercase tracking-wider bg-amber-200/80 text-amber-900">
                            1 Booking Per Date Limit
                        </span>
                        <span class="font-mono text-xs font-bold text-amber-900">
                            Code: ${escapeHtml(reservation.code)}
                        </span>
                        ${seatBadge}
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-amber-950">
                        You already have an active reservation for ${escapeHtml(data.date)}.
                    </p>
                    <p class="text-xs text-amber-900/90 leading-relaxed">
                        You cannot reserve another seat on any trip for this date unless you cancel your existing reservation first.
                    </p>
                </div>
                <a
                    href="${escapeHtml(reservation.my_reservations_url)}"
                    class="shrink-0 inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 transition shadow-2xs"
                >
                    My Reservations &rarr;
                </a>
            </div>
        `;
        activeReservationNotice.classList.remove('hidden');
    }

    function loadStopsForDate(date) {
        loadingOverlay.classList.remove('hidden');

        fetch(`{{ route('stops.json') }}?date=${date}`)
            .then(res => res.json())
            .then(data => {
                renderActiveReservationNotice(data);
                markersLayer.clearLayers();
                markersByStopId = {};

                if (!data.stops || data.stops.length === 0) {
                    loadingOverlay.classList.add('hidden');
                    return;
                }

                data.stops.forEach(stop => {
                    const marker = L.marker([stop.latitude, stop.longitude]);

                    let popupHtml = `
                        <div class="p-4 max-w-xs sm:max-w-sm">
                            <div class="border-b border-slate-200 pb-2 mb-3">
                                <span class="text-xs font-semibold px-2 py-0.5 rounded bg-amber-100 text-amber-800">Van Stop</span>
                                <h4 class="font-bold text-base text-slate-900 mt-1">${escapeHtml(stop.name)}</h4>
                                ${stop.description ? `<p class="text-xs text-slate-500 mt-0.5">${escapeHtml(stop.description)}</p>` : ''}
                            </div>

                            <div class="text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">
                                Departures on ${escapeHtml(data.date)} (${escapeHtml(data.weekday)}):
                            </div>
                    `;

                    if (stop.trips.length === 0) {
                        popupHtml += `
                            <p class="text-xs text-slate-500 italic py-2">No scheduled trips operating on this date.</p>
                        `;
                    } else {
                        popupHtml += `<div class="space-y-2 max-h-48 overflow-y-auto pr-1">`;
                        stop.trips.forEach(trip => {
                            popupHtml += `
                                <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-sm text-slate-800">${escapeHtml(trip.destination)}</span>
                                        <span class="font-bold text-xs text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">₱${trip.fare}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-xs mt-1 text-slate-600">
                                        <span>⏰ ${trip.formatted_time}</span>
                                        <span>💺 ${trip.seats_left} / ${trip.capacity} seats left</span>
                                    </div>
                                    <div class="mt-2 text-right">
                                        ${trip.is_available && data.active_reservation ? `
                                            <span class="inline-block px-2.5 py-1 bg-slate-200 text-slate-600 rounded text-xs font-medium cursor-not-allowed">
                                                ${data.active_reservation.trip_id === trip.id ? 'Reserved by You' : '1 Booking / Date Limit'}
                                            </span>
                                        ` : trip.is_available ? `
                                            <a href="${trip.reserve_url}" class="inline-block px-3 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded text-xs font-semibold transition">
                                                Reserve Seat
                                            </a>
                                        ` : trip.is_past_cutoff ? `
                                            <span class="inline-block px-2 py-0.5 bg-slate-200 text-slate-600 rounded text-xs font-medium">Past Cutoff</span>
                                        ` : `
                                            <span class="inline-block px-2 py-0.5 bg-rose-100 text-rose-700 rounded text-xs font-medium">Fully Booked</span>
                                        `}
                                    </div>
                                </div>
                            `;
                        });
                        popupHtml += `</div>`;
                    }

                    popupHtml += `
                            <div class="mt-3 pt-2 border-t border-slate-200 text-center">
                                <a href="${stop.stop_url}" class="text-xs font-semibold text-amber-600 hover:text-amber-700">
                                    View Full Stop Details &rarr;
                                </a>
                            </div>
                        </div>
                    `;

                    marker.bindPopup(popupHtml);
                    markersLayer.addLayer(marker);
                    markersByStopId[String(stop.id)] = { marker, stop };
                });

                loadingOverlay.classList.add('hidden');
            })
            .catch(err => {
                console.error("Error fetching stops:", err);
                loadingOverlay.classList.add('hidden');
            });
    }

    // Quick Stop Locator buttons
    document.querySelectorAll('[data-stop-focus]').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const stopId = this.getAttribute('data-stop-focus');
            const entry = markersByStopId[stopId];
            if (entry) {
                unlockMap();
                map.setView([entry.stop.latitude, entry.stop.longitude], 16, { animate: true });
                entry.marker.openPopup();
            }
        });
    });

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    datePicker.addEventListener('change', function () {
        searchHiddenDate.value = this.value;
        loadStopsForDate(this.value);
    });

    loadStopsForDate(datePicker.value);
});
</script>
@endpush
