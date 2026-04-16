<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Laratusk\Invoice\Layout\LayoutContext;
use RuntimeException;

final class TableRow extends Component
{
    public float $rowStartY;

    public float $rowHeight;

    public float $tableX;

    public float $tableWidth;

    public function __construct(
        private readonly LayoutContext $ctx,
        public bool $striped = false,
        public string $background = 'none',
    ) {
        $this->rowStartY = $this->ctx->y;
        $table = $this->ctx->currentTable() ?? throw new RuntimeException('TableRow used outside of Table context.');
        $this->rowHeight = $table->rowHeight;
        $this->tableX = $table->x;
        $this->tableWidth = $table->width;
        $this->ctx->resetTableColIndex();
    }

    public function render(): View
    {
        return view('invoice::components.table-row');
    }
}
