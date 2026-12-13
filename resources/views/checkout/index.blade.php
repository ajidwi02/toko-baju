@extends('layouts.shop')

@section('title', 'Checkout — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Checkout</h1>

    <form method="POST" action="{{ route('checkout.store') }}" class="mt-6">
        @csrf

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold">Alamat Pengiriman</h2>
                        <a href="{{ route('addresses.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">
                            Kelola Alamat
                        </a>
                    </div>

                    <div class="mt-4 space-y-3">
                        @foreach ($addresses as $address)
                            <label class="flex cursor-pointer items-start gap-3 rounded-md border border-gray-200 p-3 hover:border-gray-400">
                                <input type="radio" name="address_id" value="{{ $address->id }}" class="mt-1"
                                       @if ((int) old('address_id', $selectedAddressId) === $address->id) checked @endif>
                                <span>
                                    <span class="block text-sm font-semibold text-gray-900">
                                        {{ $address->label }}
                                        @if ($address->is_default)
                                            <span class="ml-1 rounded bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Default</span>
                                        @endif
                                    </span>
                                    <span class="block text-sm text-gray-600">
                                        {{ $address->recipient_name }} · {{ $address->phone }}
                                    </span>
                                    <span class="block text-sm text-gray-600">
                                        {{ $address->address_line }},
                                        {{ $address->district ? $address->district.', ' : '' }}{{ $address->city }},
                                        {{ $address->province }} {{ $address->postal_code }}
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold">Ringkasan Keranjang</h2>

                    <table class="mt-4 min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Produk</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Harga</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Qty</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($items as $item)
                                @php
                                    $product = $item->variant ? $item->variant->product : null;
                                @endphp
                                <tr>
                                    <td class="px-3 py-3 text-sm">
                                        @if ($product)
                                            <span class="font-medium text-gray-900">{{ $product->name }}</span>
                                            <div class="text-gray-500">
                                                {{ $item->variant->size }} / {{ $item->variant->color }} · {{ $item->variant->sku }}
                                            </div>
                                        @else
                                            <span class="font-medium text-gray-500">Produk tidak tersedia</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-sm text-gray-700">
                                        {{ $product ? 'Rp '.number_format($product->price, 0, ',', '.') : '—' }}
                                    </td>
                                    <td class="px-3 py-3 text-sm text-gray-700">{{ $item->quantity }}</td>
                                    <td class="px-3 py-3 text-sm font-semibold text-gray-900">
                                        {{ $product ? 'Rp '.number_format($product->price * $item->quantity, 0, ',', '.') : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            </div>

            <aside class="h-fit rounded-lg bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Total</h2>

                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-600">Subtotal</dt>
                        <dd class="text-gray-900">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-600">Ongkir</dt>
                        <dd class="text-gray-900">Rp {{ number_format($shippingCost, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-gray-200 pt-2 font-bold">
                        <dt>Total</dt>
                        <dd>Rp {{ number_format($total, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <button type="submit"
                        class="mt-6 w-full rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    Buat Pesanan
                </button>
                <a href="{{ route('cart.index') }}"
                   class="mt-3 block text-center text-sm text-gray-600 hover:text-gray-900">
                    Kembali ke Keranjang
                </a>
            </aside>
        </div>
    </form>
@endsection
