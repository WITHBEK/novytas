<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Runs after admin.auth: couriers only reach the delivery board, never the back office. */
class EnsureStaffRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $staff = Auth::guard('admin')->user();
        if (! in_array($staff->role, $roles, true)) {
            return $request->expectsJson() ? abort(403) : to_route($staff->homeRoute());
        }

        return $next($request);
    }
}
