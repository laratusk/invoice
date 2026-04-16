<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Laratusk\Invoice\Layout\LayoutContext;

final class Table extends Component
{
    public float $tableStartY;

    public float $tableX;

    public float $tableWidth;

    /**
     * @param  string[]  $columns
     * @param  int[]  $widths
     * @param  string[]  $alignments
     */
    public function __construct(
        private readonly LayoutContext $ctx,
        public array $columns = [],
        public array $widths = [],
        public array $alignments = [],
        public string $headerBackground = 'transparent',
        public string $headerColor = '#555555',
        public float $headerSize = 9,
        public float $rowHeight = 26,
        public float $cellPadding = 8,
    ) {
        $this->tableStartY = $this->ctx->y;
        $this->tableX = $this->ctx->x;
        $this->tableWidth = $this->ctx->contentWidth;

        $this->ctx->beginTable($widths, $rowHeight);
    }

    public function render(): View
    {
        return view('invoice::components.table');
    }
}
