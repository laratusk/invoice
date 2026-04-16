<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Laratusk\Invoice\Enums\PaperSize;
use Laratusk\Invoice\Layout\LayoutContext;

final class Page extends Component
{
    public float $pageWidth;

    public function __construct(
        private readonly LayoutContext $ctx,
        public string $size = 'A4',
        public float $margin = 40,
    ) {
        $this->pageWidth = PaperSize::fromString($size)->width();
        $this->ctx->resize($this->pageWidth, $margin);
    }

    public function render(): View
    {
        return view('invoice::components.page');
    }
}
