<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Laratusk\Invoice\Layout\LayoutContext;

final class Col extends Component
{
    /** @var array{x: float, width: float, startY: float} */
    public array $colInfo;

    public function __construct(
        private readonly LayoutContext $ctx,
        public string $width = '100%',
        public string $align = 'left',
    ) {
        $percentage = (float) str_replace('%', '', $width);
        $this->colInfo = $this->ctx->beginCol($percentage, $align);
    }

    public function render(): View
    {
        return view('invoice::components.col');
    }
}
