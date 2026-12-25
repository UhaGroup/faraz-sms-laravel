<?php

declare(strict_types=1);

namespace FarazSms\Laravel;

use FarazSms\Laravel\Client\FarazHttpClient;
use FarazSms\Laravel\Console\Commands\SyncSmsStatusCommand;
use FarazSms\Laravel\Console\Commands\TestConnectionCommand;
use FarazSms\Laravel\Services\AccountService;
use FarazSms\Laravel\Services\BulkService;
use FarazSms\Laravel\Services\NumberBankService;
use FarazSms\Laravel\Services\PatternService;
use FarazSms\Laravel\Services\PhonebookService;
use FarazSms\Laravel\Services\ReportService;
use FarazSms\Laravel\Services\TicketService;
use FarazSms\Laravel\Services\VoiceService;
use Illuminate\Support\ServiceProvider;

class FarazSmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/faraz_sms.php', 'faraz_sms');

        $this->app->singleton(FarazHttpClient::class, function (): FarazHttpClient {
            return new FarazHttpClient(
                baseUrl: (string) config('faraz_sms.base_url', 'https://api.iranpayamak.com'),
                apiKey: (string) config('faraz_sms.api_key', ''),
                bearerToken: config('faraz_sms.bearer_token') ? (string) config('faraz_sms.bearer_token') : null,
                timeout: (int) config('faraz_sms.timeout', 15),
                retryTimes: (int) config('faraz_sms.retry_times', 2),
                retrySleepMs: (int) config('faraz_sms.retry_sleep_ms', 300),
            );
        });

        $this->app->singleton(AccountService::class);
        $this->app->singleton(PatternService::class);
        $this->app->singleton(PhonebookService::class);
        $this->app->singleton(ReportService::class);
        $this->app->singleton(BulkService::class);
        $this->app->singleton(NumberBankService::class);
        $this->app->singleton(VoiceService::class);
        $this->app->singleton(TicketService::class);
        $this->app->singleton(FarazSmsManager::class);
        $this->app->alias(FarazSmsManager::class, 'faraz-sms');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/faraz_sms.php' => config_path('faraz_sms.php'),
            ], 'faraz-sms-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'faraz-sms-migrations');

            $this->commands([
                TestConnectionCommand::class,
                SyncSmsStatusCommand::class,
            ]);
        }
    }
}
