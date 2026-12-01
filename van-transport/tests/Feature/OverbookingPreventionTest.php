<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OverbookingPreventionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_rejects_reservation_when_trip_capacity_is_reached(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09172223344']);

        $timezone = 'Asia/Manila';
        $travelDate = now()->setTimezone($timezone)->startOfDay()->addDays(2);
        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }
        $dateStr = $travelDate->toDateString();

        // Fill remaining seats to exact capacity
        $currentActive = $trip->reservations()
            ->where('travel_date', $dateStr)
            ->where('status', 'active')
            ->count();

        $seatsNeeded = $trip->capacity - $currentActive;
        for ($i = 0; $i < $seatsNeeded; $i++) {
            Reservation::create([
                'trip_id' => $trip->id,
                'travel_date' => $dateStr,
                'name' => "Cap Filler {$i}",
                'contact_number' => '0999000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'code' => 'OVR'.str_pad((string) $i, 3, 'A', STR_PAD_LEFT),
                'status' => 'active',
                'seat_number' => $this->availableSeatNumber($trip, $dateStr),
            ]);
        }

        $this->assertEquals(0, $trip->seatsLeftForDate($dateStr));

        // Subsequent booking attempt must be rejected
        $response = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
            'seat_number' => 1,
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('capacity', strtolower(session('error')));

        // Ensure active count did not exceed capacity
        $finalActive = $trip->reservations()
            ->where('travel_date', $dateStr)
            ->where('status', 'active')
            ->count();
        $this->assertEquals($trip->capacity, $finalActive);
    }
}
