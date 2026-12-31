@php
    $products = $products ?? collect();
    $slideCount = $products->count();
    $isSlider = $slideCount > 1;
@endphp

@if ($slideCount === 0)
    <div class="hero-showcase hero-showcase--empty" aria-hidden="true">
        @include('home._hero-art')
    </div>
@else
    <div class="hero-slider{{ $isSlider ? '' : ' hero-slider--single' }}"@if ($isSlider) data-hero-slider data-hero-interval="6000" role="group" aria-roledescription="carousel" aria-label="Produk terbaru"@endif>
        <div class="hero-slider__stage"@if ($isSlider) id="hero-slider-stage" data-hero-stage @endif>
            @foreach ($products as $index => $product)
                @include('home._hero-showcase', [
                    'product' => $product,
                    'index' => $index,
                    'total' => $slideCount,
                    'isFirst' => $index === 0,
                ])
            @endforeach
        </div>

        @if ($isSlider)
            <div class="hero-slider__controls" data-hero-controls hidden>
                <div class="hero-slider__segments" role="group" aria-label="Pilih produk">
                    @foreach ($products as $index => $product)
                        <button type="button"
                                class="hero-slider__segment{{ $index === 0 ? ' is-active' : '' }}"
                                data-hero-goto="{{ $index }}"
                                aria-controls="hero-slide-{{ $index }}"
                                aria-label="Tampilkan produk {{ $index + 1 }} dari {{ $slideCount }}: {{ $product->name }}"
                                @if ($index === 0) aria-current="true" @endif>{{ sprintf('%02d', $index + 1) }}</button>
                    @endforeach
                </div>
                <div class="hero-slider__transport">
                    <button type="button"
                            class="hero-slider__arrow"
                            data-hero-prev aria-controls="hero-slider-stage" aria-label="Produk sebelumnya">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                            <path d="M15 5 L8 12 L15 19" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <button type="button"
                            class="hero-slider__toggle"
                            data-hero-toggle aria-label="Jeda putar otomatis">
                        <span data-hero-toggle-label>Jeda</span>
                    </button>
                    <button type="button"
                            class="hero-slider__arrow"
                            data-hero-next aria-controls="hero-slider-stage" aria-label="Produk berikutnya">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                            <path d="M9 5 L16 12 L9 19" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            </div>
        @endif
    </div>
@endif
