<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pelanggan = $this->route('pelanggan');

        return [
            'nama' => 'required|string|max:255',
            'alamat' => 'required',
            'nomor_telepon' => [
                'required',
                'max:15',
                Rule::unique('pelanggan', 'nomor_telepon')->ignore($pelanggan),
            ],
        ];
    }

    public function messages(): array
    {
        return __('messages.validasi.pelanggan');
    }
}
