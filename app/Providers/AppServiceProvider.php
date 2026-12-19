<?php

namespace App\Providers;

use App\Listeners\SendReportNotificationListener;
use App\Models\Report;
use App\Models\ReportImage;
use App\Models\User;
use App\Policies\ReportPolicy;
use App\Policies\UserPolicy;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Paginator::defaultView('components.pagination');
        Carbon::setLocale(config('app.locale', 'fr'));

        Gate::policy(Report::class, ReportPolicy::class);
        Gate::policy(ReportImage::class, ReportPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Event::subscribe(SendReportNotificationListener::class);

        View::composer(['public.reports.show', 'citizen.reports.show', 'agent.reports.show', 'admin.reports.show'], function ($view) {
            $report = $view->getData()['report'] ?? null;
            if ($report instanceof Report) {
                $view->with('reactionSummaries', app(\App\Services\ReactionService::class)->summaries($report, auth()->id()));
            }
        });

        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return Limit::perMinute(6)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('report-submission', function (Request $request) {
            return Limit::perMinutes(10, 12)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('geocoding', function (Request $request) {
            return Limit::perMinute(35)->by($request->ip());
        });
    }
}
