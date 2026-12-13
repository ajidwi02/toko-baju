<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    /**
     * Hanya admin yang boleh mengirim form ini.
     * Middleware 'admin' sudah menjaga route; ini lapis kedua.
     *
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
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
        ];
    }
}
