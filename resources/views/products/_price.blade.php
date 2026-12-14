@php
    $price = (int) $price;

    if ($price >= 1000) {
        $main = number_format(intdiv($price, 1000), 0, ',', '.');
        $suffix = '.'.str_pad($price % 1000, 3, '0', STR_PAD_LEFT);
    } else {
        $main = number_format($price, 0, ',', '.');
        $suffix = '';
    }
@endphp

<p class="price {{ $class ?? '' }}" aria-label="Rp {{ number_format($price, 0, ',', '.') }}">
    <span class="price__currency" aria-hidden="true">Rp</span><span class="price__main" aria-hidden="true">{{ $main }}</span>@if ($suffix !== '')<sup class="price__cents" aria-hidden="true">{{ $suffix }}</sup>@endif
</p>
