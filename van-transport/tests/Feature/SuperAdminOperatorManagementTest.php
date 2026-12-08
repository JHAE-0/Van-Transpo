<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\OperatorRequest;
use App\Models\Role;
use App\Models\Stop;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminOperatorManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_can_view_operator_console_without_create_button(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create();

        $this->actingAs($owner)->get(route('system.operators.index'))
            ->assertOk()
            ->assertSee('Terminal Operators')
            ->assertSee($operator->name)
            ->assertSee($operator->phone)
            ->assertSee('Set Terminal')
            ->assertSee('Edit number')
            ->assertSee('Reset password')
            ->assertDontSee('+ Create Operator');

        $this->actingAs($owner)->get('/system/operators/create')->assertNotFound();
    }

    public function test_super_admin_can_approve_and_decline_pending_operator_requests(): void
    {
        $owner = User::factory()->superAdmin()->create();

        $pendingApprove = User::create([
            'role_id' => Role::idFor(Role::OPERATOR),
            'first_name' => 'Elena',
            'middle_initial' => 'M',
            'last_name' => 'Reyes',
            'email' => 'elena.reyes@example.com',
            'phone' => '09171112233',
            'password' => 'password123',
            'is_active' => false,
        ]);
        OperatorRequest::create([
            'user_id' => $pendingApprove->id,
            'status' => OperatorRequest::STATUS_PENDING,
        ]);

        $pendingReject = User::create([
            'role_id' => Role::idFor(Role::OPERATOR),
            'first_name' => 'Marco',
            'middle_initial' => null,
            'last_name' => 'Cruz',
            'email' => 'marco.cruz@example.com',
            'phone' => '09171112244',
            'password' => 'password123',
            'is_active' => false,
        ]);
        OperatorRequest::create([
            'user_id' => $pendingReject->id,
            'status' => OperatorRequest::STATUS_PENDING,
        ]);

        $this->actingAs($owner)->get(route('system.operators.index'))
            ->assertOk()
            ->assertSee('Pending Operator Approvals')
            ->assertSee('Elena M. Reyes')
            ->assertSee('Marco Cruz');

        $this->actingAs($owner)->post(route('system.operators.approve', $pendingApprove))
            ->assertRedirect()
            ->assertSessionHas('success');

        $pendingApprove->refresh();
        $this->assertTrue($pendingApprove->is_active);
        $this->assertNull($pendingApprove->terminal_id);
        $this->assertSame(OperatorRequest::STATUS_APPROVED, $pendingApprove->operatorRequest->status);
        $this->assertSame($owner->id, $pendingApprove->operatorRequest->reviewed_by);

        $this->actingAs($owner)->post(route('system.operators.reject', $pendingReject))
            ->assertRedirect()
            ->assertSessionHas('success');

        $pendingReject->refresh();
        $this->assertFalse($pendingReject->is_active);
        $this->assertSame(OperatorRequest::STATUS_REJECTED, $pendingReject->operatorRequest->status);
        $this->assertSame($owner->id, $pendingReject->operatorRequest->reviewed_by);
    }

    public function test_super_admin_can_assign_and_change_operator_terminal(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $terminalA = Stop::factory()->create(['name' => 'Terminal Alpha']);
        $terminalB = Stop::factory()->create(['name' => 'Terminal Beta']);
        $operator = User::factory()->operator($terminalA)->create();

        $this->actingAs($owner)->patch(route('system.operators.update_terminal', $operator), [
            'terminal_id' => $terminalB->id,
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame($terminalB->id, $operator->fresh()->terminal_id);

        $this->actingAs($owner)->patch(route('system.operators.update_terminal', $operator), [
            'terminal_id' => '',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($operator->fresh()->terminal_id);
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

    public function test_super_admin_can_assign_a_students_phone_to_an_operator(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $student = User::factory()->create([
            'phone' => '09174440001',
        ]);
        $operator = User::factory()->operator()->create([
            'phone' => '09174440002',
        ]);
        $otherOperator = User::factory()->operator()->create([
            'phone' => '09174440003',
        ]);

        $this->actingAs($owner)
            ->patch(route('system.operators.update_phone', $operator), [
                'phone' => $student->phone,
            ])
            ->assertRedirect();

        $this->assertSame($student->phone, $operator->fresh()->phone);
        $this->assertSame($student->phone, $student->fresh()->phone);

        $this->actingAs($owner)
            ->patch(route('system.operators.update_phone', $operator), [
                'phone' => $otherOperator->phone,
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_super_admin_can_assign_an_operators_phone_to_a_student(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create([
            'phone' => '09174440004',
        ]);
        $student = User::factory()->create([
            'phone' => '09174440005',
        ]);
        $otherStudent = User::factory()->create([
            'phone' => '09174440006',
        ]);

        $this->actingAs($owner)
            ->patch(route('system.users.update_phone', $student), [
                'phone' => $operator->phone,
            ])
            ->assertRedirect();

        $this->assertSame($operator->phone, $student->fresh()->phone);
        $this->assertSame($operator->phone, $operator->fresh()->phone);

        $this->actingAs($owner)
            ->patch(route('system.users.update_phone', $student), [
                'phone' => $otherStudent->phone,
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_deleting_an_operator_keeps_the_terminal_and_trips(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create();

        $trip = Trip::create([
            'stop_id' => $operator->terminal_id,
            'destination_id' => Destination::resolveId('Kept Destination'),
            'departure_time' => '09:00:00',
            'fare' => 60,
            'capacity' => 12,
            'is_active' => true,
        ]);
        $trip->syncOperatingDays([1, 2, 3, 4, 5]);

        $terminalId = $operator->terminal_id;

        $this->actingAs($owner)
            ->delete(route('system.operators.destroy', $operator))
            ->assertRedirect(route('system.operators.index'));

        $this->assertDatabaseMissing('users', ['id' => $operator->id]);
        $this->assertDatabaseHas('stops', ['id' => $terminalId]);
        $this->assertDatabaseHas('trips', ['id' => $trip->id]);
    }

    public function test_super_admin_cannot_manage_a_non_operator_account_on_operator_routes(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $student = User::factory()->create();

        $this->actingAs($owner)
            ->patch(route('system.operators.update_status', $student), ['is_active' => 0])
            ->assertNotFound();

        $this->actingAs($owner)
            ->patch(route('system.operators.update_terminal', $student), ['terminal_id' => ''])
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

    public function test_super_admin_can_view_search_and_manage_commuter_users(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $student = User::factory()->create([
            'first_name' => 'Ana',
            'middle_initial' => 'L',
            'last_name' => 'Santos',
            'phone' => '09174445566',
            'password' => 'password123',
        ]);
        $otherStudent = User::factory()->create([
            'first_name' => 'Pedro',
            'last_name' => 'Bautista',
            'phone' => '09174445577',
        ]);
        $operator = User::factory()->operator()->create();

        $this->actingAs($owner)->get(route('system.users.index'))
            ->assertOk()
            ->assertSee('Commuter Users')
            ->assertSee('Ana L. Santos')
            ->assertSee('Pedro Bautista')
            ->assertDontSee($operator->email);

        $this->actingAs($owner)->get(route('system.users.index', ['q' => 'Ana']))
            ->assertOk()
            ->assertSee('Ana L. Santos')
            ->assertDontSee('Pedro Bautista');

        // Deactivate student and verify login is blocked
        $this->actingAs($owner)
            ->patch(route('system.users.update_status', $student), ['is_active' => 0])
            ->assertRedirect();

        $this->assertFalse($student->fresh()->is_active);

        $this->actingAs($owner)->post(route('logout'))->assertRedirect(route('home'));

        $this->from('/login')->post('/login', [
            'identifier' => '09174445566',
            'password' => 'password123',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors('identifier');
        $this->assertGuest();

        // Reactivate, update phone, reset password, and delete
        $this->actingAs($owner)
            ->patch(route('system.users.update_status', $student), ['is_active' => 1])
            ->assertRedirect();

        $this->actingAs($owner)
            ->patch(route('system.users.update_phone', $student), ['phone' => '+639178880011'])
            ->assertRedirect();
        $this->assertSame('09178880011', $student->fresh()->phone);

        $this->actingAs($owner)
            ->patch(route('system.users.update_password', $student), [
                'password' => 'updated-pass-123',
                'password_confirmation' => 'updated-pass-123',
            ])
            ->assertRedirect();
        $this->assertTrue(Hash::check('updated-pass-123', $student->fresh()->password));

        $this->actingAs($owner)
            ->delete(route('system.users.destroy', $otherStudent))
            ->assertRedirect(route('system.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $otherStudent->id]);

        // Cannot manage operators via student user routes
        $this->actingAs($owner)
            ->patch(route('system.users.update_status', $operator), ['is_active' => 0])
            ->assertNotFound();
    }
}
