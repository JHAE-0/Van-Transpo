<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Role;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_page_is_accessible_to_guests(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('<header', false)
            ->assertSee('PUP Lopez Van Transport')
            ->assertSee('Commuter Log In')
            ->assertDontSee('href="'.route('home').'"', false)
            ->assertDontSee('aria-label="Mobile navigation"', false)
            ->assertDontSee('Search Trips')
            ->assertDontSee('Map &amp; Stops', false);
    }

    public function test_register_page_is_accessible_to_guests(): void
    {
        $this->get('/register')->assertStatus(200)->assertSee('Create Your Commuter Account');
    }

    public function test_operator_login_page_is_accessible_to_guests(): void
    {
        $this->get('/operator/login')->assertStatus(200)->assertSee('Terminal Operator Log In');
    }

    public function test_system_owner_login_page_is_accessible_to_guests(): void
    {
        $this->get('/system/login')->assertStatus(200)->assertSee('System Owner Log In');
    }

    public function test_student_can_login_with_phone(): void
    {
        $user = User::factory()->create([
            'phone' => '09171234567',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'identifier' => '09171234567',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_can_login_with_plus_63_phone(): void
    {
        $user = User::factory()->create([
            'phone' => '09171234567',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'identifier' => '+639171234567',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_operator_can_login_with_email_on_operator_login_page(): void
    {
        $operator = User::factory()->operator()->create([
            'password' => 'password123',
        ]);

        $response = $this->post(route('operator.login.post'), [
            'email' => $operator->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('operator.dashboard'));
        $this->assertAuthenticatedAs($operator);
    }

    public function test_system_owner_can_login_with_email_on_system_login_page(): void
    {
        $owner = User::factory()->superAdmin()->create([
            'password' => 'password123',
        ]);

        $response = $this->post(route('system.login.post'), [
            'email' => $owner->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('system.operators.index'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_system_login_page_is_accessible_while_logged_in_as_operator(): void
    {
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)->get(route('system.login'))
            ->assertOk()
            ->assertSee('System Owner Log In');
    }

    public function test_logged_in_operator_can_switch_to_system_owner(): void
    {
        $operator = User::factory()->operator()->create();
        $owner = User::factory()->superAdmin()->create([
            'password' => 'password123',
        ]);

        $response = $this->actingAs($operator)->post(route('system.login.post'), [
            'email' => $owner->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('system.operators.index'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_operator_login_page_is_accessible_while_logged_in_as_student(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('operator.login'))
            ->assertOk()
            ->assertSee('Terminal Operator Log In');
    }

    public function test_deactivated_operator_cannot_log_in(): void
    {
        $operator = User::factory()->operator()->create([
            'password' => 'password123',
            'is_active' => false,
        ]);

        $response = $this->from(route('operator.login'))->post(route('operator.login.post'), [
            'email' => $operator->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('operator.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_operator_email_cannot_be_used_on_student_login(): void
    {
        $operator = User::factory()->operator()->create([
            'password' => 'password123',
        ]);

        $response = $this->from('/login')->post('/login', [
            'identifier' => $operator->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_operator_phone_cannot_be_used_on_student_login(): void
    {
        $operator = User::factory()->operator()->create([
            'phone' => '09178880011',
            'password' => 'password123',
        ]);

        $response = $this->from('/login')->post('/login', [
            'identifier' => $operator->phone,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_student_phone_cannot_be_used_on_operator_login(): void
    {
        User::factory()->create([
            'phone' => '09171234567',
            'password' => 'password123',
        ]);

        $response = $this->from(route('operator.login'))->post(route('operator.login.post'), [
            'email' => '09171234567',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('operator.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'phone' => '09171234567',
            'password' => 'password123',
        ]);

        $response = $this->from('/login')->post('/login', [
            'identifier' => '09171234567',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_register_sends_verification_code_and_does_not_create_user(): void
    {
        $response = $this->submitRegistration('09179876543');

        $response->assertRedirect(route('register.verify'));
        $this->assertDatabaseMissing('users', ['phone' => '09179876543']);
        $this->assertGuest();
        $this->assertNotNull(session('phone_verification.code'));
    }

    public function test_verification_page_is_accessible_after_registration(): void
    {
        $this->submitRegistration('09179876543');

        $response = $this->get(route('register.verify'));

        $response->assertStatus(200);
        $response->assertSee('Verify Your Mobile Number');
        $response->assertSee('0917***6543');
        $response->assertSee((string) session('phone_verification.code'));
    }

    public function test_registration_is_completed_with_correct_code(): void
    {
        $this->submitRegistration('09179876543');

        $code = session('phone_verification.code');

        $response = $this->post(route('register.verify.post'), [
            'code' => $code,
        ]);

        $response->assertRedirect(route('reservations.my'));

        $this->assertDatabaseHas('users', [
            'first_name' => 'New',
            'last_name' => 'Student',
            'phone' => '09179876543',
            'role_id' => Role::idFor(Role::STUDENT),
            'email' => null,
        ]);

        $this->assertAuthenticated();
        $this->assertNull(session('phone_verification'));
    }

    public function test_student_can_register_with_a_phone_number_used_by_an_operator(): void
    {
        $operator = User::factory()->operator()->create([
            'phone' => '09179871234',
        ]);

        $this->submitRegistration($operator->phone)
            ->assertRedirect(route('register.verify'));

        $code = (string) session('phone_verification.code');

        $this->post(route('register.verify.post'), [
            'code' => $code,
        ])->assertRedirect(route('reservations.my'));

        $this->assertDatabaseHas('users', [
            'phone' => $operator->phone,
            'role_id' => Role::idFor(Role::STUDENT),
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $operator->id,
            'phone' => $operator->phone,
            'role_id' => Role::idFor(Role::OPERATOR),
        ]);
    }

    public function test_student_cannot_register_with_a_phone_number_used_by_another_student(): void
    {
        User::factory()->create([
            'phone' => '09179871235',
        ]);

        $this->from('/register')
            ->post('/register', [
                'first_name' => 'New',
                'last_name' => 'Student',
                'phone' => '09179871235',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('phone');

        $this->assertSame(1, User::where('phone', '09179871235')
            ->where('role_id', Role::idFor(Role::STUDENT))
            ->count());
    }

    public function test_registration_rejects_incorrect_code(): void
    {
        $this->submitRegistration('09179876543');

        $code = (string) session('phone_verification.code');
        $wrongCode = $code === '000000' ? '111111' : '000000';

        $response = $this->from(route('register.verify'))->post(route('register.verify.post'), [
            'code' => $wrongCode,
        ]);

        $response->assertRedirect(route('register.verify'));
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['phone' => '09179876543']);
    }

    public function test_registration_code_expires_after_ten_minutes(): void
    {
        $this->submitRegistration('09179876543');

        $code = session('phone_verification.code');

        $this->travel(11)->minutes();

        $response = $this->post(route('register.verify.post'), [
            'code' => $code,
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['phone' => '09179876543']);
    }

    public function test_registration_can_resend_a_new_code(): void
    {
        $this->submitRegistration('09179876543');

        $oldSentAt = session('phone_verification.last_sent_at');

        $this->travel(61)->seconds();

        $response = $this->post(route('register.resend'));

        $response->assertSessionHas('status');
        $this->assertGreaterThan($oldSentAt, session('phone_verification.last_sent_at'));
        $this->assertNotNull(session('phone_verification.code'));
    }

    public function test_registration_normalizes_phone_number(): void
    {
        $this->submitRegistration('+639171234567');

        $code = session('phone_verification.code');

        $this->post(route('register.verify.post'), [
            'code' => $code,
        ]);

        $this->assertDatabaseHas('users', [
            'first_name' => 'New',
            'last_name' => 'Student',
            'phone' => '09171234567',
        ]);
    }

    public function test_registration_sends_sms_through_textbee_when_configured(): void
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
                    'smsBatchId' => 'batch-1',
                    'recipientCount' => 1,
                ],
            ]),
        ]);

        $response = $this->submitRegistration('09179876543');

        $response->assertRedirect(route('register.verify'));
        $this->assertDatabaseMissing('users', ['phone' => '09179876543']);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://api.textbee.dev/api/v1/gateway/send-sms'
                && $request->header('x-api-key')[0] === 'test-key'
                && $data['recipients'] === ['+639179876543']
                && preg_match('/\b\d{6}\b/', $data['message']) === 1;
        });
    }

    public function test_registration_falls_back_to_demo_code_when_textbee_fails_locally(): void
    {
        config([
            'services.textbee.key' => 'test-key',
            'services.textbee.device_id' => null,
            'services.textbee.base_url' => 'https://api.textbee.dev/api/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'api.textbee.dev/*' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $response = $this->submitRegistration('09179876543');

        $response->assertRedirect(route('register.verify'));
        $response->assertSessionHas('status');
        $this->assertTrue(session('phone_verification.fallback'));

        $code = (string) session('phone_verification.code');

        $this->get(route('register.verify'))
            ->assertOk()
            ->assertSee($code);

        $this->assertDatabaseMissing('users', ['phone' => '09179876543']);
    }

    public function test_registration_fails_when_textbee_rejects_the_message_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);

        config([
            'services.textbee.key' => 'test-key',
            'services.textbee.device_id' => null,
            'services.textbee.base_url' => 'https://api.textbee.dev/api/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'api.textbee.dev/*' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $response = $this->from('/register')->post('/register', [
            'first_name' => 'New',
            'last_name' => 'Student',
            'phone' => '09179876543',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHas('error');
        $this->assertNull(session('phone_verification'));
        $this->assertDatabaseMissing('users', ['phone' => '09179876543']);
    }

    public function test_registration_fails_closed_when_textbee_is_not_configured_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);

        config([
            'services.textbee.key' => '',
            'services.textbee.device_id' => null,
        ]);

        Http::preventStrayRequests();

        $response = $this->from('/register')->post('/register', [
            'first_name' => 'New',
            'last_name' => 'Student',
            'phone' => '09179876543',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHas('error');
        $this->assertNull(session('phone_verification'));
        $this->assertDatabaseMissing('users', ['phone' => '09179876543']);
    }

    public function test_guest_is_redirected_from_reserve_page_to_login(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();

        $this->get(route('trips.reserve', $trip->id))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_submit_a_reservation(): void
    {
        $trip = Trip::where('is_active', true)->firstOrFail();
        $travelDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2);
        $reservationsBefore = Reservation::count();

        $response = $this->post("/trips/{$trip->id}/reserve", [
            'date' => $travelDate->toDateString(),
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertEquals($reservationsBefore, Reservation::count());
    }

    public function test_authenticated_student_can_view_reserve_page_with_account_details(): void
    {
        $user = User::factory()->create([
            'name' => 'Reserve Student',
            'phone' => '09170001111',
        ]);

        $trip = Trip::where('is_active', true)->firstOrFail();

        $travelDate = now()->setTimezone('Asia/Manila')->startOfDay()->addDays(2);
        while (! $trip->runsOnWeekday((int) $travelDate->format('N'))) {
            $travelDate->addDay();
        }

        $response = $this->actingAs($user)->get(route('trips.reserve', [
            'trip' => $trip->id,
            'date' => $travelDate->toDateString(),
        ]));

        $response->assertStatus(200);
        $response->assertSee('Reserve as Reserve Student');
        $response->assertSee('09170001111');
        $response->assertDontSee('name="contact_number"', false);
    }

    public function test_logout_logs_the_user_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    private function submitRegistration(string $phone, string $name = 'New Student'): TestResponse
    {
        $parts = preg_split('/\s+/', trim($name), 2) ?: [];
        $firstName = $parts[0] ?? $name;
        $lastName = $parts[1] ?? 'Student';

        return $this->post('/register', [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $phone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
    }
}
