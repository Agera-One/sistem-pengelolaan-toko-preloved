<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembayaranPenjualanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pembayaran = $this->route('pembayaran_penjualan');

        return [
            'penjualan_id'          => [
                'required',
                'exists:penjualan,id',
                Rule::unique('pembayaran_penjualan', 'penjualan_id')
                    ->ignore($pembayaran instanceof Model ? $pembayaran->getKey() : $pembayaran),
            ],
            'tanggal'               => 'required|date',
            'metode_pembayaran'     => 'required|in:tunai,ewallet,bank',
        ];
    }

    public function messages(): array
    {
        return [
            'penjualan_id.required'      => 'Penjualan wajib dipilih',
            'penjualan_id.exists'        => 'Data penjualan tidak ditemukan.',
            'penjualan_id.unique'        => 'Penjualan ini sudah memiliki data pembayaran.',
            'tanggal.required'           => 'Tanggal bayar wajib diisi.',
            'tanggal.date'               => 'Format tanggal tidak valid.',
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'metode_pembayaran.in'       => 'Metode pembayaran harus tunai, e-wallet, atau bank.',
        ];
    }
}
