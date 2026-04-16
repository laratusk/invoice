<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Data;

final class PaymentMethod
{
    private string $type = '';

    private ?string $brand = null;

    private ?string $last4 = null;

    private ?string $label = null;

    public static function make(): self
    {
        return new self;
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function brand(string $brand): self
    {
        $this->brand = $brand;

        return $this;
    }

    public function last4(string|int $last4): self
    {
        $this->last4 = (string) $last4;

        return $this;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getBrand(): ?string
    {
        return $this->brand;
    }

    public function getLast4(): ?string
    {
        return $this->last4;
    }

    public function getLabel(): string
    {
        if ($this->label) {
            return $this->label;
        }

        if ($this->brand && $this->last4) {
            return sprintf('%s •••• %s', $this->brand, $this->last4);
        }

        return $this->type;
    }
}
