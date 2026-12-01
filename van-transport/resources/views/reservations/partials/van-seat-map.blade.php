@php
    $seatLayout = $trip->seatLayout();
    $occupiedSeats = array_map('intval', $occupiedSeats ?? []);
    $selectedSeat = (string) old('seat_number', '');
    $frontRow = collect($seatLayout)->firstWhere('type', 'front');
    $middleRows = collect($seatLayout)->where('type', 'middle')->values();
    $backRow = collect($seatLayout)->firstWhere('type', 'back');
@endphp

<fieldset class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
    <legend class="sr-only">Choose your seat</legend>

    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-base font-bold text-slate-900">Choose your seat</h2>
            <p class="text-xs text-slate-500 mt-0.5">Tap an available seat. Taken seats are disabled.</p>
        </div>
        <div class="self-start rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">
            Selected: <span data-seat-label class="text-amber-700">None</span>
        </div>
    </div>

    <div class="mt-5 mx-auto w-full max-w-[21rem] sm:max-w-[23rem]">
        <div class="relative mx-auto w-full overflow-hidden rounded-[2.25rem] border-2 border-slate-300 bg-gradient-to-b from-slate-100 via-white to-slate-200 shadow-xl">
            <div class="van-floor" aria-hidden="true"></div>
            <div class="van-windshield" aria-hidden="true">
                <span class="van-windshield-label">Front</span>
            </div>
            <div class="van-dashboard" aria-hidden="true">
                <span class="van-dashboard-cluster"><span></span><span></span></span>
                <span class="van-dashboard-console"></span>
                <span class="van-dashboard-vent van-dashboard-vent-left"></span>
                <span class="van-dashboard-vent van-dashboard-vent-right"></span>
            </div>
            <div class="van-sliding-door" aria-hidden="true"></div>
            <div class="van-rear-doors" aria-hidden="true"></div>
            <div class="van-wheel-arch van-wheel-arch-left" aria-hidden="true"></div>
            <div class="van-wheel-arch van-wheel-arch-right" aria-hidden="true"></div>

            <div class="relative z-10 px-4 pb-10 pt-16">
                @if ($frontRow)
                    <div class="relative flex items-end justify-center gap-2 sm:gap-3">
                        <div class="relative">
                            <div class="van-steering-wheel" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                    <circle cx="12" cy="12" r="8" />
                                    <circle cx="12" cy="12" r="2.4" fill="currentColor" stroke="none" />
                                    <path d="M4 12h6M14 12h6M12 14.4V20" />
                                </svg>
                            </div>
                            <div class="van-seat van-seat-driver" aria-hidden="true">
                                <span class="van-seat-headrest"></span>
                                <span class="van-seat-backrest"></span>
                                <span class="van-seat-cushion"></span>
                                <span class="van-seat-number">DRIVER</span>
                            </div>
                        </div>

                        @foreach ($frontRow['seats'] as $seat)
                            @include('reservations.partials.seat-tile', [
                                'seat' => $seat,
                                'isTaken' => in_array($seat, $occupiedSeats, true),
                                'isSelected' => (string) $seat === $selectedSeat,
                            ])
                        @endforeach
                    </div>
                @endif

                @if ($middleRows->isNotEmpty())
                    <div class="van-middle-section relative mt-4 space-y-2.5">
                        <div class="van-aisle" aria-hidden="true"></div>

                        @foreach ($middleRows as $row)
                            @php
                                $leftSeats = array_slice($row['seats'], 0, 2);
                                $rightSeats = array_slice($row['seats'], 2);
                            @endphp

                            <div class="relative z-10 flex items-center justify-center gap-2 sm:gap-2.5">
                                <div class="flex gap-2 sm:gap-2.5">
                                    @foreach ($leftSeats as $seat)
                                        @include('reservations.partials.seat-tile', [
                                            'seat' => $seat,
                                            'isTaken' => in_array($seat, $occupiedSeats, true),
                                            'isSelected' => (string) $seat === $selectedSeat,
                                        ])
                                    @endforeach
                                </div>

                                <div class="w-10 sm:w-12" aria-hidden="true"></div>

                                <div class="flex gap-2 sm:gap-2.5">
                                    @foreach ($rightSeats as $seat)
                                        @include('reservations.partials.seat-tile', [
                                            'seat' => $seat,
                                            'isTaken' => in_array($seat, $occupiedSeats, true),
                                            'isSelected' => (string) $seat === $selectedSeat,
                                        ])
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($backRow)
                    <div class="van-bench mt-4">
                        <div class="relative z-10 flex items-end justify-center gap-2 sm:gap-2.5">
                            @foreach ($backRow['seats'] as $seat)
                                @include('reservations.partials.seat-tile', [
                                    'seat' => $seat,
                                    'isTaken' => in_array($seat, $occupiedSeats, true),
                                    'isSelected' => (string) $seat === $selectedSeat,
                                ])
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-3 flex items-center justify-center gap-3 text-2xs font-bold uppercase tracking-[0.3em] text-slate-400" aria-hidden="true">
                    <span class="h-px w-8 bg-slate-300"></span>
                    <span>Back</span>
                    <span class="h-px w-8 bg-slate-300"></span>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-2xs font-semibold text-slate-500">
        <span class="inline-flex items-center gap-1.5">
            <span class="inline-flex h-3.5 w-3 items-center justify-center rounded-t-md border border-emerald-200 bg-emerald-50"></span>
            Available
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="inline-flex h-3.5 w-3 items-center justify-center rounded-t-md border border-amber-600 bg-amber-500"></span>
            Selected
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="inline-flex h-3.5 w-3 items-center justify-center rounded-t-md border border-slate-300 bg-slate-200"></span>
            Taken
        </span>
    </div>

    @error('seat_number')
        <p class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ $message }}</p>
    @enderror
</fieldset>
