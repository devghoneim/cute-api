<?php

namespace CuteApi;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

final class Account
{
    public function form()
    {
        if (Member::current()) {
            return $this->board();
        }
        return $this->page();
    }

    public function registrationForm()
    {
        return Member::current() ? $this->board() : $this->page(register: true);
    }

    private function page(string $error = '', string $email = '', int $status = 200, bool $register = false, string $name = '')
    {
        return response()->view('cute-api::login', compact('error', 'email', 'register', 'name'), $status)
            ->header('Cache-Control', 'private, no-store');
    }

    private function board()
    {
        $tab = session()->pull('cute-api.tab');
        return redirect()->route('cute-api.index', isset(config('cute-api.tabs')[$tab]) ? ['tab' => $tab] : []);
    }

    public function register(Request $request)
    {
        if (Member::current()) {
            return $this->board();
        }
        $key = 'cute-api:signup:'.hash('sha256', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($key, 30)) {
            return $this->page('Too many attempts. Try again in a minute.', '', 429, true);
        }
        RateLimiter::hit($key, 60);

        $name = trim((string) $request->post('name'));
        $email = strtolower(trim((string) $request->post('email')));
        $password = $request->post('password');
        if (mb_strlen($name) > 100 || !preg_match('/[\p{L}\p{N}]/u', $name) || preg_match('/[\p{Cc}<>]/u', $name)) {
            return $this->page('Enter a display name of up to 100 characters.', $email, 422, true);
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->page('Enter a valid email address.', '', 422, true, $name);
        }
        if (!is_string($password) || mb_strlen($password) < 15 || strlen($password) > 72 || str_contains($password, "\0")) {
            return $this->page('Use at least 15 characters and at most 72 bytes.', $email, 422, true, $name);
        }
        $member = new Member;
        $member->name = $name;
        $member->email = $email;
        $member->password = Hash::make($password);
        try {
            $member->save();
        } catch (UniqueConstraintViolationException) {
            return $this->page('Unable to create this account. Try signing in.', $email, 422, true, $name);
        }
        Auth::guard('cute-api')->login($member);
        return $this->board();
    }

    public function login(Request $request)
    {
        if (Member::current()) {
            return $this->board();
        }
        $email = $request->post('email');
        $password = $request->post('password');
        $email = is_string($email) ? strtolower(trim($email)) : '';
        $ip = 'cute-api:ip:'.hash('sha256', (string) $request->ip());
        $key = 'cute-api:email:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ip, 30)) {
            return $this->page('Too many attempts. Try again in a minute.', '', 429);
        }
        RateLimiter::hit($ip, 60);
        $guard = Auth::guard('cute-api');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password)
            || $password === '' || strlen($password) > 72 || str_contains($password, "\0")
            || !$guard->attempt(['email' => $email, 'password' => $password])) {
            RateLimiter::hit($key, 60);
            return $this->page('Unable to sign in with these credentials.', mb_substr($email, 0, 254), 422);
        }

        RateLimiter::clear($key);
        return $this->board();
    }

    public function logout()
    {
        abort_unless(CuteApiServiceProvider::active(), 404);
        Auth::guard('cute-api')->logout();
        session()->forget(['cute-api', 'password_hash_cute-api']);
        // Rotate the shared session ID without logging out the host application's user.
        session()->regenerate(true);
        return redirect()->route('cute-api.login');
    }
}
