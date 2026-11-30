<?php

namespace App\Providers;

use App\Models\Absence;
use App\Models\Bulletin;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\Paiement;
use App\Observers\DashboardCacheObserver;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\SmsGatewayInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsGatewayInterface::class, function () {
            $driver = config('services.sms.driver', 'log');

            return match ($driver) {
                'log' => new LogSmsGateway(),
                default => new LogSmsGateway(),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paiement::observe(DashboardCacheObserver::class);
        Inscription::observe(DashboardCacheObserver::class);
        Absence::observe(DashboardCacheObserver::class);
        Note::observe(DashboardCacheObserver::class);
        Evaluation::observe(DashboardCacheObserver::class);
        Bulletin::observe(DashboardCacheObserver::class);
    }
}
