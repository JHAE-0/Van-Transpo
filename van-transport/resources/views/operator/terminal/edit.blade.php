@extends('layouts.operator')

@section('title', 'My Terminal')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-800 mb-1">
                Terminal Settings
            </span>
            <h1 class="text-2xl font-bold text-slate-900">My Terminal</h1>
            <p class="text-xs text-slate-500 mt-1">
                Update the name, description, and map location students see for your terminal.
            </p>
        </div>
    </div>

    <form
        action="{{ route('operator.terminal.update') }}"
        method="POST"
        class="bg-white rounded-2xl p-6 border border-slate-200 shadow-2xs space-y-5"
    >
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                Terminal Name <span class="text-rose-500">*</span>
            </label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $terminal->name) }}"
                required
                placeholder="e.g. PUP Lopez Campus Waiting Hub"
                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
            >
        </div>

        <div>
            <label for="description" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                Description & Landmarks
            </label>
            <textarea
                id="description"
                name="description"
                rows="2"
                placeholder="Brief directions or nearby landmarks for commuters..."
                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
            >{{ old('description', $terminal->description) }}</textarea>
        </div>

        <!-- Coordinates with Map Picker -->
        <div>
            <div class="flex items-center justify-between mb-1">
                <span class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                    Location Coordinates <span class="text-rose-500">*</span>
                </span>
                <span class="text-2xs text-slate-500">
                    💡 Click on the map below or drag the marker to set coordinates
                </span>
            </div>

            <div class="h-64 rounded-xl border border-slate-200 overflow-hidden mb-3">
                <div id="picker-map" class="w-full h-full"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="latitude" class="block text-xs font-medium text-slate-500 mb-1">Latitude</label>
                    <input
                        type="number"
                        step="0.000001"
                        id="latitude"
                        name="latitude"
                        value="{{ old('latitude', $terminal->latitude) }}"
                        required
                        class="w-full font-mono rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                </div>
                <div>
                    <label for="longitude" class="block text-xs font-medium text-slate-500 mb-1">Longitude</label>
                    <input
                        type="number"
                        step="0.000001"
                        id="longitude"
                        name="longitude"
                        value="{{ old('longitude', $terminal->longitude) }}"
                        required
                        class="w-full font-mono rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
            <button
                type="submit"
                class="px-5 py-2 rounded-xl bg-amber-500 text-white font-bold text-xs hover:bg-amber-600 transition shadow-xs cursor-pointer"
            >
                Save Terminal
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');

    let initialLat = parseFloat(latInput.value) || 13.8850;
    let initialLng = parseFloat(lngInput.value) || 122.2615;

    const map = L.map('picker-map', { scrollWheelZoom: false }).setView([initialLat, initialLng], 14);

    map.on('click', function () {
        map.scrollWheelZoom.enable();
    });

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let marker = L.marker([initialLat, initialLng], { draggable: true }).addTo(map);

    function updateInputs(lat, lng) {
        latInput.value = lat.toFixed(6);
        lngInput.value = lng.toFixed(6);
    }

    marker.on('dragend', function () {
        const position = marker.getLatLng();
        updateInputs(position.lat, position.lng);
    });

    map.on('click', function (e) {
        marker.setLatLng(e.latlng);
        updateInputs(e.latlng.lat, e.latlng.lng);
    });

    latInput.addEventListener('change', function () {
        const lat = parseFloat(this.value);
        const lng = parseFloat(lngInput.value);
        if (!isNaN(lat) && !isNaN(lng)) {
            marker.setLatLng([lat, lng]);
            map.panTo([lat, lng]);
        }
    });

    lngInput.addEventListener('change', function () {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(this.value);
        if (!isNaN(lat) && !isNaN(lng)) {
            marker.setLatLng([lat, lng]);
            map.panTo([lat, lng]);
        }
    });
});
</script>
@endpush
