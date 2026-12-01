@extends('layouts.app')

@section('title', 'Reservation Confirmed - PUP Lopez Van Transport')

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    <!-- Success Banner -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs text-center">
        <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4 shadow-2xs">
            ✓
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 mb-2">
            Seat Confirmed
        </span>
        <h1 class="text-2xl font-black text-slate-900">Reservation Successful!</h1>
        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
            Please screenshot, print, or save your reference code below. Present this code and your mobile number upon boarding.
        </p>

        <!-- Reference Code Display -->
        <div class="my-6 p-4 rounded-2xl bg-amber-50 border-2 border-dashed border-amber-300">
            <span class="text-xs font-bold uppercase tracking-wider text-amber-800 block">Your Reservation Code</span>
            <div id="reservation-code-value" class="text-3xl sm:text-4xl font-mono font-black text-amber-700 tracking-widest my-1 select-all">
                {{ $reservation['code'] }}
            </div>
            <div class="mt-2 flex items-center justify-center gap-2 no-print">
                <button
                    type="button"
                    id="copy-code-btn"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-amber-300 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition cursor-pointer"
                >
                    <span>📋</span>
                    <span id="copy-code-label">Copy Code</span>
                </button>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer"
                >
                    <span>🖨️</span>
                    <span>Print / Save Ticket</span>
                </button>
            </div>
        </div>

        <!-- Ticket Details -->
        <div class="bg-slate-50 rounded-xl p-4 text-left border border-slate-200 text-xs sm:text-sm space-y-2.5">
            <div class="flex justify-between items-center py-1 border-b border-slate-200">
                <span class="text-slate-500">Passenger Name:</span>
                <span class="font-bold text-slate-900">{{ $reservation['name'] }}</span>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-200">
                <span class="text-slate-500">Contact Number:</span>
                <span class="font-mono font-bold text-slate-900">{{ $reservation['contact_number'] }}</span>
            </div>
            @if (! empty($reservation['seat_number']))
                <div class="flex justify-between items-center py-1 border-b border-slate-200">
                    <span class="text-slate-500">Seat Number:</span>
                    <span class="font-bold text-slate-900">Seat {{ $reservation['seat_number'] }}</span>
                </div>
            @endif
            <div class="flex justify-between items-center py-1 border-b border-slate-200">
                <span class="text-slate-500">Destination:</span>
                <span class="font-bold text-slate-900">{{ $reservation['destination'] }}</span>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-200">
                <span class="text-slate-500">Boarding Stop:</span>
                <span class="font-bold text-slate-900">{{ $reservation['stop_name'] }}</span>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-200">
                <span class="text-slate-500">Travel Date:</span>
                <span class="font-bold text-slate-900">{{ $reservation['travel_date'] }}</span>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-200">
                <span class="text-slate-500">Scheduled Departure:</span>
                <span class="font-bold text-slate-900">{{ $reservation['departure_time'] }}</span>
            </div>
            <div class="flex justify-between items-center pt-1">
                <span class="text-slate-500">Fare to Pay at Boarding:</span>
                <span class="font-black text-emerald-700 text-base">₱{{ $reservation['fare'] }}</span>
            </div>
        </div>

        <!-- Reminder Notice -->
        <div class="mt-5 text-left text-xs text-slate-500 bg-amber-50/50 p-3.5 rounded-xl border border-amber-100 space-y-1">
            <div class="font-bold text-slate-700">Important Reminders:</div>
            <ul class="list-disc list-inside space-y-0.5">
                <li>Arrive at the boarding stop at least <strong>15 minutes</strong> before departure.</li>
                <li>Pay your fare directly to the van operator upon boarding.</li>
                <li>If your plans change, please cancel your reservation online from <strong>My Reservations</strong> to release your seat for other students.</li>
            </ul>
        </div>

        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3 no-print">
            <a
                href="{{ route('map') }}"
                class="w-full sm:w-auto inline-flex justify-center items-center px-4 py-2 rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 transition shadow-xs"
            >
                Back to Map &amp; Schedules
            </a>
            <a
                href="{{ route('reservations.my') }}"
                class="w-full sm:w-auto inline-flex justify-center items-center px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold text-xs hover:bg-slate-50 transition shadow-2xs"
            >
                My Reservations
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const copyBtn = document.getElementById('copy-code-btn');
    const copyLabel = document.getElementById('copy-code-label');
    const codeText = document.getElementById('reservation-code-value')?.textContent?.trim();

    if (copyBtn && codeText) {
        copyBtn.addEventListener('click', function () {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(codeText).then(() => {
                    copyLabel.textContent = 'Copied!';
                    setTimeout(() => { copyLabel.textContent = 'Copy Code'; }, 2000);
                });
            }
        });
    }
});
</script>
@endpush
