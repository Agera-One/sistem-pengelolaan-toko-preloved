<?php

namespace App\Http\Requests\Retur;

use App\Enums\MetodePembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ReturRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'penjualan_id' => 'required|exists:penjualan,id',
            'tanggal' => 'required|date',
            'metode_refund' => ['required', Rule::enum(MetodePembayaran::class)],
            'detail_items' => 'required|array|min:1',
            'detail_items.*.detail_penjualan_id' => 'required|distinct|integer',
            'detail_items.*.alasan' => 'required|string|max:255',
        ];
    }

    public function messages(): array
    {
        return __('messages.validasi.retur');
    }
}
