<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            // Configurar Rate Limiting
            RateLimiter::for('api', function (Request $request) {
                $userId = $request->user()?->getAuthIdentifier();

                return $userId
                    ? Limit::perMinute(120)->by('user:'.$userId)
                    : Limit::perMinute(60)->by('ip:'.$request->ip());
            });

            RateLimiter::for('login', function (Request $request) {
                $ip = $request->ip();
                $email = $request->input('email');
                $email = is_string($email) ? strtolower(trim(substr($email, 0, 255))) : '';

                return [
                    Limit::perMinute(20)->by('ip:'.$ip),
                    Limit::perMinute(5)->by('account:'.hash('sha256', $email).'|'.$ip),
                ];
            });

            RateLimiter::for('public', function (Request $request) {
                return Limit::perMinute(30)->by($request->ip());
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->api(append: [\App\Http\Middleware\ValidateApiQuery::class]);
        $middleware->alias(['academic' => \App\Http\Middleware\AcademicAccess::class]);
        $middleware->appendToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \App\Http\Middleware\AcademicAccess::class,
        );

        // Configurar Sanctum para redirigir a respuesta JSON en API
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(401, 'No autenticado.');
            }
            return '/login';
        });

        // Throttle para rutas API
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Manejar excepciones de autenticación para API
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'No autenticado.',
                    'error' => 'Unauthenticated',
                ], 401);
            }
        });

        // Manejar excepciones de autorización
        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'No tiene permiso para realizar esta acción.',
                    'error' => 'Forbidden',
                ], 403);
            }
        });

        // Manejar errores de validación
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Los datos proporcionados no son válidos.',
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        // Manejar modelos no encontrados
        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Recurso no encontrado.',
                    'error' => 'Not Found',
                ], 404);
            }
        });

        // Rate limit exceeded
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Demasiadas solicitudes. Por favor, espere antes de intentar nuevamente.',
                    'error' => 'Too Many Requests',
                    'retry_after' => $e->getHeaders()['Retry-After'] ?? 60,
                ], 429);
            }
        });
    })->create();
