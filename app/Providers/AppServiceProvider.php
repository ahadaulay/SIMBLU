<?php

namespace App\Providers;

use App\Models\ReportingPeriod;
use App\Models\UnitReport;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        $attachmentTypes = implode(',', config('reporting.attachment_types'));
        config(['livewire.temporary_file_upload.rules' => [
            'required', 'file', 'mimes:'.$attachmentTypes, 'extensions:'.$attachmentTypes, 'max:'.config('reporting.attachment_max_kb'),
        ]]);

        Gate::define('reporting-superadmin', fn (User $user): bool => $user->hasReportingRole([User::ROLE_SUPERADMIN]));
        Gate::define('reporting-admin', fn (User $user): bool => $user->hasReportingRole([User::ROLE_SUPERADMIN, User::ROLE_ADMIN]));
        Gate::define('reporting-access', fn (User $user): bool => $user->hasReportingRole(User::ROLES));
        Gate::define('reporting-view', function (User $user, UnitReport $report): bool {
            if ($user->hasReportingRole([User::ROLE_SUPERADMIN, User::ROLE_PIMPINAN])) {
                return true;
            }

            if ($user->hasReportingRole([User::ROLE_ADMIN])) {
                return ReportingPeriod::query()->accessibleBy($user)->whereKey($report->period_id)->exists();
            }

            return $user->hasReportingRole([User::ROLE_UNIT]) && $user->unit_id === $report->unit_id;
        });
        // Force https only when the app is served over https, so local HTTP testing of the production image still works.
        if (config('app.env') === 'production' && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
