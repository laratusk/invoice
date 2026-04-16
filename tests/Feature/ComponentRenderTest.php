<?php

declare(strict_types=1);

use Laratusk\Invoice\Data\InvoiceItem;
use Laratusk\Invoice\Data\Seller;
use Laratusk\Invoice\Invoice;
use Laratusk\Invoice\Layout\LayoutContext;
use Laratusk\Invoice\Templates\AbstractTemplate;

// ── Image component ───────────────────────────────────────────────────────────

it('renders invoice with image logo when path does not exist', function (): void {
    $svg = Invoice::make()
        ->logo('/non/existent/logo.png')
        ->seller(Seller::make()->name('Acme'))
        ->addItem(InvoiceItem::make()->name('Item')->unitPrice(100))
        ->toSvg();

    // Logo is silently skipped — SVG still renders correctly
    expect($svg)->toContain('<svg')
        ->and($svg)->not->toContain('data:image');
});

it('renders invoice without logo when none set', function (): void {
    $svg = Invoice::make()
        ->seller(Seller::make()->name('Acme'))
        ->addItem(InvoiceItem::make()->name('Item')->unitPrice(100))
        ->toSvg();

    expect($svg)->toContain('<svg')
        ->and($svg)->not->toContain('data:image');
});

// ── Rect component ────────────────────────────────────────────────────────────

it('renders invoice that uses a status badge (Rect component)', function (): void {
    // The default template renders a rect via x-invoice::rect in the status badge
    // We can verify the SVG contains a rect element
    $svg = Invoice::make()
        ->number('INV-RECT-001')
        ->seller(Seller::make()->name('Test Co'))
        ->addItem(InvoiceItem::make()->name('Service')->unitPrice(200))
        ->toSvg();

    expect($svg)->toContain('<rect');
});

// ── AbstractTemplate::baseVariables ──────────────────────────────────────────

it('baseVariables returns invoice in the array', function (): void {
    $invoice = Invoice::make()->addItem(InvoiceItem::make()->name('X')->unitPrice(1));

    $template = new class extends AbstractTemplate
    {
        /** @return view-string */
        protected function view(): string
        {
            return 'invoice::templates.default';
        }

        /**
         * @return array<string, mixed>
         */
        public function exposedBaseVariables(Invoice $invoice): array
        {
            return $this->baseVariables($invoice);
        }
    };

    $vars = $template->exposedBaseVariables($invoice);

    expect($vars)->toHaveKey('invoice')
        ->and($vars['invoice'])->toBe($invoice);
});

it('custom template extending AbstractTemplate renders valid SVG', function (): void {
    $invoice = Invoice::make()->addItem(InvoiceItem::make()->name('Custom Item')->unitPrice(99));

    $template = new class extends AbstractTemplate
    {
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

            return [
                ...$this->baseVariables($invoice),
                'hasTax' => false,
                'hasDiscount' => false,
                'hasItemTax' => false,
                'hasItemDiscount' => false,
                'columns' => ['Description', 'Qty', 'Unit Price', 'Amount'],
                'widths' => [55, 12, 18, 15],
                'alignments' => ['left', 'center', 'right', 'right'],
                'itemDiscounts' => array_fill(0, count($items), 0.0),
                'rowHeight' => 28,
            ];
        }
    };

    $svg = $template->render($invoice);

    expect($svg)->toContain('<svg')
        ->and($svg)->toContain('Custom Item');
});

// ── saveSvg / savePdf ─────────────────────────────────────────────────────────

it('saveSvg writes SVG content to disk', function (): void {
    \Illuminate\Support\Facades\Storage::fake('local');

    Invoice::make()
        ->number('INV-SAVE-001')
        ->addItem(InvoiceItem::make()->name('Item')->unitPrice(100))
        ->saveSvg('local', 'invoices/test.svg');

    \Illuminate\Support\Facades\Storage::disk('local')->assertExists('invoices/test.svg');

    $content = \Illuminate\Support\Facades\Storage::disk('local')->get('invoices/test.svg');
    expect($content)->toContain('<svg');
});

it('downloadSvg returns a response with SVG content type', function (): void {
    $response = Invoice::make()
        ->number('INV-DL-001')
        ->addItem(InvoiceItem::make()->name('Item')->unitPrice(100))
        ->downloadSvg();

    expect($response->headers->get('Content-Type'))->toContain('image/svg+xml')
        ->and($response->headers->get('Content-Disposition'))->toContain('attachment');
});
