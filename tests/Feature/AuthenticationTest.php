<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_page_is_available(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk');
    }

    public function test_active_user_can_login_and_open_dashboard(): void
    {
        $user = User::factory()->create([
            'username' => 'penguji',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->post('/login', [
            'login' => 'penguji',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'username' => 'nonaktif',
            'role' => User::ROLE_ANGGOTA,
            'is_active' => false,
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'login' => 'nonaktif',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_anggota_cannot_open_user_management(): void
    {
        $anggota = User::factory()->create([
            'username' => 'anggota.uji',
            'role' => User::ROLE_ANGGOTA,
            'is_active' => true,
        ]);

        $this->actingAs($anggota)
            ->get('/users')
            ->assertForbidden();
    }

    public function test_only_three_roles_are_available(): void
    {
        $this->assertSame([
            'admin' => 'Admin',
            'ketua_tim' => 'Ketua Tim',
            'anggota' => 'Anggota Tim',
        ], User::ROLES);
    }

    public function test_ketua_tim_cannot_open_user_management_or_create_survey(): void
    {
        $ketua = User::factory()->create([
            'username' => 'ketua.uji',
            'role' => User::ROLE_KETUA_TIM,
            'is_active' => true,
        ]);

        $this->actingAs($ketua)->get('/users')->assertForbidden();
        $this->actingAs($ketua)->get('/surveys/create')->assertForbidden();
    }

    public function test_anggota_cannot_create_or_edit_survey(): void
    {
        $anggota = User::factory()->create([
            'username' => 'anggota.survey',
            'role' => User::ROLE_ANGGOTA,
            'is_active' => true,
        ]);

        $this->actingAs($anggota)->get('/surveys/create')->assertForbidden();
    }
}
