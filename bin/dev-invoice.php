<?php

declare(strict_types=1);
use Laratusk\Invoice\Data\Buyer;
use Laratusk\Invoice\Data\Discount;
use Laratusk\Invoice\Data\InvoiceItem;
use Laratusk\Invoice\Data\PaymentMethod;
use Laratusk\Invoice\Data\Seller;
use Laratusk\Invoice\Data\Tax;
use Laratusk\Invoice\Enums\DiscountType;
use Laratusk\Invoice\Enums\InvoiceStatus;
use Laratusk\Invoice\Invoice;

/**
 * Dev preview invoice — edit freely.
 *
 * This file is watched alongside resources/views/.
 * Saving it triggers a browser reload automatically.
 *
 * To use a custom template:
 *   ->template(new \App\Invoices\MyTemplate())
 */

return Invoice::make()
    ->number('INV-00042')
    ->status(InvoiceStatus::Pending)
    ->date('2026-04-08')
    ->dueDate('2026-04-22')
    ->brandColor('#4f46e5')
    ->symbol('$')
    ->notes('Payment via bank transfer. Please include the invoice number in the reference.')
    ->seller(
        Seller::make()
            ->name('Acme Software LLC')
            ->email('billing@acme.io')
            ->address('123 Tech Street, San Francisco, CA 94105')
            ->phone('+1 (415) 555-0100')
    )
    ->buyer(
        Buyer::make()
            ->name('John Doe')
            ->email('john@example.com')
            ->address('456 Market Ave, New York, NY 10001')
            ->customFields(['PO Number' => 'PO-2026-007'])
    )
    ->addTax(Tax::make()->type('VAT')->rate(11))
    ->addDiscount(
        Discount::make()
            ->name('Early Bird')
            ->type(DiscountType::Percentage)
            ->value(10)
    )
    ->paymentMethod(PaymentMethod::make()->label('Bank Transfer'))
    ->addItem(
        InvoiceItem::make()
            ->name('Laravel Package Development')
            ->description('Custom invoice SVG/PDF package')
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
    )
    ->addItem(
        InvoiceItem::make()
            ->name('QA & Testing')
            ->description('Cross-browser and mobile testing suite')
            ->quantity(1)
            ->unitPrice(350.00)
    );
