<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs out a customer whose account an admin has blocked, on their next request. */
class EnsureCustomerIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->withErrors(['login' => 'Энэ бүртгэл идэвхгүй болсон байна. Бидэнтэй холбогдоно уу.']);
        }

        return $next($request);
    }
}
