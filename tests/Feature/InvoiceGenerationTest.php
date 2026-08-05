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
use Laratusk\Invoice\Enums\InvoiceStatus;
use Laratusk\Invoice\Invoice;
use Laratusk\Invoice\Templates\DefaultTemplate;

function buildSampleInvoice(): Invoice
{
    return Invoice::make()
        ->number('INV-00042')
        ->status(InvoiceStatus::Pending)
        ->date('2026-04-08')
        ->dueDate('2026-04-22')
        ->notes('Payment via bank transfer. Please include invoice number in the reference.')
        ->brandColor('#4f46e5')
        ->symbol('$')
        ->paid(0)
        ->due(1332.00)
        ->seller(
            Seller::make()
                ->name('Acme Software LLC')
                ->email('billing@acme.io')
                ->address('123 Tech Street, San Francisco, CA 94105')
                ->phone('+1 (415) 555-0100')
                ->customFields(['VAT ID' => 'US123456789'])
        )
        ->buyer(
            Buyer::make()
                ->name('John Doe')
                ->email('john@example.com')
                ->address('456 Market Ave, New York, NY 10001')
                ->phone('+1 (212) 555-0199')
        )
        ->addTax(Tax::make()->type('VAT')->rate(11)->id('VAT-2026-001'))
        ->paymentMethod(PaymentMethod::make()->label('Bank Transfer'))
        ->addItem(
            InvoiceItem::make()
                ->name('Laravel Package Development')
                ->description('Custom LaraInvoice SVG/PDF package')
                ->quantity(1)
                ->unitPrice(800.00)
        )
        ->addItem(
            InvoiceItem::make()
                ->name('API Integration')
                ->description('REST API wiring and authentication layer')
                ->extraDescription('Includes Postman collection')
                ->quantity(2)
                ->unitPrice(200.00)
        );
}

it('generates valid svg output', function (): void {
    $svg = buildSampleInvoice()->toSvg();

    expect($svg)
        ->toContain('<svg')
        ->toContain('</svg>')
        ->toContain('INV-00042')
        ->toContain('Acme Software LLC')
        ->toContain('John Doe');
});

it('saves svg to disk and is viewable', function (): void {
    $path = $this->outputPath('sample-invoice.svg');

    $svg = buildSampleInvoice()->toSvg();
    file_put_contents($path, $svg);

    expect($path)->toBeFile()
        ->and(filesize($path))->toBeGreaterThan(1000);

    fwrite(STDOUT, "\n  SVG saved → {$path}\n");
});

it('renders paid invoice as receipt', function (): void {
    $svg = Invoice::make()
        ->number('RCP-0001')
        ->status(InvoiceStatus::Paid)
        ->date('2026-04-01')
        ->symbol('$')
        ->paid(500)
        ->seller(Seller::make()->name('Acme LLC'))
        ->buyer(Buyer::make()->name('Jane Smith'))
        ->addItem(InvoiceItem::make()->name('Consulting')->quantity(1)->unitPrice(500))
        ->toSvg();

    expect($svg)->toContain('Receipt');
});

it('saves paid invoice svg', function (): void {
    $path = $this->outputPath('receipt.svg');

    $svg = Invoice::make()
        ->number('RCP-0001')
        ->status(InvoiceStatus::Paid)
        ->date('2026-04-01')
        ->brandColor('#16a34a')
        ->symbol('$')
        ->paid(500)
        ->seller(Seller::make()->name('Acme LLC')->email('billing@acme.io')->address('San Francisco, CA'))
        ->buyer(Buyer::make()->name('Jane Smith')->email('jane@example.com'))
        ->addItem(InvoiceItem::make()->name('Consulting')->description('1-hour strategy session')->quantity(1)->unitPrice(500))
        ->toSvg();

    file_put_contents($path, $svg);

    expect($path)->toBeFile();

    fwrite(STDOUT, "\n  SVG saved → {$path}\n");
});

it('renders refunded invoice', function (): void {
    $svg = Invoice::make()
        ->number('REF-0010')
        ->status(InvoiceStatus::Refunded)
        ->date('2026-04-05')
        ->symbol('$')
        ->paid(300)
        ->seller(Seller::make()->name('Acme LLC'))
        ->buyer(Buyer::make()->name('Bob Builder'))
        ->addItem(InvoiceItem::make()->name('Plugin License')->quantity(1)->unitPrice(300))
        ->toSvg();

    expect($svg)
        ->toContain('Refund')
        ->toContain('Refund instructions');
});

it('renders multiple discounts in summary', function (): void {
    $svg = Invoice::make()
        ->number('INV-0099')
        ->status(InvoiceStatus::Pending)
        ->symbol('$')
        ->due(865)
        ->seller(Seller::make()->name('Acme LLC'))
        ->buyer(Buyer::make()->name('Buyer Co'))
        ->addDiscount(Discount::make()->name('Loyalty Discount')->type(DiscountType::Percentage)->value(10))
        ->addDiscount(Discount::make()->name('Promo Code')->type(DiscountType::Fixed)->value(35))
        ->addItem(InvoiceItem::make()->name('Service')->quantity(1)->unitPrice(1000))
        ->toSvg();

    expect($svg)
        ->toContain('Loyalty Discount')
        ->toContain('Promo Code')
        ->toContain('10%');
});

it('renders multiple taxes in summary and item column', function (): void {
    $svg = Invoice::make()
        ->number('INV-0100')
        ->status(InvoiceStatus::Pending)
        ->symbol('$')
        ->due(1180)
        ->addTax(Tax::make()->type('VAT')->rate(15))
        ->addTax(Tax::make()->type('WHT')->rate(3))
        ->seller(Seller::make()->name('Acme LLC'))
        ->buyer(Buyer::make()->name('Buyer Co'))
        ->addItem(InvoiceItem::make()->name('Hosting')->quantity(1)->unitPrice(1000))
        ->toSvg();

    expect($svg)
        ->toContain('VAT')
        ->toContain('WHT')
        ->toContain('15%')
        ->toContain('3%');
});

it('renders custom column labels in DefaultTemplate', function (): void {
    $svg = Invoice::make()
        ->template(new DefaultTemplate(
            descriptionLabel: 'Beschreibung',
            qtyLabel: 'Menge',
            unitPriceLabel: 'Einzelpreis',
            amountLabel: 'Betrag',
        ))
        ->seller(Seller::make()->name('Acme'))
        ->buyer(Buyer::make()->name('Client'))
        ->addItem(InvoiceItem::make()->name('Service')->quantity(1)->unitPrice(500))
        ->toSvg();

    expect($svg)
        ->toContain('Beschreibung')
        ->toContain('Menge')
        ->toContain('Einzelpreis')
        ->toContain('Betrag')
        ->not->toContain('Description')
        ->not->toContain('Amount');
});

it('renders invoice level custom fields in meta section', function (): void {
    $svg = Invoice::make()
        ->number('INV-CF-001')
        ->customFields(['Contract' => 'CT-2026', 'Project' => 'PROJ-007'])
        ->seller(Seller::make()->name('Acme LLC'))
        ->buyer(Buyer::make()->name('Client'))
        ->addItem(InvoiceItem::make()->name('Service')->quantity(1)->unitPrice(500))
        ->toSvg();

    expect($svg)
        ->toContain('Contract')
        ->toContain('CT-2026')
        ->toContain('Project')
        ->toContain('PROJ-007');
});

it('supports per item taxes and discounts', function (): void {
    $svg = Invoice::make()
        ->number('INV-0101')
        ->status(InvoiceStatus::Pending)
        ->symbol('$')
        ->seller(Seller::make()->name('Acme LLC'))
        ->buyer(Buyer::make()->name('Buyer Co'))
        ->addItem(
            InvoiceItem::make()
                ->name('Software License')
                ->quantity(1)
                ->unitPrice(500)
                ->addTax(Tax::make()->type('VAT')->rate(10)->amount(50))
                ->addDiscount(Discount::make()->name('Beta Discount')->type(DiscountType::Fixed)->value(10))
        )
        ->toSvg();

    expect($svg)
        ->toContain('Software License')
        ->toContain('10%');
});

it('saves full featured invoice', function (): void {
    $path = $this->outputPath('full-invoice.svg');

    $svg = Invoice::make()
        ->number('INV-2026-007')
        ->status(InvoiceStatus::Paid)
        ->date('2026-04-08')
        ->dueDate('2026-05-08')
        ->brandColor('#dc2626')
        ->notes('Net 30 terms. Late payments subject to 1.5% monthly interest.')
        ->symbol('$')
        ->addTax(Tax::make()->type('VAT')->rate(5)->id('TX-9900'))
        ->addDiscount(Discount::make()->name('Early Bird')->type(DiscountType::Percentage)->value(15))
        ->addDiscount(Discount::make()->name('Loyalty')->type(DiscountType::Percentage)->value(20))
        ->paymentMethod(PaymentMethod::make()->last4('2523')->brand('visa')->label('Wire Transfer'))
        ->seller(
            Seller::make()
                ->name('Red Studio Inc.')
                ->email('hello@redstudio.dev')
                ->address(Address::make()->country('Ireland')->address('123 Main St, Dublin 2')->city('Dublin'))
                ->phone('+1 (512) 555-0177')
        )
        ->buyer(
            Buyer::make()
                ->name('Global Ventures Ltd')
                ->email('ap@globalventures.com')
                ->address('1 Corporate Plaza, Chicago, IL 60601')
                ->customFields(['PO Number' => 'PO-2026-555'])
        )
        ->addItem(
            InvoiceItem::make()
                ->name('UX Design — Phase 1')
                ->description('Wireframes, user flows, and prototype')
                ->quantity(1)
                ->unitPrice(1500.00)
        )
        ->addItem(
            InvoiceItem::make()
                ->name('Frontend Development')
                ->description('React + Tailwind implementation')
                ->extraDescription('Figma handoff + 2 revision rounds included')
                ->quantity(3)
                ->unitPrice(400.00)
        )
        ->addItem(
            InvoiceItem::make()
                ->name('QA Testing')
                ->description('Cross-browser + mobile testing')
                ->quantity(1)
                ->unitPrice(-300.00)
        )
        ->toSvg();

    file_put_contents($path, $svg);

    expect($path)->toBeFile();

    fwrite(STDOUT, "\n  SVG saved → {$path}\n");
});
