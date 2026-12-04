@php
    $isTaken = $isTaken ?? false;
    $isDisabled = $isDisabled ?? false;
    $isSelected = $isSelected ?? false;
    $mode = $mode ?? 'select';
    $occupant = $occupant ?? null;
    $takenLabel = $mode === 'select' ? 'taken' : 'occupied';
    $label = $isTaken
        ? 'Seat '.$seat.' '.$takenLabel
        : ($isDisabled
            ? 'Seat '.$seat.' unavailable (already reserved on this date)'
            : 'Seat '.$seat.' available');
@endphp

@if ($mode === 'select')
    <label class="relative block">
        <input
            type="radio"
            name="seat_number"
            value="{{ $seat }}"
            class="van-seat-input sr-only"
            aria-label="{{ $label }}"
            @checked($isSelected)
            @disabled($isTaken || $isDisabled)
            required
        >
        <span
            data-seat="{{ $seat }}"
            aria-hidden="true"
            class="van-seat"
        >
            <span class="van-seat-headrest"></span>
            <span class="van-seat-backrest"></span>
            <span class="van-seat-cushion"></span>
            <span class="van-seat-number">{{ $seat }}</span>
        </span>
    </label>
@else
    <span
        data-seat="{{ $seat }}"
        role="img"
        aria-label="{{ $label }}{{ $occupant ? ' — '.$occupant : '' }}"
        title="{{ $isTaken ? 'Seat '.$seat.($occupant ? ' — '.$occupant : ' — Occupied') : 'Seat '.$seat.' — Available' }}"
        class="van-seat van-seat-static {{ $isTaken ? 'van-seat-occupied' : 'van-seat-available' }}"
    >
        <span class="van-seat-headrest"></span>
        <span class="van-seat-backrest"></span>
        <span class="van-seat-cushion"></span>
        <span class="van-seat-number">{{ $seat }}</span>
    </span>
@endif
