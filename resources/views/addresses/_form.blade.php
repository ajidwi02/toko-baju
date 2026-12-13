<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="label" class="block text-sm font-medium text-gray-700">Label</label>
        <input id="label" type="text" name="label" value="{{ old('label', $address->label ?? '') }}"
               placeholder="Rumah / Kantor"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="recipient_name" class="block text-sm font-medium text-gray-700">Nama Penerima</label>
        <input id="recipient_name" type="text" name="recipient_name" value="{{ old('recipient_name', $address->recipient_name ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="phone" class="block text-sm font-medium text-gray-700">Telepon</label>
        <input id="phone" type="text" name="phone" value="{{ old('phone', $address->phone ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="postal_code" class="block text-sm font-medium text-gray-700">Kode Pos</label>
        <input id="postal_code" type="text" name="postal_code" value="{{ old('postal_code', $address->postal_code ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="province" class="block text-sm font-medium text-gray-700">Provinsi</label>
        <input id="province" type="text" name="province" value="{{ old('province', $address->province ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="city" class="block text-sm font-medium text-gray-700">Kota / Kabupaten</label>
        <input id="city" type="text" name="city" value="{{ old('city', $address->city ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div>
        <label for="district" class="block text-sm font-medium text-gray-700">Kecamatan (opsional)</label>
        <input id="district" type="text" name="district" value="{{ old('district', $address->district ?? '') }}"
               class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
    </div>

    <div class="sm:col-span-2">
        <label for="address_line" class="block text-sm font-medium text-gray-700">Alamat Lengkap</label>
        <textarea id="address_line" name="address_line" rows="3"
                  class="mt-1 w-full rounded-md border-gray-300 shadow-sm">{{ old('address_line', $address->address_line ?? '') }}</textarea>
    </div>

    <div class="sm:col-span-2">
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_default" value="1"
                   @if (old('is_default', $address->is_default ?? false)) checked @endif>
            Jadikan alamat default
        </label>
        <p class="mt-1 text-xs text-gray-500">
            Alamat pertama otomatis menjadi default. Alamat default dipilih lebih dulu saat checkout.
        </p>
    </div>
</div>
