<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Stop;
use App\Models\Trip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OneReservationPerDateTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{0: Stop, 1: Trip, 2: Trip}
     */
    private function createStopWithTwoTrips(string $departureTimeA = '08:00:00', string $departureTimeB = '10:00:00'): array
    {
        $stop = Stop::factory()->create();

        $tripA = Trip::create([
            'stop_id' => $stop->id,
            'destination' => 'Lucena Grand Terminal',
            'departure_time' => $departureTimeA,
            'fare' => 95.00,
            'capacity' => 13,
            'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
            'is_active' => true,
        ]);

        $tripB = Trip::create([
            'stop_id' => $stop->id,
            'destination' => 'Gumaca Proper',
            'departure_time' => $departureTimeB,
            'fare' => 45.00,
            'capacity' => 12,
            'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
            'is_active' => true,
        ]);

        return [$stop, $tripA, $tripB];
    }

    public function test_student_cannot_reserve_a_second_seat_on_another_trip_for_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 06:00:00', 'Asia/Manila'));
        $todayStr = now()->setTimezone('Asia/Manila')->toDateString();

        [, $tripA, $tripB] = $this->createStopWithTwoTrips();
        $student = User::factory()->create();

        $firstResponse = $this->actingAs($student)->post("/trips/{$tripA->id}/reserve", [
            'date' => $todayStr,
            'seat_number' => 1,
        ]);
        $firstResponse->assertRedirect(route('reservations.confirmation'));

        $secondResponse = $this->actingAs($student)->post("/trips/{$tripB->id}/reserve", [
            'date' => $todayStr,
            'seat_number' => 2,
        ]);

        $secondResponse->assertSessionHas('error');
        $this->assertStringContainsString('already hold an active reservation', (string) session('error'));

        $this->assertSame(1, Reservation::where('user_id', $student->id)
            ->where('travel_date', $todayStr)
            ->where('status', 'active')
            ->count());
        $this->assertDatabaseMissing('reservations', [
            'user_id' => $student->id,
            'trip_id' => $tripB->id,
            'travel_date' => $todayStr,
            'status' => 'active',
        ]);
    }

    public function test_student_can_reserve_for_another_travel_date_when_holding_a_reservation_for_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 06:00:00', 'Asia/Manila'));
        $todayStr = now()->setTimezone('Asia/Manila')->toDateString();
        $tomorrowStr = now()->setTimezone('Asia/Manila')->addDay()->toDateString();

        [, $tripA, $tripB] = $this->createStopWithTwoTrips();
        $student = User::factory()->create();

        $this->actingAs($student)->post("/trips/{$tripA->id}/reserve", [
            'date' => $todayStr,
            'seat_number' => 1,
        ])->assertRedirect(route('reservations.confirmation'));

        $tomorrowResponse = $this->actingAs($student)->post("/trips/{$tripB->id}/reserve", [
            'date' => $tomorrowStr,
            'seat_number' => 3,
        ]);

        $tomorrowResponse->assertRedirect(route('reservations.confirmation'));
        $this->assertDatabaseHas('reservations', [
            'user_id' => $student->id,
            'trip_id' => $tripB->id,
            'travel_date' => $tomorrowStr,
            'status' => 'active',
            'seat_number' => 3,
        ]);
    }

    public function test_student_can_reserve_another_trip_on_same_date_after_cancelling_or_no_show(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 06:00:00', 'Asia/Manila'));
        $todayStr = now()->setTimezone('Asia/Manila')->toDateString();

        [, $tripA, $tripB] = $this->createStopWithTwoTrips();
        $student = User::factory()->create();

        $this->actingAs($student)->post("/trips/{$tripA->id}/reserve", [
            'date' => $todayStr,
            'seat_number' => 1,
        ])->assertRedirect(route('reservations.confirmation'));

        $reservation = Reservation::where('user_id', $student->id)->firstOrFail();

        $this->actingAs($student)->post(route('reservations.cancel'), [
            'code' => $reservation->code,
        ])->assertRedirect(route('reservations.my'));

        $rebookResponse = $this->actingAs($student)->post("/trips/{$tripB->id}/reserve", [
            'date' => $todayStr,
            'seat_number' => 4,
        ]);
        $rebookResponse->assertRedirect(route('reservations.confirmation'));

        // A no-show reservation on another student also does not block booking.
        $noShowStudent = User::factory()->create();
        Reservation::create([
            'trip_id' => $tripA->id,
            'user_id' => $noShowStudent->id,
            'travel_date' => $todayStr,
            'name' => $noShowStudent->name,
            'contact_number' => $noShowStudent->phone,
            'code' => 'NOSHW1',
            'status' => 'no_show',
            'seat_number' => 1,
        ]);

        $this->actingAs($noShowStudent)->post("/trips/{$tripB->id}/reserve", [
            'date' => $todayStr,
            'seat_number' => 5,
        ])->assertRedirect(route('reservations.confirmation'));
    }

    public function test_student_can_rebook_later_trip_after_earlier_same_day_reservation_departed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00', 'Asia/Manila'));
        $todayStr = now()->setTimezone('Asia/Manila')->toDateString();

        [, $tripA, $tripB] = $this->createStopWithTwoTrips('08:00:00', '12:00:00');
        $student = User::factory()->create();

        $departed = Reservation::create([
            'trip_id' => $tripA->id,
            'user_id' => $student->id,
            'travel_date' => $todayStr,
            'name' => $student->name,
            'contact_number' => $student->phone,
            'code' => 'DEPART',
            'status' => 'active',
            'seat_number' => 1,
        ]);

        $this->actingAs($student)->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee('1 Booking Per Date Limit');

        $this->actingAs($student)->post("/trips/{$tripB->id}/reserve", [
            'date' => $todayStr,
            'seat_number' => 2,
        ])->assertRedirect(route('reservations.confirmation'));

        $this->assertDatabaseHas('reservations', [
            'user_id' => $student->id,
            'trip_id' => $tripB->id,
            'travel_date' => $todayStr,
            'status' => 'active',
            'seat_number' => 2,
        ]);
        $this->assertSame('no_show', $departed->fresh()->status);
    }

    public function test_student_site_ui_disables_other_reservations_and_shows_notice_for_reserved_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 06:00:00', 'Asia/Manila'));
        $todayStr = now()->setTimezone('Asia/Manila')->toDateString();
        $tomorrowStr = now()->setTimezone('Asia/Manila')->addDay()->toDateString();

        [$stop, $tripA, $tripB] = $this->createStopWithTwoTrips('06:30:00', '06:45:00');
        $student = User::factory()->create();

        $reservation = Reservation::create([
            'trip_id' => $tripA->id,
            'user_id' => $student->id,
            'travel_date' => $todayStr,
            'name' => $student->name,
            'contact_number' => $student->phone,
            'code' => 'TODAY1',
            'status' => 'active',
            'seat_number' => 1,
        ]);

        // Home page shows notice and disables Reserve Seat links for today
        $home = $this->actingAs($student)->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('1 Booking Per Date Limit');
        $home->assertSee('You cannot reserve another seat on any trip for this date unless you cancel your existing reservation first.');
        $home->assertDontSee('Current booking:');
        $home->assertSee($reservation->code);
        $home->assertSee('Reserved by You');
        $home->assertDontSee('>Reserve Seat<', false);

        // Stop page shows notice and disables reservation actions for today, but allows tomorrow
        $stopToday = $this->actingAs($student)->get(route('stops.show', ['stop' => $stop->id, 'date' => $todayStr]));
        $stopToday->assertStatus(200);
        $stopToday->assertSee('1 Booking Per Date Limit');
        $stopToday->assertSee($reservation->code);
        $stopToday->assertSee('Reserved by You');
        $stopToday->assertSee('1 Booking / Date Limit');
        $stopToday->assertDontSee('>Reserve Seat<', false);

        $stopTomorrow = $this->actingAs($student)->get(route('stops.show', ['stop' => $stop->id, 'date' => $tomorrowStr]));
        $stopTomorrow->assertStatus(200);
        $stopTomorrow->assertDontSee('1 Booking Per Date Limit');
        $stopTomorrow->assertSee('Reserve Seat');

        // Search page shows notice and disables reservation actions for today
        $searchToday = $this->actingAs($student)->get(route('search', ['stop_id' => $stop->id, 'date' => $todayStr]));
        $searchToday->assertStatus(200);
        $searchToday->assertSee('1 Booking Per Date Limit');
        $searchToday->assertSee($reservation->code);
        $searchToday->assertDontSee('>Reserve Seat<', false);

        // Map JSON endpoint exposes the active reservation for today and null for tomorrow
        $this->actingAs($student)->getJson(route('stops.json', ['date' => $todayStr]))
            ->assertOk()
            ->assertJsonPath('active_reservation.code', 'TODAY1')
            ->assertJsonPath('active_reservation.trip_id', $tripA->id);

        $this->actingAs($student)->getJson(route('stops.json', ['date' => $tomorrowStr]))
            ->assertOk()
            ->assertJsonPath('active_reservation', null);

        // Reserve page for another trip on the same date renders notice and disabled controls
        $reservePage = $this->actingAs($student)->get(route('trips.reserve', ['trip' => $tripB->id, 'date' => $todayStr]));
        $reservePage->assertStatus(200);
        $reservePage->assertSee('1 Booking Per Date Limit');
        $reservePage->assertSee($reservation->code);
        $reservePage->assertSee('Reservation Limit Reached for This Date');
        $reservePage->assertSee('Seat selection is disabled because you already hold an active reservation for this date.');
    }

    public function test_operator_cannot_restore_cancelled_reservation_if_student_already_booked_another_trip_on_same_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 06:00:00', 'Asia/Manila'));
        $todayStr = now()->setTimezone('Asia/Manila')->toDateString();

        [$stop, $tripA, $tripB] = $this->createStopWithTwoTrips();
        $operator = User::factory()->operator()->create(['terminal_id' => $stop->id]);
        $student = User::factory()->create();

        $cancelled = Reservation::create([
            'trip_id' => $tripA->id,
            'user_id' => $student->id,
            'travel_date' => $todayStr,
            'name' => $student->name,
            'contact_number' => $student->phone,
            'code' => 'CANC11',
            'status' => 'cancelled',
            'seat_number' => 1,
        ]);

        Reservation::create([
            'trip_id' => $tripB->id,
            'user_id' => $student->id,
            'travel_date' => $todayStr,
            'name' => $student->name,
            'contact_number' => $student->phone,
            'code' => 'ACTV22',
            'status' => 'active',
            'seat_number' => 2,
        ]);

        $response = $this->actingAs($operator)->patch(route('operator.reservations.update_status', $cancelled), [
            'status' => 'active',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('already holds another active reservation', (string) session('error'));
        $this->assertSame('cancelled', $cancelled->fresh()->status);
    }
}
