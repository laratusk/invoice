<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Templates;

use Laratusk\Invoice\Contracts\TemplateInterface;
use Laratusk\Invoice\Invoice;
use Laratusk\Invoice\Layout\LayoutContext;

abstract class AbstractTemplate implements TemplateInterface
{
    /** @return view-string */
    abstract protected function view(): string;

    protected function makeLayoutContext(): LayoutContext
    {
        return new LayoutContext;
    }

    /**
     * Variables always available to every template view.
     * Call this from layout() when you want to extend rather than replace.
     *
     * @return array<string, mixed>
     */
    final protected function baseVariables(Invoice $invoice): array
    {
        return ['invoice' => $invoice];
    }

    /**
     * Return the variables passed to the template view.
     * Override to add extra variables. Call baseVariables() to include the defaults.
     *
     * @return array<string, mixed>
     */
    protected function layout(Invoice $invoice): array
    {
        return $this->baseVariables($invoice);
    }

    final public function render(Invoice $invoice): string
    {
        $ctx = $this->makeLayoutContext();

        app()->instance(LayoutContext::class, $ctx);

        try {
            $svg = view($this->view(), $this->layout($invoice))->render();
        } finally {
            app()->forgetInstance(LayoutContext::class);
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL.$svg;
    }
}
