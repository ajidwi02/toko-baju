<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit Produk: {{ $product->name }}
            </h2>
            <a href="{{ route('admin.products.index') }}" class="text-sm text-gray-600 hover:underline">
                Kembali ke Daftar
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('admin.partials.flash')
            @include('admin.partials.errors')

            {{-- BAGIAN 1: DATA PRODUK --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Data Produk</h3>

                    <form method="POST" action="{{ route('admin.products.update', $product) }}">
                        @csrf
                        @method('PUT')
                        @include('admin.products.form')

                        <div class="mt-6 flex items-center justify-end">
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- BAGIAN 2: GAMBAR --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Gambar Produk</h3>

                    <form method="POST" action="{{ route('admin.products.images.store', $product) }}"
                          enctype="multipart/form-data" class="mb-6">
                        @csrf
                        <div class="flex items-end gap-4">
                            <div class="flex-1">
                                <label for="images" class="block text-sm font-medium text-gray-700">
                                    Unggah gambar (bisa pilih beberapa sekaligus)
                                </label>
                                <input id="images" name="images[]" type="file" multiple accept="image/*"
                                       class="mt-1 block w-full text-sm">
                                <p class="mt-1 text-xs text-gray-500">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB per gambar.</p>
                            </div>
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Unggah
                            </button>
                        </div>
                    </form>

                    @if ($product->images->isEmpty())
                        <p class="text-sm text-gray-500">Belum ada gambar.</p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($product->images as $image)
                                <div class="border rounded-lg p-3">
                                    <img src="{{ Storage::url($image->image_path) }}"
                                         alt="Gambar {{ $product->name }}"
                                         class="h-40 w-full object-cover rounded">

                                    <div class="mt-3 flex items-center justify-between">
                                        @if ($image->is_primary)
                                            <span class="text-xs font-semibold text-green-700">Gambar Utama</span>
                                        @else
                                            <form method="POST"
                                                  action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-xs text-indigo-600 hover:underline">
                                                    Jadikan Utama
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST"
                                              action="{{ route('admin.products.images.destroy', [$product, $image]) }}"
                                              onsubmit="return confirm('Hapus gambar ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-red-600 hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- BAGIAN 3: VARIAN --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Varian</h3>

                    @if ($product->variants->isEmpty())
                        <p class="text-sm text-gray-500 mb-4">Belum ada varian.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 mb-6">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Ukuran</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Warna</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">SKU</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Stok</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($product->variants as $variant)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $variant->size }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $variant->color }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500">{{ $variant->sku }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500">{{ $variant->stock }}</td>
                                        <td class="px-4 py-2 text-sm">
                                            @if ($variant->is_active)
                                                <span class="text-green-700">Aktif</span>
                                            @else
                                                <span class="text-gray-400">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-right text-sm">
                                            <a href="{{ route('admin.products.variants.edit', [$product, $variant]) }}"
                                               class="text-indigo-600 hover:underline">Edit</a>
                                            <form method="POST"
                                                  action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}"
                                                  class="inline-block ml-3"
                                                  onsubmit="return confirm('Hapus varian ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <h4 class="font-semibold text-gray-700 mb-2">Tambah Varian</h4>
                    <form method="POST" action="{{ route('admin.products.variants.store', $product) }}">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                            <div>
                                <label for="new-size" class="block text-sm text-gray-700">Ukuran</label>
                                <input id="new-size" name="size" type="text" value="{{ old('size') }}" placeholder="M"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>
                            <div>
                                <label for="new-color" class="block text-sm text-gray-700">Warna</label>
                                <input id="new-color" name="color" type="text" value="{{ old('color') }}" placeholder="Hitam"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>
                            <div>
                                <label for="new-sku" class="block text-sm text-gray-700">SKU</label>
                                <input id="new-sku" name="sku" type="text" value="{{ old('sku') }}" placeholder="KAOS-HTM-M"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>
                            <div>
                                <label for="new-stock" class="block text-sm text-gray-700">Stok</label>
                                <input id="new-stock" name="stock" type="number" min="0" value="{{ old('stock', 0) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            </div>
                            <div class="flex items-end">
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                    Tambah
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
