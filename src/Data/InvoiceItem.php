<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Data;

final class InvoiceItem
{
    private string $name = '';

    private string $description = '';

    private string $extraDescription = '';

    private float $quantity = 1;

    private float $unitPrice = 0;

    /** @var Tax[] */
    private array $taxes = [];

    /** @var Discount[] */
    private array $discounts = [];

    private ?float $total = null;

    public static function make(): self
    {
        return new self;
    }

    public function name(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function description(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function extraDescription(string $extraDescription): self
    {
        $this->extraDescription = $extraDescription;

        return $this;
    }

    public function quantity(float $quantity): self
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function unitPrice(float $price): self
    {
        $this->unitPrice = $price;

        return $this;
    }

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

    public function total(float $total): self
    {
        $this->total = $total;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getExtraDescription(): string
    {
        return $this->extraDescription;
    }

    public function getQuantity(): float
    {
        return $this->quantity;
    }

    public function getUnitPrice(): float
    {
        return $this->unitPrice;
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

    public function getTotal(): float
    {
        if ($this->total !== null) {
            return $this->total;
        }

        $lineTotal = $this->quantity * $this->unitPrice;
        $discountedBase = $lineTotal;

        foreach ($this->discounts as $discount) {
            $discountedBase -= $discount->calculate($lineTotal);
        }

        $taxTotal = 0.0;

        foreach ($this->taxes as $tax) {
            $taxTotal += $tax->calculate($discountedBase);
        }

        return round($discountedBase + $taxTotal, 10);
    }
}
