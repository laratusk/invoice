<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Templates;

use Laratusk\Invoice\Invoice;

final class DefaultTemplate extends AbstractTemplate
{
    public function __construct(
        private readonly string $descriptionLabel = 'Description',
        private readonly string $qtyLabel = 'Qty',
        private readonly string $unitPriceLabel = 'Unit Price',
        private readonly string $discountLabel = 'Discount',
        private readonly string $taxLabel = 'Tax',
        private readonly string $amountLabel = 'Amount',
    ) {}

    /** @return view-string */
    protected function view(): string
    {
        return 'invoice::templates.default';
    }

    /**
     * @return array<string, mixed>
     */
    protected function layout(Invoice $invoice): array
    {
        $items = $invoice->getItems();

        $hasItemDiscount = collect($items)->contains(fn ($i): bool => $i->getDiscounts() !== []);
        $hasItemTax = $invoice->getTaxes() !== []
            || collect($items)->contains(fn ($i): bool => $i->getTaxes() !== []);

        $hasTax = $hasItemTax;
        $hasDiscount = $invoice->getDiscounts() !== [] || $hasItemDiscount;

        [$descWidth, $qtyWidth, $unitWidth, $discountWidth, $taxWidth, $amountWidth] = match ([$hasItemDiscount, $hasItemTax]) {
            [false, false] => [55, 12, 18, 0, 0, 15],
            [true, false]  => [45, 10, 15, 14, 0, 16],
            [false, true]  => [45, 10, 15, 0, 14, 16],
            [true, true]   => [40, 10, 14, 12, 10, 14],
        };

        $columns    = [$this->descriptionLabel, $this->qtyLabel, $this->unitPriceLabel];
        $widths     = [$descWidth, $qtyWidth, $unitWidth];
        $alignments = ['left', 'center', 'right'];

        if ($hasItemDiscount) {
            $columns[]    = $this->discountLabel;
            $widths[]     = $discountWidth;
            $alignments[] = 'right';
        }

        if ($hasItemTax) {
            $columns[]    = $this->taxLabel;
            $widths[]     = $taxWidth;
            $alignments[] = 'right';
        }

        $columns[]    = $this->amountLabel;
        $widths[]     = $amountWidth;
        $alignments[] = 'right';

        $hasDescriptions = collect($items)->contains(fn ($i): bool => $i->getDescription() !== '');
        $rowHeight       = $hasDescriptions ? 44 : 28;

        $itemDiscounts = [];

        foreach ($items as $idx => $item) {
            $itemDiscounts[$idx] = $invoice->getItemDiscount($item);
        }

        return [
            'invoice'         => $invoice,
            'hasTax'          => $hasTax,
            'hasDiscount'     => $hasDiscount,
            'hasItemTax'      => $hasItemTax,
            'hasItemDiscount' => $hasItemDiscount,
            'columns'         => $columns,
            'widths'          => $widths,
            'alignments'      => $alignments,
            'itemDiscounts'   => $itemDiscounts,
            'rowHeight'       => $rowHeight,
        ];
    }
}
