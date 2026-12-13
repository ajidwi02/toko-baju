@extends('layouts.shop')

@section('title', 'Keranjang — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Keranjang</h1>

    @if ($items->isEmpty())
        <div class="mt-6 rounded-lg bg-white p-8 text-center shadow-sm">
            <p class="text-gray-600">Keranjang masih kosong.</p>
            <a href="{{ route('products.index') }}"
               class="mt-4 inline-block rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Lihat Katalog
            </a>
        </div>
    @else
        <div class="mt-6 overflow-x-auto bg-white shadow-sm sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Produk</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Harga</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Jumlah</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Subtotal</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @foreach ($items as $item)
                        @php
                            $product = $item->variant ? $item->variant->product : null;
                        @endphp
                        <tr>
                            <td class="px-6 py-4 text-sm">
                                @if ($product)
                                    <a href="{{ route('products.show', $product->slug) }}"
                                       class="font-medium text-gray-900 hover:underline">{{ $product->name }}</a>
                                    <div class="text-gray-500">
                                        {{ $item->variant->size }} / {{ $item->variant->color }} · {{ $item->variant->sku }}
                                    </div>
                                    <div class="text-xs text-gray-400">Stok tersedia: {{ $item->variant->stock }}</div>
                                @else
                                    <span class="font-medium text-gray-500">Produk tidak tersedia</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                @if ($product)
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1"
                                           max="{{ $item->variant->stock }}"
                                           class="w-20 rounded-md border-gray-300 shadow-sm">
                                    <button type="submit" class="text-indigo-600 hover:text-indigo-900">Ubah</button>
                                </form>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                @if ($product)
                                    Rp {{ number_format($product->price * $item->quantity, 0, ',', '.') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                <form method="POST" action="{{ route('cart.destroy', $item) }}"
                                      onsubmit="return confirm('Hapus item ini dari keranjang?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="3" class="px-6 py-4 text-right text-sm font-semibold text-gray-700">Total</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                            Rp {{ number_format($total, 0, ',', '.') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-4 flex justify-end">
            <a href="{{ route('checkout.index') }}"
               class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Lanjut ke Checkout
            </a>
        </div>
    @endif
@endsection
