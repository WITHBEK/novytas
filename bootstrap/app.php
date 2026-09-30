<?php

use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\AdminSession;
use App\Http\Middleware\CourierAuthenticate;
use App\Http\Middleware\EnsureCustomerIsActive;
use App\Http\Middleware\GuestOrderAccess;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->preventRequestForgery(except: ['payments/qpay/callback']);
        $middleware->prependToGroup('web', AdminSession::class);
        $middleware->appendToGroup('web', EnsureCustomerIsActive::class);
        $middleware->alias(['admin.auth' => AdminAuthenticate::class, 'guest.order' => GuestOrderAccess::class, 'courier.auth' => CourierAuthenticate::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->is('payments/qpay/callback')) {
                $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 503;

                return response()->json(['message' => 'Callback could not be processed'], $status);
            }
            if ($exception instanceof PostTooLargeException && $request->is('admin/*') && ! $request->expectsJson()) {
                // PHP dropped the whole form (post_max_size), so there is nothing to keep but a clear message.
                return back()->withErrors(['images' => 'Сонгосон зургууд нийлээд хэт том байна. Цөөн зураг сонгох эсвэл зургийн хэмжээг багасгаад дахин оролдоно уу.']);
            }
            if (! $request->is('admin', 'admin/*', 'checkout', 'payment/*', 'orders/*') || $exception instanceof ValidationException
                || $exception instanceof AuthenticationException) {
                return null;
            }
            $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
            $message = match ($status) {
                404 => 'Хуудас эсвэл бичлэг олдсонгүй.', 403 => 'Хандах эрхгүй.',
                419 => 'Хуудасны хугацаа дууссан. Дахин ачаална уу.',
                429 => 'Олон удаа оролдлоо. Түр хүлээгээд дахин оролдоно уу.',
                default => 'Хүсэлтийг гүйцэтгэж чадсангүй. Дахин оролдоно уу.',
            };
            $view = $request->is('admin', 'admin/*') ? 'admin.error' : 'errors.checkout';
            $response = $request->expectsJson() ? response()->json(['message' => $message], $status) : response()->view($view, compact('status', 'message'), $status);

            return $response->header('Cache-Control', 'no-store, private');
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
