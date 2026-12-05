<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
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
        $this->registerDevProcesses();
    }

    /**
     * Extra processes for `composer dev`: the scheduler drives the jukebox,
     * and JUKEBOX_SERVE_HOST=0.0.0.0 lets phones on the same Wi-Fi connect.
     */
    protected function registerDevProcesses(): void
    {
        if (! class_exists(DevCommands::class) || ! $this->app->runningInConsole()) {
            return;
        }

        DevCommands::artisan('schedule:work', 'scheduler');

        if ($host = config('jukebox.serve_host')) {
            DevCommands::artisan('serve --host='.$host.' --port=8000', 'server');
        }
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
