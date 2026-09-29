<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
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
        $staff = Auth::guard('admin')->user();

        return $staff?->is_active ? to_route($staff->homeRoute()) : view('admin.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $key = 'admin-login:'.hash('sha256', $request->validated('username').'|'.$request->ip());
        $ipKey = 'admin-login-ip:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            abort(429, 'Олон удаа оролдлоо. Түр хүлээгээд дахин оролдоно уу.');
        }
        RateLimiter::hit($key, 60);
        RateLimiter::hit($ipKey, 60);
        if (! Auth::guard('admin')->attempt([...$request->validated(), 'is_active' => true])) {
            throw ValidationException::withMessages(['username' => 'Нэвтрэх мэдээлэл буруу байна.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        Auth::guard('admin')->user()->forceFill(['last_login_at' => now()])->save();

        return to_route(Auth::guard('admin')->user()->homeRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('admin.login');
    }
}
