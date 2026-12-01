<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ReservationPhase5Test extends TestCase
{
    use DatabaseTransactions;

    public function test_reservation_is_linked_to_the_authenticated_account(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create([
            'name' => 'Account Passenger',
            'phone' => '09171112222',
        ]);

        $travelDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2);
        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }

        $seatNumber = $this->availableSeatNumber($trip, $travelDate->toDateString());

        $response = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $travelDate->toDateString(),
            'seat_number' => $seatNumber,
        ]);

        $response->assertRedirect(route('reservations.confirmation'));

        $confirmation = $this->actingAs($user)->get(route('reservations.confirmation'));
        $confirmation->assertStatus(200);
        $confirmation->assertSee('Reservation Successful!');
        $confirmation->assertSee('Account Passenger');
        $confirmation->assertSee('Seat Number');
        $confirmation->assertSee((string) $seatNumber);
        $confirmation->assertSee('My Reservations');

        $reservation = Reservation::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals('Account Passenger', $reservation->name);
        $this->assertEquals('09171112222', $reservation->contact_number);
        $this->assertEquals('active', $reservation->status);
        $this->assertEquals($seatNumber, $reservation->seat_number);
    }
}
