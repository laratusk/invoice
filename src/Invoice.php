<?php

declare(strict_types=1);

namespace Laratusk\Invoice;

use Carbon\Carbon;
use finfo;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Laratusk\Invoice\Contracts\TemplateInterface;
use Laratusk\Invoice\Data\Buyer;
use Laratusk\Invoice\Data\Discount;
use Laratusk\Invoice\Data\InvoiceItem;
use Laratusk\Invoice\Data\PaymentMethod;
use Laratusk\Invoice\Data\Seller;
use Laratusk\Invoice\Data\Tax;
use Laratusk\Invoice\Enums\InvoiceStatus;
use Laratusk\Invoice\Renderer\PdfRenderer;
use Laratusk\Invoice\Renderer\SvgRenderer;
use Laratusk\Invoice\Templates\DefaultTemplate;
use RuntimeException;

final class Invoice
{
    private ?string $number = null;

    private InvoiceStatus|string|null $status = null;

    private ?string $title = null;

    private ?Carbon $date = null;

    private ?Carbon $dueDate = null;

    private ?string $notes = null;

    /** @var array<string, string> */
    private array $customFields = [];

    private ?Seller $seller = null;

    private ?Buyer $buyer = null;

    private ?string $currency = null;

    private ?string $symbol = null;

    private int $decimals = 2;

    private float $paid = 0;

    private float $due = 0;

    private ?PaymentMethod $paymentMethod = null;

    private ?string $groupDiscountsAs = null;

    private ?string $groupTaxesAs = null;

    /** @var Tax[] */
    private array $taxes = [];

    /** @var Discount[] */
    private array $discounts = [];

    /** @var InvoiceItem[] */
    private array $items = [];

    private ?string $logo = null;

    private ?string $brandColor = null;

    private ?TemplateInterface $template = null;

    public static function make(): self
    {
        return new self;
    }

    // -------------------------------------------------------------------------
    // Meta
    // -------------------------------------------------------------------------

    public function number(string $number): self
    {
        $this->number = $number;

        return $this;
    }

    public function status(InvoiceStatus|string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function date(string|Carbon $date): self
    {
        $this->date = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $this;
    }

    public function dueDate(string|Carbon $dueDate): self
    {
        $this->dueDate = $dueDate instanceof Carbon ? $dueDate : Carbon::parse($dueDate);

        return $this;
    }

    public function notes(string $notes): self
    {
        $this->notes = $notes;

        return $this;
    }

    /**
     * @param  array<string, string>  $customFields
     */
    public function customFields(array $customFields): self
    {
        $this->customFields = $customFields;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Parties
    // -------------------------------------------------------------------------

    public function seller(Seller $seller): self
    {
        $this->seller = $seller;

        return $this;
    }

    public function buyer(Buyer $buyer): self
    {
        $this->buyer = $buyer;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Money
    // -------------------------------------------------------------------------

    public function currency(string $currency): self
    {
        $this->currency = $currency;

        return $this;
    }

    public function symbol(string $symbol): self
    {
        $this->symbol = $symbol;

        return $this;
    }

    public function decimals(int $decimals): self
    {
        $this->decimals = $decimals;

        return $this;
    }

    public function paid(float $paid): self
    {
        $this->paid = $paid;

        return $this;
    }

    public function due(float $due): self
    {
        $this->due = $due;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Payment method
    // -------------------------------------------------------------------------

    public function paymentMethod(PaymentMethod $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Display grouping
    // -------------------------------------------------------------------------

    public function groupDiscountsAs(string $label = 'Discount'): self
    {
        $this->groupDiscountsAs = $label;

        return $this;
    }

    public function groupTaxesAs(string $label = 'Tax'): self
    {
        $this->groupTaxesAs = $label;

        return $this;
    }

    public function getGroupDiscountsAs(): ?string
    {
        return $this->groupDiscountsAs;
    }

    public function getGroupTaxesAs(): ?string
    {
        return $this->groupTaxesAs;
    }

    // -------------------------------------------------------------------------
    // Taxes
    // -------------------------------------------------------------------------

    public function addTax(Tax $tax): self
    {
        $this->taxes[] = $tax;

        return $this;
    }

    /**
     * @param  Tax[]  $taxes
     */
    public function taxes(array $taxes): self
    {
        $this->taxes = $taxes;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Discounts
    // -------------------------------------------------------------------------

    public function addDiscount(Discount $discount): self
    {
        $this->discounts[] = $discount;

        return $this;
    }

    /**
     * @param  Discount[]  $discounts
     */
    public function discounts(array $discounts): self
    {
        $this->discounts = $discounts;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Items
    // -------------------------------------------------------------------------

    public function addItem(InvoiceItem $item): self
    {
        $this->items[] = $item;

        return $this;
    }

    /**
     * @param  InvoiceItem[]  $items
     */
    public function items(array $items): self
    {
        $this->items = $items;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Appearance
    // -------------------------------------------------------------------------

    public function logo(string $path): self
    {
        $this->logo = $path;

        return $this;
    }

    public function brandColor(string $color): self
    {
        $this->brandColor = $color;

        return $this;
    }

    public function template(TemplateInterface $template): self
    {
        $this->template = $template;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Getters
    // -------------------------------------------------------------------------

    public function getNumber(): ?string
    {
        return $this->number;
    }

    public function getStatus(): InvoiceStatus|string|null
    {
        return $this->status;
    }

    public function isRefunded(): bool
    {
        if ($this->status instanceof InvoiceStatus) {
            return $this->status->isRefunded();
        }

        return false;
    }

    public function isPaid(): bool
    {
        if ($this->status instanceof InvoiceStatus) {
            return $this->status->isPaid();
        }

        return $this->status === 'paid';
    }

    public function isVoid(): bool
    {
        if ($this->status instanceof InvoiceStatus) {
            return $this->status->isVoid();
        }

        return $this->status === 'void';
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getDate(): ?Carbon
    {
        return $this->date;
    }

    public function getDueDate(): ?Carbon
    {
        return $this->dueDate;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    /** @return array<string, string> */
    public function getCustomFields(): array
    {
        return $this->customFields;
    }

    public function getSeller(): ?Seller
    {
        return $this->seller;
    }

    public function getBuyer(): ?Buyer
    {
        return $this->buyer;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function getSymbol(): ?string
    {
        return $this->symbol;
    }

    public function getDecimals(): int
    {
        return $this->decimals;
    }

    public function getSubtotal(): float
    {
        return array_sum(
            array_map(fn (InvoiceItem $item): float => $item->getQuantity() * $item->getUnitPrice(), $this->items)
        );
    }

    public function getTotalDiscount(): float
    {
        $base = $this->getSubtotal() - $this->getTotalItemDiscounts();
        $total = 0.0;

        foreach ($this->discounts as $discount) {
            $total += $discount->calculate($base);
        }

        return round($total, 10);
    }

    public function getTaxBase(): float
    {
        return $this->getSubtotal() - $this->getTotalItemDiscounts() - $this->getTotalDiscount();
    }

    public function getTotalTax(): float
    {
        $base = $this->getTaxBase();
        $total = 0.0;

        foreach ($this->taxes as $tax) {
            $total += $tax->calculate($base);
        }

        return round($total, 10);
    }

    public function getTotal(): float
    {
        return $this->getTaxBase() + $this->getTotalTax();
    }

    public function getTotalItemDiscounts(): float
    {
        $total = 0.0;

        foreach ($this->items as $item) {
            $total += $this->getItemDiscount($item);
        }

        return round($total, 10);
    }

    public function getItemDiscount(InvoiceItem $item): float
    {
        $lineTotal = $item->getQuantity() * $item->getUnitPrice();
        $total = 0.0;

        foreach ($item->getDiscounts() as $disc) {
            $total += $disc->calculate($lineTotal);
        }

        return $total;
    }

    public function getTotalTaxRate(): float
    {
        $rate = 0.0;

        foreach ($this->taxes as $tax) {
            $rate += $tax->getRate();
        }

        return $rate;
    }

    public function getTotalDiscountRate(): float
    {
        $rate = 0.0;

        foreach ($this->discounts as $discount) {
            if ($discount->isPercentage()) {
                $rate += $discount->getValue();
            }
        }

        return $rate;
    }

    public function getTotalDiscountFor(Discount $discount): float
    {
        $base = $this->getSubtotal() - $this->getTotalItemDiscounts();

        return $discount->calculate($base);
    }

    public function getTotalTaxFor(Tax $tax): float
    {
        $base = $this->getTaxBase();

        return $tax->calculate($base);
    }

    public function getPaid(): float
    {
        return $this->paid > 0 ? $this->paid : $this->getTotal();
    }

    public function getDue(): float
    {
        return $this->due > 0 ? $this->due : $this->getTotal();
    }

    public function getPaymentMethod(): ?PaymentMethod
    {
        return $this->paymentMethod;
    }

    /** @return Tax[] */
    public function getTaxes(): array
    {
        return $this->taxes;
    }

    /** @return Discount[] */
    public function getDiscounts(): array
    {
        return $this->discounts;
    }

    /** @return InvoiceItem[] */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getLogo(): ?string
    {
        $logo = $this->logo ?? config('invoice.logo');

        return is_string($logo) ? $logo : null;
    }

    public function getBrandColor(): string
    {
        if ($this->brandColor !== null) {
            return $this->brandColor;
        }

        $color = config('invoice.brand_color', '#008080');

        return is_string($color) ? $color : '#008080';
    }

    public function getTemplate(): TemplateInterface
    {
        if ($this->template instanceof TemplateInterface) {
            return $this->template;
        }

        $templateClass = config('invoice.template', DefaultTemplate::class);
        $templateClassName = is_string($templateClass) ? $templateClass : DefaultTemplate::class;
        $instance = new $templateClassName;

        if (! $instance instanceof TemplateInterface) {
            throw new RuntimeException(sprintf('Template class "%s" must implement TemplateInterface.', $templateClassName));
        }

        return $instance;
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function resolveTitle(): string
    {
        if ($this->title) {
            return $this->title;
        }

        if ($this->status instanceof InvoiceStatus) {
            return match ($this->status) {
                InvoiceStatus::Paid => 'Receipt',
                InvoiceStatus::Refunded, InvoiceStatus::PartialRefund, InvoiceStatus::Disputed => 'Refund',
                InvoiceStatus::Void => 'Void Invoice',
                InvoiceStatus::Draft => 'Draft Invoice',
                default => 'Invoice',
            };
        }

        return 'Invoice';
    }

    public function formatMoney(float $amount): string
    {
        $negative = $amount < 0;
        $formatted = number_format(abs($amount), $this->decimals, '.', ',');
        $prefix = $this->symbol ?? ($this->currency ? $this->currency.' ' : '');

        return ($negative ? '-' : '').$prefix.$formatted;
    }

    public function logoDataUri(): ?string
    {
        $path = $this->getLogo();

        if (! $path || ! file_exists($path)) {
            return null;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path) ?: 'image/png';
        $data = base64_encode((string) file_get_contents($path));

        return sprintf('data:%s;base64,%s', $mime, $data);
    }

    private function getDocumentType(): string
    {
        if ($this->status instanceof InvoiceStatus) {
            return match ($this->status) {
                InvoiceStatus::Paid => 'receipt',
                InvoiceStatus::Refunded, InvoiceStatus::PartialRefund, InvoiceStatus::Disputed => 'refund',
                InvoiceStatus::Void => 'void',
                InvoiceStatus::Draft => 'draft',
                default => 'invoice',
            };
        }

        return 'invoice';
    }

    // -------------------------------------------------------------------------
    // Output
    // -------------------------------------------------------------------------

    public function validate(): self
    {
        if ($this->items === []) {
            throw new InvalidArgumentException('Invoice must have at least one item before rendering.');
        }

        return $this;
    }

    public function toSvg(): string
    {
        $this->validate();

        return (new SvgRenderer)->render($this);
    }

    public function toPdf(): string
    {
        return (new PdfRenderer)->convert($this->toSvg());
    }

    public function saveSvg(string $disk, string $path): void
    {
        Storage::disk($disk)->put($path, $this->toSvg());
    }

    public function savePdf(string $disk, string $path): void
    {
        Storage::disk($disk)->put($path, $this->toPdf());
    }

    public function downloadSvg(?string $filename = null): Response
    {
        $type = $this->getDocumentType();
        $filename ??= sprintf('%s-%s.svg', $type, $this->number);

        return response($this->toSvg(), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
        ]);
    }

    public function downloadPdf(?string $filename = null): Response
    {
        $type = $this->getDocumentType();
        $filename ??= sprintf('%s-%s.pdf', $type, $this->number);

        return response($this->toPdf(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
        ]);
    }

    public function streamPdf(?string $filename = null): Response
    {
        $type = $this->getDocumentType();
        $filename ??= sprintf('%s-%s.pdf', $type, $this->number);

        return response($this->toPdf(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="%s"', $filename),
        ]);
    }
}
