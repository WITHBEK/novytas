<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminSession
{
    public function handle(Request $request, Closure $next): Response
    {
        // Staff areas get their own strict, path-scoped session cookie, apart from shoppers.
        $area = match (true) {
            $request->is('admin', 'admin/*') => 'admin',
            $request->is('delivery', 'delivery/*') => 'delivery',
            default => null,
        };
        if (! $area) {
            return $next($request);
        }
        $original = config('session');
        config(['session.cookie' => $original['cookie'].'_'.$area, 'session.path' => '/'.$area, 'session.same_site' => 'strict']);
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
