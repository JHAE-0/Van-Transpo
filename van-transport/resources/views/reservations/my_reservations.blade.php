@extends('layouts.app')

@section('title', 'My Van Reservations - PUP Lopez Van Transport')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Page Header -->
    <section class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold uppercase tracking-wider bg-amber-100 text-amber-800 mb-2">
                    Commuter Dashboard
                </span>
                <h1 class="text-2xl font-bold text-slate-900">My Van Reservations</h1>
                <p class="text-xs text-slate-500 mt-1 max-w-xl">
                    View upcoming departures, boarding stops, reference codes, and past or cancelled bookings linked to your account.
                </p>
            </div>

            <div class="self-start rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2">
                <span class="text-2xs uppercase font-semibold tracking-wider text-slate-400 block">Signed in as</span>
                <span class="font-bold text-sm text-slate-800">{{ $user->name }}</span>
                <span class="block font-mono text-xs text-slate-500">{{ $user->phone }}</span>
            </div>
        </div>
    </section>

    @if ($reservations->isNotEmpty())
        <section class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs">
            <!-- Tabs -->
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
                <button
                    type="button"
                    data-tab="upcoming"
                    class="tab-button inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition bg-amber-500 text-white shadow-2xs cursor-pointer"
                >
                    Active &amp; Upcoming
                    <span class="text-2xs font-bold px-2 py-0.5 rounded-full bg-black/10">{{ $upcomingReservations->count() }}</span>
                </button>
                <button
                    type="button"
                    data-tab="past"
                    class="tab-button inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer"
                >
                    Past &amp; Cancelled
                    <span class="text-2xs font-bold px-2 py-0.5 rounded-full bg-black/10">{{ $pastReservations->count() }}</span>
                </button>
            </div>

            <!-- Active & Upcoming -->
            <div data-panel="upcoming" class="mt-5 space-y-4">
                @forelse ($upcomingReservations as $reservation)
                    @include('reservations.partials.reservation-card', ['reservation' => $reservation])
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center bg-slate-50/50">
                        <div class="text-3xl mb-2">🚐</div>
                        <h3 class="text-sm font-bold text-slate-700">No Active or Upcoming Reservations</h3>
                        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                            Ready for your next trip? Browse available departures and reserve a seat in a few taps.
                        </p>
                        <a href="{{ route('search') }}" class="mt-3 inline-flex items-center px-3.5 py-1.5 rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 transition">
                            Search Trips &rarr;
                        </a>
                    </div>
                @endforelse
            </div>

            <!-- Past & Cancelled -->
            <div data-panel="past" class="mt-5 space-y-4 hidden">
                @forelse ($pastReservations as $reservation)
                    @include('reservations.partials.reservation-card', ['reservation' => $reservation])
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center bg-slate-50/50">
                        <div class="text-3xl mb-2">🗂️</div>
                        <h3 class="text-sm font-bold text-slate-700">No Past or Cancelled Bookings</h3>
                        <p class="text-xs text-slate-500 mt-1">Your completed and cancelled trips will appear here.</p>
                    </div>
                @endforelse
            </div>
        </section>
    @else
        <section class="bg-white rounded-2xl p-8 border border-slate-200 shadow-xs text-center">
            <div class="text-3xl mb-2">🎫</div>
            <h3 class="text-sm font-bold text-slate-800">No Reservations Yet</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                Reserve your first seat and it will appear here automatically.
            </p>
            <a href="{{ route('search') }}" class="mt-3 inline-flex items-center px-3.5 py-1.5 rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 transition">
                Search Available Trips &rarr;
            </a>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = document.querySelectorAll('.tab-button');
    const panels = document.querySelectorAll('[data-panel]');
    const activeClasses = ['bg-amber-500', 'text-white', 'shadow-2xs'];
    const inactiveClasses = ['bg-slate-100', 'text-slate-700', 'hover:bg-slate-200'];

    function selectTab(name) {
        tabButtons.forEach(button => {
            const isActive = button.dataset.tab === name;
            activeClasses.forEach(className => button.classList.toggle(className, isActive));
            inactiveClasses.forEach(className => button.classList.toggle(className, !isActive));
        });

        panels.forEach(panel => {
            panel.classList.toggle('hidden', panel.dataset.panel !== name);
        });
    }

    tabButtons.forEach(button => {
        button.addEventListener('click', () => selectTab(button.dataset.tab));
    });

    const countdowns = document.querySelectorAll('[data-countdown]');

    function formatCountdown(ms) {
        const totalSeconds = Math.max(0, Math.floor(ms / 1000));
        const days = Math.floor(totalSeconds / 86400);
        const hours = Math.floor((totalSeconds % 86400) / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        if (days > 0) {
            return `${days}d ${hours}h ${minutes}m`;
        }

        if (hours > 0) {
            return `${hours}h ${minutes}m ${seconds}s`;
        }

        return `${minutes}m ${seconds}s`;
    }

    function updateCountdowns() {
        const now = Date.now();

        countdowns.forEach(element => {
            const target = new Date(element.dataset.countdown).getTime();

            if (Number.isNaN(target)) {
                element.textContent = '--';
                return;
            }

            const remaining = target - now;
            element.textContent = remaining > 0 ? formatCountdown(remaining) : 'Departed';
        });
    }

    if (countdowns.length > 0) {
        updateCountdowns();
        window.setInterval(updateCountdowns, 1000);
    }
});
</script>
@endpush
