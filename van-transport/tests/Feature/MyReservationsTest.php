<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Stop;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MyReservationsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_page_offers_search_all_trips_action_and_my_reservations_link(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Search All Trips', false);
        $response->assertSee('My Reservations');
        $response->assertDontSee('Lookup Reservation');
    }

    public function test_map_page_has_an_enlarge_map_control(): void
    {
        $response = $this->get('/map');

        $response->assertStatus(200);
        $response->assertSee('Enlarge Map');
        $response->assertSee('map-enlarge-btn', false);
    }

    public function test_stop_page_has_an_interactive_enlargeable_map(): void
    {
        $stop = Stop::firstOrFail();
        $date = now()->setTimezone('Asia/Manila')->startOfDay()->toDateString();

        $response = $this->get(route('stops.show', ['stop' => $stop->id, 'date' => $date]));

        $response->assertStatus(200);
        $response->assertSee('Enlarge Map');
        $response->assertSee('stop-mini-map', false);
    }

    public function test_guest_is_redirected_from_my_reservations_to_login(): void
    {
        $this->get(route('reservations.my'))->assertRedirect(route('login'));
    }

    public function test_my_reservations_lists_only_the_authenticated_users_bookings(): void
    {
        $user = User::factory()->create(['phone' => '09170002222']);
        $other = User::factory()->create(['phone' => '09170003333']);

        $trip = Trip::where('is_active', true)->firstOrFail();
        $futureDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2)->toDateString();
        $pastDate = now()->setTimezone('Asia/Manila')->startOfDay()->subDay()->toDateString();
        $upcomingSeat = $this->availableSeatNumber($trip, $futureDate);

        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $user->id,
            'travel_date' => $futureDate,
            'name' => 'Upcoming Commuter',
            'contact_number' => '09170002222',
            'code' => 'MYRS01',
            'status' => 'active',
            'seat_number' => $upcomingSeat,
        ]);

        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $user->id,
            'travel_date' => $pastDate,
            'name' => 'Past Commuter',
            'contact_number' => '09170002222',
            'code' => 'MYRS02',
            'status' => 'cancelled',
            'seat_number' => 1,
        ]);

        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $other->id,
            'travel_date' => $futureDate,
            'name' => 'Other Commuter',
            'contact_number' => '09170003333',
            'code' => 'OTHR01',
            'status' => 'active',
            'seat_number' => $this->availableSeatNumber($trip, $futureDate),
        ]);

        $response = $this->actingAs($user)->get(route('reservations.my'));

        $response->assertStatus(200);
        $response->assertSee('My Van Reservations');
        $response->assertSee('MYRS01');
        $response->assertSee('MYRS02');
        $response->assertDontSee('OTHR01');
        $response->assertSee('Active Reservation');
        $response->assertSee('Seat '.$upcomingSeat);
        $response->assertSee('Cancelled');
        $response->assertSee('Past & Cancelled');
        $response->assertSee('View Receipt');
    }

    public function test_student_can_open_receipt_from_my_reservations_and_cannot_view_another_students_receipt(): void
    {
        $student = User::factory()->create(['phone' => '09170004444']);
        $other = User::factory()->create(['phone' => '09170005555']);
        $trip = Trip::where('is_active', true)->firstOrFail();
        $operator = User::factory()->operator()->create([
            'terminal_id' => $trip->stop_id,
            'name' => 'Stop Hotline Operator',
            'phone' => '09176667788',
        ]);

        $futureDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2)->toDateString();
        $reservation = Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $student->id,
            'travel_date' => $futureDate,
            'name' => $student->name,
            'contact_number' => $student->phone,
            'code' => 'RCPT01',
            'status' => 'active',
            'seat_number' => $this->availableSeatNumber($trip, $futureDate),
        ]);

        $this->actingAs($student)->get(route('reservations.my'))
            ->assertOk()
            ->assertSee(route('reservations.receipt', $reservation))
            ->assertSee('View Receipt');

        $this->actingAs($student)->get(route('reservations.receipt', $reservation))
            ->assertOk()
            ->assertSee('Reservation Receipt')
            ->assertSee('RCPT01')
            ->assertSee('Back to My Reservations')
            ->assertSee('Terminal Operator Contact')
            ->assertSee('Number')
            ->assertSee('09176667788');

        $this->actingAs($other)->get(route('reservations.receipt', $reservation))
            ->assertNotFound();
    }
}
