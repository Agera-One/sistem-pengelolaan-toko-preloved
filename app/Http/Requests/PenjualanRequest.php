<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PenjualanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $ongkir = $this->input('ongkir');

        $this->merge([
            'ongkir' => $ongkir === '' || $ongkir === null ? 0 : $ongkir,
        ]);
    }

    public function rules(): array
    {
        return [
            'tanggal' => 'required|date',
            'pelanggan_id' => 'required|exists:pelanggan,id',
            'ongkir' => 'required|integer|min:0|max:999999999',
            'items' => 'required|array|min:1',
            'items.*.pakaian_id' => 'required|distinct|exists:pakaian,id',
            'items.*.harga_jual' => 'required|integer|min:1|max:999999999',
        ];
    }

    public function messages(): array
    {
        return __('messages.validasi.penjualan');
    }
}
