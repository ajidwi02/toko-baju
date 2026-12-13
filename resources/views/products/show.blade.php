@extends('layouts.shop')

@section('title', $product->name . ' — Toko Baju Online')

@section('content')
    <nav class="text-sm text-gray-500">
        <a href="{{ route('home') }}" class="hover:underline">Beranda</a>
        <span class="mx-1">/</span>
        <a href="{{ route('products.index') }}" class="hover:underline">Katalog</a>
        <span class="mx-1">/</span>
        <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:underline">
            {{ $product->category->name }}
        </a>
    </nav>

    <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div>
            @if ($product->images->isEmpty())
                <div class="w-full h-96 flex items-center justify-center rounded-lg bg-gray-100 text-gray-400">
                    Tanpa gambar
                </div>
            @else
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($product->images as $image)
                        <img src="{{ Storage::url($image->image_path) }}"
                             alt="{{ $product->name }}"
                             class="w-full object-cover rounded-lg bg-gray-100 {{ $loop->first ? 'col-span-2 h-96' : 'h-48' }}">
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <p class="text-sm text-gray-500">{{ $product->category->name }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $product->name }}</h1>
            <p class="mt-3 text-2xl font-bold">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
            <p class="mt-1 text-sm text-gray-500">Berat {{ $product->weight_gram }} g</p>

            <div class="mt-6 whitespace-pre-line text-gray-700">{{ $product->description }}</div>

            <div class="mt-6 border-t border-gray-200 pt-6">
                @if ($sizes->isEmpty())
                    <p class="text-sm text-gray-500">Belum ada varian yang tersedia.</p>
                @else
                    <p class="text-sm font-semibold text-gray-700">Ukuran</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($sizes as $size)
                            @if ($stockBySize[$size] > 0)
                                <a href="{{ route('products.show', ['slug' => $product->slug, 'size' => $size]) }}"
                                   class="rounded-md border px-3 py-1 text-sm {{ $selectedSize === $size ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700' }}">
                                    {{ $size }}
                                </a>
                            @else
                                <span class="rounded-md border border-gray-200 bg-gray-100 px-3 py-1 text-sm text-gray-400 line-through">
                                    {{ $size }}
                                </span>
                            @endif
                        @endforeach
                    </div>

                    <p class="mt-4 text-sm font-semibold text-gray-700">Warna</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($colors as $color)
                            <a href="{{ route('products.show', ['slug' => $product->slug, 'size' => $selectedSize, 'color' => $color]) }}"
                               class="rounded-md border px-3 py-1 text-sm {{ $selectedColor === $color ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700' }}">
                                {{ $color }}
                            </a>
                        @endforeach
                    </div>

                    <p class="mt-4 text-sm text-gray-700">
                        Stok: {{ $selectedVariant ? $selectedVariant->stock : 0 }}
                    </p>

                    @if ($selectedVariant && $selectedVariant->stock === 0)
                        <p class="mt-1 text-sm text-red-600">Stok habis untuk kombinasi ini.</p>
                    @endif

                    @if ($selectedVariant && $selectedVariant->stock > 0)
                        <form method="POST" action="{{ route('cart.store') }}" class="mt-4 flex items-end gap-3">
                            @csrf
                            <input type="hidden" name="product_variant_id" value="{{ $selectedVariant->id }}">
                            <div>
                                <label for="quantity" class="block text-sm font-medium text-gray-700">Jumlah</label>
                                <input id="quantity" type="number" name="quantity" value="1" min="1"
                                       max="{{ $selectedVariant->stock }}"
                                       class="mt-1 w-24 rounded-md border-gray-300 shadow-sm">
                            </div>
                            <button type="submit"
                                    class="inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                                Tambah ke Keranjang
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
