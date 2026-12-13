<a href="{{ route('products.show', $product->slug) }}"
   class="block bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition">
    @if ($product->primaryImage)
        <img src="{{ Storage::url($product->primaryImage->image_path) }}"
             alt="{{ $product->name }}"
             class="w-full h-56 object-cover bg-gray-100">
    @else
        <div class="w-full h-56 flex items-center justify-center bg-gray-100 text-sm text-gray-400">
            Tanpa gambar
        </div>
    @endif

    <div class="p-4">
        <p class="text-xs uppercase tracking-wide text-gray-500">{{ $product->category->name }}</p>
        <h3 class="mt-1 font-semibold text-gray-900">{{ $product->name }}</h3>
        <p class="mt-2 font-bold text-gray-900">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
    </div>
</a>
