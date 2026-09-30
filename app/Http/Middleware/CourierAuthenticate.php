<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CourierAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('courier');
        $courier = $guard->user()?->fresh();
        if (! $courier || ! $courier->is_active || ! $courier->isCourier()) {
            if ($guard->check()) {
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return to_route('delivery.login');
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
