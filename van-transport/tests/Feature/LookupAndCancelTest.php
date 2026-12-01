<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LookupAndCancelTest extends TestCase
{
    use DatabaseTransactions;

    public function test_legacy_lookup_redirects_to_my_reservations(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/reservation/lookup')
            ->assertRedirect(route('reservations.my'));
    }

    public function test_cancel_releases_seat_and_sets_status_to_cancelled(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09173334444']);

        $dateStr = now()->setTimezone('Asia/Manila')->addDays(2)->toDateString();
        $reservation = Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $user->id,
            'travel_date' => $dateStr,
            'name' => 'Cancel Commuter',
            'contact_number' => '09173334444',
            'code' => 'CNCL88',
            'status' => 'active',
            'seat_number' => $this->availableSeatNumber($trip, $dateStr),
        ]);

        $seatsBefore = $trip->seatsLeftForDate($dateStr);

        $response = $this->actingAs($user)->post('/reservation/cancel', [
            'code' => 'CNCL88',
        ]);

        $response->assertRedirect(route('reservations.my'));
        $response->assertSessionHas('success');

        $reservation->refresh();
        $this->assertEquals('cancelled', $reservation->status);

        $seatsAfter = $trip->seatsLeftForDate($dateStr);
        $this->assertEquals($seatsBefore + 1, $seatsAfter);

        // Cannot cancel already cancelled reservation
        $secondCancel = $this->actingAs($user)->post('/reservation/cancel', [
            'code' => 'CNCL88',
        ]);
        $secondCancel->assertSessionHas('error');
    }

    public function test_user_cannot_cancel_another_users_reservation(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $owner = User::factory()->create(['phone' => '09173334444']);
        $intruder = User::factory()->create(['phone' => '09175556666']);

        $dateStr = now()->setTimezone('Asia/Manila')->addDays(2)->toDateString();
        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $owner->id,
            'travel_date' => $dateStr,
            'name' => 'Owner Commuter',
            'contact_number' => '09173334444',
            'code' => 'OWN123',
            'status' => 'active',
            'seat_number' => $this->availableSeatNumber($trip, $dateStr),
        ]);

        $response = $this->actingAs($intruder)->post('/reservation/cancel', [
            'code' => 'OWN123',
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals('active', Reservation::where('code', 'OWN123')->first()->status);
    }
}
