<?php

namespace Tests\Feature;

use App\Models\Stop;
use App\Models\Trip;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ActivityLogsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app(ActivityLogService::class)->clear();
    }

    public function test_secret_log_routes_enforce_role_access(): void
    {
        $this->get('/system/logs')->assertRedirect(route('system.login'));
        $this->get('/operator/logs')->assertRedirect(route('operator.login'));

        $student = User::factory()->create();
        $operator = User::factory()->operator()->create();
        $owner = User::factory()->superAdmin()->create();

        $this->actingAs($student)->get('/system/logs')->assertStatus(403);
        $this->actingAs($student)->get('/operator/logs')->assertStatus(403);

        $this->actingAs($operator)->get('/system/logs')->assertStatus(403);
        $this->actingAs($owner)->get('/operator/logs')->assertStatus(403);
    }

    public function test_log_links_remain_secret_and_system_console_has_no_view_site_link(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create();

        $systemPage = $this->actingAs($owner)->get(route('system.operators.index'));
        $systemPage->assertOk();
        $systemPage->assertDontSee('/system/logs', false);
        $systemPage->assertDontSee('View Site');

        $operatorPage = $this->actingAs($operator)->get(route('operator.dashboard'));
        $operatorPage->assertOk();
        $operatorPage->assertDontSee('/operator/logs', false);
    }

    public function test_login_pages_match_their_portal_themes(): void
    {
        $operatorLogin = $this->get(route('operator.login'));
        $operatorLogin->assertOk()
            ->assertSee('Terminal Operator Log In')
            ->assertSee('Operator Portal')
            ->assertSee('bg-slate-900', false)
            ->assertSee('bg-amber-500', false)
            ->assertDontSee('Search Trips');

        $systemLogin = $this->get(route('system.login'));
        $systemLogin->assertOk()
            ->assertSee('System Owner Log In')
            ->assertSee('System Console')
            ->assertSee('bg-slate-950', false)
            ->assertSee('bg-emerald-500', false)
            ->assertSee('bg-emerald-600', false)
            ->assertDontSee('Search Trips');
    }

    public function test_system_owner_actions_are_logged_and_visible_at_system_logs(): void
    {
        $owner = User::factory()->superAdmin()->create([
            'password' => 'password123',
        ]);
        $terminal = Stop::factory()->create(['name' => 'Audit Terminal']);

        $this->post(route('system.login.post'), [
            'email' => $owner->email,
            'password' => 'password123',
        ])->assertRedirect(route('system.operators.index'));

        $this->actingAs($owner)->post(route('system.operators.store'), [
            'first_name' => 'Audited',
            'last_name' => 'Operator',
            'email' => 'audited.operator@example.com',
            'phone' => '09171234500',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terminal_mode' => 'existing',
            'terminal_id' => $terminal->id,
        ])->assertRedirect(route('system.operators.index'));

        $createdOperator = User::where('email', 'audited.operator@example.com')->firstOrFail();

        $this->actingAs($owner)->patch(route('system.operators.update_phone', $createdOperator), [
            'phone' => '09171234599',
        ])->assertRedirect();

        $this->actingAs($owner)->post(route('logout'))->assertRedirect(route('home'));

        $logsResponse = $this->actingAs($owner)->get('/system/logs');
        $logsResponse->assertOk()
            ->assertSee('Signed in to System Console')
            ->assertSee("Created terminal operator 'Audited Operator' (audited.operator@example.com)")
            ->assertSee("Updated contact number for terminal operator 'Audited Operator' to 09171234599")
            ->assertSee('Signed out of System Console');
    }

    public function test_operator_actions_are_logged_and_scoped_to_their_terminal(): void
    {
        $operatorA = User::factory()->operator()->create([
            'password' => 'password123',
        ]);
        $operatorB = User::factory()->operator()->create();
        $owner = User::factory()->superAdmin()->create();

        $this->post(route('operator.login.post'), [
            'email' => $operatorA->email,
            'password' => 'password123',
        ])->assertRedirect(route('operator.dashboard'));

        $this->actingAs($operatorA)->post(route('operator.trips.store'), [
            'destination' => 'Audited Destination',
            'departure_time' => '09:30',
            'fare' => 85,
            'capacity' => 13,
            'days_of_week' => [1, 2, 3, 4, 5],
            'is_active' => 1,
        ])->assertRedirect(route('operator.trips.index'));

        $trip = Trip::where('destination', 'Audited Destination')->firstOrFail();

        $this->actingAs($operatorA)->delete(route('operator.trips.destroy', $trip))
            ->assertRedirect(route('operator.trips.index'));

        // Operator A sees their terminal's activity on /operator/logs
        $this->actingAs($operatorA)->get('/operator/logs')
            ->assertOk()
            ->assertSee('Signed in to Operator Panel')
            ->assertSee("Created trip to 'Audited Destination'")
            ->assertSee("Deleted trip 'Audited Destination'");

        // Operator B does NOT see Operator A's terminal activity
        $this->actingAs($operatorB)->get('/operator/logs')
            ->assertOk()
            ->assertDontSee('Audited Destination');

        // System owner sees Operator A's activity on /system/logs and can filter by role
        $this->actingAs($owner)->get('/system/logs?role=operator')
            ->assertOk()
            ->assertSee("Created trip to 'Audited Destination'");

        $this->actingAs($owner)->get('/system/logs?role=super_admin')
            ->assertOk()
            ->assertDontSee("Created trip to 'Audited Destination'");
    }
}
