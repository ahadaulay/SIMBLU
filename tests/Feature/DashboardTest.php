<?php

namespace Tests\Feature;

use App\Livewire\ReportingDashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_without_reporting_role_is_redirected_to_profile(): void
    {
        $user = User::factory()->create(['role' => null]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('profile.show'));
    }

    public function test_reporting_user_can_open_reporting_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeLivewire(ReportingDashboard::class);
    }
}
