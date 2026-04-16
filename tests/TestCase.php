<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Tests;

use Laratusk\Invoice\InvoiceServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            InvoiceServiceProvider::class,
        ];
    }

    protected function outputPath(string $filename): string
    {
        $dir = __DIR__.'/output';

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir.'/'.$filename;
    }
}
