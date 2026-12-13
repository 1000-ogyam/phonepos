<?php

namespace App\Providers;

use App\Models\Branch;
use App\Services\Insights\InsightProvider;
use App\Services\Insights\RuleBasedInsightService;
use App\Support\BranchContext;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InsightProvider::class, RuleBasedInsightService::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');

        if (! $this->app->runningUnitTests() && ($root = app_origin(config('app.url')))) {
            URL::forceRootUrl($root);

            if (str_starts_with($root, 'https://')) {
                URL::forceScheme('https');
            }
        }

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $nav = collect(config('zento.nav'))
                ->filter(fn (array $item) => $user?->hasPermission($item['permission']))
                ->values();

            $view->with([
                'navItems' => $nav,
                'switcherBranches' => $user?->isOwner()
                    ? Branch::query()->where('is_active', true)->orderBy('name')->get()
                    : collect(),
                'currentBranchId' => BranchContext::id(),
                'businessName' => setting('business_name', '1 Baron Phones'),
                'businessLogo' => business_logo_url(),
            ]);
        });

        View::composer('layouts.guest', function ($view) {
            $view->with([
                'businessName' => setting('business_name', '1 Baron Phones'),
                'businessLogo' => business_logo_url(),
            ]);
        });

        Event::listen(Login::class, function (Login $event) {
            app(\App\Services\ActivityLogger::class)->log(
                'login',
                $event->user->name.' signed in',
                $event->user,
                [],
                $event->user,
            );
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                app(\App\Services\ActivityLogger::class)->log(
                    'logout',
                    $event->user->name.' signed out',
                    $event->user,
                    [],
                    $event->user,
                );
            }
        });
    }
}
