@extends('layouts.operator')

@section('title', $isEdit ? 'Edit Trip' : 'Create New Trip')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-800 mb-1">
                {{ $terminal->name }}
            </span>
            <h1 class="text-2xl font-bold text-slate-900">
                {{ $isEdit ? 'Edit Trip Schedule' : 'Create New Van Trip' }}
            </h1>
        </div>
        <a href="{{ route('operator.trips.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
            &larr; Back to Trips
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <form
            action="{{ $isEdit ? route('operator.trips.update', $trip->id) : route('operator.trips.store') }}"
            method="POST"
            class="lg:col-span-7 bg-white rounded-2xl p-6 border border-slate-200 shadow-2xs space-y-5"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Boarding Terminal
                </label>
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-800">
                    {{ $terminal->name }}
                </div>
                <p class="mt-1 text-2xs text-slate-400">
                    All trips you create depart from your assigned terminal.
                </p>
            </div>

            <div>
                <label for="destination" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Destination <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="destination"
                    name="destination"
                    value="{{ old('destination', $trip->destination) }}"
                    required
                    placeholder="e.g. Lucena City (Grand Terminal) or Daet"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="departure_time" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Departure Time <span class="text-rose-500">*</span>
                    </label>
                    @php
                        $timeVal = old('departure_time', $trip->departure_time);
                        if ($timeVal && strlen($timeVal) > 5) {
                            $timeVal = substr($timeVal, 0, 5);
                        }
                    @endphp
                    <input
                        type="time"
                        id="departure_time"
                        name="departure_time"
                        value="{{ $timeVal }}"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                </div>

                <div>
                    <label for="fare" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Fare (₱) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="number"
                        step="0.50"
                        min="0"
                        id="fare"
                        name="fare"
                        value="{{ old('fare', $trip->fare) }}"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                </div>

                <div>
                    <label for="capacity" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Seat Capacity <span class="text-rose-500">*</span>
                    </label>
                    @php
                        $capacityValue = (int) old('capacity', $trip->capacity ?? 13);
                        if (! in_array($capacityValue, [12, 13], true)) {
                            $capacityValue = 13;
                        }
                    @endphp
                    <select
                        id="capacity"
                        name="capacity"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                        <option value="13" {{ $capacityValue === 13 ? 'selected' : '' }}>13 seats</option>
                        <option value="12" {{ $capacityValue === 12 ? 'selected' : '' }}>12 seats</option>
                    </select>
                    <p class="mt-1 text-2xs text-slate-400">
                        13 seats: 1 front passenger, 3 middle rows, 3-seat rear row. 12 seats: 1 front passenger, 3 middle rows, 2-seat rear row with the center seat removed.
                    </p>
                </div>
            </div>

            <!-- Days of Week -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-2">
                    Operating Days of the Week <span class="text-rose-500">*</span>
                </label>
                @php
                    $selectedDays = old('days_of_week', is_array($trip->days_of_week) ? $trip->days_of_week : [1,2,3,4,5,6,7]);
                    $daysDef = [
                        1 => 'Mon',
                        2 => 'Tue',
                        3 => 'Wed',
                        4 => 'Thu',
                        5 => 'Fri',
                        6 => 'Sat',
                        7 => 'Sun',
                    ];
                @endphp
                <div class="grid grid-cols-4 sm:grid-cols-7 gap-2">
                    @foreach ($daysDef as $val => $lbl)
                        <label class="flex items-center space-x-2 border border-slate-200 rounded-xl p-2.5 bg-slate-50 hover:bg-slate-100 cursor-pointer text-xs font-medium text-slate-800">
                            <input
                                type="checkbox"
                                name="days_of_week[]"
                                value="{{ $val }}"
                                {{ in_array($val, $selectedDays) ? 'checked' : '' }}
                                class="rounded border-slate-300 text-amber-500 focus:ring-amber-400"
                            >
                            <span>{{ $lbl }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Active Toggle -->
            <div class="pt-2">
                <label class="flex items-center space-x-3 cursor-pointer">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        {{ old('is_active', $trip->is_active) ? 'checked' : '' }}
                        class="rounded border-slate-300 text-amber-500 focus:ring-amber-400 h-4 w-4"
                    >
                    <span class="text-xs font-semibold text-slate-800">Trip is Active & Available for Booking</span>
                </label>
                <p class="text-2xs text-slate-400 mt-0.5 ml-7">
                    Inactive trips will not show on student search results or accept reservations.
                </p>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                <a href="{{ route('operator.trips.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Cancel
                </a>
                <button
                    type="submit"
                    class="px-5 py-2 rounded-xl bg-amber-500 text-white font-bold text-xs hover:bg-amber-600 transition shadow-xs cursor-pointer"
                >
                    {{ $isEdit ? 'Save Changes' : 'Create Trip' }}
                </button>
            </div>
        </form>

        <!-- Van interior preview -->
        <aside class="lg:col-span-5 lg:sticky lg:top-24 space-y-3">
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs">
                <h2 class="text-sm font-bold text-slate-900">Van Interior Preview</h2>
                <p class="text-xs text-slate-500 mt-0.5 mb-3">
                    Layout for the selected seat capacity. Actual occupied seats vary per departure date.
                </p>

                <div data-capacity-preview="13" class="{{ $capacityValue === 13 ? '' : 'hidden' }}">
                    @include('reservations.partials.van-seat-map', [
                        'seatLayout' => \App\Models\Trip::layoutForCapacity(13),
                        'mode' => 'preview',
                        'occupiedSeats' => [],
                        'seatOccupants' => [],
                        'selectedSeat' => '',
                        'showHeading' => false,
                        'showLegend' => false,
                    ])
                </div>

                <div data-capacity-preview="12" class="{{ $capacityValue === 12 ? '' : 'hidden' }}">
                    @include('reservations.partials.van-seat-map', [
                        'seatLayout' => \App\Models\Trip::layoutForCapacity(12),
                        'mode' => 'preview',
                        'occupiedSeats' => [],
                        'seatOccupants' => [],
                        'selectedSeat' => '',
                        'showHeading' => false,
                        'showLegend' => false,
                    ])
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const capacitySelect = document.getElementById('capacity');
    const previews = document.querySelectorAll('[data-capacity-preview]');

    if (!capacitySelect || !previews.length) {
        return;
    }

    function updatePreview() {
        previews.forEach(function (preview) {
            preview.classList.toggle('hidden', preview.dataset.capacityPreview !== capacitySelect.value);
        });
    }

    capacitySelect.addEventListener('change', updatePreview);
    updatePreview();
});
</script>
@endpush
