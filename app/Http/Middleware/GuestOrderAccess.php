<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GuestOrderAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $order = $request->route('order');
        $token = $request->session()->get('guest.order_token');
        // The signed-in customer who placed the order, or the browser session that placed it as a guest.
        $owner = $order instanceof Order && $order->user_id !== null && $order->user_id === $request->user('web')?->id;
        abort_unless($order instanceof Order && ($owner || (is_string($token) && is_string($order->guest_token_hash)
            && hash_equals($order->guest_token_hash, hash('sha256', $token)))), 404);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
