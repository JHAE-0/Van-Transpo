<?php

namespace Tests\Feature;

use App\Models\Stop;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminOperatorManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_can_view_operator_console(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create();

        $this->actingAs($owner)->get(route('system.operators.index'))
            ->assertOk()
            ->assertSee('Terminal Operators')
            ->assertSee($operator->name)
            ->assertSee($operator->phone)
            ->assertSee('Edit number')
            ->assertSee('Reset password');

        $this->actingAs($owner)->get(route('system.operators.create'))
            ->assertOk()
            ->assertSee('Create Terminal Operator')
            ->assertSee('Mobile Number');
    }

    public function test_super_admin_can_create_operator_for_an_existing_terminal(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $terminal = Stop::factory()->create();

        $response = $this->actingAs($owner)->post(route('system.operators.store'), [
            'first_name' => 'New',
            'last_name' => 'Terminal Operator',
            'email' => 'new.operator@example.com',
            'phone' => '09171112233',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terminal_mode' => 'existing',
            'terminal_id' => $terminal->id,
        ]);

        $response->assertRedirect(route('system.operators.index'));

        $operator = User::where('email', 'new.operator@example.com')->firstOrFail();

        $this->assertSame('operator', $operator->role);
        $this->assertSame('09171112233', $operator->phone);
        $this->assertSame($terminal->id, $operator->terminal_id);
        $this->assertTrue($operator->is_active);
        $this->assertTrue(Hash::check('password123', $operator->password));
    }

    public function test_super_admin_can_create_operator_with_a_new_terminal(): void
    {
        $owner = User::factory()->superAdmin()->create();

        $response = $this->actingAs($owner)->post(route('system.operators.store'), [
            'first_name' => 'New',
            'last_name' => 'Terminal Operator',
            'email' => 'new.terminal.operator@example.com',
            'phone' => '+639171112244',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terminal_mode' => 'new',
            'terminal_name' => 'Brand New Terminal',
            'terminal_description' => 'A freshly provisioned terminal.',
            'terminal_latitude' => 13.88,
            'terminal_longitude' => 122.26,
        ]);

        $response->assertRedirect(route('system.operators.index'));

        $terminal = Stop::where('name', 'Brand New Terminal')->firstOrFail();
        $operator = User::where('email', 'new.terminal.operator@example.com')->firstOrFail();

        $this->assertSame($terminal->id, $operator->terminal_id);
        $this->assertSame('09171112244', $operator->phone);
    }

    public function test_creating_an_operator_requires_a_valid_phone_number(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $terminal = Stop::factory()->create();

        $this->actingAs($owner)->post(route('system.operators.store'), [
            'first_name' => 'No',
            'last_name' => 'Phone Operator',
            'email' => 'nophone.operator@example.com',
            'phone' => '',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terminal_mode' => 'existing',
            'terminal_id' => $terminal->id,
        ])->assertSessionHasErrors('phone');

        $this->actingAs($owner)->post(route('system.operators.store'), [
            'first_name' => 'Bad',
            'last_name' => 'Phone Operator',
            'email' => 'badphone.operator@example.com',
            'phone' => '12345',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terminal_mode' => 'existing',
            'terminal_id' => $terminal->id,
        ])->assertSessionHasErrors('phone');
    }

    public function test_operator_email_must_be_unique(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $existing = User::factory()->operator()->create();
        $terminal = Stop::factory()->create();

        $response = $this->actingAs($owner)->post(route('system.operators.store'), [
            'first_name' => 'Duplicate',
            'last_name' => 'Operator',
            'email' => $existing->email,
            'phone' => '09171112255',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terminal_mode' => 'existing',
            'terminal_id' => $terminal->id,
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_super_admin_can_deactivate_and_reactivate_an_operator(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create();

        $this->actingAs($owner)
            ->patch(route('system.operators.update_status', $operator), ['is_active' => 0])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $operator->id, 'is_active' => false]);

        $this->actingAs($owner)
            ->patch(route('system.operators.update_status', $operator), ['is_active' => 1])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $operator->id, 'is_active' => true]);
    }

    public function test_super_admin_can_reset_an_operator_password(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create();

        $this->actingAs($owner)
            ->patch(route('system.operators.update_password', $operator), [
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('new-password-123', $operator->fresh()->password));
    }

    public function test_super_admin_can_update_an_operator_phone_number(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create();

        $this->actingAs($owner)
            ->patch(route('system.operators.update_phone', $operator), [
                'phone' => '+639179998877',
            ])
            ->assertRedirect();

        $this->assertSame('09179998877', $operator->fresh()->phone);

        $this->actingAs($owner)
            ->patch(route('system.operators.update_phone', $operator), [
                'phone' => 'invalid-phone',
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_deleting_an_operator_keeps_the_terminal_and_trips(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create();

        $trip = Trip::create([
            'stop_id' => $operator->terminal_id,
            'destination' => 'Kept Destination',
            'departure_time' => '09:00:00',
            'fare' => 60,
            'capacity' => 12,
            'days_of_week' => [1, 2, 3, 4, 5],
            'is_active' => true,
        ]);

        $terminalId = $operator->terminal_id;

        $this->actingAs($owner)
            ->delete(route('system.operators.destroy', $operator))
            ->assertRedirect(route('system.operators.index'));

        $this->assertDatabaseMissing('users', ['id' => $operator->id]);
        $this->assertDatabaseHas('stops', ['id' => $terminalId]);
        $this->assertDatabaseHas('trips', ['id' => $trip->id]);
    }

    public function test_super_admin_cannot_manage_a_non_operator_account(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $student = User::factory()->create();

        $this->actingAs($owner)
            ->patch(route('system.operators.update_status', $student), ['is_active' => 0])
            ->assertNotFound();

        $this->actingAs($owner)
            ->patch(route('system.operators.update_password', $student), [
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertNotFound();

        $this->actingAs($owner)
            ->patch(route('system.operators.update_phone', $student), [
                'phone' => '09179998877',
            ])
            ->assertNotFound();

        $this->actingAs($owner)
            ->delete(route('system.operators.destroy', $student))
            ->assertNotFound();
    }
}
