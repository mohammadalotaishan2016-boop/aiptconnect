<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\ClientPortal\Entities\PortalClient;
use Modules\ClientPortal\Entities\PortalActivityLog;

class AuthController extends Controller
{
    /** Failed sign-ins allowed per login name and address before a lockout. */
    public const LOGIN_MAX_ATTEMPTS = 5;

    public const LOGIN_DECAY_SECONDS = 60;

    /** How long a reset link stays usable. */
    public const RESET_TOKEN_TTL_MINUTES = 60 * 24;

    /**
     * Show login form
     */
    public function showLoginForm()
    {
        return view('clientportal::auth.login');
    }

    /**
     * Handle login request
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput($request->only('login'));
        }

        $throttleKey = $this->loginThrottleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return redirect()->back()
                ->withErrors(['login' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ])])
                ->withInput($request->only('login'));
        }

        // Determine if login is email or username
        $loginType = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credentials = [
            $loginType => $request->login,
            'password' => $request->password,
            'status' => true, // Only active clients can login
        ];

        if (Auth::guard('client')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $client = Auth::guard('client')->user();
            
            // Update last login
            $client->last_login_at = now();
            $client->last_login_ip = $request->ip();
            $client->save();

            // Log activity
            PortalActivityLog::logActivity(
                $client->id,
                'login',
                'Client logged in successfully'
            );

            $request->session()->regenerate();

            if (! $client->hasPoaProfile()) {
                return redirect()->route('client.profile');
            }

            return redirect()->intended(route('client.dashboard'));
        }

        RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

        return redirect()->back()
            ->withErrors(['login' => __('clientportal::portal.bad_credentials')])
            ->withInput($request->only('login'));
    }

    /**
     * Handle logout request
     */
    public function logout(Request $request)
    {
        $client = Auth::guard('client')->user();
        
        if ($client) {
            // Log activity
            PortalActivityLog::logActivity(
                $client->id,
                'logout',
                'Client logged out'
            );
        }

        Auth::guard('client')->logout();

        // Staff and clients can share one browser session. Drop only the client's sign-in and keep
        // the rest, so a staff member signed in alongside stays signed in.
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect()->route('client.login');
    }

    /**
     * Show reset password form (enter email)
     */
    public function showResetPasswordForm()
    {
        return view('clientportal::auth.reset-password');
    }

    /**
     * Send password reset link
     */
    public function sendResetLink(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput($request->only('email'));
        }

        // The answer is the same whether or not the address belongs to an active client,
        // so this form cannot be used to find out who has an account.
        $client = PortalClient::where('email', $request->email)->first();

        if ($client && $client->status) {
            $token = Str::random(64);

            DB::table('password_resets')->updateOrInsert(
                ['email' => $client->email],
                [
                    'token' => Hash::make($token),
                    'created_at' => now(),
                ]
            );

            // TODO: Send email with reset link

            PortalActivityLog::logActivity(
                $client->id,
                'password_reset_requested',
                'Requested password reset'
            );
        }

        return redirect()->route('client.login')
            ->with('success', __('clientportal::portal.reset_sent'));
    }

    /**
     * Show new password form (after clicking reset link)
     */
    public function showNewPasswordForm($token)
    {
        return view('clientportal::auth.new-password', ['token' => $token]);
    }

    /**
     * Reset password
     */
    public function resetPassword(Request $request, $token)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput($request->only('email'));
        }

        $reset = DB::table('password_resets')
            ->where('email', $request->email)
            ->first();
        $client = PortalClient::where('email', $request->email)->first();

        if (! $reset || ! $client || ! Hash::check((string) $token, $reset->token)) {
            return redirect()->route('client.password.request')
                ->withErrors(['email' => __('clientportal::portal.bad_reset_token')]);
        }

        if (! $reset->created_at
            || Carbon::parse($reset->created_at)->addMinutes(self::RESET_TOKEN_TTL_MINUTES)->isPast()) {
            DB::table('password_resets')->where('email', $request->email)->delete();

            return redirect()->route('client.password.request')
                ->withErrors(['email' => __('clientportal::portal.reset_token_expired')]);
        }

        $client->password = Hash::make($request->password);
        // Any "remember me" cookie issued before the reset stops working.
        $client->setRememberToken(Str::random(60));
        $client->save();

        DB::table('password_resets')->where('email', $request->email)->delete();

        PortalActivityLog::logActivity(
            $client->id,
            'password_reset_completed',
            'Password was reset successfully'
        );

        return redirect()->route('client.login')
            ->with('success', __('clientportal::portal.password_reset_done'));
    }

    protected function loginThrottleKey(Request $request): string
    {
        return 'client-login|'.Str::lower(trim((string) $request->input('login'))).'|'.$request->ip();
    }
}
