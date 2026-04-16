<?php

declare(strict_types=1);
use Laratusk\Invoice\InvoiceServiceProvider;
use Orchestra\Testbench\Foundation\Application;

require __DIR__.'/vendor/autoload.php';

Application::create(
    options: ['extra' => ['providers' => [InvoiceServiceProvider::class]]]
);
