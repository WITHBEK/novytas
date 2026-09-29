<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\SecurePin;
use App\Services\CustomerAuthService;
use App\Services\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(private CustomerAuthService $auth) {}

    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return to_route('account');
        }
        CustomerLoginController::rememberNext($request);

        return view('auth.register', ['googleEnabled' => $this->auth->googleEnabled()]);
    }

    public function store(Request $request, PhoneNormalizer $phones): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'confirmed', new SecurePin],
        ], [
            'name.required' => 'Нэрээ оруулна уу.', 'phone.required' => 'Утасны дугаараа оруулна уу.',
            'password.required' => '6 оронтой код оруулна уу.', 'password.confirmed' => 'Давтан оруулсан код таарахгүй байна.',
        ]);
        $this->auth->register($request, $data['name'], $phones->normalize($data['phone']), $data['password']);

        return redirect()->intended(route('account'))->with('notice', 'Бүртгэл үүслээ. Тавтай морил!');
    }
}
