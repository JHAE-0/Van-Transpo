<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OperatorBoardingStatusTest extends TestCase
{
    use DatabaseTransactions;

    public function test_operator_boarding_list_shows_boarded_button_and_marks_passenger_boarded(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $operator = User::factory()->operator($trip->stop_id)->create();
        $student = User::factory()->create();

        $travelDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2);
        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }
        $dateStr = $travelDate->toDateString();
        $seatNumber = $this->availableSeatNumber($trip, $dateStr);

        $reservation = Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $student->id,
            'travel_date' => $dateStr,
            'seat_number' => $seatNumber,
            'code' => 'BRD001',
            'status' => 'active',
        ]);

        $initialSeatsLeft = $trip->seatsLeftForDate($dateStr);

        $listResponse = $this->actingAs($operator)->get(route('operator.reservations.index', [
            'trip_id' => $trip->id,
            'date' => $dateStr,
        ]));

        $listResponse->assertStatus(200);
        $listResponse->assertSee('value="boarded"', false);
        $listResponse->assertSee('Boarded');

        $updateResponse = $this->actingAs($operator)->patch(
            route('operator.reservations.update_status', $reservation),
            ['status' => 'boarded']
        );

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');
        $this->assertSame('boarded', $reservation->fresh()->status);

        // Boarded passenger still occupies the seat and counts against capacity
        $this->assertSame($initialSeatsLeft, $trip->seatsLeftForDate($dateStr));

        // Another student cannot book the boarded passenger's seat
        $otherStudent = User::factory()->create();
        $conflictResponse = $this->actingAs($otherStudent)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
            'seat_number' => $seatNumber,
        ]);
        $conflictResponse->assertSessionHas('error');

        // Student cannot cancel a boarded reservation
        $cancelResponse = $this->actingAs($student)->post(route('reservations.cancel'), [
            'code' => 'BRD001',
        ]);
        $cancelResponse->assertSessionHas('error');
        $this->assertSame('boarded', $reservation->fresh()->status);

        // Operator can restore a boarded reservation back to active
        $restoreResponse = $this->actingAs($operator)->patch(
            route('operator.reservations.update_status', $reservation),
            ['status' => 'active']
        );
        $restoreResponse->assertRedirect();
        $this->assertSame('active', $reservation->fresh()->status);
    }
}
