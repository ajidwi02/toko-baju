<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            // Rupiah utuh: bilangan bulat >= 0, tanpa titik/koma.
            // Batas atas dibuat wajar agar tidak overflow saat ditampilkan.
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            // unsignedSmallInteger di MySQL: maksimal 65535.
            'weight_gram' => ['required', 'integer', 'min:1', 'max:65535'],
            // Checkbox: nilai "1" jika dicentang, tidak dikirim jika tidak.
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array
     */
    public function messages()
    {
        return [
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'price.integer' => 'Harga harus berupa angka bulat Rupiah (contoh: 149000), tanpa titik atau koma.',
            'weight_gram.max' => 'Berat maksimal 65535 gram.',
        ];
    }
}
