@php
    $product = $product ?? null;
    $categoryName = optional(optional($product)->category)->name ?: 'Katalog';
    $index = $index ?? 0;
    $total = $total ?? 1;
    $isFirst = $isFirst ?? ($index === 0);
@endphp

@if ($product)
    <div class="hero-slider__slide{{ $isFirst ? ' is-active' : '' }}"
         id="hero-slide-{{ $index }}"
         data-hero-slide="{{ $index }}"
         role="group"
         aria-roledescription="slide"
         aria-label="{{ $index + 1 }} dari {{ $total }}: {{ $product->name }}"
         @if (! $isFirst) aria-hidden="true" inert @endif>
        <a class="hero-showcase" href="{{ route('products.show', $product->slug) }}"@if (! $isFirst) tabindex="-1"@endif>
            <div class="hero-showcase__frame">
                @include('home._hero-art')
                @if ($product->primaryImage)
                    <img class="hero-showcase__img"
                         src="{{ Storage::url($product->primaryImage->image_path) }}"
                         alt="{{ $product->name }} ({{ $categoryName }})"
                         width="480"
                         height="480"
                         loading="{{ $isFirst ? 'eager' : 'lazy' }}"
                         @if ($isFirst) fetchpriority="high" @endif
                         decoding="async"
                         onerror="this.remove()">
                @endif
            </div>
            <div class="hero-showcase__body">
                <div class="hero-showcase__meta">
                    <span class="hero-showcase__kicker">Produk terbaru</span>
                    <span class="hero-showcase__cat">{{ $categoryName }}</span>
                </div>
                <span class="hero-showcase__name">{{ $product->name }}</span>
                <div class="hero-showcase__foot">
                    @include('products._price', ['price' => $product->price, 'class' => 'hero-showcase__price'])
                    <span class="hero-showcase__cta">Lihat detail produk</span>
                </div>
            </div>
        </a>
    </div>
@endif
