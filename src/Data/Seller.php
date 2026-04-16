<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Data;

final class Seller
{
    private string $name = '';

    private string $email = '';

    private string $phone = '';

    private ?Address $address = null;

    /** @var array<string, string> */
    private array $customFields = [];

    public static function make(): self
    {
        return new self;
    }

    public function name(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function email(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function phone(string $phone): self
    {
        $this->phone = $phone;

        return $this;
    }

    public function address(string|Address $address): self
    {
        $this->address = $address instanceof Address
            ? $address
            : Address::make()->address($address);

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

    public function getName(): ?string
    {
        return $this->name !== '' ? $this->name : null;
    }

    public function getEmail(): ?string
    {
        return $this->email !== '' ? $this->email : null;
    }

    public function getPhone(): ?string
    {
        return $this->phone !== '' ? $this->phone : null;
    }

    public function getAddress(): ?Address
    {
        return $this->address;
    }

    /** @return array<string, string> */
    public function getCustomFields(): array
    {
        return $this->customFields;
    }

    public function getCustomField(string $key): ?string
    {
        return $this->customFields[$key] ?? null;
    }
}
