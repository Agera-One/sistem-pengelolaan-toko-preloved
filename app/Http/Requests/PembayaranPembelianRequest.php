<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembayaranPembelianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pembayaran = $this->route('pembayaran_pembelian');

        return [
            'pembelian_id'          => [
                'required',
                'exists:pembelian,id',
                Rule::unique('pembayaran_pembelian', 'pembelian_id')
                    ->ignore($pembayaran instanceof Model ? $pembayaran->getKey() : $pembayaran),
            ],
            'tanggal'               => 'required|date',
            'metode_pembayaran'     => 'required|in:tunai,ewallet,bank',
        ];
    }

    public function messages(): array
    {
        return [
            'pembelian_id.required'      => 'Pembelian wajib dipilih',
            'pembelian_id.exists'        => 'Data pembelian tidak ditemukan.',
            'pembelian_id.unique'        => 'Pembelian ini sudah memiliki data pembayaran.',
            'tanggal.required'           => 'Tanggal bayar wajib diisi.',
            'tanggal.date'               => 'Format tanggal tidak valid.',
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'metode_pembayaran.in'       => 'Metode pembayaran harus tunai, e-wallet, atau bank.',
        ];
    }
}
