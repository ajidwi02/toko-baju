@extends('layouts.shop')

@section('title', 'Alamat Pengiriman — Toko Baju Online')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Alamat Pengiriman</h1>
        <a href="{{ route('addresses.create') }}"
           class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
            Tambah Alamat
        </a>
    </div>

    @if ($addresses->isEmpty())
        <div class="mt-6 rounded-lg bg-white p-8 text-center shadow-sm">
            <p class="text-gray-600">Belum ada alamat tersimpan.</p>
            <a href="{{ route('addresses.create') }}"
               class="mt-4 inline-block rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Tambah Alamat Pertama
            </a>
        </div>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($addresses as $address)
                <div class="rounded-lg bg-white p-4 shadow-sm">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">
                                {{ $address->label }}
                                @if ($address->is_default)
                                    <span class="ml-1 rounded bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Default</span>
                                @endif
                            </p>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ $address->recipient_name }} · {{ $address->phone }}
                            </p>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ $address->address_line }},
                                {{ $address->district ? $address->district.', ' : '' }}{{ $address->city }},
                                {{ $address->province }} {{ $address->postal_code }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3 text-sm">
                            <a href="{{ route('addresses.edit', $address) }}" class="text-indigo-600 hover:text-indigo-900">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('addresses.destroy', $address) }}"
                                  onsubmit="return confirm('Hapus alamat ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-6">
        <a href="{{ route('checkout.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">
            Kembali ke Checkout
        </a>
    </div>
@endsection
