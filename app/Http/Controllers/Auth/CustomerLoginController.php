<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CustomerAuthService;
use App\Services\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerLoginController extends Controller
{
    public function __construct(private CustomerAuthService $auth) {}

    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return to_route('account');
        }
        $this->rememberNext($request);

        return view('auth.login', ['googleEnabled' => $this->auth->googleEnabled()]);
    }

    public function store(Request $request, PhoneNormalizer $phones): RedirectResponse
    {
        $data = $request->validate(
            ['phone' => ['required', 'string', 'max:40'], 'password' => ['required', 'digits:6']],
            ['phone.required' => 'Утасны дугаараа оруулна уу.', 'password.required' => '6 оронтой кодоо оруулна уу.', 'password.digits' => 'Код 6 оронтой тоо байна.'],
        );
        $this->auth->attempt($request, $phones->normalize($data['phone']), $data['password']);

        return redirect()->intended(route('account'))->with('notice', 'Амжилттай нэвтэрлээ.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->auth->logout($request);

        return to_route('home');
    }

    /** "Sign in to check out faster" links come back to checkout afterwards. */
    public static function rememberNext(Request $request): void
    {
        if ($request->query('next') === 'checkout') {
            $request->session()->put('url.intended', route('checkout.index'));
        }
    }
}
