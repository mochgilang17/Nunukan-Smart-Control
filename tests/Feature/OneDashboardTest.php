<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OneDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_one_dashboard(): void
    {
        $this->get('/one-dashboard')->assertRedirect('/login');
    }

    public function test_executive_can_open_one_dashboard_and_work_plan(): void
    {
        Team::create([
            'code' => 'TSS',
            'name' => 'Tim Statistik Sosial',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'username' => 'pimpinan.uji',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/one-dashboard')
            ->assertOk()
            ->assertSee('One Dashboard')
            ->assertSee('Dashboard Rapat Pimpinan Senin');

        $this->actingAs($user)
            ->get('/pembagian-tugas')
            ->assertOk()
            ->assertSee('Pembagian Tugas 2027')
            ->assertSee('Melati')
            ->assertSee('Arjuna')
            ->assertSee('Tulip');
    }

    public function test_team_leader_only_sees_own_team_on_one_dashboard(): void
    {
        $ownTeam = Team::create([
            'code' => 'ALPHA',
            'name' => 'Tim Alpha',
            'is_active' => true,
        ]);

        Team::create([
            'code' => 'BETA',
            'name' => 'Tim Beta',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'username' => 'ketua.uji',
            'role' => User::ROLE_KETUA_TIM,
            'team_id' => $ownTeam->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/one-dashboard')
            ->assertOk()
            ->assertSee('Tim Alpha')
            ->assertDontSee('Tim Beta');
    }
}
