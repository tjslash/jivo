<?php

namespace App\Providers;

use App\Logging\AuditLogger;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoChat;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\ChatPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\DistributionRulePolicy;
use App\Policies\SettingsPolicy;
use App\Policies\StatisticsPolicy;
use App\Policies\UserPolicy;
use App\Support\AccessControl;
use App\View\Composers\PendingAcceptanceChatCountComposer;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::policy(JivoChat::class, ChatPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(DistributionRule::class, DistributionRulePolicy::class);

        Gate::define('view-settings', fn (User $user): bool => app(SettingsPolicy::class)->view($user));
        Gate::define('manage-settings', fn (User $user): bool => app(SettingsPolicy::class)->update($user));
        Gate::define('manage-notification-templates', fn (User $user): bool => AccessControl::hasPermission($user, 'settings.manage.all'));
        Gate::define('view-audit-logs', fn (User $user): bool => app(AuditLogPolicy::class)->viewAny($user));
        Gate::define('view-statistics', fn (User $user): bool => app(StatisticsPolicy::class)->viewAny($user));
        Gate::define('manage-access', fn (User $user): bool => AccessControl::hasPermission($user, 'access.manage'));

        View::composer(
            ['layouts.index', 'layouts.test'],
            PendingAcceptanceChatCountComposer::class,
        );

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                app(AuditLogger::class)->record(
                    'auth.login',
                    $event->user,
                    ['guard' => $event->guard],
                    $event->user,
                );
            }
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User) {
                app(AuditLogger::class)->record(
                    'auth.logout',
                    $event->user,
                    ['guard' => $event->guard],
                    $event->user,
                );
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
