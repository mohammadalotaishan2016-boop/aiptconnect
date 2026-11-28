<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Staff sign-in must not follow a client-portal address saved as the intended URL.
 * That address only accepts the client guard, so it used to bounce staff back to /login.
 */
class StaffLoginRedirectTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \App\Http\Middleware\VerifyCsrfToken::class,
            \App\Http\Middleware\RestrictAccess::class,
        ]);
    }

    public function test_staff_login_does_not_follow_client_portal_intended_url(): void
    {
        $user = $this->makeUser();

        $this->withSession(['url.intended' => url('/client/dashboard')])
            ->post('/login-action', [
                'username' => $user->username,
                'password' => 'Secret#2026',
            ])
            ->assertRedirect('/home');
    }

    public function test_staff_login_still_follows_a_staff_intended_url(): void
    {
        $user = $this->makeUser();

        $this->withSession(['url.intended' => url('/users/index')])
            ->post('/login-action', [
                'username' => $user->username,
                'password' => 'Secret#2026',
            ])
            ->assertRedirect(url('/users/index'));
    }

    public function test_client_dashboard_sends_guests_to_the_client_login(): void
    {
        $this->get('/client/dashboard')->assertRedirect(route('client.login'));
    }

    public function test_login_page_sends_an_authenticated_staff_user_home(): void
    {
        $this->actingAs($this->makeUser())
            ->get('/login')
            ->assertRedirect('/home');
    }

    private function makeUser(): User
    {
        $username = 'logintest_'.uniqid();

        return User::query()->forceCreate([
            'name' => $username,
            'username' => $username,
            'gender' => 'male',
            'email' => $username.'@example.com',
            'password' => Hash::make('Secret#2026'),
            'status' => 1,
            'login_status' => 0,
            'department_id' => 4,
        ]);
    }
}
