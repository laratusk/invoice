<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Enums;

enum DiscountType: string
{
    case Fixed = 'fixed';
    case Percentage = 'percentage';
}
