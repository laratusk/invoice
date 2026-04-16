<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Data;

final class Address
{
    private ?string $address = null;

    private ?string $city = null;

    private ?string $state = null;

    private ?string $country = null;

    private ?string $postcode = null;

    public static function make(): self
    {
        return new self;
    }

    public function address(string $address): self
    {
        $this->address = $address;

        return $this;
    }

    public function city(string $city): self
    {
        $this->city = $city;

        return $this;
    }

    public function state(string $state): self
    {
        $this->state = $state;

        return $this;
    }

    public function country(string $country): self
    {
        $this->country = $country;

        return $this;
    }

    public function postcode(string $postcode): self
    {
        $this->postcode = $postcode;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function getState(): ?string
    {
        return $this->state;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function getPostcode(): ?string
    {
        return $this->postcode;
    }

    /**
     * Returns non-empty rendered lines ready for display in a template.
     *
     * @return string[]
     */
    public function toLines(): array
    {
        $lines = [];

        if ($this->address) {
            $lines[] = $this->address;
        }

        $cityLine = implode(', ', array_filter([
            $this->city,
            $this->state,
            $this->postcode,
        ]));

        if ($cityLine !== '' && $cityLine !== '0') {
            $lines[] = $cityLine;
        }

        if ($this->country) {
            $lines[] = $this->country;
        }

        return $lines;
    }
}
