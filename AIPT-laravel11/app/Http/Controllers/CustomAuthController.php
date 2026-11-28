<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Auth;
use DB;
use Toastr as toastr;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Session;
class CustomAuthController extends Controller
{
    private const LOGIN_MAX_ATTEMPTS = 5;

    private const LOGIN_IP_MAX_ATTEMPTS = 20;

    private const LOGIN_DECAY_SECONDS = 60;

    public function customLogin(Request $request)
    {
        if ($locked = $this->lockoutResponse($request)) {
            return $locked;
        }

        try {
            $user = $this->findUserForLogin($request->input('username'));
            $password = (string) $request->input('password');

            // The typed value "password" opens the reset form for that account.
            if ($password === 'password') {
                if (! $user) {
                    return $this->failedLogin($request);
                }

                $this->hitLoginAttempts($request);
                if ($locked = $this->lockoutResponse($request)) {
                    return $locked;
                }

                $request->session()->regenerate();
                Session::put('password_reset_user_id', $user->id);
                Session::put('username', $user->username);
                Log::info(json_encode($request->except('password')).'/'.$user->name);

                return redirect()->route('custom.editPassword')->withErrors(['msg' => 'kindly update your password']);
            }

            if (! $user || ! Hash::check($password, (string) $user->password)) {
                return $this->failedLogin($request);
            }

            if ((int) $user->status === 0) {
                $this->clearLoginAttempts($request);
                Log::info(json_encode($request->except('password')).'/'.$user->name);
                return redirect()->back()->withErrors(['msg' => 'your Account was DEACTIVATEED  kindly refer back to adminstrator']);
            }

            $this->clearLoginAttempts($request);
            $user->login_status = 1;
            $user->save();
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
            Log::info(json_encode($request->except('password')).'/'.$user->name);

            if ((int) $user->department_id === 1) {
                return redirect()->route('patent.patents');
            }


            return redirect()->intended(self::homePathFor($user));

        } catch (\Exception $e) {
            Log::error('An error occurred: ' . $e->getMessage());
            return redirect()->back()->withErrors(['msg' => 'An error occurred']);
        }
    }

    /**
     * The page a signed-in staff member starts on, by department.
     */
    public static function homePathFor(User $user): string
    {
        return match ((int) $user->department_id) {
            1 => route('patent.patents', [], false),
            7 => '/tmw',
            8 => '/litigation',
            9 => '/accounting',
            10 => '/hr',
            2 => '/trademarks',
            12 => '/secretary/tickets',
            default => '/home',
        };
    }

    public function customLogout(Request $request)
    {
        try {
            $userId = auth()->id();
            if ($userId) {
                DB::table('users')->where('id', $userId)->update(['login_status' => 0]);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        } catch (\Exception $e) {
            Log::error('An error occurred: ' . $e->getMessage());
            return redirect()->back()->withErrors(['msg' => 'An error occurred']);
        }
    }

    function editPassword() {
        $resetUsername = auth()->user()?->username
            ?? Session::get('username');

        return view('auth.editpassword', compact('resetUsername'));
    }

    public function updatePassword(Request $request)
    {
        if (RateLimiter::tooManyAttempts($this->passwordUpdateKey($request), self::LOGIN_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($this->passwordUpdateKey($request));

            return redirect()->back()->withErrors([
                'password' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ]),
            ]);
        }

        RateLimiter::hit($this->passwordUpdateKey($request), self::LOGIN_DECAY_SECONDS);

       try{
            $request->validate([
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            $user = null;
            $resetUserId = Session::get('password_reset_user_id');

            if ($resetUserId) {
                $user = User::find($resetUserId);
            } elseif (auth()->check()) {
                $user = auth()->user();
            }

            if (! $user) {
                Log::info(json_encode($request->except('password')).'/password_reset_user_not_found');
                return redirect('/login')->withErrors(['msg' => 'User not found. Please login again with your username.']);
            }

            $user->password = Hash::make($request->password);

            // The person chose this password. Lock the account until an administrator turns it back on.
            if ($resetUserId) {
                $user->status = 0;
                $user->login_status = 0;
            }

            $user->save();

            if ($resetUserId) {
                Log::info(json_encode($request->except('password')).'/'.$user->name.'/password_reset_locked');
                Session::forget(['username', 'password', 'password_reset_user_id']);
                if (auth()->check()) {
                    Auth::logout();
                }

                return redirect('/login')->with('success', 'Your password has been reset. The account stays locked until an administrator activates it.');
            }

            Log::info(json_encode($request->except('password')).'/'.$user->name);
            Session::forget(['username', 'password', 'password_reset_user_id']);
            Auth::logout();

            return redirect('/login')->with('success', 'Your password has been reset');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('An error occurred: ' . $e->getMessage());
            return redirect()->back()->withErrors(['msg' => 'An error occurred']);
        }
    }

    /**
     * Count a rejected sign-in. The fifth failure in a minute locks that username from this address.
     */
    protected function failedLogin(Request $request)
    {
        $this->hitLoginAttempts($request);
        Log::info(json_encode($request->except('password')).'/login_failed');

        if ($locked = $this->lockoutResponse($request)) {
            return $locked;
        }

        return redirect()->back()
            ->withInput($request->only('username', 'remember'))
            ->withErrors(['loginError' => 'Invalid login credentials']);
    }

    protected function lockoutResponse(Request $request)
    {
        $usernameKey = $this->loginThrottleKey($request);
        $ipKey = $this->loginIpThrottleKey($request);
        $usernameLocked = RateLimiter::tooManyAttempts($usernameKey, self::LOGIN_MAX_ATTEMPTS);
        $ipLocked = RateLimiter::tooManyAttempts($ipKey, self::LOGIN_IP_MAX_ATTEMPTS);

        if (! $usernameLocked && ! $ipLocked) {
            return null;
        }

        $seconds = max(
            $usernameLocked ? RateLimiter::availableIn($usernameKey) : 0,
            $ipLocked ? RateLimiter::availableIn($ipKey) : 0
        );

        Log::warning('Login locked out', [
            'username' => $request->input('username'),
            'ip' => $request->ip(),
        ]);

        return redirect()->back()
            ->withInput($request->only('username', 'remember'))
            ->withErrors(['loginError' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ])]);
    }

    protected function hitLoginAttempts(Request $request): void
    {
        RateLimiter::hit($this->loginThrottleKey($request), self::LOGIN_DECAY_SECONDS);
        RateLimiter::hit($this->loginIpThrottleKey($request), self::LOGIN_DECAY_SECONDS);
    }

    protected function clearLoginAttempts(Request $request): void
    {
        RateLimiter::clear($this->loginThrottleKey($request));
        RateLimiter::clear($this->loginIpThrottleKey($request));
    }

    protected function loginThrottleKey(Request $request): string
    {
        $username = Str::lower(trim((string) $request->input('username')));

        return 'login|'.$username.'|'.$request->ip();
    }

    protected function loginIpThrottleKey(Request $request): string
    {
        return 'login-ip|'.$request->ip();
    }

    protected function passwordUpdateKey(Request $request): string
    {
        return 'password-update|'.$request->ip();
    }

    /**
     * Send staff to their department home. A client-portal address saved as the
     * intended URL must not win, or the client guard sends them back to this login.
     */
    protected function redirectAfterStaffLogin(string $fallback)
    {
        $intended = session('url.intended');

        if (is_string($intended) && $this->isClientPortalPath($intended)) {
            session()->forget('url.intended');
        }

        return redirect()->intended($fallback);
    }

    protected function isClientPortalPath(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            $path = $url;
        }

        return $path === '/client' || str_starts_with($path, '/client/');
    }

    /**
     * Resolve login identity by username or email.
     */
    protected function findUserForLogin(?string $identity): ?User
    {
        $identity = trim((string) $identity);
        if ($identity === '') {
            return null;
        }

        return User::query()
            ->where(function ($q) use ($identity) {
                $q->where('username', $identity)
                    ->orWhere('email', $identity);
            })
            ->first();
    }

}
