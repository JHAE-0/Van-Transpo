<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Stop;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OperatorRouteProtectionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unauthenticated_requests_to_operator_routes_redirect_to_login(): void
    {
        $protectedUrls = [
            '/operator',
            '/operator/terminal',
            '/operator/trips',
            '/operator/trips/create',
            '/operator/reservations',
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect(route('operator.login'));
        }
    }

    public function test_unauthenticated_requests_to_system_routes_redirect_to_login(): void
    {
        $protectedUrls = [
            '/system',
            '/system/operators/create',
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect(route('system.login'));
        }
    }

    public function test_operator_can_access_dashboard_and_modules(): void
    {
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)->get(route('operator.dashboard'))
            ->assertOk()
            ->assertSee("Today's Operating Trips", false);

        $this->actingAs($operator)->get(route('operator.trips.index'))
            ->assertOk()
            ->assertSeeText('Van Trips & Schedules');

        $this->actingAs($operator)->get(route('operator.reservations.index'))
            ->assertOk()
            ->assertSee('Van Boarding Lists');

        $this->actingAs($operator)->get(route('operator.terminal.edit'))
            ->assertOk()
            ->assertSee('My Terminal')
            ->assertSee($operator->terminal->name);
    }

    public function test_student_cannot_access_operator_or_system_routes(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('operator.dashboard'))->assertStatus(403);
        $this->actingAs($student)->get(route('system.operators.index'))->assertStatus(403);
    }

    public function test_operator_cannot_access_system_routes(): void
    {
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)->get(route('system.operators.index'))->assertStatus(403);
        $this->actingAs($operator)->get(route('system.operators.create'))->assertStatus(403);
    }

    public function test_super_admin_cannot_access_operator_routes(): void
    {
        $owner = User::factory()->superAdmin()->create();

        $this->actingAs($owner)->get(route('operator.dashboard'))->assertStatus(403);
    }

    public function test_deactivated_operator_cannot_access_operator_routes(): void
    {
        $operator = User::factory()->operator()->create(['is_active' => false]);

        $this->actingAs($operator)->get(route('operator.dashboard'))->assertStatus(403);
    }

    public function test_operator_can_update_only_their_own_terminal(): void
    {
        $operator = User::factory()->operator()->create();
        $otherTerminal = Stop::factory()->create();
        $otherName = $otherTerminal->name;

        $this->actingAs($operator)->put(route('operator.terminal.update'), [
            'name' => 'Updated Terminal Name',
            'description' => 'Updated by its operator.',
            'latitude' => 13.9,
            'longitude' => 122.3,
        ])->assertRedirect(route('operator.terminal.edit'));

        $this->assertDatabaseHas('stops', [
            'id' => $operator->terminal_id,
            'name' => 'Updated Terminal Name',
        ]);

        $this->assertDatabaseHas('stops', [
            'id' => $otherTerminal->id,
            'name' => $otherName,
        ]);
    }

    public function test_operator_cannot_manage_another_terminals_trips(): void
    {
        $operatorA = User::factory()->operator()->create();
        $operatorB = User::factory()->operator()->create();

        $tripB = Trip::create([
            'stop_id' => $operatorB->terminal_id,
            'destination' => 'Other Terminal Destination',
            'departure_time' => '09:00:00',
            'fare' => 60,
            'capacity' => 12,
            'days_of_week' => [1, 2, 3, 4, 5],
            'is_active' => true,
        ]);

        $this->actingAs($operatorA)->get(route('operator.trips.edit', $tripB))->assertNotFound();

        $this->actingAs($operatorA)->put(route('operator.trips.update', $tripB), [
            'destination' => 'Hijacked Destination',
            'departure_time' => '09:00',
            'fare' => 60,
            'capacity' => 12,
            'days_of_week' => [1, 2, 3, 4, 5],
            'is_active' => 1,
        ])->assertNotFound();

        $this->actingAs($operatorA)->delete(route('operator.trips.destroy', $tripB))->assertNotFound();

        $this->assertDatabaseHas('trips', [
            'id' => $tripB->id,
            'destination' => 'Other Terminal Destination',
        ]);
    }

    public function test_operator_boarding_list_does_not_show_another_terminals_reservations(): void
    {
        $operatorA = User::factory()->operator()->create();
        $operatorB = User::factory()->operator()->create();

        $tripB = Trip::create([
            'stop_id' => $operatorB->terminal_id,
            'destination' => 'Other Terminal Destination',
            'departure_time' => '09:00:00',
            'fare' => 60,
            'capacity' => 12,
            'days_of_week' => [1, 2, 3, 4, 5],
            'is_active' => true,
        ]);

        $travelDate = now()->addDay()->toDateString();

        $reservation = Reservation::create([
            'trip_id' => $tripB->id,
            'user_id' => User::factory()->create()->id,
            'travel_date' => $travelDate,
            'name' => 'Other Terminal Passenger',
            'contact_number' => '09175550000',
            'code' => 'OTH123',
            'status' => 'active',
            'seat_number' => 1,
        ]);

        $this->actingAs($operatorA)
            ->get(route('operator.reservations.index', ['trip_id' => $tripB->id, 'date' => $travelDate]))
            ->assertOk()
            ->assertDontSee('Other Terminal Passenger');

        $this->actingAs($operatorA)
            ->patch(route('operator.reservations.update_status', $reservation), ['status' => 'cancelled'])
            ->assertNotFound();
    }

    public function test_operator_dashboard_shows_todays_reservation_summary(): void
    {
        $operator = User::factory()->operator()->create();

        $today = now()->setTimezone('Asia/Manila');
        $dateStr = $today->toDateString();
        $isoWeekday = (int) $today->format('N');

        $trip = Trip::create([
            'stop_id' => $operator->terminal_id,
            'destination' => 'Dashboard Summary Destination',
            'departure_time' => '23:45:00',
            'fare' => 100,
            'capacity' => 13,
            'days_of_week' => [$isoWeekday],
            'is_active' => true,
        ]);

        $passenger = User::factory()->create();

        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $passenger->id,
            'travel_date' => $dateStr,
            'name' => 'Active Passenger',
            'contact_number' => '09170001111',
            'code' => 'DASH01',
            'status' => 'active',
            'seat_number' => 1,
        ]);

        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $passenger->id,
            'travel_date' => $dateStr,
            'name' => 'Cancelled Passenger',
            'contact_number' => '09170002222',
            'code' => 'DASH02',
            'status' => 'cancelled',
            'seat_number' => 2,
        ]);

        $response = $this->actingAs($operator)->get(route('operator.dashboard'));

        $response->assertOk()
            ->assertSeeText('Reservations & Boarding')
            ->assertSeeText('Total Bookings')
            ->assertSeeText('Trips Today')
            ->assertSeeText('Seats Left')
            ->assertSeeText('Seats Occupied')
            ->assertSeeText('Dashboard Summary Destination')
            ->assertSee(route('operator.reservations.index', ['trip_id' => $trip->id, 'date' => $dateStr]));

        $response->assertViewHas('activeBookings', 1);
        $response->assertViewHas('cancelledBookings', 1);
        $response->assertViewHas('totalBookings', 2);
        $response->assertViewHas('totalCapacity', 13);
        $response->assertViewHas('seatsLeft', 12);
    }

    public function test_operator_boarding_list_shows_trip_occupancy_overview(): void
    {
        $operator = User::factory()->operator()->create();

        $today = now()->setTimezone('Asia/Manila');
        $dateStr = $today->toDateString();
        $isoWeekday = (int) $today->format('N');

        $trip = Trip::create([
            'stop_id' => $operator->terminal_id,
            'destination' => 'Overview Destination',
            'departure_time' => '08:00:00',
            'fare' => 75,
            'capacity' => 12,
            'days_of_week' => [$isoWeekday],
            'is_active' => true,
        ]);

        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => User::factory()->create()->id,
            'travel_date' => $dateStr,
            'name' => 'Overview Passenger',
            'contact_number' => '09170003333',
            'code' => 'OVR01',
            'status' => 'active',
            'seat_number' => 1,
        ]);

        $response = $this->actingAs($operator)
            ->get(route('operator.reservations.index', ['date' => $dateStr]));

        $response->assertOk()
            ->assertSeeText('All Trips')
            ->assertSeeText('Overview Destination')
            ->assertSeeText('Occupied: 1')
            ->assertSeeText('Available: 11')
            ->assertSee(route('operator.reservations.index', ['trip_id' => $trip->id, 'date' => $dateStr]));
    }
}
