<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UiAndNavigationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_page_displays_overview_sections(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Quick Trip Search');
        $response->assertSee('Next Vans Leaving Today');
        $response->assertSee('How Seat Reservation Works');
    }

    public function test_guest_navigation_hides_my_reservations_and_register_links(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('href="'.route('reservations.my').'"', false);
        $response->assertDontSee('href="'.route('register').'"', false);
        $response->assertSee('href="'.route('login').'"', false);
    }

    public function test_authenticated_student_navigation_shows_my_reservations_link(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
        $response->assertSee('href="'.route('reservations.my').'"', false);
        $response->assertDontSee('href="'.route('register').'"', false);
    }

    public function test_operator_navigation_hides_my_reservations_link(): void
    {
        $operator = User::factory()->operator()->create();

        $response = $this->actingAs($operator)->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('href="'.route('reservations.my').'"', false);
        $response->assertSee('href="'.route('operator.dashboard').'"', false);
    }

    public function test_map_page_renders_side_by_side_controls_and_click_lock(): void
    {
        $response = $this->get('/map');

        $response->assertStatus(200);
        $response->assertSee('Lopez Van Stops & Schedule Map');
        $response->assertSee('Click map to interact');
        $response->assertSee('Quick Stop Locator');
    }

    public function test_search_supports_stop_and_time_slot_filters(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();

        $travelDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2);
        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }

        $response = $this->get('/search?date='.$travelDate->toDateString().'&stop_id='.$trip->stop_id);

        $response->assertStatus(200);
        $response->assertSee($trip->destination);
    }

    public function test_expired_reservation_shows_expired_badge_on_my_reservations(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09175551122']);
        $yesterday = now()->setTimezone('Asia/Manila')->startOfDay()->subDay()->toDateString();

        Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $user->id,
            'travel_date' => $yesterday,
            'name' => 'Past Rider',
            'contact_number' => '09175551122',
            'code' => 'EXP999',
            'status' => 'active',
            'seat_number' => $this->availableSeatNumber($trip, $yesterday),
        ]);

        $response = $this->actingAs($user)->get(route('reservations.my'));

        $response->assertStatus(200);
        $response->assertSee('Expired (Departed)');
        $response->assertDontSee('action="'.route('reservations.cancel').'"', false);
    }
}
