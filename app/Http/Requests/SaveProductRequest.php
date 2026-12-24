<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public const SKU_USED = 'SKU sudah digunakan.';

    public function rules(): array
    {
        return [
            'sku' => ['bail', 'required', 'string', 'max:255', Rule::unique('products')->ignore($this->route('id'))],
            'name' => ['bail', 'required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.required' => 'SKU wajib diisi.',
            'sku.string' => 'SKU harus berupa teks.',
            'sku.max' => 'SKU maksimal 255 karakter.',
            'sku.unique' => self::SKU_USED,
            'name.required' => 'Nama barang wajib diisi.',
            'name.string' => 'Nama barang harus berupa teks.',
            'name.max' => 'Nama barang maksimal 255 karakter.',
        ];
    }
}
