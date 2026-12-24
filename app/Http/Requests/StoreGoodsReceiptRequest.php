<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGoodsReceiptRequest extends FormRequest
{
    public const REFERENCE_USED = 'Nomor referensi sudah digunakan.';

    public function rules(): array
    {
        return [
            'items' => ['bail', 'required', 'array', 'list', 'max:50'],
            'items.*.product_id' => ['bail', 'required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.qty' => ['bail', 'required', 'integer', 'between:1,1000000'],
            'reference_no' => ['bail', 'nullable', 'string', 'max:255', 'unique:goods_receipts'],
            'note' => ['bail', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.*' => 'Isi 1 sampai 50 barang.',
            'items.*.product_id.distinct' => 'Barang yang sama tidak boleh dipilih dua kali.',
            'items.*.product_id.*' => 'Pilih barang yang tersedia.',
            'items.*.qty.*' => 'Jumlah harus berupa bilangan bulat 1 sampai 1.000.000.',
            'reference_no.string' => 'Nomor referensi harus berupa teks.',
            'reference_no.max' => 'Nomor referensi maksimal 255 karakter.',
            'reference_no.unique' => self::REFERENCE_USED,
            'note.string' => 'Catatan harus berupa teks.',
            'note.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
