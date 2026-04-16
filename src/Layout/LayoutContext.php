<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Layout;

final class LayoutContext
{
    public float $pageWidth;

    public float $pageHeight;

    public float $margin;

    public float $contentWidth;

    public float $x;

    public float $y;

    public string $colAlign = 'left';

    /** @var RowFrame[] */
    public array $rowStack = [];

    /** @var TableFrame[] */
    public array $tableStack = [];

    public function __construct(float $pageWidth = 595, float $margin = 40)
    {
        $this->init($pageWidth, $margin);
    }

    private function init(float $pageWidth, float $margin): void
    {
        $this->pageWidth = $pageWidth;
        $this->margin = $margin;
        $this->contentWidth = $pageWidth - 2 * $margin;
        $this->x = $margin;
        $this->y = $margin;
        $this->pageHeight = $margin;
        $this->colAlign = 'left';
        $this->rowStack = [];
        $this->tableStack = [];
    }

    public function resize(float $pageWidth, float $margin): void
    {
        $this->init($pageWidth, $margin);
    }

    public function advanceY(float $delta): void
    {
        $this->y += $delta;
        $this->pageHeight = max($this->pageHeight, $this->y);
    }

    public function beginRow(): void
    {
        $this->rowStack[] = new RowFrame(
            startY: $this->y,
            x: $this->x,
            width: $this->contentWidth,
            align: $this->colAlign,
            colCursor: $this->x,
        );
    }

    /**
     * @return array{x: float, width: float, startY: float}
     */
    public function beginCol(float $widthPercent, string $align = 'left'): array
    {
        $top = $this->rowStack[count($this->rowStack) - 1];

        $colWidth = $top->width * ($widthPercent / 100);
        $colX = $top->colCursor;

        $top->colCursor += $colWidth;

        $this->x = $colX;
        $this->y = $top->startY;
        $this->contentWidth = $colWidth;
        $this->colAlign = $align;

        return [
            'x' => $colX,
            'width' => $colWidth,
            'startY' => $top->startY,
        ];
    }

    public function endCol(): void
    {
        if ($this->rowStack === []) {
            return;
        }

        $top = $this->rowStack[count($this->rowStack) - 1];
        $top->maxY = max($top->maxY, $this->y);
    }

    public function endRow(): void
    {
        if ($this->rowStack === []) {
            return;
        }

        $top = array_pop($this->rowStack);

        $this->y = $top->maxY;
        $this->x = $top->x;
        $this->contentWidth = $top->width;
        $this->colAlign = $top->align;

        if ($this->rowStack !== []) {
            $parent = $this->rowStack[count($this->rowStack) - 1];
            $parent->maxY = max($parent->maxY, $this->y);
        }

        $this->pageHeight = max($this->pageHeight, $this->y);
    }

    /**
     * @param  float[]  $widths
     */
    public function beginTable(array $widths, float $rowHeight = 26): void
    {
        $startX = $this->x;
        $totalWidth = $this->contentWidth;
        $colDefs = [];
        $cursor = $startX;

        foreach ($widths as $pct) {
            $w = $totalWidth * ($pct / 100);
            $colDefs[] = ['x' => $cursor, 'width' => $w];
            $cursor += $w;
        }

        $this->tableStack[] = new TableFrame(
            colDefs: $colDefs,
            rowHeight: $rowHeight,
            x: $startX,
            width: $totalWidth,
        );

        $this->advanceY($rowHeight);
    }

    public function currentTable(): ?TableFrame
    {
        if ($this->tableStack === []) {
            return null;
        }

        return $this->tableStack[count($this->tableStack) - 1];
    }

    /**
     * @return array{x: float, width: float}|null
     */
    public function nextTableCol(): ?array
    {
        if ($this->tableStack === []) {
            return null;
        }

        $top = $this->tableStack[count($this->tableStack) - 1];

        if ($top->colIndex >= count($top->colDefs)) {
            return null;
        }

        $col = $top->colDefs[$top->colIndex];
        $top->colIndex++;

        return $col;
    }

    public function resetTableColIndex(): void
    {
        if ($this->tableStack === []) {
            return;
        }

        $this->tableStack[count($this->tableStack) - 1]->colIndex = 0;
    }

    public function currentTableRowHeight(): float
    {
        $table = $this->currentTable();

        return $table instanceof TableFrame ? $table->rowHeight : 26.0;
    }

    public function endTable(): void
    {
        if ($this->tableStack !== []) {
            array_pop($this->tableStack);
        }
    }
}
