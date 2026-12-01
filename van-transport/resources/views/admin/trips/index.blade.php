@extends('layouts.admin')

@section('title', 'Manage Trips & Schedules')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Van Trips &amp; Schedules</h1>
            <p class="text-xs text-slate-500 mt-1">
                Configure departure times, fares, vehicle capacities, and operating weekdays.
            </p>
        </div>

        <a href="{{ route('admin.trips.create') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 transition shadow-xs self-start sm:self-auto">
            + Add New Trip
        </a>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs">
        <form method="GET" action="{{ route('admin.trips.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label for="filter-stop" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Filter by Boarding Stop
                </label>
                <select
                    id="filter-stop"
                    name="stop_id"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
                    <option value="">All Stops</option>
                    @foreach ($stops as $stop)
                        <option value="{{ $stop->id }}" {{ $selectedStopId === $stop->id ? 'selected' : '' }}>
                            {{ $stop->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-4">
                <label for="filter-status" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Schedule Status
                </label>
                <select
                    id="filter-status"
                    name="status"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
                    <option value="">All Statuses</option>
                    <option value="active" {{ $selectedStatus === 'active' ? 'selected' : '' }}>Active Only</option>
                    <option value="inactive" {{ $selectedStatus === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                </select>
            </div>

            <div class="sm:col-span-3 flex items-center gap-2">
                <button
                    type="submit"
                    class="flex-1 inline-flex justify-center items-center px-4 py-2 rounded-xl bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition cursor-pointer"
                >
                    Apply
                </button>
                @if ($selectedStopId !== null || $selectedStatus !== '')
                    <a
                        href="{{ route('admin.trips.index') }}"
                        class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead>
                    <tr class="text-xs uppercase font-semibold tracking-wider text-slate-400 bg-slate-50/60">
                        <th class="py-3 px-4">Departure</th>
                        <th class="py-3 px-4">Destination</th>
                        <th class="py-3 px-4">Boarding Stop</th>
                        <th class="py-3 px-4">Fare</th>
                        <th class="py-3 px-4">Capacity</th>
                        <th class="py-3 px-4">Operating Days</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($trips as $trip)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-4 font-bold text-slate-900">
                                {{ Carbon\Carbon::parse($trip->departure_time)->format('h:i A') }}
                            </td>
                            <td class="py-4 px-4 font-semibold text-slate-800">
                                {{ $trip->destination }}
                            </td>
                            <td class="py-4 px-4 text-xs text-slate-600">
                                {{ $trip->stop->name }}
                            </td>
                            <td class="py-4 px-4 font-bold text-emerald-700">
                                ₱{{ number_format((float) $trip->fare, 2) }}
                            </td>
                            <td class="py-4 px-4 text-xs font-medium text-slate-700">
                                {{ $trip->capacity }} seats
                            </td>
                            <td class="py-4 px-4 text-xs text-slate-600">
                                @php
                                    $dayMap = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
                                    $days = is_array($trip->days_of_week) ? $trip->days_of_week : [];
                                    $dayNames = array_map(fn($d) => $dayMap[$d] ?? $d, $days);
                                @endphp
                                @if (count($days) === 7)
                                    <span class="inline-flex px-2 py-0.5 rounded text-2xs font-semibold bg-emerald-50 text-emerald-700">Daily</span>
                                @elseif ($days === [1,2,3,4,5])
                                    <span class="inline-flex px-2 py-0.5 rounded text-2xs font-semibold bg-blue-50 text-blue-700">Mon-Fri</span>
                                @else
                                    <span class="text-2xs font-mono">{{ implode(', ', $dayNames) }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-4">
                                @if ($trip->is_active)
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-800">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-slate-100 text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right space-x-2 whitespace-nowrap">
                                <a
                                    href="{{ route('admin.trips.edit', $trip->id) }}"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                                >
                                    Edit
                                </a>

                                <form
                                    action="{{ route('admin.trips.destroy', $trip->id) }}"
                                    method="POST"
                                    class="inline-block"
                                    onsubmit="return confirm('WARNING: Deleting this trip to {{ addslashes($trip->destination) }} will permanently delete {{ $trip->reservations_count }} reservation(s) associated with it! Are you sure you want to proceed?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer"
                                    >
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-500 text-sm">
                                No trips match the current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
