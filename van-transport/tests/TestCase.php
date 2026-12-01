<?php

namespace Tests;

use App\Models\Reservation;
use App\Models\Trip;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function availableSeatNumber(Trip $trip, string $travelDate): int
    {
        $occupied = Reservation::where('trip_id', $trip->id)
            ->where('travel_date', $travelDate)
            ->where('status', 'active')
            ->whereNotNull('seat_number')
            ->pluck('seat_number')
            ->map(fn ($seat) => (int) $seat)
            ->all();

        for ($seat = 1; $seat <= $trip->capacity; $seat++) {
            if (! in_array($seat, $occupied, true)) {
                return $seat;
            }
        }

        throw new RuntimeException('No available seat number for test fixture.');
    }
}
