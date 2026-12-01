@php
    $isTaken = $isTaken ?? false;
    $isSelected = $isSelected ?? false;
@endphp

<label class="relative block">
    <input
        type="radio"
        name="seat_number"
        value="{{ $seat }}"
        class="van-seat-input sr-only"
        aria-label="{{ $isTaken ? 'Seat ' . $seat . ' taken' : 'Seat ' . $seat . ' available' }}"
        @checked($isSelected)
        @disabled($isTaken)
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
