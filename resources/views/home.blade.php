@extends('layouts.shop')

@section('title', 'Beranda — Toko Baju Online')

@section('content')
    <section class="rounded-xl bg-white p-8 shadow-sm">
        <h1 class="text-3xl font-bold">Toko Baju Online</h1>
        <p class="mt-2 text-gray-600">Pilih pakaian favoritmu dari koleksi terbaru kami.</p>
        <a href="{{ route('products.index') }}"
           class="mt-4 inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
            Lihat Semua Produk
        </a>
    </section>

    @if ($categories->isNotEmpty())
        <section class="mt-8">
            <div class="flex flex-wrap gap-2">
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                       class="rounded-full border border-gray-300 bg-white px-3 py-1 text-sm text-gray-700 hover:border-gray-400">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-8">
        <h2 class="text-xl font-semibold">Produk Terbaru</h2>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @forelse ($products as $product)
                @include('products._card', ['product' => $product])
            @empty
                <p class="text-gray-500">Belum ada produk yang tersedia.</p>
            @endforelse
        </div>
    </section>
@endsection
