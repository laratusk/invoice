<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Data;

use Laratusk\Invoice\Enums\DiscountType;

final class Discount
{
    private string $name = 'Discount';

    private DiscountType $type = DiscountType::Fixed;

    private float $value = 0;

    public static function make(): self
    {
        return new self;
    }

    public static function percentage(string $name, float $value): self
    {
        return (new self)->name($name)->type(DiscountType::Percentage)->value($value);
    }

    public static function fixed(string $name, float $value): self
    {
        return (new self)->name($name)->type(DiscountType::Fixed)->value($value);
    }

    public function name(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function type(DiscountType $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function value(float $value): self
    {
        $this->value = $value;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): DiscountType
    {
        return $this->type;
    }

    /** Returns the raw discount value (a percentage rate or a fixed amount). */
    public function getValue(): float
    {
        return $this->value;
    }

    public function isPercentage(): bool
    {
        return $this->type === DiscountType::Percentage;
    }

    /**
     * Calculate the discount amount for the given base.
     * For percentage discounts, applies the rate to the base.
     * For fixed discounts, returns the fixed value directly.
     */
    public function calculate(float $base): float
    {
        return $this->isPercentage()
            ? $base * ($this->value / 100)
            : $this->value;
    }
}
