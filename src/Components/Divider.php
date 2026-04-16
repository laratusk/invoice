<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class Divider extends Component
{
    public function __construct(
        public string $color = '#dddddd',
        public float $strokeWidth = 0.5,
        public string $style = 'solid',
        public float $mb = 0,
    ) {}

    public function render(): View
    {
        return view('invoice::components.divider');
    }
}
