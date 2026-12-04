<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReservationPhase5Test extends TestCase
{
    use DatabaseTransactions;

    public function test_reservation_is_linked_to_the_authenticated_account(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $operator = User::factory()->operator()->create([
            'terminal_id' => $trip->stop_id,
            'name' => 'Terminal Dispatch',
            'phone' => '09178889900',
        ]);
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
        $confirmation->assertSee('Back to My Reservations');
        $confirmation->assertSee('Terminal Operator Contact');
        $confirmation->assertSee('Number');
        $confirmation->assertSee('09178889900');

        $reservation = Reservation::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals('Account Passenger', $reservation->name);
        $this->assertEquals('09171112222', $reservation->contact_number);
        $this->assertEquals('active', $reservation->status);
        $this->assertEquals($seatNumber, $reservation->seat_number);
    }

    public function test_reserving_a_seat_sends_sms_receipt_with_code_via_textbee(): void
    {
        config([
            'services.textbee.key' => 'test-key',
            'services.textbee.device_id' => 'device-1',
            'services.textbee.base_url' => 'https://api.textbee.dev/api/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'api.textbee.dev/*' => Http::response([
                'data' => [
                    'success' => true,
                    'smsBatchId' => 'batch-receipt-1',
                    'recipientCount' => 1,
                ],
            ]),
        ]);

        $trip = Trip::with('stop')->where('is_active', true)->firstOrFail();
        User::factory()->operator()->create([
            'terminal_id' => $trip->stop_id,
            'phone' => '09178889900',
        ]);
        $user = User::factory()->create([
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
        $reservation = Reservation::where('user_id', $user->id)->firstOrFail();

        Http::assertSent(function ($request) use ($reservation, $trip, $seatNumber) {
            $data = $request->data();
            $message = (string) ($data['message'] ?? '');

            return $request->url() === 'https://api.textbee.dev/api/v1/gateway/send-sms'
                && $request->header('x-api-key')[0] === 'test-key'
                && $data['recipients'] === ['+639171112222']
                && $data['deviceId'] === 'device-1'
                && str_contains($message, "Code: {$reservation->code}")
                && str_contains($message, "Seat: {$seatNumber}")
                && str_contains($message, $trip->destination)
                && str_contains($message, $trip->stop->name)
                && str_contains($message, '09178889900');
        });
    }

    public function test_reservation_still_succeeds_if_textbee_sms_fails(): void
    {
        config([
            'services.textbee.key' => 'test-key',
            'services.textbee.device_id' => null,
            'services.textbee.base_url' => 'https://api.textbee.dev/api/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'api.textbee.dev/*' => Http::response(['error' => 'Server Error'], 500),
        ]);

        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09171113333']);

        $travelDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2);
        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }

        $response = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $travelDate->toDateString(),
            'seat_number' => $this->availableSeatNumber($trip, $travelDate->toDateString()),
        ]);

        $response->assertRedirect(route('reservations.confirmation'));
        $this->assertDatabaseHas('reservations', [
            'user_id' => $user->id,
            'status' => 'active',
        ]);
    }
}
