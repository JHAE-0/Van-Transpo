<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CutoffRuleTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_rejects_past_travel_dates(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09171239999']);

        $pastDate = now()->setTimezone('Asia/Manila')->startOfDay()->subDay()->toDateString();

        $response = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $pastDate,
            'seat_number' => 1,
        ]);

        $response->assertSessionHas('error');
    }

    public function test_rejects_dates_beyond_allowed_advance_limit(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $user = User::factory()->create(['phone' => '09171239999']);

        $maxAhead = config('transport.max_days_ahead', 7);
        $farFutureDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays($maxAhead + 2)->toDateString();

        $response = $this->actingAs($user)->post("/trips/{$trip->id}/reserve", [
            'date' => $farFutureDate,
            'seat_number' => 1,
        ]);

        $response->assertSessionHas('error');
    }

    public function test_trip_is_past_cutoff_when_within_15_minutes_before_departure_today(): void
    {
        $timezone = 'Asia/Manila';

        // Freeze at midday so adding hours cannot roll into the next day.
        Carbon::setTestNow(Carbon::parse('2026-01-15 10:00:00', $timezone));
        $now = now()->setTimezone($timezone);

        // Trip with departure time in the past
        $tripPast = new Trip([
            'departure_time' => $now->copy()->subMinutes(10)->format('H:i:s'),
            'capacity' => 14,
            'fare' => 50.00,
            'is_active' => true,
        ]);
        $this->assertTrue($tripPast->isPastCutoff($now->toDateString()));

        // Trip with departure in 10 minutes (cutoff is 15 minutes prior)
        $tripWithinCutoff = new Trip([
            'departure_time' => $now->copy()->addMinutes(10)->format('H:i:s'),
            'capacity' => 14,
            'fare' => 50.00,
            'is_active' => true,
        ]);
        $this->assertTrue($tripWithinCutoff->isPastCutoff($now->toDateString()));

        // Trip with departure in 3 hours
        $tripFuture = new Trip([
            'departure_time' => $now->copy()->addHours(3)->format('H:i:s'),
            'capacity' => 14,
            'fare' => 50.00,
            'is_active' => true,
        ]);
        $this->assertFalse($tripFuture->isPastCutoff($now->toDateString()));

        // Future date is never past cutoff
        $this->assertFalse($tripPast->isPastCutoff($now->copy()->addDays(2)->toDateString()));
    }
}
