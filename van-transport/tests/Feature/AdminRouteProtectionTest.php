<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminRouteProtectionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unauthenticated_requests_to_admin_routes_redirect_to_login(): void
    {
        $protectedUrls = [
            '/admin',
            '/admin/stops',
            '/admin/stops/create',
            '/admin/trips',
            '/admin/trips/create',
            '/admin/reservations',
        ];

        foreach ($protectedUrls as $url) {
            $response = $this->get($url);
            $response->assertRedirect(route('admin.login'));
        }
    }

    public function test_authenticated_admin_can_access_dashboard_and_modules(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin');
        $response->assertStatus(200);
        $response->assertSee('Dashboard Overview');

        $stopsResponse = $this->actingAs($admin)->get('/admin/stops');
        $stopsResponse->assertStatus(200);
        $stopsResponse->assertSee('Van Stops in Lopez');

        $tripsResponse = $this->actingAs($admin)->get('/admin/trips');
        $tripsResponse->assertStatus(200);
        $tripsResponse->assertSeeText('Van Trips & Schedules');

        $reservationsResponse = $this->actingAs($admin)->get('/admin/reservations');
        $reservationsResponse->assertStatus(200);
        $reservationsResponse->assertSee('Van Boarding Lists');
    }

    public function test_student_cannot_access_admin_routes(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/admin')->assertStatus(403);
    }
}
