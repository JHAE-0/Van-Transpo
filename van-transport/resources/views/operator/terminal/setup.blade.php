@extends('layouts.operator')

@section('title', 'Set Up Your Terminal')

@section('content')
@php
    $defaultMode = old('terminal_mode', $terminals->isNotEmpty() ? 'existing' : 'new');
@endphp
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-800 mb-1">
            Terminal Setup Required
        </span>
        <h1 class="text-2xl font-bold text-slate-900">Choose or Create Your Terminal</h1>
        <p class="text-xs text-slate-500 mt-1">
            Your operator account is approved, but you are not linked to a terminal yet. Select an existing terminal to handle or create a new terminal below.
        </p>
    </div>

    <form
        action="{{ route('operator.terminal.setup.store') }}"
        method="POST"
        class="bg-white rounded-2xl p-6 border border-slate-200 shadow-2xs space-y-6"
    >
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer hover:border-amber-400 transition {{ $terminals->isEmpty() ? 'opacity-60' : '' }}">
                <input
                    type="radio"
                    name="terminal_mode"
                    value="existing"
                    {{ $defaultMode === 'existing' ? 'checked' : '' }}
                    {{ $terminals->isEmpty() ? 'disabled' : '' }}
                    class="mt-1 text-amber-500 focus:ring-amber-400"
                >
                <div>
                    <span class="block text-sm font-bold text-slate-900">Handle Existing Terminal</span>
                    <span class="block text-xs text-slate-500 mt-0.5">
                        {{ $terminals->isEmpty() ? 'No existing terminals found yet.' : 'Manage an already registered terminal.' }}
                    </span>
                </div>
            </label>

            <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer hover:border-amber-400 transition">
                <input
                    type="radio"
                    name="terminal_mode"
                    value="new"
                    {{ $defaultMode === 'new' ? 'checked' : '' }}
                    class="mt-1 text-amber-500 focus:ring-amber-400"
                >
                <div>
                    <span class="block text-sm font-bold text-slate-900">Create New Terminal</span>
                    <span class="block text-xs text-slate-500 mt-0.5">
                        Add a new pickup hub and pin it on the map.
                    </span>
                </div>
            </label>
        </div>

        <div id="existing-terminal-fields" class="space-y-4">
            <div>
                <label for="terminal_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Select Terminal <span class="text-rose-500">*</span>
                </label>
                <select
                    id="terminal_id"
                    name="terminal_id"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
                    <option value="">-- Choose a terminal --</option>
                    @foreach ($terminals as $terminal)
                        <option value="{{ $terminal->id }}" {{ (string) old('terminal_id') === (string) $terminal->id ? 'selected' : '' }}>
                            {{ $terminal->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div id="new-terminal-fields" class="space-y-5">
            <div>
                <label for="terminal_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Terminal Name <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="terminal_name"
                    name="terminal_name"
                    value="{{ old('terminal_name') }}"
                    placeholder="e.g. PUP Lopez Campus Waiting Hub"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div>
                <label for="terminal_description" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Description &amp; Landmarks
                </label>
                <textarea
                    id="terminal_description"
                    name="terminal_description"
                    rows="2"
                    placeholder="Brief directions or nearby landmarks for commuters..."
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >{{ old('terminal_description') }}</textarea>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <span class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                        Location Coordinates <span class="text-rose-500">*</span>
                    </span>
                    <span class="text-2xs text-slate-500">
                        💡 Click on the map or drag the marker
                    </span>
                </div>

                <div class="h-64 rounded-xl border border-slate-200 overflow-hidden mb-3">
                    <div id="setup-picker-map" class="w-full h-full"></div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="terminal_latitude" class="block text-xs font-medium text-slate-500 mb-1">Latitude</label>
                        <input
                            type="number"
                            step="0.000001"
                            id="terminal_latitude"
                            name="terminal_latitude"
                            value="{{ old('terminal_latitude', 13.885000) }}"
                            class="w-full font-mono rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                        >
                    </div>
                    <div>
                        <label for="terminal_longitude" class="block text-xs font-medium text-slate-500 mb-1">Longitude</label>
                        <input
                            type="number"
                            step="0.000001"
                            id="terminal_longitude"
                            name="terminal_longitude"
                            value="{{ old('terminal_longitude', 122.261500) }}"
                            class="w-full font-mono rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                        >
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
            <button
                type="submit"
                class="px-5 py-2.5 rounded-xl bg-amber-500 text-white font-bold text-xs hover:bg-amber-600 transition shadow-xs cursor-pointer"
            >
                Confirm Terminal &amp; Continue
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeRadios = document.querySelectorAll('input[name="terminal_mode"]');
    const existingBox = document.getElementById('existing-terminal-fields');
    const newBox = document.getElementById('new-terminal-fields');
    const existingSelect = document.getElementById('terminal_id');
    const newName = document.getElementById('terminal_name');
    const latInput = document.getElementById('terminal_latitude');
    const lngInput = document.getElementById('terminal_longitude');

    let map = null;
    let marker = null;

    function initMapIfNeeded() {
        if (map || typeof L === 'undefined') {
            if (map) {
                setTimeout(() => map.invalidateSize(), 50);
            }
            return;
        }

        const initialLat = parseFloat(latInput.value) || 13.8850;
        const initialLng = parseFloat(lngInput.value) || 122.2615;

        map = L.map('setup-picker-map', { scrollWheelZoom: false }).setView([initialLat, initialLng], 14);
        map.on('click', function () {
            map.scrollWheelZoom.enable();
        });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        marker = L.marker([initialLat, initialLng], { draggable: true }).addTo(map);

        function updateInputs(lat, lng) {
            latInput.value = lat.toFixed(6);
            lngInput.value = lng.toFixed(6);
        }

        marker.on('dragend', function () {
            const pos = marker.getLatLng();
            updateInputs(pos.lat, pos.lng);
        });

        map.on('click', function (e) {
            marker.setLatLng(e.latlng);
            updateInputs(e.latlng.lat, e.latlng.lng);
        });
    }

    function syncMode() {
        const checked = document.querySelector('input[name="terminal_mode"]:checked');
        const mode = checked ? checked.value : 'new';
        const isExisting = mode === 'existing';

        existingBox.classList.toggle('hidden', !isExisting);
        newBox.classList.toggle('hidden', isExisting);

        if (existingSelect) existingSelect.required = isExisting;
        if (newName) newName.required = !isExisting;
        if (latInput) latInput.required = !isExisting;
        if (lngInput) lngInput.required = !isExisting;

        if (!isExisting) {
            initMapIfNeeded();
        }
    }

    modeRadios.forEach(radio => radio.addEventListener('change', syncMode));
    syncMode();
});
</script>
@endpush
