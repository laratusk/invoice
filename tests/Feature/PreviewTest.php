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

it('generates browser preview', function (): void {
    $samples = [];

    // 1. Standard invoice
    $samples['Invoice'] = Invoice::make()
        ->number('INV-00042')
        ->status(InvoiceStatus::Pending)
        ->date('2026-04-08')
        ->dueDate('2026-04-22')
        ->notes('Payment via bank transfer. Please include invoice number in the reference.')
        ->brandColor('#4f46e5')
        ->symbol('$')
        ->due(1332.00)
        ->seller(
            Seller::make()
                ->name('Acme Software LLC')
                ->email('billing@acme.io')
                ->address(Address::make()->address('123 Tech Street')->city('San Francisco')->state('CA')->postcode('94105')->country('United States'))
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
        ->toSvg();

    // 2. Receipt (paid)
    $samples['Receipt'] = Invoice::make()
        ->number('RCP-0001')
        ->status(InvoiceStatus::Paid)
        ->date('2026-04-01')
        ->brandColor('#16a34a')
        ->symbol('$')
        ->paid(500)
        ->seller(Seller::make()->name('Acme LLC')->email('billing@acme.io')->address('San Francisco, CA'))
        ->buyer(Buyer::make()->name('Jane Smith')->email('jane@example.com'))
        ->paymentMethod(PaymentMethod::make()->brand('Visa')->last4('4242'))
        ->addItem(InvoiceItem::make()->name('Consulting')->description('1-hour strategy session')->quantity(1)->unitPrice(500))
        ->toSvg();

    // 3. Refund
    $samples['Refund'] = Invoice::make()
        ->number('REF-0010')
        ->status(InvoiceStatus::Refunded)
        ->date('2026-04-05')
        ->brandColor('#dc2626')
        ->symbol('$')
        ->paid(300)
        ->seller(Seller::make()->name('Acme LLC'))
        ->buyer(Buyer::make()->name('Bob Builder'))
        ->addItem(InvoiceItem::make()->name('Plugin License')->quantity(1)->unitPrice(300))
        ->toSvg();

    // 4. Full featured — discounts, taxes, custom colors
    $samples['Full Featured'] = Invoice::make()
        ->number('INV-2026-007')
        ->status(InvoiceStatus::Pending)
        ->date('2026-04-08')
        ->dueDate('2026-05-08')
        ->brandColor('#0891b2')
        ->notes('Net 30 terms. Late payments subject to 1.5% monthly interest.')
        ->symbol('$')
        ->addTax(Tax::make()->type('VAT')->rate(5)->id('TX-9900'))
        ->addDiscount(Discount::make()->name('Early Bird')->type(DiscountType::Percentage)->value(15))
        ->addDiscount(Discount::make()->name('Loyalty')->type(DiscountType::Percentage)->value(5))
        ->paymentMethod(PaymentMethod::make()->brand('Visa')->last4('2523'))
        ->seller(
            Seller::make()
                ->name('Red Studio Inc.')
                ->email('hello@redstudio.dev')
                ->address(Address::make()->address('123 Main St')->city('Dublin')->country('Ireland'))
                ->phone('+353 1 555 0177')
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
                ->unitPrice(350.00)
        )
        ->toSvg();

    // 5. Per-item taxes and discounts
    $samples['Per-Item Tax & Discount'] = Invoice::make()
        ->number('INV-0101')
        ->status(InvoiceStatus::Pending)
        ->date('2026-04-10')
        ->symbol('$')
        ->brandColor('#7c3aed')
        ->seller(Seller::make()->name('Tech Corp')->email('billing@techcorp.io'))
        ->buyer(Buyer::make()->name('Startup Inc')->email('finance@startup.io'))
        ->addItem(
            InvoiceItem::make()
                ->name('Software License — Pro')
                ->description('Annual subscription, unlimited seats')
                ->quantity(1)
                ->unitPrice(999.00)
                ->addTax(Tax::make()->type('VAT')->rate(20))
                ->addDiscount(Discount::make()->name('Launch Promo')->type(DiscountType::Percentage)->value(10))
        )
        ->addItem(
            InvoiceItem::make()
                ->name('Onboarding Package')
                ->description('Setup, training, and 30-day support')
                ->quantity(1)
                ->unitPrice(400.00)
                ->addTax(Tax::make()->type('VAT')->rate(20))
        )
        ->toSvg();

    // Build HTML
    $nav = '';
    $panels = '';
    $i = 0;

    foreach ($samples as $label => $svg) {
        $id = 'sample-'.$i;
        $active = $i === 0 ? ' active' : '';
        $nav .= sprintf("<button class=\"tab%s\" onclick=\"show('%s', this)\">%s</button>", $active, $id, $label);
        $panels .= sprintf('<div id="%s" class="panel%s">%s</div>', $id, $active, $svg);
        $i++;
    }

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>laratusk/invoice — Preview</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; min-height: 100vh; }
  header { background: #0f172a; color: #f8fafc; padding: 14px 24px; display: flex; align-items: center; gap: 12px; }
  header h1 { font-size: 15px; font-weight: 600; letter-spacing: .01em; }
  header span { font-size: 12px; color: #64748b; }
  .tabs { display: flex; gap: 4px; padding: 16px 24px 0; flex-wrap: wrap; }
  .tab { background: #e2e8f0; border: none; border-radius: 8px 8px 0 0; padding: 8px 18px; font-size: 13px; cursor: pointer; color: #475569; font-weight: 500; transition: background .15s; }
  .tab:hover { background: #cbd5e1; }
  .tab.active { background: #fff; color: #0f172a; box-shadow: 0 -1px 0 0 #e2e8f0; }
  .panels { padding: 0 24px 32px; }
  .panel { display: none; background: white; border-radius: 0 8px 8px 8px; padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
  .panel.active { display: block; }
  .panel svg { display: block; max-width: 100%; height: auto; }
</style>
</head>
<body>
<header>
  <h1>laratusk/invoice</h1>
  <span>Browser Preview</span>
</header>
<div class="tabs">{$nav}</div>
<div class="panels">{$panels}</div>
<script>
function show(id, btn) {
  document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  document.getElementById(id).classList.add('active');
  btn.classList.add('active');
}
</script>
</body>
</html>
HTML;

    $dir = __DIR__.'/../output';

    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $path = $dir.'/preview.html';
    file_put_contents($path, $html);

    expect($path)->toBeFile();

    fwrite(STDOUT, "\n  Preview → {$path}\n");
})->group('preview');
