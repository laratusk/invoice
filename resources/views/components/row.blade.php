@php use Laratusk\Invoice\Layout\LayoutContext; @endphp
{!! $slot !!}
@php app(LayoutContext::class)->endRow(); @endphp
