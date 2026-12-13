@extends('layouts.shop')

@section('title', 'Pesanan Saya — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Pesanan Saya</h1>

    @if ($orders->isEmpty())
        <div class="mt-6 rounded-lg bg-white p-8 text-center shadow-sm">
            <p class="text-gray-600">Belum ada pesanan.</p>
            <a href="{{ route('products.index') }}"
               class="mt-4 inline-block rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Mulai Belanja
            </a>
        </div>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($orders as $order)
                <div class="rounded-lg bg-white p-4 shadow-sm">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <a href="{{ route('orders.show', $order->order_number) }}"
                               class="font-semibold text-gray-900 hover:underline">
                                {{ $order->order_number }}
                            </a>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $order->created_at->format('d M Y H:i') }}
                                · {{ $order->items->sum('quantity') }} item
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700">
                                {{ $order->status_label }}
                            </span>
                            <span class="font-semibold text-gray-900">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $orders->links() }}
        </div>
    @endif
@endsection
