<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductVariantRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    /**
     * @return array
     */
    public function rules()
    {
        $product = $this->route('product');
        $variant = $this->route('variant'); // null saat tambah varian

        $skuUnique = Rule::unique('product_variants', 'sku');

        // Kombinasi ukuran + warna harus unik PER PRODUK.
        $comboUnique = Rule::unique('product_variants', 'size')
            ->where('product_id', $product->id)
            ->where('color', $this->input('color'));

        if ($variant !== null) {
            $skuUnique->ignore($variant->id);
            $comboUnique->ignore($variant->id);
        }

        return [
            'size' => ['required', 'string', 'max:10', $comboUnique],
            'color' => ['required', 'string', 'max:30'],
            'sku' => ['required', 'string', 'max:50', $skuUnique],
            'stock' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array
     */
    public function messages()
    {
        return [
            'sku.unique' => 'SKU sudah dipakai varian lain.',
            'size.unique' => 'Kombinasi ukuran + warna ini sudah ada untuk produk ini.',
            'stock.min' => 'Stok tidak boleh negatif.',
        ];
    }
}
