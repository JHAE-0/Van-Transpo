<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SeatSelectionTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array{0: Carbon, 1: string}
     */
    private function futureTripDate(Trip $trip): array
    {
        $travelDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2);

        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }

        return [$travelDate, $travelDate->toDateString()];
    }

    public function test_seat_layout_matches_capacity(): void
    {
        foreach ([12, 13] as $capacity) {
            $trip = new Trip(['capacity' => $capacity]);

            $seats = collect($trip->seatLayout())
                ->flatMap(fn (array $row) => $row['seats'])
                ->values()
                ->all();

            $this->assertCount($capacity, $seats);
            $this->assertEquals(range(1, $capacity), $seats);
        }
    }

    public function test_seat_layout_uses_expected_rows_for_12_and_13_seats(): void
    {
        $twelveSeatLayout = (new Trip(['capacity' => 12]))->seatLayout();
        $thirteenSeatLayout = (new Trip(['capacity' => 13]))->seatLayout();

        $this->assertSame([
            ['type' => 'front', 'seats' => [1]],
            ['type' => 'middle', 'seats' => [2, 3, 4]],
            ['type' => 'middle', 'seats' => [5, 6, 7]],
            ['type' => 'middle', 'seats' => [8, 9, 10]],
            ['type' => 'back', 'seats' => [11, 12], 'center_gap' => true],
        ], $twelveSeatLayout);

        $this->assertSame([
            ['type' => 'front', 'seats' => [1]],
            ['type' => 'middle', 'seats' => [2, 3, 4]],
            ['type' => 'middle', 'seats' => [5, 6, 7]],
            ['type' => 'middle', 'seats' => [8, 9, 10]],
            ['type' => 'back', 'seats' => [11, 12, 13]],
        ], $thirteenSeatLayout);
    }

    public function test_reserve_page_marks_taken_seats_as_disabled(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09170004444']);
        $holder = User::factory()->create(['phone' => '09170005555']);
        [, $dateStr] = $this->futureTripDate($trip);
        $takenSeat = $this->availableSeatNumber($trip, $dateStr);

        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $holder->id,
            'travel_date' => $dateStr,
            'name' => 'Seat Holder',
            'contact_number' => '09170005555',
            'code' => 'SEAT99',
            'status' => 'active',
            'seat_number' => $takenSeat,
        ]);

        $response = $this->actingAs($user)->get(route('trips.reserve', [
            'trip' => $trip->id,
            'date' => $dateStr,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Choose your seat');
        $response->assertSee('Seat '.$takenSeat.' taken');
    }

    public function test_selected_seat_is_saved_and_shown_on_confirmation(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09170006666']);
        [, $dateStr] = $this->futureTripDate($trip);
        $seatNumber = $this->availableSeatNumber($trip, $dateStr);

        $response = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
            'seat_number' => $seatNumber,
        ]);

        $response->assertRedirect(route('reservations.confirmation'));

        $reservation = Reservation::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals($seatNumber, $reservation->seat_number);

        $this->actingAs($user)->get(route('reservations.confirmation'))
            ->assertStatus(200)
            ->assertSee('Seat Number')
            ->assertSee('Seat '.$seatNumber);
    }

    public function test_rejects_a_seat_that_is_already_taken(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $holder = User::factory()->create(['phone' => '09170007777']);
        $user = User::factory()->create(['phone' => '09170008888']);
        [, $dateStr] = $this->futureTripDate($trip);
        $seatNumber = $this->availableSeatNumber($trip, $dateStr);

        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $holder->id,
            'travel_date' => $dateStr,
            'name' => 'Seat Holder',
            'contact_number' => '09170007777',
            'code' => 'SEAT98',
            'status' => 'active',
            'seat_number' => $seatNumber,
        ]);

        $response = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
            'seat_number' => $seatNumber,
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('already taken', strtolower((string) session('error')));
        $this->assertDatabaseMissing('reservations', [
            'user_id' => $user->id,
            'status' => 'active',
        ]);
    }

    public function test_requires_a_valid_seat_selection(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09170009999']);
        [, $dateStr] = $this->futureTripDate($trip);

        $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
        ])->assertSessionHasErrors('seat_number');

        $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
            'seat_number' => 0,
        ])->assertSessionHasErrors('seat_number');

        $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $dateStr,
            'seat_number' => $trip->capacity + 1,
        ])->assertSessionHasErrors('seat_number');
    }
}
