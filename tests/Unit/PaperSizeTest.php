<?php

declare(strict_types=1);

use Laratusk\Invoice\Enums\PaperSize;

it('A4 has correct dimensions', function (): void {
    expect(PaperSize::A4->width())->toBe(595.0)
        ->and(PaperSize::A4->height())->toBe(842.0);
});

it('Letter has correct dimensions', function (): void {
    expect(PaperSize::Letter->width())->toBe(612.0)
        ->and(PaperSize::Letter->height())->toBe(792.0);
});

it('Legal has correct dimensions', function (): void {
    expect(PaperSize::Legal->width())->toBe(612.0)
        ->and(PaperSize::Legal->height())->toBe(1008.0);
});

it('fromString is case-insensitive', function (): void {
    expect(PaperSize::fromString('a4'))->toBe(PaperSize::A4)
        ->and(PaperSize::fromString('LETTER'))->toBe(PaperSize::Letter)
        ->and(PaperSize::fromString('legal'))->toBe(PaperSize::Legal);
});

it('fromString returns A4 for unknown size', function (): void {
    expect(PaperSize::fromString('unknown'))->toBe(PaperSize::A4);
});
