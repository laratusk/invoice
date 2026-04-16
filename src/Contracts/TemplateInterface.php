<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Contracts;

use Laratusk\Invoice\Invoice;

interface TemplateInterface
{
    /**
     * Render the invoice and return a valid SVG string.
     */
    public function render(Invoice $invoice): string;
}
