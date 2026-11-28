<?php

namespace Tests\Feature;

use App\Http\Middleware\RestrictAccess;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Staff sign-in at /login-action: login by email or username, inactive accounts,
 * throttling, remember-me and logout.
 */
class StaffLoginTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD = 'Secret#2026';

    protected function setUp(): void
    {
        parent::setUp();

        config(['access_control.enabled' => false]);
        $this->withoutMiddleware([VerifyCsrfToken::class, RestrictAccess::class]);
    }

    private function makeUser(array $attributes = []): User
    {
        $username = 'stlogin_'.Str::lower(Str::random(10));

        return User::query()->forceCreate(array_merge([
            'name' => $username,
            'username' => $username,
            'gender' => 'male',
            'email' => $username.'@example.com',
            'password' => Hash::make(self::PASSWORD),
            'status' => 1,
            'login_status' => 0,
            'must_change_password' => false,
        ], $attributes));
    }

    public function test_staff_can_log_in_with_username(): void
    {
        $user = $this->makeUser();

        $this->post('/login-action', ['username' => $user->username, 'password' => self::PASSWORD])
            ->assertRedirect('/home')
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame(1, (int) $user->fresh()->login_status);
    }

    public function test_staff_can_log_in_with_email(): void
    {
        $user = $this->makeUser();

        $this->post('/login-action', ['username' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect('/home');

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->from('/login')
            ->post('/login-action', ['username' => $user->username, 'password' => 'Wrong#2026'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['loginError' => 'Invalid login credentials']);

        $this->assertGuest('web');
    }

    public function test_unknown_user_gets_the_same_answer_as_a_wrong_password(): void
    {
        $this->from('/login')
            ->post('/login-action', ['username' => 'nobody_'.Str::random(8), 'password' => 'Wrong#2026'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['loginError' => 'Invalid login credentials']);

        $this->assertGuest('web');
    }

    public function test_inactive_staff_cannot_log_in_with_the_right_password(): void
    {
        $user = $this->makeUser(['status' => 0]);

        $this->from('/login')
            ->post('/login-action', ['username' => $user->username, 'password' => self::PASSWORD])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('msg');

        $this->assertGuest('web');
        $this->assertSame(0, (int) $user->fresh()->login_status);
    }

    public function test_login_locks_after_five_failures_even_for_the_right_password(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login-action', ['username' => $user->username, 'password' => 'Wrong#'.$i]);
        }

        $this->from('/login')
            ->post('/login-action', ['username' => $user->username, 'password' => self::PASSWORD])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('loginError');

        $this->assertGuest('web');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('loginError'));
    }

    public function test_lockout_is_per_username_until_the_address_limit(): void
    {
        $locked = $this->makeUser();
        $other = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login-action', ['username' => $locked->username, 'password' => 'Wrong#'.$i]);
        }

        $this->post('/login-action', ['username' => $other->username, 'password' => self::PASSWORD]);

        $this->assertAuthenticatedAs($other, 'web');
    }

    public function test_address_is_locked_after_twenty_failures_across_usernames(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 20; $i++) {
            $this->post('/login-action', ['username' => 'spray_'.$i, 'password' => 'Wrong#'.$i]);
        }

        $this->post('/login-action', ['username' => $user->username, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('loginError');

        $this->assertGuest('web');
    }

    public function test_remember_me_sets_a_cookie_and_stores_a_token(): void
    {
        $user = $this->makeUser();

        $this->post('/login-action', [
            'username' => $user->username,
            'password' => self::PASSWORD,
            'remember' => '1',
        ])->assertCookie(Auth::guard('web')->getRecallerName());

        $this->assertNotEmpty($user->fresh()->getRememberToken());
    }

    public function test_login_without_remember_me_sets_no_cookie(): void
    {
        $user = $this->makeUser();

        $this->post('/login-action', ['username' => $user->username, 'password' => self::PASSWORD])
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());
    }

    public function test_logout_signs_the_staff_member_out(): void
    {
        $user = $this->makeUser(['login_status' => 1]);

        $this->withSession([Auth::guard('web')->getName() => $user->id])
            ->post('/custom-logout')
            ->assertRedirect('/');

        $this->assertGuest('web');
        $this->assertSame(0, (int) $user->fresh()->login_status);
    }

    public function test_signed_in_staff_visiting_the_login_page_goes_to_their_home(): void
    {
        $user = $this->makeUser(['department_id' => 8]);

        $this->withSession([Auth::guard('web')->getName() => $user->id])
            ->get('/login')
            ->assertRedirect('/litigation');
    }

    public function test_signed_in_staff_without_a_department_home_goes_to_home(): void
    {
        $user = $this->makeUser();

        $this->withSession([Auth::guard('web')->getName() => $user->id])
            ->get('/login')
            ->assertRedirect('/home');
    }

    public function test_guest_sees_the_login_page(): void
    {
        $this->get('/login')->assertOk();
    }
}
