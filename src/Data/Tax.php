<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Data;

final class Tax
{
    private float $rate = 0;

    private float $amount = 0;

    private string $type = 'VAT';

    private ?string $id = null;

    public static function make(): self
    {
        return new self;
    }

    public static function percentage(string $type, float $rate): self
    {
        return (new self)->type($type)->rate($rate);
    }

    public static function fixed(string $type, float $amount): self
    {
        return (new self)->type($type)->amount($amount);
    }

    public function rate(float $rate): self
    {
        $this->rate = $rate;

        return $this;
    }

    public function amount(float $amount): self
    {
        $this->amount = $amount;

        return $this;
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function id(string $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function isPercentage(): bool
    {
        return $this->rate > 0;
    }

    /**
     * Calculate the tax amount for the given base.
     * For percentage taxes, applies the rate to the base.
     * For fixed taxes, returns the fixed amount directly.
     */
    public function calculate(float $base): float
    {
        return $this->isPercentage()
            ? $base * ($this->rate / 100)
            : $this->amount;
    }

    public function getRate(): float
    {
        return $this->rate;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getId(): ?string
    {
        return $this->id;
    }
}
