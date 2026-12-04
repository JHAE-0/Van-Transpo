<?php

namespace Tests;

use App\Models\Reservation;
use App\Models\Trip;
use App\Services\ActivityLogService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'transport.audit_log_path' => storage_path('framework/testing/audit_logs_test.jsonl'),
        ]);

        app(ActivityLogService::class)->clear();
    }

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
