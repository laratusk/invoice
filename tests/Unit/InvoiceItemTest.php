<?php

declare(strict_types=1);

use Laratusk\Invoice\Data\Discount;
use Laratusk\Invoice\Data\InvoiceItem;
use Laratusk\Invoice\Data\Tax;

it('calculates total from quantity and unit price', function (): void {
    expect(InvoiceItem::make()->quantity(3)->unitPrice(100.00)->getTotal())->toBe(300.0);
});

it('subtracts multiple discounts from total', function (): void {
    $item = InvoiceItem::make()
        ->quantity(1)
        ->unitPrice(200.00)
        ->addDiscount(Discount::make()->value(20.00))
        ->addDiscount(Discount::make()->value(10.00));

    expect($item->getTotal())->toBe(170.0);
});

it('adds multiple taxes to total', function (): void {
    $item = InvoiceItem::make()
        ->quantity(1)
        ->unitPrice(100.00)
        ->addTax(Tax::make()->rate(10)->amount(10.00))
        ->addTax(Tax::make()->rate(5)->amount(5.00));

    expect($item->getTotal())->toBe(115.0);
});

it('applies both discount and tax together', function (): void {
    $item = InvoiceItem::make()
        ->quantity(2)
        ->unitPrice(100.00)
        ->addDiscount(Discount::make()->value(30.00))
        ->addTax(Tax::make()->rate(10)->amount(17.00));

    // (2 × 100) - 30 + 17 = 187
    expect($item->getTotal())->toBe(187.0);
});

it('uses explicit total when set', function (): void {
    $item = InvoiceItem::make()->quantity(5)->unitPrice(100.00)->total(999.99);

    expect($item->getTotal())->toBe(999.99);
});

it('returns all taxes and discounts', function (): void {
    $item = InvoiceItem::make()
        ->addTax(Tax::make()->rate(10)->amount(10))
        ->addTax(Tax::make()->rate(5)->amount(5))
        ->addDiscount(Discount::make()->value(20))
        ->addDiscount(Discount::make()->value(30));

    expect($item->getTaxes())->toHaveCount(2)
        ->and($item->getDiscounts())->toHaveCount(2);
});
