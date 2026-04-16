<?php

declare(strict_types=1);

namespace Laratusk\Invoice;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

final class InvoiceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/invoice.php', 'invoice');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'invoice');

        Blade::componentNamespace('Laratusk\\Invoice\\Components', 'invoice');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/invoice.php' => config_path('invoice.php'),
            ], 'invoice-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/invoice'),
            ], 'invoice-views');
        }
    }
}
