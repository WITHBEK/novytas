<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin', 'admin/*')) {
            return $next($request);
        }
        $original = config('session');
        config(['session.cookie' => $original['cookie'].'_admin', 'session.path' => '/admin', 'session.same_site' => 'strict']);
        app('session')->driver()->setName(config('session.cookie'));
        try {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

            return $response;
        } finally {
            config(['session' => $original]);
            app('session')->driver()->setName($original['cookie']);
        }
    }
}
