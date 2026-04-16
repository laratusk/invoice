<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class KeyValue extends Component
{
    public function __construct(
        public string $label = '',
        public string $value = '',
        public float $size = 9,
        public bool $bold = false,
        public string $color = '#333333',
        public string $labelColor = '',
        public float $mb = 3,
    ) {
        if ($labelColor === '' || $labelColor === '0') {
            $this->labelColor = $color;
        }
    }

    public function render(): View
    {
        return view('invoice::components.key-value');
    }
}
