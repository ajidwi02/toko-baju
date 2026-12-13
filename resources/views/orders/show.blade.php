@extends('layouts.shop')

@section('title', $order->order_number . ' — Toko Baju Online')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('orders.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">
                &larr; Kembali ke Pesanan
            </a>
            <h1 class="mt-2 text-2xl font-bold">Pesanan {{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-gray-500">Dibuat {{ $order->created_at->format('d M Y H:i') }}</p>
        </div>

        <div class="text-left sm:text-right">
            <span class="rounded bg-gray-100 px-3 py-1 text-sm font-semibold text-gray-700">
                {{ $order->status_label }}
            </span>

            @if ($order->isPendingPayment())
                <p class="mt-2 text-sm text-gray-600">
                    @if ($order->expires_at)
                        Bayar sebelum {{ $order->expires_at->format('d M Y H:i') }}
                    @endif
                </p>
            @endif

            @if ($order->isPendingPayment())
                <form method="POST" action="{{ route('orders.cancel', $order->order_number) }}" class="mt-3"
                      onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.');">
                    @csrf
                    <button type="submit" class="rounded-md border border-red-300 px-3 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">
                        Batalkan Pesanan
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Item Pesanan</h2>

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
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-3 py-3 text-sm">
                                    <span class="font-medium text-gray-900">{{ $item->product_name }}</span>
                                    <div class="text-gray-500">
                                        {{ $item->size }} / {{ $item->color }} · {{ $item->sku }}
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-sm text-gray-700">
                                    Rp {{ number_format($item->price, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3 text-sm text-gray-700">{{ $item->quantity }}</td>
                                <td class="px-3 py-3 text-sm font-semibold text-gray-900">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Alamat Pengiriman</h2>
                <p class="mt-3 text-sm font-medium text-gray-900">
                    {{ $order->recipient_name }} · {{ $order->phone }}
                </p>
                <p class="mt-1 text-sm text-gray-600">
                    {{ $order->address_line }},
                    {{ $order->district ? $order->district.', ' : '' }}{{ $order->city }},
                    {{ $order->province }} {{ $order->postal_code }}
                </p>
            </section>
        </div>

        <aside class="h-fit rounded-lg bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Ringkasan</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-600">Subtotal</dt>
                    <dd class="text-gray-900">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Ongkir</dt>
                    <dd class="text-gray-900">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between border-t border-gray-200 pt-2 font-bold">
                    <dt>Total</dt>
                    <dd>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </aside>
    </div>
@endsection
