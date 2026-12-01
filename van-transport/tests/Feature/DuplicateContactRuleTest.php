<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DuplicateContactRuleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_rejects_duplicate_active_reservation_for_same_user_on_same_trip_and_date(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09178887766']);

        $timezone = 'Asia/Manila';
        $travelDate = now()->setTimezone($timezone)->startOfDay()->addDays(2);
        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }
        $dateStr = $travelDate->toDateString();
        $seatNumber = $this->availableSeatNumber($trip, $dateStr);

        // 1. First reservation succeeds
        $firstRes = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
            'seat_number' => $seatNumber,
        ]);
        $firstRes->assertRedirect(route('reservations.confirmation'));

        // 2. Second reservation for the same account is rejected
        $dupRes = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
            'seat_number' => $seatNumber,
        ]);
        $dupRes->assertSessionHas('error');
        $this->assertStringContainsString('already hold an active reservation', session('error'));

        // Verify only 1 active reservation exists in the database
        $activeCount = Reservation::where('trip_id', $trip->id)
            ->where('travel_date', $dateStr)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->count();
        $this->assertEquals(1, $activeCount);
    }

    public function test_allows_re_reservation_if_previous_reservation_was_cancelled(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09176543210']);

        $timezone = 'Asia/Manila';
        $travelDate = now()->setTimezone($timezone)->startOfDay()->addDays(2);
        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }
        $dateStr = $travelDate->toDateString();

        // Create initial reservation and cancel it
        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $user->id,
            'travel_date' => $dateStr,
            'name' => 'Former Booker',
            'contact_number' => '09176543210',
            'code' => 'CAN001',
            'status' => 'cancelled',
            'seat_number' => 1,
        ]);

        // Reserving again with the same account must succeed
        $response = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
            'seat_number' => $this->availableSeatNumber($trip, $dateStr),
        ]);

        $response->assertRedirect(route('reservations.confirmation'));

        $activeBooking = Reservation::where('trip_id', $trip->id)
            ->where('travel_date', $dateStr)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();
        $this->assertNotNull($activeBooking);
    }
}
