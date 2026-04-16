<?php

declare(strict_types=1);

use Laratusk\Invoice\Data\Discount;
use Laratusk\Invoice\Data\InvoiceItem;
use Laratusk\Invoice\Data\Tax;
use Laratusk\Invoice\Enums\DiscountType;
use Laratusk\Invoice\Enums\InvoiceStatus;
use Laratusk\Invoice\Invoice;

it('resolves title from status', function (): void {
    expect(Invoice::make()->status(InvoiceStatus::Paid)->resolveTitle())->toBe('Receipt')
        ->and(Invoice::make()->status(InvoiceStatus::Refunded)->resolveTitle())->toBe('Refund')
        ->and(Invoice::make()->status(InvoiceStatus::PartialRefund)->resolveTitle())->toBe('Refund')
        ->and(Invoice::make()->status(InvoiceStatus::Disputed)->resolveTitle())->toBe('Refund')
        ->and(Invoice::make()->status(InvoiceStatus::Void)->resolveTitle())->toBe('Void Invoice')
        ->and(Invoice::make()->status(InvoiceStatus::Pending)->resolveTitle())->toBe('Invoice')
        ->and(Invoice::make()->resolveTitle())->toBe('Invoice');
});

it('accepts a custom string status', function (): void {
    $invoice = Invoice::make()->status('draft');

    expect($invoice->getStatus())->toBe('draft')
        ->and($invoice->resolveTitle())->toBe('Invoice')
        ->and($invoice->isRefunded())->toBeFalse()
        ->and($invoice->isPaid())->toBeFalse();
});

it('treats string paid as paid', function (): void {
    expect(Invoice::make()->status('paid')->isPaid())->toBeTrue();
});

it('treats string void as void', function (): void {
    expect(Invoice::make()->status('void')->isVoid())->toBeTrue();
});

it('isPaid returns true for Paid enum', function (): void {
    expect(Invoice::make()->status(InvoiceStatus::Paid)->isPaid())->toBeTrue();
});

it('isRefunded returns true for refund statuses', function (): void {
    expect(Invoice::make()->status(InvoiceStatus::Refunded)->isRefunded())->toBeTrue()
        ->and(Invoice::make()->status(InvoiceStatus::PartialRefund)->isRefunded())->toBeTrue()
        ->and(Invoice::make()->status(InvoiceStatus::Disputed)->isRefunded())->toBeTrue()
        ->and(Invoice::make()->status(InvoiceStatus::Void)->isRefunded())->toBeFalse();
});

it('isVoid returns true for Void enum', function (): void {
    expect(Invoice::make()->status(InvoiceStatus::Void)->isVoid())->toBeTrue()
        ->and(Invoice::make()->status(InvoiceStatus::Paid)->isVoid())->toBeFalse();
});

it('uses explicit title over status', function (): void {
    $invoice = Invoice::make()->status(InvoiceStatus::Paid)->title('My Custom Receipt');

    expect($invoice->resolveTitle())->toBe('My Custom Receipt');
});

it('formats money without currency set', function (): void {
    $invoice = Invoice::make();

    expect($invoice->formatMoney(1500.0))->toBe('1,500.00')
        ->and($invoice->formatMoney(-200.0))->toBe('-200.00');
});

it('parses date strings', function (): void {
    $invoice = Invoice::make()->date('2026-04-08')->dueDate('2026-04-22');

    expect($invoice->getDate()->format('F j, Y'))->toBe('April 8, 2026')
        ->and($invoice->getDueDate()->format('F j, Y'))->toBe('April 22, 2026');
});

it('chains items fluently', function (): void {
    $invoice = Invoice::make();

    expect($invoice->getItems())->toHaveCount(0);

    $invoice->addItem(InvoiceItem::make()->name('A'));
    $invoice->addItem(InvoiceItem::make()->name('B'));

    expect($invoice->getItems())->toHaveCount(2);
});

it('accumulates taxes with addTax', function (): void {
    $invoice = Invoice::make()
        ->addTax(Tax::make()->type('VAT')->rate(10))
        ->addTax(Tax::make()->type('WHT')->rate(5));

    expect($invoice->getTaxes())->toHaveCount(2)
        ->and($invoice->getTaxes()[0]->getType())->toBe('VAT')
        ->and($invoice->getTaxes()[1]->getType())->toBe('WHT');
});

it('accumulates discounts with addDiscount', function (): void {
    $invoice = Invoice::make()
        ->addDiscount(Discount::make()->name('Promo')->value(50))
        ->addDiscount(Discount::make()->name('Loyalty')->value(30));

    expect($invoice->getDiscounts())->toHaveCount(2)
        ->and($invoice->getDiscounts()[0]->getName())->toBe('Promo')
        ->and($invoice->getDiscounts()[1]->getName())->toBe('Loyalty');
});

it('returns default brand color', function (): void {
    expect(Invoice::make()->getBrandColor())->toBe('#008080');
});

it('overrides brand color', function (): void {
    expect(Invoice::make()->brandColor('#ff6600')->getBrandColor())->toBe('#ff6600');
});

it('computes subtotal as sum of qty times unit price', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->quantity(2)->unitPrice(100.0))
        ->addItem(InvoiceItem::make()->quantity(3)->unitPrice(50.0));

    expect($invoice->getSubtotal())->toBe(350.0);
});

it('returns zero subtotal with no items', function (): void {
    expect(Invoice::make()->getSubtotal())->toBe(0.0);
});

it('computes percentage discount against subtotal', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->quantity(1)->unitPrice(1000.0))
        ->addDiscount(Discount::make()->type(DiscountType::Percentage)->value(10));

    expect($invoice->getTotalDiscount())->toBe(100.0);
});

it('computes fixed discount from amount', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->quantity(1)->unitPrice(1000.0))
        ->addDiscount(Discount::make()->type(DiscountType::Fixed)->value(75.0));

    expect($invoice->getTotalDiscount())->toBe(75.0);
});

it('sums multiple discounts of mixed types', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->quantity(1)->unitPrice(1000.0))
        ->addDiscount(Discount::make()->type(DiscountType::Percentage)->value(10))
        ->addDiscount(Discount::make()->type(DiscountType::Fixed)->value(35.0));

    expect($invoice->getTotalDiscount())->toBe(135.0);
});

it('applies tax rate to discounted subtotal', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->quantity(1)->unitPrice(1000.0))
        ->addDiscount(Discount::make()->type(DiscountType::Percentage)->value(10))
        ->addTax(Tax::make()->rate(10));

    expect($invoice->getTotalTax())->toBe(90.0);
});

it('sums multiple tax rates', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->quantity(1)->unitPrice(1000.0))
        ->addTax(Tax::make()->rate(15))
        ->addTax(Tax::make()->rate(3));

    expect($invoice->getTotalTax())->toBe(180.0);
});

it('computes total as subtotal minus discount plus tax', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->quantity(1)->unitPrice(1000.0))
        ->addDiscount(Discount::make()->type(DiscountType::Percentage)->value(10))
        ->addTax(Tax::make()->rate(10));

    expect($invoice->getTotal())->toBe(990.0);
});

it('applies invoice discount on subtotal minus item discounts', function (): void {
    $invoice = Invoice::make()
        ->addItem(
            InvoiceItem::make()
                ->quantity(1)
                ->unitPrice(1000.0)
                ->addDiscount(Discount::make()->type(DiscountType::Percentage)->value(20))
        )
        ->addDiscount(Discount::make()->type(DiscountType::Percentage)->value(10))
        ->addTax(Tax::make()->rate(10));

    expect($invoice->getTotalItemDiscounts())->toBe(200.0)
        ->and($invoice->getTotalDiscount())->toBe(80.0)
        ->and($invoice->getTotalTax())->toBe(72.0)
        ->and($invoice->getTotal())->toBe(792.0);
});

it('computes total with no discounts or taxes', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->quantity(2)->unitPrice(150.0));

    expect($invoice->getTotal())->toBe(300.0);
});

it('validate throws when invoice has no items', function (): void {
    expect(fn () => Invoice::make()->validate())
        ->toThrow(InvalidArgumentException::class);
});

it('validate returns self when items exist', function (): void {
    $invoice = Invoice::make()->addItem(InvoiceItem::make()->name('X')->unitPrice(1));

    expect($invoice->validate())->toBe($invoice);
});

it('toSvg throws when invoice has no items', function (): void {
    expect(fn () => Invoice::make()->toSvg())
        ->toThrow(InvalidArgumentException::class);
});

it('stores and retrieves custom fields', function (): void {
    $invoice = Invoice::make()->customFields(['Ref' => 'ABC', 'PO' => '123']);

    expect($invoice->getCustomFields())->toBe(['Ref' => 'ABC', 'PO' => '123']);
});

it('bulk taxes() replaces all taxes', function (): void {
    $invoice = Invoice::make()
        ->addTax(Tax::make()->rate(5))
        ->taxes([Tax::make()->rate(10), Tax::make()->rate(20)]);

    expect($invoice->getTaxes())->toHaveCount(2)
        ->and($invoice->getTaxes()[0]->getRate())->toBe(10.0);
});

it('bulk discounts() replaces all discounts', function (): void {
    $invoice = Invoice::make()
        ->addDiscount(Discount::make()->name('old')->value(5))
        ->discounts([Discount::make()->name('new')->value(10)]);

    expect($invoice->getDiscounts())->toHaveCount(1)
        ->and($invoice->getDiscounts()[0]->getName())->toBe('new');
});

it('bulk items() replaces all items', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->name('old'))
        ->items([InvoiceItem::make()->name('new')]);

    expect($invoice->getItems())->toHaveCount(1)
        ->and($invoice->getItems()[0]->getName())->toBe('new');
});

it('groupDiscountsAs stores and retrieves label', function (): void {
    expect(Invoice::make()->groupDiscountsAs('Total Saving')->getGroupDiscountsAs())
        ->toBe('Total Saving');
});

it('groupTaxesAs stores and retrieves label', function (): void {
    expect(Invoice::make()->groupTaxesAs('VAT')->getGroupTaxesAs())
        ->toBe('VAT');
});

it('getTotalDiscountRate sums only percentage discounts', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->unitPrice(100))
        ->addDiscount(Discount::make()->type(DiscountType::Percentage)->value(10))
        ->addDiscount(Discount::make()->type(DiscountType::Percentage)->value(5))
        ->addDiscount(Discount::make()->type(DiscountType::Fixed)->value(20));

    expect($invoice->getTotalDiscountRate())->toBe(15.0);
});

it('getTotalDiscountFor calculates discount on subtotal minus item discounts', function (): void {
    $discount = Discount::make()->type(DiscountType::Percentage)->value(10);

    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->unitPrice(1000))
        ->addDiscount($discount);

    expect($invoice->getTotalDiscountFor($discount))->toBe(100.0);
});

it('getTotalTaxFor calculates tax on tax base', function (): void {
    $tax = Tax::make()->rate(10);

    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->unitPrice(1000))
        ->addDiscount(Discount::make()->type(DiscountType::Fixed)->value(100))
        ->addTax($tax);

    expect($invoice->getTotalTaxFor($tax))->toBe(90.0);
});

it('getPaid returns explicit paid amount when set', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->unitPrice(500))
        ->paid(250.0);

    expect($invoice->getPaid())->toBe(250.0);
});

it('getDue returns explicit due amount when set', function (): void {
    $invoice = Invoice::make()
        ->addItem(InvoiceItem::make()->unitPrice(500))
        ->due(300.0);

    expect($invoice->getDue())->toBe(300.0);
});

it('getPaid falls back to total when not set', function (): void {
    $invoice = Invoice::make()->addItem(InvoiceItem::make()->unitPrice(500));

    expect($invoice->getPaid())->toBe(500.0);
});

it('getSymbol returns set symbol', function (): void {
    expect(Invoice::make()->symbol('€')->getSymbol())->toBe('€');
});

it('getSymbol returns null when not set', function (): void {
    expect(Invoice::make()->getSymbol())->toBeNull();
});

it('getCurrency returns set currency', function (): void {
    expect(Invoice::make()->currency('EUR')->getCurrency())->toBe('EUR');
});

it('formats money with currency prefix when no symbol', function (): void {
    $invoice = Invoice::make()->currency('EUR');

    expect($invoice->formatMoney(1500.0))->toBe('EUR 1,500.00');
});

it('notes stores and retrieves value', function (): void {
    expect(Invoice::make()->notes('Pay within 30 days')->getNotes())
        ->toBe('Pay within 30 days');
});

it('getTotalTaxRate sums all tax rates', function (): void {
    $invoice = Invoice::make()
        ->addTax(Tax::make()->rate(15))
        ->addTax(Tax::make()->rate(5));

    expect($invoice->getTotalTaxRate())->toBe(20.0);
});
