<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReturRequest extends FormRequest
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
            'metode_refund' => 'nullable|in:tunai,ewallet,bank',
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
            'metode_refund.in' => 'Metode refund tidak valid.',
        ];
    }
}
