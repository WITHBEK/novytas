<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        return Auth::guard('courier')->user()?->is_active ? to_route('delivery.index') : view('delivery.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $key = 'courier-login:'.hash('sha256', $request->validated('username').'|'.$request->ip());
        $ipKey = 'courier-login-ip:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            throw ValidationException::withMessages(['username' => 'Олон удаа оролдлоо. Түр хүлээгээд дахин оролдоно уу.']);
        }
        RateLimiter::hit($key, 60);
        RateLimiter::hit($ipKey, 60);
        if (! Auth::guard('courier')->attempt([...$request->validated(), 'is_active' => true, 'role' => Admin::ROLE_COURIER])) {
            throw ValidationException::withMessages(['username' => 'Нэвтрэх нэр эсвэл нууц үг буруу байна.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        Auth::guard('courier')->user()->forceFill(['last_login_at' => now()])->save();

        return to_route('delivery.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('courier')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('delivery.login');
    }
}
