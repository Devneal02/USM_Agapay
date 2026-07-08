<?php

namespace App\Providers;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Notification\Models\Notification;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use App\Policies\EvaluationPolicy;
use App\Policies\EvaluationTemplatePolicy;
use App\Policies\NotificationPolicy;
use App\Policies\OfficePolicy;
use App\Policies\ServicePolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use App\Domain\Audit\Services\AuditLogger;
use App\Services\FileUploadSecurity;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->register(InfrastructureServiceProvider::class);
        $this->app->register(DomainServiceProvider::class);

        // ── Security services ────────────────────────────────────────────
        $this->app->singleton(FileUploadSecurity::class);

        // ── Audit services ───────────────────────────────────────────────
        $this->app->singleton(AuditLogger::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Implicitly grant "System Admin" role all permissions
        // This ensures they are never locked out of any functionality,
        // even if the permissions are strictly checked elsewhere.
        Gate::before(function ($user, $ability) {
            return $user->hasRole('system_admin') ? true : null;
        });

        // ✨ Policy registrations ✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(Office::class, OfficePolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(TicketEvaluation::class, EvaluationPolicy::class);
        Gate::policy(EvaluationTemplate::class, EvaluationTemplatePolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);

        // ── Named rate limiters ───────────────────────────────────────────
        // auth-limited: strict per-IP limit on public auth endpoints
        RateLimiter::for('auth-limited', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // api-general: standard per-user limit for authenticated API traffic
        RateLimiter::for('api-general', function (Request $request) {
            return Limit::perMinute(100)->by(
                $request->user()?->id ?: $request->ip()
            );
        });

        // api-uploads: lower limit for file uploads
        RateLimiter::for('api-uploads', function (Request $request) {
            return Limit::perMinute(30)->by(
                $request->user()?->id ?: $request->ip()
            );
        });

        // ticket-create: strict limit for ticket creation
        RateLimiter::for('ticket-create', function (Request $request) {
            return Limit::perMinutes(10, 5)->by(
                $request->user()?->id ?: $request->ip()
            );
        });

        // api-comments: moderate limit for comment creation
        RateLimiter::for('api-comments', function (Request $request) {
            return Limit::perMinute(20)->by(
                $request->user()?->id ?: $request->ip()
            );
        });

        // login: per-email+IP lockout for credential-stuffing protection
        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(
                Str::lower($request->string('email')) . '|' . $request->ip()
            );

            return Limit::perMinute(10)->by($key);
        });
    }
}
