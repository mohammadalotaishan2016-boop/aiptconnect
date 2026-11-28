<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Typing the literal password "password" opens the reset form for that existing account.
 * A password change without that login step, or without an authenticated user, changes nothing.
 */
class PasswordResetSecurityTest extends TestCase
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

    private function makeUser(string $password): User
    {
        $username = 'pwtest_' . uniqid();

        return User::query()->forceCreate([
            'name' => $username,
            'username' => $username,
            'gender' => 'male',
            'email' => $username . '@example.com',
            'password' => Hash::make($password),
            'status' => 1,
            'login_status' => 0,
        ]);
    }

    public function test_typing_password_opens_reset_for_an_existing_account(): void
    {
        $user = $this->makeUser('Secret#2026');

        $this->post('/login-action', ['username' => $user->username, 'password' => 'password'])
            ->assertRedirect(route('custom.editPassword'))
            ->assertSessionHas('password_reset_user_id', $user->id);

        $this->assertTrue(Hash::check('Secret#2026', $user->fresh()->password));
    }

    public function test_update_password_without_reset_session_or_login_changes_nothing(): void
    {
        $victim = $this->makeUser('Secret#2026');

        $this->put('/updatePassword', [
            'username' => $victim->username,
            'password' => 'Hacked#2026',
            'password_confirmation' => 'Hacked#2026',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('Secret#2026', $victim->fresh()->password));
    }

    public function test_account_with_default_password_can_still_set_a_new_one(): void
    {
        $user = $this->makeUser('password');

        $this->post('/login-action', ['username' => $user->username, 'password' => 'password'])
            ->assertRedirect(route('custom.editPassword'))
            ->assertSessionHas('password_reset_user_id', $user->id);

        $this->withSession(['password_reset_user_id' => $user->id])
            ->put('/updatePassword', ['password' => 'NewPass#2026', 'password_confirmation' => 'NewPass#2026'])
            ->assertRedirect('/login')
            ->assertSessionHas('success', 'Your password has been reset. The account stays locked until an administrator activates it.')
            ->assertSessionDoesntHaveErrors();

        $fresh = $user->fresh();
        $this->assertSame(0, (int) $fresh->status);
        $this->assertTrue(Hash::check('NewPass#2026', $fresh->password));
    }

    public function test_logged_in_user_can_change_own_password(): void
    {
        $user = $this->makeUser('Secret#2026');

        $this->actingAs($user)
            ->put('/updatePassword', ['password' => 'Changed#2026', 'password_confirmation' => 'Changed#2026'])
            ->assertRedirect('/login')
            ->assertSessionHas('success', 'Your password has been reset')
            ->assertSessionDoesntHaveErrors();

        $this->assertTrue(Hash::check('Changed#2026', $user->fresh()->password));
    }
}
