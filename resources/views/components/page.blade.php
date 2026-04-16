@php
use Laratusk\Invoice\Layout\LayoutContext;
$ctx     = app(LayoutContext::class);
$content = (string) $slot;
$h       = max(842.0, $ctx->pageHeight);
@endphp
<svg xmlns="http://www.w3.org/2000/svg"
     xmlns:xlink="http://www.w3.org/1999/xlink"
     width="{{ $ctx->pageWidth }}pt"
     height="{{ $h }}pt"
     viewBox="0 0 {{ $ctx->pageWidth }} {{ $h }}"
     font-family="Helvetica Neue, Helvetica, Arial, sans-serif">
  <rect width="{{ $ctx->pageWidth }}" height="{{ $h }}" fill="white"/>
  {!! $content !!}
</svg>
