<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class Text extends Component
{
    public function __construct(
        public float $size = 10,
        public string $color = '#333333',
        public bool $bold = false,
        public string $align = 'inherit',
        public string $transform = 'none',
        public float $mb = 3,
    ) {}

    public function render(): View
    {
        return view('invoice::components.text');
    }
}
