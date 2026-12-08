<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Stop;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OperatorTripCapacityTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function tripPayload(array $overrides = []): array
    {
        return array_merge([
            'destination' => 'Capacity Test Destination',
            'departure_time' => '08:00',
            'fare' => 50,
            'capacity' => 13,
            'days_of_week' => [1, 2, 3, 4, 5],
            'is_active' => 1,
        ], $overrides);
    }

    public function test_operator_can_create_trips_with_12_or_13_seats(): void
    {
        $operator = User::factory()->operator()->create();
        $otherTerminal = Stop::factory()->create();

        foreach ([12, 13] as $capacity) {
            $destination = "Capacity {$capacity} Trip";

            $response = $this->actingAs($operator)->post(route('operator.trips.store'), $this->tripPayload([
                'stop_id' => $otherTerminal->id,
                'destination' => $destination,
                'capacity' => $capacity,
            ]));

            $response->assertRedirect(route('operator.trips.index'));
            $destinationId = Destination::where('name', $destination)->value('id');
            $this->assertNotNull($destinationId);
            $this->assertDatabaseHas('trips', [
                'destination_id' => $destinationId,
                'capacity' => $capacity,
                'stop_id' => $operator->terminal_id,
            ]);
        }
    }

    public function test_operator_cannot_create_trip_with_other_capacity(): void
    {
        $operator = User::factory()->operator()->create();

        foreach ([11, 14, 16] as $capacity) {
            $destination = "Invalid Capacity {$capacity} Trip";

            $response = $this->actingAs($operator)->post(route('operator.trips.store'), $this->tripPayload([
                'destination' => $destination,
                'capacity' => $capacity,
            ]));

            $response->assertSessionHasErrors('capacity');
            $this->assertDatabaseMissing('destinations', ['name' => $destination]);
        }
    }

    public function test_operator_can_update_trip_to_12_or_13_but_not_other_capacity(): void
    {
        $operator = User::factory()->operator()->create();
        $trip = Trip::create([
            'stop_id' => $operator->terminal_id,
            'destination_id' => Destination::resolveId('Capacity Update Trip'),
            'departure_time' => '08:00:00',
            'fare' => 50,
            'capacity' => 13,
            'is_active' => true,
        ]);
        $trip->syncOperatingDays([1, 2, 3, 4, 5]);

        $invalidResponse = $this->actingAs($operator)->put(route('operator.trips.update', $trip), $this->tripPayload([
            'destination' => $trip->destination,
            'capacity' => 14,
        ]));

        $invalidResponse->assertSessionHasErrors('capacity');
        $this->assertDatabaseHas('trips', ['id' => $trip->id, 'capacity' => 13]);

        $validResponse = $this->actingAs($operator)->put(route('operator.trips.update', $trip), $this->tripPayload([
            'destination' => $trip->destination,
            'capacity' => 12,
        ]));

        $validResponse->assertRedirect(route('operator.trips.index'));
        $this->assertDatabaseHas('trips', ['id' => $trip->id, 'capacity' => 12]);
    }

    public function test_capacity_form_only_offers_12_or_13_seats(): void
    {
        $operator = User::factory()->operator()->create();

        $response = $this->actingAs($operator)->get(route('operator.trips.create'));

        $response->assertOk();
        $response->assertSee($operator->terminal->name);
        $response->assertSee('name="capacity"', false);
        $response->assertSee('value="12"', false);
        $response->assertSee('value="13"', false);
        $response->assertDontSee('value="14"', false);
    }
}
