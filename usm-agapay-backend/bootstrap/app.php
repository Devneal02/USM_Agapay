<?php

use App\Exceptions\ApiException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ServerException;
use App\Exceptions\ValidationException as ApiValidationException;
use App\Http\Middleware\InputSanitization;
use App\Http\Middleware\OfficeAccessMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException as LaravelValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function (): void {
            Route::middleware('api')->get('/', fn () => response()->json([
                'name' => config('app.name'),
                'service' => 'USM Agapay API',
                'status' => 'ok',
            ]));
        },
    )
    ->withSchedule(function ($schedule): void {
        // V6 §19.3 — Daily database backup at 02:00 UTC.
        $schedule->command('backup:db')->dailyAt('02:00')->name('backup-db');
        // V6 §19.3 — Daily MinIO storage mirror at 02:30 UTC.
        $schedule->command('backup:storage')->dailyAt('02:30')->name('backup-storage');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        // SetLocale must run before any FormRequest validation runs, and
        // also before InputSanitization so that localized error messages
        // (e.g. "Ang pamagat ay dapat may hindi bababa sa 5 na character.")
        // round-trip through the sanitiser without being misinterpreted
        // as the wrong locale's data. It is also a global middleware
        // (no auth required) so unauthenticated public auth routes can
        // surface translated validation/auth errors.
        $middleware->prepend(SetLocale::class);
        $middleware->prepend(InputSanitization::class);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'office.access' => OfficeAccessMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,

            'single.active.ticket' => \App\Http\Middleware\SingleActiveTicket::class,
            'evaluation.completed' => \App\Http\Middleware\EvaluationCompleted::class,
            'ticket.owner' => \App\Http\Middleware\TicketOwner::class,
            'secure.upload' => \App\Http\Middleware\SecureUpload::class,
            'arta' => \App\Http\Middleware\ARTA::class,
            'audit.log' => \App\Http\Middleware\AuditLog::class,
            'activity.monitor' => \App\Http\Middleware\ActivityMonitor::class,
        ]);

        // API-only app: there is no `login` named route. Without this,
        // Authenticate's default redirect callback calls route('login'),
        // which throws RouteNotFoundException and surfaces as HTTP 500
        // (instead of the AuthenticationException being rendered as 401).
        // Returning null from the guest redirect lets the exception bubble
        // up to the AuthenticationException renderer in withExceptions().
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        // ── RFC 7807 Problem Details rendering for API routes ──────

        // Our ApiException subclasses already implement Responsable
        // and render themselves as application/problem+json.

        // Laravel ValidationException → RFC 7807 422
        $exceptions->render(function (LaravelValidationException $e, Request $request): JsonResponse {
            if (! $request->is('api/*')) {
                // Let Laravel handle non-API requests normally
                throw $e;
            }

            return (new ApiValidationException(
                fieldErrors: $e->errors(),
                detail: $e->getMessage(),
            ))->render($request);
        });

        // Laravel AuthorizationException → RFC 7807 403
        // Note: Laravel's prepareException() converts AuthorizationException
        // into Symfony's AccessDeniedHttpException before our render callback
        // runs, so we must register against the converted type.
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request): JsonResponse {
            if (! $request->is('api/*')) {
                throw $e;
            }

            $previous = $e->getPrevious();
            $detail = $previous?->getMessage() ?: $e->getMessage() ?: 'You do not have permission to perform this action.';

            return (new \App\Exceptions\AuthorizationException(
                detail: $detail,
            ))->render($request);
        });

        // AuthenticationException → RFC 7807 401
        $exceptions->render(function (AuthenticationException $e, Request $request): JsonResponse {
            if (! $request->is('api/*')) {
                throw $e;
            }

            return response()->json([
                'type'    => '/errors/unauthenticated',
                'title'   => 'Unauthenticated',
                'status'  => 401,
                'detail'  => $e->getMessage() ?: 'Authentication is required.',
                'message' => $e->getMessage() ?: 'Authentication is required.',
            ], 401, ['Content-Type' => 'application/problem+json']);
        });

        // ModelNotFoundException / NotFoundHttpException → RFC 7807 404
        $exceptions->render(function (NotFoundHttpException $e, Request $request): JsonResponse {
            if (! $request->is('api/*')) {
                throw $e;
            }

            return (new NotFoundException(
                detail: 'The requested resource was not found.',
            ))->render($request);
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request): JsonResponse {
            if (! $request->is('api/*')) {
                throw $e;
            }

            return (new NotFoundException(
                detail: 'The requested resource was not found.',
            ))->render($request);
        });

        // Catch-all for unhandled exceptions on API routes → RFC 7807 500
        // Only converts truly unexpected exceptions. Symfony HttpException
        // subclasses (409 Conflict, 429 Too Many Requests, etc.) are
        // handled by Laravel's default JSON rendering which already
        // produces {message, ...} with the correct status code.
        $exceptions->render(function (\Throwable $e, Request $request): ?JsonResponse {
            if (! $request->is('api/*')) {
                return null;
            }

            // ApiException and subclasses handle themselves via Responsable
            if ($e instanceof ApiException) {
                return null;
            }

            // Let Symfony HttpException (ConflictHttpException, etc.)
            // fall through to Laravel's default JSON rendering.
            if ($e instanceof HttpException) {
                return null;
            }

            return (new ServerException(
                detail: config('app.debug') ? $e->getMessage() : 'An unexpected error occurred. Please try again later.',
            ))->render($request);
        });
    })->create();
