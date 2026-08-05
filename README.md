# laratusk/invoice

Laravel invoice generator. Builds invoices, receipts, and refund documents from a fluent PHP API and renders them as pixel-perfect SVG or PDF — no HTML, no headless browser, no external service.

```php
$svg = Invoice::make()
    ->number('INV-0042')
    ->seller(Seller::make()->name('Acme LLC')->email('billing@acme.io'))
    ->buyer(Buyer::make()->name('John Doe')->email('john@example.com'))
    ->addItem(InvoiceItem::make()->name('Laravel Development')->quantity(1)->unitPrice(800.00))
    ->addTax(Tax::make()->type('VAT')->rate(20))
    ->symbol('$')
    ->toSvg();
```

## Requirements

- PHP 8.2+
- Laravel 11, 12 or 13
- [`laratusk/larasvg`](https://github.com/laratusk/larasvg) (PDF conversion)

## Installation

```bash
composer require laratusk/invoice
```

Publish the config (optional):

```bash
php artisan vendor:publish --tag=invoice-config
```

## Basic Usage

```php
use Laratusk\Invoice\Invoice;
use Laratusk\Invoice\Data\Buyer;
use Laratusk\Invoice\Data\InvoiceItem;
use Laratusk\Invoice\Data\Seller;
use Laratusk\Invoice\Data\Tax;
use Laratusk\Invoice\Enums\InvoiceStatus;

$invoice = Invoice::make()
    ->number('INV-0042')
    ->status(InvoiceStatus::Pending)
    ->date('2026-04-08')
    ->dueDate('2026-05-08')
    ->symbol('$')
    ->seller(Seller::make()->name('Acme LLC')->email('billing@acme.io'))
    ->buyer(Buyer::make()->name('John Doe')->email('john@example.com'))
    ->addItem(
        InvoiceItem::make()
            ->name('Laravel Development')
            ->quantity(1)
            ->unitPrice(800.00)
    )
    ->addTax(Tax::make()->type('VAT')->rate(20));

// Render
$svg = $invoice->toSvg();
$pdf = $invoice->toPdf();

// Download via HTTP response
return $invoice->downloadPdf();           // attachment
return $invoice->streamPdf();             // inline (browser preview)
return $invoice->downloadSvg();

// Save to disk
$invoice->savePdf('s3', 'invoices/INV-0042.pdf');
$invoice->saveSvg('local', 'invoices/INV-0042.svg');
```

The `Invoice` facade is also available:

```php
use Laratusk\Invoice\Facades\Invoice;

$svg = Invoice::make()->number('INV-0042')-> /* ... */ ->toSvg();
```

## Document Type

The document title is resolved automatically from the status:

| Status | Title |
|---|---|
| `Draft` | Draft Invoice |
| `Pending` (default) | Invoice |
| `Paid` | Receipt |
| `Refunded` / `PartialRefund` / `Disputed` | Refund |
| `Void` | Void Invoice |

Override at any time:

```php
Invoice::make()->title('Proforma Invoice');
```

All statuses:

```php
use Laratusk\Invoice\Enums\InvoiceStatus;

InvoiceStatus::Draft
InvoiceStatus::Pending
InvoiceStatus::Paid
InvoiceStatus::Refunded
InvoiceStatus::PartialRefund
InvoiceStatus::Disputed
InvoiceStatus::Void
```

Custom string statuses are also accepted:

```php
Invoice::make()->status('sent');
Invoice::make()->status('overdue');
```

String statuses resolve to the `Invoice` title by default. Use `->title()` to override.

### Status helpers

```php
$invoice->isPaid();       // true for InvoiceStatus::Paid or string 'paid'
$invoice->isRefunded();   // true for Refunded, PartialRefund, Disputed
$invoice->isVoid();       // true for InvoiceStatus::Void or string 'void'
```

## Seller & Buyer

```php
use Laratusk\Invoice\Data\Address;
use Laratusk\Invoice\Data\Buyer;
use Laratusk\Invoice\Data\Seller;

$seller = Seller::make()
    ->name('Acme Software LLC')
    ->email('billing@acme.io')
    ->phone('+1 (415) 555-0100')
    ->address(
        Address::make()
            ->address('123 Tech Street')
            ->city('San Francisco')
            ->state('CA')
            ->postcode('94105')
            ->country('United States')
    )
    ->customFields(['VAT ID' => 'US123456789']);

// Plain string address also accepted
$buyer = Buyer::make()
    ->name('Jane Smith')
    ->email('jane@example.com')
    ->address('456 Market Ave, New York, NY 10001')
    ->customFields(['PO Number' => 'PO-2026-555']);
```

## Line Items

```php
use Laratusk\Invoice\Data\InvoiceItem;

$item = InvoiceItem::make()
    ->name('Frontend Development')
    ->description('React + Tailwind implementation')       // shown as subtitle in the table
    ->extraDescription('Figma handoff included')           // third line, lighter
    ->quantity(3)
    ->unitPrice(400.00);
```

Pass all items at once with `->items([...])`, or accumulate with `->addItem(...)`.

### Override the computed total

When a line item total is set explicitly it is used as-is — discounts and taxes on that item are ignored for calculation purposes but still displayed in the table:

```php
InvoiceItem::make()->name('Custom line')->total(999.00);
```

## Taxes

Taxes can be applied at **invoice level** or **per item**. They are calculated on the tax base (subtotal minus all discounts).

```php
use Laratusk\Invoice\Data\Tax;

// Named constructors (recommended)
Tax::percentage('VAT', 20)
Tax::fixed('Stamp Duty', 15.00)

// Fluent builder
Tax::make()->type('VAT')->rate(20)
Tax::make()->type('Stamp Duty')->amount(15.00)

// With a display ID
Tax::make()->type('VAT')->rate(20)->id('VAT-REG-001')
```

```php
// Invoice-level
$invoice->addTax(Tax::percentage('VAT', 20));
$invoice->taxes([...]);  // replace all

// Per-item
$item->addTax(Tax::percentage('VAT', 20));
```

### Grouping taxes

Display all taxes as a single summary line instead of listing each:

```php
$invoice->groupTaxesAs('Tax');              // default label
$invoice->groupTaxesAs('VAT (20%)');        // custom label
```

## Discounts

Discounts can be **percentage** or **fixed amount**, and applied at **invoice level** or **per item**.

```php
use Laratusk\Invoice\Data\Discount;
use Laratusk\Invoice\Enums\DiscountType;

// Named constructors (recommended)
Discount::percentage('Early Bird', 15)
Discount::fixed('Promo Code', 35.00)

// Fluent builder
Discount::make()->name('Early Bird')->type(DiscountType::Percentage)->value(15)
Discount::make()->name('Promo Code')->type(DiscountType::Fixed)->value(35.00)
```

```php
// Invoice-level
$invoice->addDiscount(Discount::percentage('Loyalty', 10));

// Per-item
$item->addDiscount(Discount::fixed('Beta Promo', 20));
```

### Grouping discounts

```php
$invoice->groupDiscountsAs('Discount');     // default label
$invoice->groupDiscountsAs('Total Saving'); // custom label
```

### Calculation order

```
Subtotal         = Σ (quantity × unitPrice)
Item discounts   subtracted per-line before the item total is shown
Invoice discounts applied on: subtotal − item discounts
Tax base         = subtotal − item discounts − invoice discounts
Tax total        = Σ taxes applied to tax base
Total            = tax base + tax total
```

## Currency & Formatting

```php
$invoice
    ->symbol('$')           // prefix: $1,200.00
    ->currency('USD')       // prefix when no symbol: USD 1,200.00
    ->decimals(2);          // default: 2
```

Symbol takes precedence over currency code.

## Paid & Due Amounts

By default `getPaid()` and `getDue()` return the computed total. Override them when the amounts differ from the calculated total — for example when recording a partial payment or a manually adjusted due:

```php
$invoice
    ->paid(450.00)   // amount already collected
    ->due(550.00);   // remaining balance
```

## Payment Method

```php
use Laratusk\Invoice\Data\PaymentMethod;

// Card with masked number
PaymentMethod::make()->brand('Visa')->last4('4242')
// Displays: "Visa •••• 4242"

// Custom label
PaymentMethod::make()->label('Bank Transfer')

// Type only
PaymentMethod::make()->type('SEPA Direct Debit')
```

## Appearance

```php
$invoice
    ->brandColor('#4f46e5')          // accent color used for the title and header
    ->logo('/path/to/logo.png');     // embedded as base64 data URI
```

Global defaults in `config/invoice.php`:

```env
INVOICE_BRAND_COLOR="#008080"
INVOICE_LOGO="/path/to/logo.png"
```

## Notes & Custom Fields

```php
$invoice->notes('Net 30 terms. Late payments subject to 1.5% monthly interest.');

// Arbitrary key-value pairs available to templates
$invoice->customFields(['Project' => 'PROJ-007', 'Contract' => 'CT-2026']);
```

## Templates

### DefaultTemplate

Clean, general-purpose layout. Used automatically when no template is specified.

Column headers can be overridden via constructor — useful for non-English invoices:

```php
use Laratusk\Invoice\Templates\DefaultTemplate;

$invoice->template(new DefaultTemplate(
    descriptionLabel: 'Beschreibung',
    qtyLabel:         'Menge',
    unitPriceLabel:   'Einzelpreis',
    discountLabel:    'Rabatt',
    taxLabel:         'MwSt',
    amountLabel:      'Betrag',
));
```

All parameters are optional — only pass what you want to override.

### Custom templates

Implement `TemplateInterface` and extend `AbstractTemplate`:

```php
use Laratusk\Invoice\Templates\AbstractTemplate;
use Laratusk\Invoice\Layout\LayoutContext;

class WideTemplate extends AbstractTemplate
{
    protected function view(): string
    {
        return 'my-app::invoices.wide';
    }

    // Optional: override page geometry
    protected function makeLayoutContext(): LayoutContext
    {
        return new LayoutContext(842, 30); // A4 landscape, 30pt margin
    }

    // Optional: inject extra variables into the view
    protected function layout(\Laratusk\Invoice\Invoice $invoice): array
    {
        return [
            ...$this->baseVariables($invoice),
            'accentLight' => '#e0e7ff',
        ];
    }
}
```

```php
$invoice->template(new WideTemplate());
```

Or set as the global default in `config/invoice.php`:

```php
'template' => \App\Invoices\WideTemplate::class,
```

### Blade components

Templates are built with a set of SVG Blade components registered under the `x-invoice::` prefix. All coordinates are managed automatically by `LayoutContext` — you never set `x`/`y` by hand.

| Component | Purpose |
|---|---|
| `<x-invoice::page>` | SVG root, sets page dimensions |
| `<x-invoice::row>` | Horizontal row — children rendered side by side |
| `<x-invoice::col width="50%">` | Column within a row |
| `<x-invoice::text>` | Wrapped, styled text block |
| `<x-invoice::key-value>` | Label + right-aligned value on one line |
| `<x-invoice::table>` | Table with header row |
| `<x-invoice::table-row>` | Data row inside a table |
| `<x-invoice::cell>` | Cell inside a table row |
| `<x-invoice::divider>` | Horizontal rule |
| `<x-invoice::spacer>` | Vertical whitespace |
| `<x-invoice::image>` | Embedded image (base64) |
| `<x-invoice::rect>` | Styled rectangle / background block |

Example custom template:

```blade
<x-invoice::page size="A4" :margin="40">

    <x-invoice::row>
        <x-invoice::col width="60%">
            <x-invoice::text :size="24" :bold="true" :color="$invoice->getBrandColor()" :mb="8">
                {{ $invoice->resolveTitle() }}
            </x-invoice::text>
            <x-invoice::key-value label="Number" :value="$invoice->getNumber()" :size="9"/>
        </x-invoice::col>
        <x-invoice::col width="40%" align="right">
            <x-invoice::image :src="$invoice->getLogo()" :height="44"/>
        </x-invoice::col>
    </x-invoice::row>

    <x-invoice::spacer :height="20"/>
    <x-invoice::divider/>

    {{-- items table, summary, notes ... --}}

</x-invoice::page>
```

Publish the built-in templates as a starting point:

```bash
php artisan vendor:publish --tag=invoice-views
```

## Paper Size

| Size | Width | Height |
|---|---|---|
| `A4` (default) | 595 pt | 842 pt |
| `Letter` | 612 pt | 792 pt |
| `Legal` | 612 pt | 1008 pt |

Custom templates can pass a different size to `<x-invoice::page size="Letter">`.

## Configuration Reference

```php
// config/invoice.php
return [
    'template'    => \Laratusk\Invoice\Templates\DefaultTemplate::class,
    'brand_color' => env('INVOICE_BRAND_COLOR', '#008080'),
    'logo'        => env('INVOICE_LOGO', null),
    'date_format' => 'F j, Y',
];
```

## PDF Conversion

PDF output requires one of the following converters to be installed on the system:

| Converter | Install |
|---|---|
| **cairosvg** (recommended) | `pip install cairosvg` |
| **Inkscape** | `brew install inkscape` |
| **rsvg-convert** | `brew install librsvg` |

`laratusk/larasvg` automatically detects whichever is available. If none is found, `toPdf()` throws a `RuntimeException`.

SVG output (`toSvg()`, `downloadSvg()`, `saveSvg()`) works without any converter.

## Development

```bash
composer test              # run test suite
composer test:coverage     # with coverage (min 80%)
composer preview           # generate sample invoices and open in browser
composer quality           # rector + pint + phpstan + tests
```

### Live preview dev server

Start a local server with live-reloading template preview:

```bash
composer dev
# or with a custom port:
php bin/dev.php 8080
```

The browser opens automatically at `http://localhost:9876`. Any change to a file in `resources/views/` triggers an instant reload.

To customise the preview invoice (change data, switch template, etc.) edit `bin/dev-invoice.php`:

```php
// bin/dev-invoice.php
return \Laratusk\Invoice\Invoice::make()
    ->template(new \Laratusk\Invoice\Templates\StripeTemplate())
    ->number('INV-001')
    // ...
```

## Credits

Built on top of [GafarZade98/LaraInvoice](https://github.com/GafarZade98/LaraInvoice) by [Gafar Zade](https://github.com/GafarZade98).

## License

MIT
