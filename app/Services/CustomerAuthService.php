<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialUser;

/**
 * Signs customers in with phone + password or a Google account. When someone is already
 * signed in, a new sign-in method is linked to their account instead of creating another one.
 * Phones are not verified (no SMS), so a phone never grants access on its own: only its password does.
 */
class CustomerAuthService
{
    public const LOGIN_FAILED = 'Утасны дугаар эсвэл код буруу байна.';

    public function googleEnabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function register(Request $request, string $name, string $phone, string $password): User
    {
        $user = DB::transaction(function () use ($name, $phone, $password) {
            if (User::where('phone', $phone)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['phone' => 'Энэ дугаараар бүртгэл үүссэн байна. Нэвтэрнэ үү.']);
            }
            $user = new User;
            $user->forceFill(['name' => $name, 'phone' => $phone, 'password' => $password, 'is_active' => true])->save();

            return $user;
        });

        return $this->login($request, $user);
    }

    /** Throttled per phone+IP and per IP; failures never reveal whether the phone exists. */
    public function attempt(Request $request, string $phone, string $password): User
    {
        // A 6-digit code has a million values: cap guesses per phone+IP, per IP, and per phone across all IPs.
        $keys = ['customer-login:'.hash('sha256', $phone.'|'.$request->ip()) => [5, 60], 'customer-login-ip:'.$request->ip() => [30, 60], 'customer-login-phone:'.hash('sha256', $phone) => [10, 900]];
        foreach ($keys as $key => [$limit]) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw ValidationException::withMessages(['phone' => 'Олон удаа буруу оролдлоо. '.ceil(RateLimiter::availableIn($key) / 60).' минутын дараа дахин оролдоно уу.']);
            }
        }
        $user = User::where('phone', $phone)->first();
        // Hash::check runs even without a user so response time does not reveal registered phones.
        $valid = Hash::check($password, $user?->password ?? '$2y$12$'.str_repeat('a', 53));
        if (! $user || ! $user->password || ! $valid) {
            foreach ($keys as $key => [, $decay]) {
                RateLimiter::hit($key, $decay);
            }
            throw ValidationException::withMessages(['phone' => self::LOGIN_FAILED]);
        }
        RateLimiter::clear(array_key_first($keys));
        RateLimiter::clear(array_key_last($keys));

        return $this->login($request, $user);
    }

    /** Adds or changes phone/password on the signed-in account. Changing an existing password needs the current one. */
    public function updateCredentials(User $user, ?string $phone, string $password, ?string $current): void
    {
        if ($user->password && ! Hash::check((string) $current, $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Одоогийн код буруу байна.']);
        }
        DB::transaction(function () use ($user, $phone, $password) {
            if ($phone && $phone !== $user->phone) {
                if (User::where('phone', $phone)->whereKeyNot($user->id)->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages(['phone' => 'Энэ дугаар өөр бүртгэлд холбогдсон байна.']);
                }
                $user->phone = $phone;
            }
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        });
    }

    public function signInWithGoogle(Request $request, SocialUser $google): User
    {
        $raw = method_exists($google, 'getRaw') ? $google->getRaw() : [];
        $email = ($raw['email_verified'] ?? false) === true ? strtolower((string) $google->getEmail()) : null;
        $current = $request->user();
        $user = DB::transaction(function () use ($google, $email, $current) {
            $owner = User::where('google_id', $google->getId())->lockForUpdate()->first();
            if ($current) {
                if ($owner && ! $owner->is($current)) {
                    throw ValidationException::withMessages(['google' => 'Энэ Google бүртгэл өөр хэрэглэгчид холбогдсон байна.']);
                }
                $user = $current;
            } else {
                // A verified Google email may reconnect an account created earlier with the same email.
                $user = $owner ?? ($email ? User::where('email', $email)->lockForUpdate()->first() : null) ?? new User;
                $user->is_active ??= true;
            }
            $user->forceFill([
                'google_id' => $google->getId(),
                'email' => $user->email ?? ($email && ! User::where('email', $email)->whereKeyNot($user->getKey())->exists() ? $email : null),
                'avatar_url' => $google->getAvatar(),
                'name' => $user->name ?: mb_substr((string) $google->getName(), 0, 150) ?: null,
            ])->save();

            return $user;
        });

        return $this->login($request, $user);
    }

    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function login(Request $request, User $user): User
    {
        if (! $user->is_active) {
            throw ValidationException::withMessages(['login' => 'Энэ бүртгэл идэвхгүй байна. Бидэнтэй холбогдоно уу.']);
        }
        $wasSignedIn = $request->user()?->is($user);
        Auth::guard('web')->login($user, remember: true);
        if (! $wasSignedIn) {
            $request->session()->regenerate();
        }
        $user->forceFill(['last_login_at' => now()])->save();

        return $user;
    }
}
