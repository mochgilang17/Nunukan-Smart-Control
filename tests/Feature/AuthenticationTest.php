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
            'role' => User::ROLE_SUPER_ADMIN,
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
            'role' => User::ROLE_OPERATOR,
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

    public function test_operator_cannot_open_user_management(): void
    {
        $operator = User::factory()->create([
            'username' => 'operator.uji',
            'role' => User::ROLE_OPERATOR,
            'is_active' => true,
        ]);

        $this->actingAs($operator)
            ->get('/users')
            ->assertForbidden();
    }
}
