<?php

namespace App\Http\Requests;

use App\Enums\KategoriPakaian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PakaianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => 'required|string|max:255',
            'lingkar' => 'required|numeric|min:1',
            'panjang' => 'required|numeric|min:1',
            'kategori' => ['required', Rule::enum(KategoriPakaian::class)],
            'harga_jual' => 'required|numeric|min:1|gt:harga_beli',
        ];
    }

    public function messages(): array
    {
        return __('messages.validasi.pakaian');
    }
}
