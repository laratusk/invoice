<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Paid = 'paid';
    case Pending = 'pending';
    case Refunded = 'refunded';
    case PartialRefund = 'partial_refund';
    case Disputed = 'disputed';
    case Void = 'void';

    public function isRefunded(): bool
    {
        return match ($this) {
            self::Refunded, self::PartialRefund, self::Disputed => true,
            default => false,
        };
    }

    public function isPaid(): bool
    {
        return $this === self::Paid;
    }

    public function isVoid(): bool
    {
        return $this === self::Void;
    }
}
