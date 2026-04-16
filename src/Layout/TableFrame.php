<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Layout;

final class TableFrame
{
    public int $colIndex = 0;

    /**
     * @param  array<int, array{x: float, width: float}>  $colDefs
     */
    public function __construct(
        public readonly array $colDefs,
        public readonly float $rowHeight,
        public readonly float $x,
        public readonly float $width,
    ) {}
}
