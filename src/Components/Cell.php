<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Laratusk\Invoice\Layout\LayoutContext;

final class Cell extends Component
{
    public float $cellX;

    public float $cellWidth;

    public function __construct(
        private readonly LayoutContext $ctx,
        public string $align = 'left',
        public bool $bold = false,
        public float $size = 9,
        public string $color = '#333333',
        public float $padding = 8,
        public ?string $sub = null,
    ) {
        $col = $this->ctx->nextTableCol() ?? ['x' => 0.0, 'width' => 0.0];
        ['x' => $this->cellX, 'width' => $this->cellWidth] = $col;
    }

    public function render(): View
    {
        return view('invoice::components.cell');
    }
}
