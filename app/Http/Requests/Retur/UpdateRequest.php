<?php

namespace App\Http\Requests\Retur;

use App\Enums\MetodePembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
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
        return [
            'penjualan_id.required' => 'Kode Penjualan wajib dipilih.',
            'penjualan_id.exists' => 'Penjualan tidak valid.',
            'tanggal.required' => 'Tanggal retur wajib diisi.',
            'detail_items.required' => 'Tambahkan minimal satu item retur.',
            'detail_items.min' => 'Tambahkan minimal satu item retur.',
            'detail_items.*.detail_penjualan_id.required' => 'Detail penjualan wajib dipilih.',
            'detail_items.*.detail_penjualan_id.distinct' => 'Ada item yang dipilih lebih dari satu kali.',
            'detail_items.*.alasan.required' => 'Alasan retur wajib diisi.',
            'detail_items.*.alasan.max' => 'Alasan retur maksimal 255 karakter.',
            'metode_refund.required' => 'Metode refund wajib dipilih.',
            'metode_refund.enum' => 'Metode refund tidak valid.',
        ];
    }
}
