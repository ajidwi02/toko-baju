@php
    $toneMap = [
        'kaos' => 'red',
        'kemeja' => 'green',
        'celana' => 'indigo',
        'jaket' => 'orange',
        'aksesoris' => 'yellow',
    ];

    $category = $product->category;
    $categoryName = optional($category)->name ?: 'Katalog';
    $tone = $toneMap[optional($category)->slug] ?? 'silver';
@endphp

<a class="rack-card" href="{{ route('products.show', $product->slug) }}">
    <div class="rack-card__media">
        @include('products._tee', ['tone' => $tone])

        @if ($product->primaryImage)
            <img src="{{ Storage::url($product->primaryImage->image_path) }}"
                 alt="{{ $product->name }}"
                 width="480"
                 height="480"
                 loading="lazy"
                 onerror="this.remove()">
        @endif
    </div>

    <div class="rack-card__body">
        <span class="rack-card__cat">{{ $categoryName }}</span>
        <span class="rack-card__name">{{ $product->name }}</span>
        @include('products._price', ['price' => $product->price, 'class' => 'rack-card__price'])
    </div>
</a>
