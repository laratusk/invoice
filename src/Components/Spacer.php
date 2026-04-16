<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class Spacer extends Component
{
    public function __construct(
        public float $height = 20,
    ) {}

    public function render(): View
    {
        return view('invoice::components.spacer');
    }
}
