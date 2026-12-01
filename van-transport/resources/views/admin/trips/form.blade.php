@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Trip' : 'Create New Trip')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-slate-900">
            {{ $isEdit ? 'Edit Trip Schedule' : 'Create New Van Trip' }}
        </h1>
        <a href="{{ route('admin.trips.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
            &larr; Back to Trips
        </a>
    </div>

    <form
        action="{{ $isEdit ? route('admin.trips.update', $trip->id) : route('admin.trips.store') }}"
        method="POST"
        class="bg-white rounded-2xl p-6 border border-slate-200 shadow-2xs space-y-5"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div>
            <label for="stop_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                Boarding Stop in Lopez <span class="text-rose-500">*</span>
            </label>
            <select
                id="stop_id"
                name="stop_id"
                required
                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
            >
                <option value="">Select boarding stop...</option>
                @foreach ($stops as $s)
                    <option value="{{ $s->id }}" {{ (old('stop_id', $trip->stop_id) == $s->id) ? 'selected' : '' }}>
                        {{ $s->name }}
                    </option>
                @endforeach
            </select>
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
                <input
                    type="number"
                    min="1"
                    max="100"
                    id="capacity"
                    name="capacity"
                    value="{{ old('capacity', $trip->capacity) }}"
                    required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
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
            <a href="{{ route('admin.trips.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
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
</div>
@endsection
