<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialUser;

/**
 * Signs customers in with a verified phone or a Google account. When someone is already
 * signed in, the new identity is linked to their account instead of creating another one.
 */
class CustomerAuthService
{
    public function googleEnabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /** $phone must already be verified by PhoneOtpService. */
    public function signInWithPhone(Request $request, string $phone): User
    {
        $current = $request->user();
        $user = DB::transaction(function () use ($phone, $current) {
            $owner = User::where('phone', $phone)->lockForUpdate()->first();
            if ($current) {
                if ($owner && ! $owner->is($current)) {
                    throw ValidationException::withMessages(['code' => 'Энэ дугаар өөр бүртгэлд холбогдсон байна.']);
                }
                $current->forceFill(['phone' => $phone, 'phone_verified_at' => now()])->save();

                return $current;
            }
            $user = $owner ?? new User;
            $user->forceFill(['phone' => $phone, 'phone_verified_at' => now(), 'is_active' => $owner?->is_active ?? true])->save();

            return $user;
        });

        return $this->login($request, $user);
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
