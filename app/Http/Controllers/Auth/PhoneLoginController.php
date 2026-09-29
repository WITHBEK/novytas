<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CustomerAuthService;
use App\Services\PhoneNormalizer;
use App\Services\PhoneOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhoneLoginController extends Controller
{
    public function __construct(private PhoneOtpService $otp, private CustomerAuthService $auth) {}

    public function show(Request $request): View|RedirectResponse
    {
        $linking = $request->user() !== null;
        if ($linking && ! $request->boolean('link')) {
            return to_route('account');
        }
        if ($request->query('next') === 'checkout') {
            $request->session()->put('url.intended', route('checkout.index'));
        }

        return view('auth.login', [
            'phoneEnabled' => $this->otp->available(),
            'googleEnabled' => $this->auth->googleEnabled(),
            'linking' => $linking,
        ]);
    }

    public function send(Request $request, PhoneNormalizer $phones): RedirectResponse
    {
        $request->validate(['phone' => ['required', 'string', 'max:40']], ['phone.required' => 'Утасны дугаараа оруулна уу.']);
        $phone = $phones->normalize($request->string('phone'));
        $this->otp->send($phone, (string) $request->ip());
        $request->session()->put('login.phone', $phone);

        return to_route('login.verify');
    }

    public function verifyForm(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get('login.phone');
        if (! is_string($phone)) {
            return to_route('login');
        }

        return view('auth.verify', ['phone' => $phone, 'cooldown' => $this->otp->cooldown($phone), 'linking' => $request->user() !== null]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']], ['code.required' => '6 оронтой кодоо оруулна уу.', 'code.digits' => 'Код 6 оронтой тоо байна.']);
        $phone = $request->session()->get('login.phone');
        if (! is_string($phone)) {
            return to_route('login');
        }
        $linking = $request->user() !== null;
        $this->otp->verify($phone, $request->string('code'));
        $this->auth->signInWithPhone($request, $phone);
        $request->session()->forget('login.phone');

        return $linking
            ? to_route('account')->with('notice', 'Утасны дугаар бүртгэлд холбогдлоо.')
            : redirect()->intended(route('account'))->with('notice', 'Амжилттай нэвтэрлээ.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $phone = $request->session()->get('login.phone');
        if (! is_string($phone)) {
            return to_route('login');
        }
        $this->otp->send($phone, (string) $request->ip());

        return to_route('login.verify')->with('notice', 'Шинэ код илгээлээ.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->auth->logout($request);

        return to_route('home');
    }
}
