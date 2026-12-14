@php
    $toneMap = [
        'kaos' => 'red',
        'kemeja' => 'green',
        'celana' => 'indigo',
        'jaket' => 'orange',
        'aksesoris' => 'yellow',
    ];
    $toneHexMap = [
        'red' => '#D3262B',
        'green' => '#1E8A4A',
        'indigo' => '#2F2E85',
        'orange' => '#F29A1F',
        'yellow' => '#F7C531',
        'silver' => '#B8B9BE',
    ];

    $category = $product->category;
    $categoryName = optional($category)->name ?: 'Katalog';
    $tone = $toneMap[optional($category)->slug] ?? 'silver';
    $toneHex = $toneHexMap[$tone];
    $fallbackDescription = 'Koleksi '.$categoryName.'.';
@endphp

<a class="retro-card" href="{{ route('products.show', $product->slug) }}" style="--tone: {{ $toneHex }}">
    <div class="retro-card__head">
        <span class="retro-card__cat">{{ $categoryName }}</span>
        <span class="retro-card__retailer">Toko Baju</span>
    </div>

    <div class="retro-card__media">
        @include('products._tee', ['tone' => $tone])

        @if ($product->primaryImage)
            <img class="retro-card__img"
                 src="{{ Storage::url($product->primaryImage->image_path) }}"
                 alt="{{ $product->name }}"
                 width="480"
                 height="480"
                 loading="lazy"
                 onerror="this.remove()">
        @endif
    </div>

    <div class="retro-card__info">
        <div class="retro-card__text">
            <span class="retro-card__name">{{ $product->name }}</span>
            <span class="retro-card__desc">{{ $product->description ?: $fallbackDescription }}</span>
        </div>

        @include('products._price', ['price' => $product->price, 'class' => 'retro-card__price'])
    </div>
</a>
