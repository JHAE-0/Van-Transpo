<?php

namespace Tests\Feature;

use App\Models\OperatorRequest;
use App\Models\Role;
use App\Models\Stop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OperatorRegistrationAndTerminalSetupTest extends TestCase
{
    use DatabaseTransactions;

    public function test_operator_register_page_renders_three_part_name_inputs(): void
    {
        $this->get(route('operator.register'))
            ->assertOk()
            ->assertSee('Create Operator Account')
            ->assertSee('name="first_name"', false)
            ->assertSee('name="middle_initial"', false)
            ->assertSee('name="last_name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="phone"', false);

        $this->get(route('operator.login'))
            ->assertOk()
            ->assertSee(route('operator.register'), false);
    }

    public function test_operator_registration_verifies_phone_and_creates_pending_approval_request(): void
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
                    'smsBatchId' => 'batch-op-1',
                    'recipientCount' => 1,
                ],
            ]),
        ]);

        $response = $this->post(route('operator.register.post'), [
            'first_name' => 'Carlos',
            'middle_initial' => 'r',
            'last_name' => 'Mendoza',
            'email' => 'carlos.mendoza@example.com',
            'phone' => '+639175551234',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('operator.register.verify'));
        $this->assertDatabaseMissing('users', ['email' => 'carlos.mendoza@example.com']);

        $code = (string) session('operator_phone_verification.code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        Http::assertSent(function ($request) use ($code) {
            $data = $request->data();

            return $request->url() === 'https://api.textbee.dev/api/v1/gateway/send-sms'
                && $data['recipients'] === ['+639175551234']
                && str_contains((string) $data['message'], $code);
        });

        // Wrong code is rejected
        $this->from(route('operator.register.verify'))
            ->post(route('operator.register.verify.post'), ['code' => $code === '000000' ? '111111' : '000000'])
            ->assertRedirect(route('operator.register.verify'))
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'carlos.mendoza@example.com']);

        // Correct code creates inactive operator + pending approval request (not logged in)
        $this->post(route('operator.register.verify.post'), ['code' => $code])
            ->assertRedirect(route('operator.login'))
            ->assertSessionHas('success');

        $this->assertGuest();

        $operator = User::with('operatorRequest')->where('email', 'carlos.mendoza@example.com')->firstOrFail();
        $this->assertSame(Role::OPERATOR, $operator->role);
        $this->assertSame('Carlos', $operator->first_name);
        $this->assertSame('R', $operator->middle_initial);
        $this->assertSame('Mendoza', $operator->last_name);
        $this->assertSame('09175551234', $operator->phone);
        $this->assertFalse($operator->is_active);
        $this->assertNull($operator->terminal_id);
        $this->assertSame(OperatorRequest::STATUS_PENDING, $operator->operatorRequest?->status);

        // Pending operator cannot log in before approval
        $loginResponse = $this->from(route('operator.login'))->post(route('operator.login.post'), [
            'email' => 'carlos.mendoza@example.com',
            'password' => 'password123',
        ]);
        $loginResponse->assertRedirect(route('operator.login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_operator_can_register_with_a_phone_number_used_by_a_student(): void
    {
        $student = User::factory()->create([
            'phone' => '09175554001',
        ]);

        $this->post(route('operator.register.post'), [
            'first_name' => 'Cross',
            'last_name' => 'Role',
            'email' => 'cross.role@example.com',
            'phone' => $student->phone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('operator.register.verify'));

        $code = (string) session('operator_phone_verification.code');

        $this->post(route('operator.register.verify.post'), [
            'code' => $code,
        ])->assertRedirect(route('operator.login'));

        $operator = User::where('email', 'cross.role@example.com')->firstOrFail();

        $this->assertSame($student->phone, $operator->phone);
        $this->assertSame(Role::OPERATOR, $operator->role);
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'phone' => $student->phone,
            'role_id' => Role::idFor(Role::STUDENT),
        ]);
    }

    public function test_operator_cannot_register_with_a_phone_number_used_by_another_operator(): void
    {
        $operator = User::factory()->operator()->create([
            'phone' => '09175554002',
        ]);

        $this->from(route('operator.register'))
            ->post(route('operator.register.post'), [
                'first_name' => 'Cross',
                'last_name' => 'Role',
                'email' => 'cross.role.duplicate@example.com',
                'phone' => $operator->phone,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', [
            'email' => 'cross.role.duplicate@example.com',
        ]);
    }

    public function test_approved_operator_without_terminal_is_sent_to_setup_and_can_select_existing_terminal(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $existingTerminal = Stop::factory()->create(['name' => 'Existing Hub']);

        $operator = User::create([
            'role_id' => Role::idFor(Role::OPERATOR),
            'first_name' => 'Liza',
            'middle_initial' => null,
            'last_name' => 'Torres',
            'email' => 'liza.torres@example.com',
            'phone' => '09175552222',
            'password' => 'password123',
            'is_active' => false,
        ]);
        OperatorRequest::create([
            'user_id' => $operator->id,
            'status' => OperatorRequest::STATUS_PENDING,
        ]);

        $this->actingAs($owner)->post(route('system.operators.approve', $operator))->assertRedirect();
        $this->actingAs($owner)->post(route('logout'))->assertRedirect(route('home'));

        $this->post(route('operator.login.post'), [
            'email' => 'liza.torres@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('operator.terminal.setup'));

        $operator = $operator->fresh();

        // Accessing dashboard before setup redirects back to setup
        $this->actingAs($operator)->get(route('operator.dashboard'))
            ->assertRedirect(route('operator.terminal.setup'));

        $this->actingAs($operator)->get(route('operator.terminal.setup'))
            ->assertOk()
            ->assertSee('Choose or Create Your Terminal')
            ->assertSee('Existing Hub');

        $this->actingAs($operator)->post(route('operator.terminal.setup.store'), [
            'terminal_mode' => 'existing',
            'terminal_id' => $existingTerminal->id,
        ])->assertRedirect(route('operator.dashboard'));

        $this->assertSame($existingTerminal->id, $operator->fresh()->terminal_id);

        // Once assigned, revisiting setup redirects to dashboard
        $this->actingAs($operator->fresh())->get(route('operator.terminal.setup'))
            ->assertRedirect(route('operator.dashboard'));
    }

    public function test_approved_operator_without_terminal_can_create_new_terminal_on_setup(): void
    {
        $operator = User::create([
            'role_id' => Role::idFor(Role::OPERATOR),
            'first_name' => 'Noel',
            'middle_initial' => 'D',
            'last_name' => 'Bautista',
            'email' => 'noel.bautista@example.com',
            'phone' => '09175553333',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $this->actingAs($operator)->post(route('operator.terminal.setup.store'), [
            'terminal_mode' => 'new',
            'terminal_name' => 'Fresh Operator Terminal',
            'terminal_description' => 'Beside the campus gate.',
            'terminal_latitude' => 13.882500,
            'terminal_longitude' => 122.263000,
        ])->assertRedirect(route('operator.dashboard'));

        $terminal = Stop::where('name', 'Fresh Operator Terminal')->firstOrFail();
        $this->assertSame($terminal->id, $operator->fresh()->terminal_id);

        $this->actingAs($operator->fresh())->get(route('operator.dashboard'))
            ->assertOk()
            ->assertSee('Fresh Operator Terminal');
    }
}
