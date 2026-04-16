<?php

declare(strict_types=1);
use Laratusk\Invoice\Templates\DefaultTemplate;

return [
    'template' => DefaultTemplate::class,
    'brand_color' => env('INVOICE_BRAND_COLOR', '#008080'),
    'logo' => env('INVOICE_LOGO', null),
    'date_format' => 'F j, Y',
];
