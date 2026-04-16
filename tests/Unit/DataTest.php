<?php

declare(strict_types=1);

use Laratusk\Invoice\Data\Address;
use Laratusk\Invoice\Data\Buyer;
use Laratusk\Invoice\Data\Discount;
use Laratusk\Invoice\Data\InvoiceItem;
use Laratusk\Invoice\Data\PaymentMethod;
use Laratusk\Invoice\Data\Seller;
use Laratusk\Invoice\Data\Tax;
use Laratusk\Invoice\Enums\DiscountType;

// ── Tax ──────────────────────────────────────────────────────────────────────

it('Tax::percentage creates a percentage tax', function (): void {
    $tax = Tax::percentage('VAT', 20);

    expect($tax->getType())->toBe('VAT')
        ->and($tax->getRate())->toBe(20.0)
        ->and($tax->isPercentage())->toBeTrue();
});

it('Tax::fixed creates a fixed amount tax', function (): void {
    $tax = Tax::fixed('Stamp Duty', 15.00);

    expect($tax->getType())->toBe('Stamp Duty')
        ->and($tax->getAmount())->toBe(15.0)
        ->and($tax->isPercentage())->toBeFalse();
});

it('Tax::calculate returns percentage of base', function (): void {
    expect(Tax::percentage('VAT', 10)->calculate(500.0))->toBe(50.0);
});

it('Tax::calculate returns fixed amount regardless of base', function (): void {
    expect(Tax::fixed('Levy', 25.0)->calculate(999.0))->toBe(25.0);
});

it('Tax stores optional id', function (): void {
    $tax = Tax::make()->type('VAT')->rate(20)->id('VAT-001');

    expect($tax->getId())->toBe('VAT-001');
});

it('Tax returns null id when not set', function (): void {
    expect(Tax::make()->getId())->toBeNull();
});

it('Tax rate zero is not a percentage', function (): void {
    expect(Tax::make()->rate(0)->isPercentage())->toBeFalse();
});

// ── Discount ─────────────────────────────────────────────────────────────────

it('Discount::percentage creates a percentage discount', function (): void {
    $d = Discount::percentage('Early Bird', 15);

    expect($d->getName())->toBe('Early Bird')
        ->and($d->getValue())->toBe(15.0)
        ->and($d->isPercentage())->toBeTrue()
        ->and($d->getType())->toBe(DiscountType::Percentage);
});

it('Discount::fixed creates a fixed discount', function (): void {
    $d = Discount::fixed('Promo', 35.0);

    expect($d->getName())->toBe('Promo')
        ->and($d->getValue())->toBe(35.0)
        ->and($d->isPercentage())->toBeFalse()
        ->and($d->getType())->toBe(DiscountType::Fixed);
});

it('Discount::calculate returns percentage of base', function (): void {
    expect(Discount::percentage('D', 20)->calculate(200.0))->toBe(40.0);
});

it('Discount::calculate returns fixed value regardless of base', function (): void {
    expect(Discount::fixed('D', 30.0)->calculate(9999.0))->toBe(30.0);
});

// ── PaymentMethod ─────────────────────────────────────────────────────────────

it('PaymentMethod label returns explicit label', function (): void {
    expect(PaymentMethod::make()->label('Bank Transfer')->getLabel())->toBe('Bank Transfer');
});

it('PaymentMethod label formats brand and last4', function (): void {
    expect(PaymentMethod::make()->brand('Visa')->last4('4242')->getLabel())->toBe('Visa •••• 4242');
});

it('PaymentMethod label falls back to type', function (): void {
    expect(PaymentMethod::make()->type('SEPA')->getLabel())->toBe('SEPA');
});

it('PaymentMethod label is empty string when nothing set', function (): void {
    expect(PaymentMethod::make()->getLabel())->toBe('');
});

it('PaymentMethod getters return correct values', function (): void {
    $pm = PaymentMethod::make()->type('Card')->brand('Mastercard')->last4('1111')->label('Custom');

    expect($pm->getType())->toBe('Card')
        ->and($pm->getBrand())->toBe('Mastercard')
        ->and($pm->getLast4())->toBe('1111');
});

it('PaymentMethod last4 accepts int', function (): void {
    expect(PaymentMethod::make()->last4(9999)->getLast4())->toBe('9999');
});

// ── Address ───────────────────────────────────────────────────────────────────

it('Address toLines returns only non-empty fields', function (): void {
    $a = Address::make()->address('123 Main St')->city('Dublin')->country('Ireland');

    expect($a->toLines())->toBe(['123 Main St', 'Dublin', 'Ireland']);
});

it('Address toLines combines city state postcode on one line', function (): void {
    $a = Address::make()->city('San Francisco')->state('CA')->postcode('94105');

    expect($a->toLines())->toBe(['San Francisco, CA, 94105']);
});

it('Address toLines returns empty array when nothing set', function (): void {
    expect(Address::make()->toLines())->toBe([]);
});

it('Address getters return null when not set', function (): void {
    $a = Address::make();

    expect($a->getAddress())->toBeNull()
        ->and($a->getCity())->toBeNull()
        ->and($a->getState())->toBeNull()
        ->and($a->getCountry())->toBeNull()
        ->and($a->getPostcode())->toBeNull();
});

// ── Buyer ─────────────────────────────────────────────────────────────────────

it('Buyer returns null from getName when empty', function (): void {
    expect(Buyer::make()->getName())->toBeNull();
});

it('Buyer getPhone returns null when not set', function (): void {
    expect(Buyer::make()->getPhone())->toBeNull();
});

it('Buyer getPhone returns value when set', function (): void {
    expect(Buyer::make()->phone('+1 555 000')->getPhone())->toBe('+1 555 000');
});

it('Buyer accepts plain string address', function (): void {
    $buyer = Buyer::make()->address('123 Main St');

    expect($buyer->getAddress())->not->toBeNull()
        ->and($buyer->getAddress()->toLines())->toContain('123 Main St');
});

it('Buyer getCustomField returns value for existing key', function (): void {
    $buyer = Buyer::make()->customFields(['PO' => 'PO-001']);

    expect($buyer->getCustomField('PO'))->toBe('PO-001');
});

it('Buyer getCustomField returns null for missing key', function (): void {
    expect(Buyer::make()->getCustomField('missing'))->toBeNull();
});

it('Buyer getCustomFields returns all fields', function (): void {
    $buyer = Buyer::make()->customFields(['A' => '1', 'B' => '2']);

    expect($buyer->getCustomFields())->toBe(['A' => '1', 'B' => '2']);
});

// ── Seller ────────────────────────────────────────────────────────────────────

it('Seller getPhone returns null when not set', function (): void {
    expect(Seller::make()->getPhone())->toBeNull();
});

it('Seller getPhone returns value when set', function (): void {
    expect(Seller::make()->phone('+44 20 0000')->getPhone())->toBe('+44 20 0000');
});

it('Seller getCustomFields returns all fields', function (): void {
    $seller = Seller::make()->customFields(['VAT ID' => 'IE123']);

    expect($seller->getCustomFields())->toBe(['VAT ID' => 'IE123']);
});

it('Seller getCustomField returns value for existing key', function (): void {
    expect(Seller::make()->customFields(['K' => 'V'])->getCustomField('K'))->toBe('V');
});

it('Seller getCustomField returns null for missing key', function (): void {
    expect(Seller::make()->getCustomField('nope'))->toBeNull();
});

// ── InvoiceItem ───────────────────────────────────────────────────────────────

it('InvoiceItem getExtraDescription returns empty string by default', function (): void {
    expect(InvoiceItem::make()->getExtraDescription())->toBe('');
});

it('InvoiceItem getExtraDescription returns set value', function (): void {
    expect(InvoiceItem::make()->extraDescription('Note')->getExtraDescription())->toBe('Note');
});

it('InvoiceItem taxes() replaces all taxes', function (): void {
    $item = InvoiceItem::make()
        ->addTax(Tax::make()->rate(5))
        ->taxes([Tax::make()->rate(10), Tax::make()->rate(20)]);

    expect($item->getTaxes())->toHaveCount(2)
        ->and($item->getTaxes()[0]->getRate())->toBe(10.0);
});

it('InvoiceItem discounts() replaces all discounts', function (): void {
    $item = InvoiceItem::make()
        ->addDiscount(Discount::fixed('old', 10))
        ->discounts([Discount::fixed('new', 50)]);

    expect($item->getDiscounts())->toHaveCount(1)
        ->and($item->getDiscounts()[0]->getName())->toBe('new');
});
