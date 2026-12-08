<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_student_navbar_shows_first_name_dropdown_with_edit_profile_and_logout(): void
    {
        $student = User::factory()->create([
            'name' => 'Juan Dela Cruz',
            'phone' => '09171234567',
        ]);

        $response = $this->actingAs($student)->get(route('home'));

        $response->assertOk()
            ->assertSee('data-user-menu', false)
            ->assertSee('Juan')
            ->assertDontSee('Juan Dela Cruz')
            ->assertSee(route('profile.edit'), false)
            ->assertSee('Edit Profile')
            ->assertSee('Log Out');
    }

    public function test_non_student_cannot_access_student_profile_edit(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));

        $operator = User::factory()->operator()->create(['name' => 'Elena Santos']);
        $this->actingAs($operator)->get(route('profile.edit'))->assertStatus(403);

        $homeAsOperator = $this->actingAs($operator)->get(route('home'));
        $homeAsOperator->assertOk()
            ->assertSee('Elena')
            ->assertDontSee(route('profile.edit'), false);
    }

    public function test_saving_profile_changes_sends_sms_code_and_requires_verification(): void
    {
        config([
            'services.textbee.key' => 'test-key',
            'services.textbee.device_id' => null,
            'services.textbee.base_url' => 'https://api.textbee.dev/api/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'api.textbee.dev/*' => Http::response([
                'data' => [
                    'success' => true,
                    'smsBatchId' => 'batch-profile-1',
                    'recipientCount' => 1,
                ],
            ]),
        ]);

        $student = User::factory()->create([
            'name' => 'Juan Dela Cruz',
            'phone' => '09171234567',
            'password' => 'old-password-123',
        ]);

        $trip = Trip::where('is_active', true)->firstOrFail();
        $futureDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2)->toDateString();
        $reservation = Reservation::create([
            'trip_id' => $trip->id,
            'user_id' => $student->id,
            'travel_date' => $futureDate,
            'name' => $student->name,
            'contact_number' => $student->phone,
            'code' => 'PROF01',
            'status' => 'active',
            'seat_number' => $this->availableSeatNumber($trip, $futureDate),
        ]);

        $requestResponse = $this->actingAs($student)->post(route('profile.update.request'), [
            'name' => 'Maria Clara',
            'phone' => '+639179990000',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ]);

        $requestResponse->assertRedirect(route('profile.verify'));

        // Database is NOT updated before verifying the code
        $student->refresh();
        $this->assertSame('Juan Dela Cruz', $student->name);
        $this->assertSame('09171234567', $student->phone);
        $this->assertTrue(Hash::check('old-password-123', $student->password));

        $code = (string) session('profile_update_verification.code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        Http::assertSent(function ($request) use ($code) {
            $data = $request->data();

            return $request->url() === 'https://api.textbee.dev/api/v1/gateway/send-sms'
                && $data['recipients'] === ['+639179990000']
                && str_contains((string) $data['message'], $code);
        });

        // Wrong code is rejected
        $this->actingAs($student)->from(route('profile.verify'))
            ->post(route('profile.verify.post'), ['code' => '000000'])
            ->assertRedirect(route('profile.verify'))
            ->assertSessionHas('error');

        $this->assertSame('Juan Dela Cruz', $student->fresh()->name);

        // Correct code applies all changes and syncs active reservation
        $this->actingAs($student)->post(route('profile.verify.post'), [
            'code' => $code,
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $student->refresh();
        $reservation->refresh();

        $this->assertSame('Maria Clara', $student->name);
        $this->assertSame('09179990000', $student->phone);
        $this->assertTrue(Hash::check('new-password-456', $student->password));
        $this->assertSame('Maria Clara', $reservation->name);
        $this->assertSame('09179990000', $reservation->contact_number);
        $this->assertNull(session('profile_update_verification'));
    }

    public function test_profile_update_requires_at_least_one_change_and_unique_phone(): void
    {
        $student = User::factory()->create([
            'name' => 'Same Name',
            'phone' => '09171110001',
        ]);
        $other = User::factory()->create([
            'phone' => '09171110002',
        ]);

        $this->actingAs($student)->from(route('profile.edit'))
            ->post(route('profile.update.request'), [
                'name' => 'Same Name',
                'phone' => '09171110001',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');

        $this->actingAs($student)->from(route('profile.edit'))
            ->post(route('profile.update.request'), [
                'name' => 'Same Name',
                'phone' => $other->phone,
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_student_can_change_phone_to_a_number_used_by_an_operator(): void
    {
        $student = User::factory()->create([
            'name' => 'Cross Role Student',
            'phone' => '09171110010',
        ]);
        $operator = User::factory()->operator()->create([
            'phone' => '09171110011',
        ]);

        $this->actingAs($student)->post(route('profile.update.request'), [
            'name' => 'Cross Role Student',
            'phone' => $operator->phone,
        ])->assertRedirect(route('profile.verify'));

        $code = (string) session('profile_update_verification.code');

        $this->actingAs($student)->post(route('profile.verify.post'), [
            'code' => $code,
        ])->assertRedirect(route('profile.edit'));

        $this->assertSame($operator->phone, $student->fresh()->phone);
        $this->assertSame($operator->phone, $operator->fresh()->phone);
    }

    public function test_profile_verification_code_can_be_resent_after_cooldown(): void
    {
        $student = User::factory()->create([
            'name' => 'Old Name',
            'phone' => '09171110003',
        ]);

        $this->actingAs($student)->post(route('profile.update.request'), [
            'name' => 'New Name',
            'phone' => '09171110003',
        ])->assertRedirect(route('profile.verify'));

        $this->actingAs($student)->from(route('profile.verify'))
            ->post(route('profile.resend'))
            ->assertRedirect(route('profile.verify'))
            ->assertSessionHas('error');

        $pending = session('profile_update_verification');
        $pending['last_sent_at'] = now()->subSeconds(65)->timestamp;
        session(['profile_update_verification' => $pending]);

        $this->actingAs($student)->from(route('profile.verify'))
            ->post(route('profile.resend'))
            ->assertRedirect(route('profile.verify'))
            ->assertSessionHas('status');
    }
}
