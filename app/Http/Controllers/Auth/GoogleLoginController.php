<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CustomerAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

class GoogleLoginController extends Controller
{
    public function __construct(private CustomerAuthService $auth) {}

    public function redirect(Request $request): SymfonyRedirect
    {
        abort_unless($this->auth->googleEnabled(), 404);
        if ($request->query('next') === 'checkout') {
            $request->session()->put('url.intended', route('checkout.index'));
        }

        return $this->driver()->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->auth->googleEnabled(), 404);
        $back = $request->user() ? route('account') : route('login');
        if ($request->filled('error')) {
            return redirect($back)->withErrors(['google' => 'Google-ээр нэвтрэхийг цуцаллаа.']);
        }
        try {
            $google = $this->driver()->user();
        } catch (Throwable $exception) {
            // Expired or replayed state, network failure, or a tampered callback.
            Log::warning('Google sign-in failed', ['error' => $exception::class]);

            return redirect($back)->withErrors(['google' => 'Google-ээр нэвтэрч чадсангүй. Дахин оролдоно уу.']);
        }
        $linking = $request->user() !== null;
        try {
            $this->auth->signInWithGoogle($request, $google);
        } catch (ValidationException $exception) {
            return redirect($back)->withErrors($exception->errors());
        }

        return $linking
            ? to_route('account')->with('notice', 'Google бүртгэл холбогдлоо.')
            : redirect()->intended(route('account'))->with('notice', 'Амжилттай нэвтэрлээ.');
    }

    private function driver(): AbstractProvider
    {
        /** @var AbstractProvider $driver */
        $driver = Socialite::driver('google');

        return $driver->redirectUrl(url(config('services.google.redirect')))->scopes(['openid', 'email', 'profile']);
    }
}
