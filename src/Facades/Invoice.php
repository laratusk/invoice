<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Laratusk\Invoice\Invoice make()
 *
 * @see \Laratusk\Invoice\Invoice
 */
final class Invoice extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Laratusk\Invoice\Invoice::class;
    }
}
