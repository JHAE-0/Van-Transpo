@extends('layouts.operator')

@section('title', 'Boarding Lists & Reservations')

@section('content')
<div class="space-y-6">
    <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-800 mb-1">
                {{ $terminal->name }}
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Van Boarding Lists</h1>
            <p class="text-xs text-slate-500 mt-1">
                Select one of your trip schedules and a travel date to manage the passenger manifest and seat occupancy.
            </p>
        </div>

        @if ($selectedTrip)
            <div class="flex items-center gap-2 self-start sm:self-auto">
                <a
                    href="{{ route('operator.reservations.index', ['date' => $selectedDate]) }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold text-xs hover:bg-slate-50 transition shadow-2xs"
                >
                    &larr; All Trips
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold text-xs hover:bg-slate-50 transition shadow-2xs cursor-pointer"
                >
                    <span>🖨️</span>
                    <span>Print Boarding Manifest</span>
                </button>
            </div>
        @endif
    </div>

    <!-- Filter Form -->
    <div class="no-print bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs">
        <form method="GET" action="{{ route('operator.reservations.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6">
                <label for="filter-trip" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Select Trip Schedule
                </label>
                <select
                    id="filter-trip"
                    name="trip_id"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
                    <option value="">-- Choose a trip schedule --</option>
                    @foreach ($trips as $t)
                        <option value="{{ $t->id }}" {{ $selectedTripId == $t->id ? 'selected' : '' }}>
                            {{ Carbon\Carbon::parse($t->departure_time)->format('h:i A') }} &bull; {{ $t->destination }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-4">
                <label for="filter-date" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Travel Date
                </label>
                <input
                    type="date"
                    id="filter-date"
                    name="date"
                    value="{{ $selectedDate }}"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden cursor-pointer"
                >
            </div>

            <div class="sm:col-span-2 flex items-end">
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-4 py-2 rounded-xl bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition shadow-2xs cursor-pointer"
                >
                    View Manifest
                </button>
            </div>
        </form>
    </div>

    <!-- Boarding List Table & Mobile Cards -->
    @if ($selectedTrip)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-2xs font-bold bg-amber-100 text-amber-800 mb-1">
                        Trip Manifest
                    </span>
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ $selectedTrip->destination }} &bull; {{ Carbon\Carbon::parse($selectedTrip->departure_time)->format('h:i A') }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        Boarding at <strong>{{ $selectedTrip->stop->name }}</strong> on <strong>{{ $selectedDateCarbon->format('l, F j, Y') }}</strong>
                    </p>
                </div>

                <div class="flex items-center space-x-2 text-xs">
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 font-semibold text-slate-700">
                        Total Bookings: {{ $reservations->count() }} / {{ $selectedTrip->capacity }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-100 font-semibold text-emerald-800">
                        Active: {{ $reservations->where('status', 'active')->count() }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-sky-100 font-semibold text-sky-800">
                        Boarded: {{ $reservations->where('status', 'boarded')->count() }}
                    </span>
                </div>
            </div>

            <!-- Seat Occupancy Map -->
            <div class="p-5 border-b border-slate-100">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <div class="lg:col-span-7">
                        @include('reservations.partials.van-seat-map', [
                            'seatLayout' => $selectedTrip->seatLayout(),
                            'mode' => 'status',
                            'occupiedSeats' => $occupiedSeats,
                            'seatOccupants' => $seatOccupants,
                            'selectedSeat' => '',
                        ])
                    </div>

                    <div class="lg:col-span-5">
                        <h3 class="text-sm font-bold text-slate-900 mb-2">Seat Assignments</h3>
                        @php
                            $activeWithSeats = $reservations->whereIn('status', \App\Models\Reservation::OCCUPIED_STATUSES)->whereNotNull('seat_number')->sortBy('seat_number');
                        @endphp
                        @if ($activeWithSeats->isEmpty())
                            <p class="text-xs text-slate-500 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                                No active seats assigned yet for this departure.
                            </p>
                        @else
                            <ul class="space-y-1.5">
                                @foreach ($activeWithSeats as $assigned)
                                    <li class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs">
                                        <span class="font-mono font-bold text-slate-700">Seat {{ $assigned->seat_number }}</span>
                                        <span class="font-semibold text-slate-900 truncate">{{ $assigned->name }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <p class="mt-3 text-2xs text-slate-400">
                            Occupied seats reflect active and boarded reservations. Cancelled and no-show seats are released.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Mobile Card View -->
            <div class="sm:hidden divide-y divide-slate-100">
                @forelse ($reservations as $idx => $res)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-sm text-slate-900">{{ $idx + 1 }}. {{ $res->name }}</div>
                                <div class="font-mono text-xs text-slate-600">
                                    {{ $res->contact_number }} &bull; <span class="font-bold text-amber-700">{{ $res->code }}</span>
                                    @if ($res->seat_number)
                                        &bull; <span class="font-sans font-bold text-slate-800">Seat {{ $res->seat_number }}</span>
                                    @endif
                                </div>
                            </div>
                            <div>
                                @if ($res->status === 'active')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-800">Active</span>
                                @elseif ($res->status === 'boarded')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-sky-100 text-sky-800">Boarded</span>
                                @elseif ($res->status === 'no_show')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-100 text-rose-800">No-Show</span>
                                @elseif ($res->status === 'cancelled')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-slate-100 text-slate-600">Cancelled</span>
                                @endif
                            </div>
                        </div>
                        <div class="no-print flex items-center justify-between pt-1">
                            <span class="text-2xs text-slate-400">Booked {{ $res->created_at->format('M j, h:i A') }}</span>
                            <div class="space-x-1">
                                @if ($res->status === 'active')
                                    <form action="{{ route('operator.reservations.update_status', $res->id) }}" method="POST" class="inline-block">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="boarded">
                                        <button type="submit" class="px-2 py-1 rounded bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-800 text-2xs font-semibold cursor-pointer">
                                            Boarded
                                        </button>
                                    </form>
                                    <form action="{{ route('operator.reservations.update_status', $res->id) }}" method="POST" class="inline-block">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="no_show">
                                        <button type="submit" class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-2xs font-semibold cursor-pointer" onclick="return confirm('Mark {{ addslashes($res->name) }} as no-show?');">
                                            No-Show
                                        </button>
                                    </form>
                                    <form action="{{ route('operator.reservations.update_status', $res->id) }}" method="POST" class="inline-block">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-2xs font-semibold cursor-pointer" onclick="return confirm('Cancel reservation {{ $res->code }}?');">
                                            Cancel
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('operator.reservations.update_status', $res->id) }}" method="POST" class="inline-block">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="active">
                                        <button type="submit" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-2xs font-medium cursor-pointer">
                                            Restore Active
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-500 text-xs">
                        No reservations registered for this trip on {{ $selectedDateCarbon->format('F j, Y') }}.
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table View -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead>
                        <tr class="text-xs uppercase font-semibold tracking-wider text-slate-400 bg-slate-50/60">
                            <th class="py-3 px-4">#</th>
                            <th class="py-3 px-4">Passenger Name</th>
                            <th class="py-3 px-4">Contact Number</th>
                            <th class="py-3 px-4">Seat</th>
                            <th class="py-3 px-4">Code</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Booked At</th>
                            <th class="no-print py-3 px-4 text-right">Update Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($reservations as $idx => $res)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3 px-4 text-xs text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                <td class="py-3 px-4 font-bold text-slate-900">{{ $res->name }}</td>
                                <td class="py-3 px-4 font-mono text-xs text-slate-700">{{ $res->contact_number }}</td>
                                <td class="py-3 px-4 font-bold text-slate-800">{{ $res->seat_number ?? '—' }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-amber-700">{{ $res->code }}</td>
                                <td class="py-3 px-4">
                                    @if ($res->status === 'active')
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-800">
                                            Active
                                        </span>
                                    @elseif ($res->status === 'boarded')
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-sky-100 text-sky-800">
                                            Boarded
                                        </span>
                                    @elseif ($res->status === 'no_show')
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-100 text-rose-800">
                                            No-Show
                                        </span>
                                    @elseif ($res->status === 'cancelled')
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-slate-100 text-slate-600">
                                            Cancelled
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-400">
                                    {{ $res->created_at->format('M j, h:i A') }}
                                </td>
                                <td class="no-print py-3 px-4 text-right space-x-1 whitespace-nowrap">
                                    @if ($res->status === 'active')
                                        <form action="{{ route('operator.reservations.update_status', $res->id) }}" method="POST" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="boarded">
                                            <button
                                                type="submit"
                                                class="px-2 py-1 rounded bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-800 text-2xs font-semibold cursor-pointer"
                                            >
                                                Boarded
                                            </button>
                                        </form>

                                        <form action="{{ route('operator.reservations.update_status', $res->id) }}" method="POST" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="no_show">
                                            <button
                                                type="submit"
                                                class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-2xs font-semibold cursor-pointer"
                                                onclick="return confirm('Mark {{ addslashes($res->name) }} as no-show?');"
                                            >
                                                Mark No-Show
                                            </button>
                                        </form>

                                        <form action="{{ route('operator.reservations.update_status', $res->id) }}" method="POST" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="cancelled">
                                            <button
                                                type="submit"
                                                class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-2xs font-semibold cursor-pointer"
                                                onclick="return confirm('Cancel reservation {{ $res->code }}?');"
                                            >
                                                Cancel
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('operator.reservations.update_status', $res->id) }}" method="POST" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="active">
                                            <button
                                                type="submit"
                                                class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-2xs font-medium cursor-pointer"
                                            >
                                                Restore Active
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-500 text-xs">
                                    No reservations registered for this trip on {{ $selectedDateCarbon->format('F j, Y') }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h2 class="text-lg font-bold text-slate-900">All Trips</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Seat occupancy for {{ $selectedDateCarbon->format('l, F j, Y') }}. Select a trip to open its boarding manifest.
                </p>
            </div>

            @if ($overviewTrips->isEmpty())
                <div class="p-8 text-center text-slate-500 text-sm">
                    No trips are scheduled to operate on {{ $selectedDateCarbon->format('F j, Y') }}.
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($overviewTrips as $trip)
                        <li>
                            <a
                                href="{{ route('operator.reservations.index', ['trip_id' => $trip->id, 'date' => $selectedDate]) }}"
                                class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-4 hover:bg-slate-50 transition"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $trip->destination }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ Carbon\Carbon::parse($trip->departure_time)->format('h:i A') }}
                                        &middot; {{ $trip->capacity }} seats
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-100 font-semibold text-emerald-800">
                                        Occupied: {{ $trip->occupied_count }}
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 font-semibold text-slate-700">
                                        Available: {{ $trip->available_count }}
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 font-semibold text-amber-700 border border-amber-200">
                                        View Manifest &rarr;
                                    </span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
@endsection
