@extends('layouts.shop')

@section('title', 'Katalog — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Katalog</h1>

    <form method="GET" action="{{ route('products.index') }}" class="mt-4 flex flex-wrap items-center gap-2">
        @if ($categorySlug !== '')
            <input type="hidden" name="category" value="{{ $categorySlug }}">
        @endif

        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama produk..."
               class="w-72 rounded-md border-gray-300 shadow-sm">

        <button type="submit"
                class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
            Cari
        </button>

        @if ($search !== '' || $categorySlug !== '')
            <a href="{{ route('products.index') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
        @endif
    </form>

    <div class="mt-4 flex flex-wrap gap-2">
        <a href="{{ route('products.index', $search !== '' ? ['q' => $search] : []) }}"
           class="rounded-full border px-3 py-1 text-sm {{ $categorySlug === '' ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-gray-400' }}">
            Semua
        </a>

        @foreach ($categories as $category)
            <a href="{{ route('products.index', array_filter(['category' => $category->slug, 'q' => $search])) }}"
               class="rounded-full border px-3 py-1 text-sm {{ $categorySlug === $category->slug ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-gray-400' }}">
                {{ $category->name }}
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @forelse ($products as $product)
            @include('products._card', ['product' => $product])
        @empty
            <p class="text-gray-500">Tidak ada produk yang cocok.</p>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $products->links() }}
    </div>
@endsection
