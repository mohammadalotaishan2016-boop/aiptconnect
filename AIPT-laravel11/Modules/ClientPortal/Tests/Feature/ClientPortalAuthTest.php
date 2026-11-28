<?php

namespace Modules\ClientPortal\Tests\Feature;

use App\Http\Middleware\RestrictAccess;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\ClientPortal\Entities\PortalClient;
use Modules\ClientPortal\Http\Controllers\AuthController;
use Tests\TestCase;

/**
 * Client portal sign-in: login by email or username, inactive accounts, throttling,
 * remember-me, the password reset flow, and logout next to a staff session.
 */
class ClientPortalAuthTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD = 'Secret#2026';

    protected function setUp(): void
    {
        parent::setUp();

        config(['access_control.enabled' => false]);
        $this->withoutMiddleware([VerifyCsrfToken::class, RestrictAccess::class]);
    }

    private function makeClient(array $attributes = []): PortalClient
    {
        $username = 'cpauth_'.Str::lower(Str::random(10));

        return PortalClient::query()->forceCreate(array_merge([
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => Hash::make(self::PASSWORD),
            'status' => true,
            'language' => 'en',
        ], $attributes));
    }

    private function makeStaff(): User
    {
        $username = 'cpstaff_'.Str::lower(Str::random(10));

        return User::query()->forceCreate([
            'name' => $username,
            'username' => $username,
            'gender' => 'male',
            'email' => $username.'@example.com',
            'password' => Hash::make(self::PASSWORD),
            'status' => 1,
            'login_status' => 1,
            'must_change_password' => false,
        ]);
    }

    private function storeResetToken(PortalClient $client, string $token, $createdAt = null): void
    {
        DB::table('password_resets')->updateOrInsert(
            ['email' => $client->email],
            ['token' => Hash::make($token), 'created_at' => $createdAt ?? now()]
        );
    }

    private function sessionKey(string $guard): string
    {
        return Auth::guard($guard)->getName();
    }

    // ---- Login ----

    public function test_client_can_log_in_with_email(): void
    {
        $client = $this->makeClient();

        $this->post('/client/login', ['login' => $client->email, 'password' => self::PASSWORD])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($client, 'client');
        $this->assertNotNull($client->fresh()->last_login_at);
    }

    public function test_client_can_log_in_with_username(): void
    {
        $client = $this->makeClient();

        $this->post('/client/login', ['login' => $client->username, 'password' => self::PASSWORD])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $client = $this->makeClient();

        $this->from('/client/login')
            ->post('/client/login', ['login' => $client->username, 'password' => 'Wrong#2026'])
            ->assertRedirect('/client/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest('client');
    }

    public function test_inactive_client_cannot_log_in_even_with_the_right_password(): void
    {
        $client = $this->makeClient(['status' => false]);

        $this->from('/client/login')
            ->post('/client/login', ['login' => $client->email, 'password' => self::PASSWORD])
            ->assertRedirect('/client/login')
            ->assertSessionHasErrors(['login' => __('clientportal::portal.bad_credentials')]);

        $this->assertGuest('client');
        $this->assertNull($client->fresh()->last_login_at);
    }

    public function test_login_locks_after_five_failures_even_for_the_right_password(): void
    {
        $client = $this->makeClient();

        for ($i = 0; $i < AuthController::LOGIN_MAX_ATTEMPTS; $i++) {
            $this->post('/client/login', ['login' => $client->username, 'password' => 'Wrong#'.$i]);
        }

        $this->from('/client/login')
            ->post('/client/login', ['login' => $client->username, 'password' => self::PASSWORD])
            ->assertRedirect('/client/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest('client');
        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('login')
        );
    }

    public function test_lockout_counts_the_login_name_case_insensitively(): void
    {
        $client = $this->makeClient();

        for ($i = 0; $i < AuthController::LOGIN_MAX_ATTEMPTS; $i++) {
            $login = $i % 2 ? Str::upper($client->username) : ' '.$client->username.' ';
            $this->post('/client/login', ['login' => $login, 'password' => 'Wrong#'.$i]);
        }

        $this->post('/client/login', ['login' => $client->username, 'password' => self::PASSWORD]);

        $this->assertGuest('client');
    }

    public function test_successful_login_resets_the_failure_count(): void
    {
        $client = $this->makeClient();

        for ($i = 0; $i < AuthController::LOGIN_MAX_ATTEMPTS - 1; $i++) {
            $this->post('/client/login', ['login' => $client->username, 'password' => 'Wrong#'.$i]);
        }

        $this->post('/client/login', ['login' => $client->username, 'password' => self::PASSWORD]);
        $this->assertAuthenticatedAs($client, 'client');

        Auth::guard('client')->logout();

        for ($i = 0; $i < AuthController::LOGIN_MAX_ATTEMPTS - 1; $i++) {
            $this->post('/client/login', ['login' => $client->username, 'password' => 'Wrong#'.$i]);
        }

        $this->post('/client/login', ['login' => $client->username, 'password' => self::PASSWORD]);
        $this->assertAuthenticatedAs($client, 'client');
    }

    // ---- Remember me ----

    public function test_remember_me_sets_a_cookie_that_signs_the_client_back_in(): void
    {
        $client = $this->makeClient();
        $recaller = Auth::guard('client')->getRecallerName();

        $response = $this->post('/client/login', [
            'login' => $client->username,
            'password' => self::PASSWORD,
            'remember' => '1',
        ]);

        $response->assertCookie($recaller);
        $token = $client->fresh()->getRememberToken();
        $this->assertNotEmpty($token);

        // A fresh browser that only carries the cookie is treated as signed in.
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->withCookie($recaller, $client->id.'|'.$token.'|'.$client->fresh()->getAuthPassword())
            ->get('/client/login')
            ->assertRedirect(route('client.dashboard'));

        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_login_without_remember_me_sets_no_cookie(): void
    {
        $client = $this->makeClient();

        $this->post('/client/login', ['login' => $client->username, 'password' => self::PASSWORD])
            ->assertCookieMissing(Auth::guard('client')->getRecallerName());

        $this->assertEmpty($client->fresh()->getRememberToken());
    }

    // ---- Password reset: request ----

    public function test_reset_request_for_an_active_client_stores_a_token(): void
    {
        $client = $this->makeClient();

        $this->post('/client/reset-password', ['email' => $client->email])
            ->assertRedirect(route('client.login'))
            ->assertSessionHas('success', __('clientportal::portal.reset_sent'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('password_resets', ['email' => $client->email]);
    }

    public function test_reset_request_gives_the_same_answer_for_unknown_and_inactive_emails(): void
    {
        $inactive = $this->makeClient(['status' => false]);
        $unknown = 'nobody_'.Str::lower(Str::random(10)).'@example.com';

        foreach ([$unknown, $inactive->email] as $email) {
            $this->post('/client/reset-password', ['email' => $email])
                ->assertRedirect(route('client.login'))
                ->assertSessionHas('success', __('clientportal::portal.reset_sent'))
                ->assertSessionHasNoErrors();

            $this->assertDatabaseMissing('password_resets', ['email' => $email]);
        }
    }

    // ---- Password reset: using the token ----

    public function test_valid_token_sets_the_new_password(): void
    {
        $client = $this->makeClient();
        $this->storeResetToken($client, 'good-token');

        $this->post('/client/reset-password/good-token', [
            'email' => $client->email,
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])
            ->assertRedirect(route('client.login'))
            ->assertSessionHas('success', __('clientportal::portal.password_reset_done'));

        $this->assertTrue(Hash::check('NewPass#2026', $client->fresh()->password));
    }

    public function test_wrong_token_changes_nothing(): void
    {
        $client = $this->makeClient();
        $this->storeResetToken($client, 'good-token');

        $this->post('/client/reset-password/bad-token', [
            'email' => $client->email,
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])
            ->assertRedirect(route('client.password.request'))
            ->assertSessionHasErrors(['email' => __('clientportal::portal.bad_reset_token')]);

        $this->assertTrue(Hash::check(self::PASSWORD, $client->fresh()->password));
    }

    public function test_reset_with_unknown_email_gives_the_bad_token_answer(): void
    {
        $this->post('/client/reset-password/any-token', [
            'email' => 'nobody_'.Str::lower(Str::random(10)).'@example.com',
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])
            ->assertRedirect(route('client.password.request'))
            ->assertSessionHasErrors(['email' => __('clientportal::portal.bad_reset_token')]);
    }

    public function test_expired_token_is_rejected_and_removed(): void
    {
        $client = $this->makeClient();
        $this->storeResetToken(
            $client,
            'old-token',
            now()->subMinutes(AuthController::RESET_TOKEN_TTL_MINUTES + 1)
        );

        $this->post('/client/reset-password/old-token', [
            'email' => $client->email,
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])
            ->assertRedirect(route('client.password.request'))
            ->assertSessionHasErrors(['email' => __('clientportal::portal.reset_token_expired')]);

        $this->assertTrue(Hash::check(self::PASSWORD, $client->fresh()->password));
        $this->assertDatabaseMissing('password_resets', ['email' => $client->email]);
    }

    public function test_token_just_inside_its_lifetime_still_works(): void
    {
        $client = $this->makeClient();
        $this->storeResetToken(
            $client,
            'fresh-token',
            now()->subMinutes(AuthController::RESET_TOKEN_TTL_MINUTES - 1)
        );

        $this->post('/client/reset-password/fresh-token', [
            'email' => $client->email,
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NewPass#2026', $client->fresh()->password));
    }

    public function test_reset_invalidates_the_token_the_old_password_and_remember_cookies(): void
    {
        $client = $this->makeClient();
        $client->setRememberToken('old-remember-token');
        $client->save();
        $this->storeResetToken($client, 'one-time');

        $this->post('/client/reset-password/one-time', [
            'email' => $client->email,
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])->assertSessionHasNoErrors();

        $fresh = $client->fresh();
        $this->assertDatabaseMissing('password_resets', ['email' => $client->email]);
        $this->assertNotSame('old-remember-token', $fresh->getRememberToken());

        // The same link cannot be used a second time.
        $this->post('/client/reset-password/one-time', [
            'email' => $client->email,
            'password' => 'Another#2026',
            'password_confirmation' => 'Another#2026',
        ])->assertSessionHasErrors(['email' => __('clientportal::portal.bad_reset_token')]);
        $this->assertTrue(Hash::check('NewPass#2026', $client->fresh()->password));

        // The old password no longer signs in; the new one does.
        $this->post('/client/login', ['login' => $client->username, 'password' => self::PASSWORD]);
        $this->assertGuest('client');

        $this->post('/client/login', ['login' => $client->username, 'password' => 'NewPass#2026']);
        $this->assertAuthenticatedAs($client, 'client');
    }

    // ---- Logout ----

    public function test_client_logout_signs_the_client_out(): void
    {
        $client = $this->makeClient();

        $this->withSession([$this->sessionKey('client') => $client->id])
            ->post('/client/logout')
            ->assertRedirect(route('client.login'));

        $this->assertGuest('client');
        $this->assertFalse(session()->has($this->sessionKey('client')));
    }

    public function test_client_logout_keeps_a_staff_session_in_the_same_browser(): void
    {
        $client = $this->makeClient();
        $staff = $this->makeStaff();

        $this->withSession([
            $this->sessionKey('client') => $client->id,
            $this->sessionKey('web') => $staff->id,
        ])
            ->post('/client/logout')
            ->assertRedirect(route('client.login'));

        $this->assertFalse(session()->has($this->sessionKey('client')));
        $this->assertSame($staff->id, session($this->sessionKey('web')));

        // The staff member is still signed in on the next request.
        $this->app['auth']->forgetGuards();
        $this->get('/client/login')->assertOk();
        $this->assertAuthenticatedAs($staff, 'web');
        $this->assertGuest('client');
    }

    public function test_signed_in_client_visiting_the_login_page_goes_to_the_dashboard(): void
    {
        $client = $this->makeClient();

        $this->withSession([$this->sessionKey('client') => $client->id])
            ->get('/client/login')
            ->assertRedirect(route('client.dashboard'));
    }

    public function test_guest_sees_the_client_login_page(): void
    {
        $this->get('/client/login')->assertOk();
    }
}
