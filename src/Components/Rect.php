<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class Rect extends Component
{
    public function __construct(
        public string $background = 'transparent',
        public string $border = 'none',
        public float $borderRadius = 0,
        public float $padding = 0,
        public float $opacity = 1.0,
    ) {}

    public function render(): View
    {
        return view('invoice::components.rect');
    }
}
