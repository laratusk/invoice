<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Layout;

final class RowFrame
{
    public float $maxY;

    public function __construct(
        public readonly float $startY,
        public readonly float $x,
        public readonly float $width,
        public readonly string $align,
        public float $colCursor,
    ) {
        $this->maxY = $startY;
    }
}
