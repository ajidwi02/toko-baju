<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit Varian — {{ $product->name }}
            </h2>
            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm text-gray-600 hover:underline">
                Kembali ke Produk
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @include('admin.partials.flash')
            @include('admin.partials.errors')

            @if ($variant->orderItems()->exists())
                <div class="mb-4 rounded border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
                    Varian ini sudah pernah dipesan, sehingga tidak bisa dihapus. Nonaktifkan dengan menghilangkan centang "Aktif".
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}">
                        @csrf
                        @method('PATCH')

                        @php
                            $isActiveChecked = session()->hasOldInput()
                                ? old('is_active') !== null
                                : $variant->is_active;
                        @endphp

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="size" class="block text-sm font-medium text-gray-700">Ukuran</label>
                                <input id="size" name="size" type="text" value="{{ old('size', $variant->size) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>

                            <div>
                                <label for="color" class="block text-sm font-medium text-gray-700">Warna</label>
                                <input id="color" name="color" type="text" value="{{ old('color', $variant->color) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>

                            <div>
                                <label for="sku" class="block text-sm font-medium text-gray-700">SKU</label>
                                <input id="sku" name="sku" type="text" value="{{ old('sku', $variant->sku) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>

                            <div>
                                <label for="stock" class="block text-sm font-medium text-gray-700">Stok</label>
                                <input id="stock" name="stock" type="number" min="0" value="{{ old('stock', $variant->stock) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mt-2 inline-flex items-center">
                                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300"
                                        {{ $isActiveChecked ? 'checked' : '' }}>
                                    <span class="ml-2 text-sm text-gray-700">Aktif (bisa dibeli)</span>
                                </label>
                            </div>
                        </div>

                        <div class="mt-6 flex items-center justify-end">
                            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm text-gray-600 hover:underline mr-4">Batal</a>
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
