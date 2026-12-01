<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SeatsLeftCalculationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seats_left_equals_capacity_minus_active_reservations(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();

        $timezone = 'Asia/Manila';
        $travelDate = now()->setTimezone($timezone)->startOfDay()->addDays(2);
        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }
        $dateStr = $travelDate->toDateString();

        // Count initial
        $initialActive = $trip->reservations()->where('travel_date', $dateStr)->where('status', 'active')->count();
        $this->assertEquals(max(0, $trip->capacity - $initialActive), $trip->seatsLeftForDate($dateStr));

        // Create 1 active reservation
        $res1 = Reservation::create([
            'trip_id' => $trip->id,
            'travel_date' => $dateStr,
            'name' => 'Active Commuter 1',
            'contact_number' => '09171110001',
            'code' => 'SEAT01',
            'status' => 'active',
            'seat_number' => $this->availableSeatNumber($trip, $dateStr),
        ]);

        $this->assertEquals(max(0, $trip->capacity - ($initialActive + 1)), $trip->seatsLeftForDate($dateStr));

        // Create 1 cancelled reservation - should NOT reduce seats left
        $res2 = Reservation::create([
            'trip_id' => $trip->id,
            'travel_date' => $dateStr,
            'name' => 'Cancelled Commuter',
            'contact_number' => '09171110002',
            'code' => 'SEAT02',
            'status' => 'cancelled',
            'seat_number' => 2,
        ]);

        $this->assertEquals(max(0, $trip->capacity - ($initialActive + 1)), $trip->seatsLeftForDate($dateStr));

        // Create 1 no-show reservation - should NOT reduce seats left
        $res3 = Reservation::create([
            'trip_id' => $trip->id,
            'travel_date' => $dateStr,
            'name' => 'No Show Commuter',
            'contact_number' => '09171110003',
            'code' => 'SEAT03',
            'status' => 'no_show',
            'seat_number' => 3,
        ]);

        $this->assertEquals(max(0, $trip->capacity - ($initialActive + 1)), $trip->seatsLeftForDate($dateStr));
    }

    public function test_seats_left_is_isolated_by_travel_date(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();

        $timezone = 'Asia/Manila';
        $date1 = now()->setTimezone($timezone)->startOfDay()->addDays(2);
        $date2 = now()->setTimezone($timezone)->startOfDay()->addDays(3);

        $date1Str = $date1->toDateString();
        $date2Str = $date2->toDateString();

        $initialDate1 = $trip->seatsLeftForDate($date1Str);
        $initialDate2 = $trip->seatsLeftForDate($date2Str);

        // Booking on Date 1 does not affect Date 2
        Reservation::create([
            'trip_id' => $trip->id,
            'travel_date' => $date1Str,
            'name' => 'Date 1 Commuter',
            'contact_number' => '09179998877',
            'code' => 'DATE01',
            'status' => 'active',
            'seat_number' => $this->availableSeatNumber($trip, $date1Str),
        ]);

        $this->assertEquals($initialDate1 - 1, $trip->seatsLeftForDate($date1Str));
        $this->assertEquals($initialDate2, $trip->seatsLeftForDate($date2Str));
    }
}
