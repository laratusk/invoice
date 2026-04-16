<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Renderer;

use Laratusk\Invoice\Invoice;

final class SvgRenderer
{
    public function render(Invoice $invoice): string
    {
        return $invoice->getTemplate()->render($invoice);
    }
}
