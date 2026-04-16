<?php

declare(strict_types=1);

use Laratusk\Invoice\Invoice;

it('formats with symbol', function (): void {
    $invoice = Invoice::make()->symbol('$')->decimals(2);

    expect($invoice->formatMoney(1200.0))->toBe('$1,200.00');
});

it('formats with currency code when no symbol', function (): void {
    $invoice = Invoice::make()->currency('USD')->decimals(2);

    expect($invoice->formatMoney(99.5))->toBe('USD 99.50');
});

it('formats negative amounts', function (): void {
    $invoice = Invoice::make()->symbol('$');

    expect($invoice->formatMoney(-50.0))->toBe('-$50.00');
});

it('respects decimal places', function (): void {
    $invoice = Invoice::make()->symbol('€')->decimals(0);

    expect($invoice->formatMoney(1500.0))->toBe('€1,500');
});

it('formats without prefix when no currency set', function (): void {
    expect(Invoice::make()->formatMoney(1000.0))->toBe('1,000.00');
});
