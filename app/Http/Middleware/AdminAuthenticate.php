<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');
        $admin = $guard->user();
        $fresh = $admin?->fresh();
        // Couriers have their own sign-in at /delivery and never reach the back office.
        if (! $fresh || ! $fresh->is_active || $fresh->isCourier()) {
            if ($admin) {
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
