@extends('layouts.system')

@section('title', 'Create Terminal Operator')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Create Terminal Operator</h1>
            <p class="text-xs text-slate-500 mt-1">
                Create an operator account and link it to an existing terminal or a new one.
            </p>
        </div>
        <a href="{{ route('system.operators.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
            &larr; Back to Operators
        </a>
    </div>

    @php
        $defaultMode = old('terminal_mode', $terminals->isNotEmpty() ? 'existing' : 'new');
    @endphp

    <form
        action="{{ route('system.operators.store') }}"
        method="POST"
        class="bg-white rounded-2xl p-6 border border-slate-200 shadow-2xs space-y-6"
    >
        @csrf

        <div class="space-y-4">
            <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">Operator Account</h2>

            <div class="grid grid-cols-1 sm:grid-cols-6 gap-4">
                <div class="sm:col-span-2">
                    <label for="first_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        First Name <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="{{ old('first_name') }}"
                        required
                        maxlength="80"
                        placeholder="e.g. Juan"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="middle_initial" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Middle Initial
                    </label>
                    <input
                        type="text"
                        id="middle_initial"
                        name="middle_initial"
                        value="{{ old('middle_initial') }}"
                        maxlength="5"
                        placeholder="e.g. R"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="last_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Last Name <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="{{ old('last_name') }}"
                        required
                        maxlength="80"
                        placeholder="e.g. Dela Cruz"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Email Address <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Mobile Number <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="{{ old('phone') }}"
                        required
                        placeholder="09123456789"
                        inputmode="tel"
                        class="w-full font-mono rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                    >
                    <p class="text-2xs text-slate-500 mt-1">Shown on student reservation receipts for this terminal (e.g. 09123456789 or +639123456789).</p>
                </div>

                <div class="sm:col-span-3">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Password <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        minlength="8"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Confirm Password <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        minlength="8"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                    >
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">Terminal</h2>

            <div class="flex flex-wrap gap-3">
                @if ($terminals->isNotEmpty())
                    <label class="flex items-center space-x-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="radio" name="terminal_mode" value="existing" {{ $defaultMode === 'existing' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-400">
                        <span>Use an existing terminal</span>
                    </label>
                @endif
                <label class="flex items-center space-x-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="radio" name="terminal_mode" value="new" {{ $defaultMode === 'new' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-400">
                    <span>Create a new terminal</span>
                </label>
            </div>

            <div id="existing-terminal-fields" class="{{ $defaultMode === 'existing' ? '' : 'hidden' }}">
                <label for="terminal_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Existing Terminal
                </label>
                <select
                    id="terminal_id"
                    name="terminal_id"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                >
                    <option value="">Select a terminal...</option>
                    @foreach ($terminals as $terminal)
                        <option value="{{ $terminal->id }}" {{ (string) old('terminal_id') === (string) $terminal->id ? 'selected' : '' }}>
                            {{ $terminal->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="new-terminal-fields" class="{{ $defaultMode === 'new' ? '' : 'hidden' }} space-y-4">
                <div>
                    <label for="terminal_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        New Terminal Name
                    </label>
                    <input
                        type="text"
                        id="terminal_name"
                        name="terminal_name"
                        value="{{ old('terminal_name') }}"
                        placeholder="e.g. Lopez Grand Central Terminal"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                    >
                </div>

                <div>
                    <label for="terminal_description" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Description & Landmarks
                    </label>
                    <textarea
                        id="terminal_description"
                        name="terminal_description"
                        rows="2"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                    >{{ old('terminal_description') }}</textarea>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Location Coordinates</span>
                        <span class="text-2xs text-slate-500">💡 Click the map or drag the marker</span>
                    </div>
                    <div class="h-56 rounded-xl border border-slate-200 overflow-hidden mb-3">
                        <div id="picker-map" class="w-full h-full"></div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="terminal_latitude" class="block text-xs font-medium text-slate-500 mb-1">Latitude</label>
                            <input
                                type="number"
                                step="0.000001"
                                id="terminal_latitude"
                                name="terminal_latitude"
                                value="{{ old('terminal_latitude', '13.885000') }}"
                                class="w-full font-mono rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                            >
                        </div>
                        <div>
                            <label for="terminal_longitude" class="block text-xs font-medium text-slate-500 mb-1">Longitude</label>
                            <input
                                type="number"
                                step="0.000001"
                                id="terminal_longitude"
                                name="terminal_longitude"
                                value="{{ old('terminal_longitude', '122.261500') }}"
                                class="w-full font-mono rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                            >
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
            <a href="{{ route('system.operators.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700 transition shadow-xs cursor-pointer">
                Create Operator
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeRadios = document.querySelectorAll('input[name="terminal_mode"]');
    const existingFields = document.getElementById('existing-terminal-fields');
    const newFields = document.getElementById('new-terminal-fields');

    const latInput = document.getElementById('terminal_latitude');
    const lngInput = document.getElementById('terminal_longitude');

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

    const marker = L.marker([initialLat, initialLng], { draggable: true }).addTo(map);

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

    function toggleMode() {
        const selected = document.querySelector('input[name="terminal_mode"]:checked');
        const mode = selected ? selected.value : 'new';

        existingFields.classList.toggle('hidden', mode !== 'existing');
        newFields.classList.toggle('hidden', mode !== 'new');

        if (mode === 'new') {
            setTimeout(function () {
                map.invalidateSize();
            }, 50);
        }
    }

    modeRadios.forEach(function (radio) {
        radio.addEventListener('change', toggleMode);
    });

    toggleMode();
});
</script>
@endpush
