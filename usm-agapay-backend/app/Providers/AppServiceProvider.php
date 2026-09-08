<?php

namespace App\Providers;

use App\Domain\Audit\Observers\AuditModelObserver;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationQuestion;
use App\Domain\Evaluation\Models\EvaluationResponse;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Faq\Models\Faq;
use App\Domain\Legal\Models\LegalDocument;
use App\Domain\Notification\Models\Notification;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeFlag;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Office\Models\OfficeStaff;
use App\Domain\Office\Models\OfficeStat;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketActivity;
use App\Domain\Ticket\Models\TicketAssignment;
use App\Domain\Ticket\Models\TicketAttachment;
use App\Domain\Ticket\Models\TicketClaim;
use App\Domain\Ticket\Models\TicketComment;
use App\Domain\Ticket\Models\TicketTransfer;
use App\Domain\ARTA\Models\ARTAMetric;
use App\Policies\EvaluationPolicy;
use App\Policies\EvaluationTemplatePolicy;
use App\Policies\LegalDocumentPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\OfficePolicy;
use App\Policies\RolePolicy;
use App\Policies\ServicePolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use Spatie\Permission\Models\Role;
use App\Services\FileUploadSecurity;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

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
        // Clear Spatie permission cache on every request to prevent stale
        // permissions after seeder runs in a separate process.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Implicitly grant "System Admin" role all permissions
        // This ensures they are never locked out of any functionality,
        // even if the permissions are strictly checked elsewhere.
        Gate::before(function ($user, $ability) {
            return $user->isSystemAdmin() ? true : null;
        });

        // ── Dynamic Relationships ──────────────────────────────────────────
        \Spatie\Permission\Models\Permission::resolveRelationUsing('group', function ($permissionModel) {
            return $permissionModel->belongsTo(\App\Domain\Auth\Models\PermissionGroup::class, 'permission_group_id');
        });

        // ✨ Policy registrations ✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨✨
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(Office::class, OfficePolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(TicketEvaluation::class, EvaluationPolicy::class);
        Gate::policy(EvaluationTemplate::class, EvaluationTemplatePolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(LegalDocument::class, LegalDocumentPolicy::class);

        // ── Auto-audit all model CRUD ─────────────────────────────────────
        $auditableModels = [
            Ticket::class,
            TicketComment::class,
            TicketClaim::class,
            TicketAttachment::class,
            TicketAssignment::class,
            TicketActivity::class,
            TicketTransfer::class,
            User::class,
            Office::class,
            OfficeStaff::class,
            OfficeSchedule::class,
            OfficeStat::class,
            OfficeFlag::class,
            Service::class,
            Faq::class,
            LegalDocument::class,
            EvaluationTemplate::class,
            TicketEvaluation::class,
            EvaluationQuestion::class,
            EvaluationResponse::class,
            ARTAMetric::class,
        ];

        foreach ($auditableModels as $modelClass) {
            $modelClass::observe(AuditModelObserver::class);
        }

        // ── Auth event audit log ──────────────────────────────────────────
        Event::listen(Login::class, function (Login $event): void {
            app(AuditLogger::class)->log(
                actor: $event->user,
                action: 'auth.login',
                module: 'Authentication',
                description: 'User logged in',
                entityType: 'User',
                entityId: (string) $event->user->id,
                payload: ['guard' => $event->guard],
            );
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if (! $event->user) {
                return;
            }
            app(AuditLogger::class)->log(
                actor: $event->user,
                action: 'auth.logout',
                module: 'Authentication',
                description: 'User logged out',
                entityType: 'User',
                entityId: (string) $event->user->id,
                payload: ['guard' => $event->guard],
            );
        });

        Event::listen(Failed::class, function (Failed $event): void {
            $payload = ['guard' => $event->guard];
            if ($event->user) {
                $payload['user_id'] = $event->user->id;
            } else {
                $payload['credentials'] = array_keys($event->credentials ?? []);
            }
            app(AuditLogger::class)->log(
                action: 'auth.login_failed',
                module: 'Authentication',
                description: 'Failed login attempt',
                entityType: 'User',
                entityId: $event->user?->id ?? 'unknown',
                payload: $payload,
            );
        });

        Event::listen(Registered::class, function (Registered $event): void {
            app(AuditLogger::class)->log(
                actor: $event->user,
                action: 'auth.registered',
                module: 'Authentication',
                description: 'New user registered',
                entityType: 'User',
                entityId: (string) $event->user->id,
                payload: ['email' => $event->user->email],
            );
        });

        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            app(AuditLogger::class)->log(
                actor: $event->user,
                action: 'auth.password_reset',
                module: 'Authentication',
                description: 'Password reset',
                entityType: 'User',
                entityId: (string) $event->user->id,
            );
        });

        // ── Cancellation flag recalculation ──────────────────────────────
        Event::listen(\App\Events\TicketCancelled::class, function (\App\Events\TicketCancelled $event): void {
            if (! $event->atClientRequest && $event->ticket->current_office_id) {
                app(\App\Domain\Flag\Services\CancellationFlagService::class)
                    ->calculateForOffice($event->ticket->current_office_id);

                if ($event->actor && ! $event->actor->hasRole('client')) {
                    app(\App\Domain\Flag\Services\CancellationFlagService::class)
                        ->calculateForStaff($event->actor->id);
                }
            }
        });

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

        // public-limited: per-IP cap on cheap public read endpoints (site
        // settings, legal documents) to prevent scraping / abuse.
        RateLimiter::for('public-limited', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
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
