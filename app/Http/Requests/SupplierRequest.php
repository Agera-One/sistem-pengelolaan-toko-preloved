<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $supplier = $this->route('supplier');

        return [
            'nama' => 'required|string|max:255',
            'kabupaten_kota' => 'required|string|max:255',
            'nomor_telepon' => [
                'required',
                'max:15',
                Rule::unique('supplier', 'nomor_telepon')->ignore($supplier),
            ],
        ];
    }

    public function messages(): array
    {
        return __('messages.validasi.supplier');
    }
}
