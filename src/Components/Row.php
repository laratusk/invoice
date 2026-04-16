<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Laratusk\Invoice\Layout\LayoutContext;

final class Row extends Component
{
    public function __construct(private readonly LayoutContext $ctx)
    {
        $this->ctx->beginRow();
    }

    public function render(): View
    {
        return view('invoice::components.row');
    }
}
