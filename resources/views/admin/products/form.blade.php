@php
    $isEdit = isset($product);

    // Checkbox: saat validasi gagal, input lama yang menentukan, bukan nilai DB.
    $isActiveChecked = session()->hasOldInput()
        ? old('is_active') !== null
        : ($isEdit ? $product->is_active : true);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="md:col-span-2">
        <label for="name" class="block text-sm font-medium text-gray-700">Nama Produk</label>
        <input id="name" name="name" type="text"
               value="{{ old('name', $isEdit ? $product->name : '') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        <p class="mt-1 text-xs text-gray-500">Slug dibuat otomatis dari nama.</p>
    </div>

    <div>
        <label for="category_id" class="block text-sm font-medium text-gray-700">Kategori</label>
        <select id="category_id" name="category_id"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
            <option value="">-- Pilih Kategori --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}"
                    {{ (string) old('category_id', $isEdit ? $product->category_id : '') === (string) $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="weight_gram" class="block text-sm font-medium text-gray-700">Berat (gram)</label>
        <input id="weight_gram" name="weight_gram" type="number" min="1"
               value="{{ old('weight_gram', $isEdit ? $product->weight_gram : 250) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
    </div>

    <div>
        <label for="price" class="block text-sm font-medium text-gray-700">Harga (Rupiah utuh)</label>
        <input id="price" name="price" type="number" min="0" step="1"
               value="{{ old('price', $isEdit ? $product->price : '') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        <p class="mt-1 text-xs text-gray-500">Contoh: 149000 (tanpa titik atau koma).</p>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Status</label>
        <label class="mt-2 inline-flex items-center">
            <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300"
                {{ $isActiveChecked ? 'checked' : '' }}>
            <span class="ml-2 text-sm text-gray-700">Aktif (tampil di katalog)</span>
        </label>
    </div>

    <div class="md:col-span-2">
        <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi (opsional)</label>
        <textarea id="description" name="description" rows="4"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description', $isEdit ? $product->description : '') }}</textarea>
    </div>
</div>
