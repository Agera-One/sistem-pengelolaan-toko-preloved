<?php

namespace App\Http\Requests;

use App\Enums\MetodePembayaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class PembayaranRequest extends FormRequest
{
    abstract protected function fieldTransaksi(): string;

    abstract protected function tabelTransaksi(): string;

    abstract protected function tabelPembayaran(): string;

    abstract protected function namaTransaksi(): string;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $field = $this->fieldTransaksi();
        $pembayaran = $this->route($this->tabelPembayaran());

        return [
            $field => [
                'required',
                "exists:{$this->tabelTransaksi()},id",
                Rule::unique($this->tabelPembayaran(), $field)
                    ->ignore($pembayaran instanceof Model ? $pembayaran->getKey() : $pembayaran),
            ],
            'tanggal' => ['required', 'date'],
            'metode_pembayaran' => ['required', Rule::enum(MetodePembayaran::class)],
        ];
    }

    public function messages(): array
    {
        $field = $this->fieldTransaksi();
        $transaksi = $this->namaTransaksi();

        return [
            "{$field}.required" => __('messages.validasi.pembayaran.required', ['transaksi' => $transaksi]),
            "{$field}.exists" => __('messages.validasi.pembayaran.exists', ['transaksi_lower' => strtolower($transaksi)]),
            "{$field}.unique" => __('messages.validasi.pembayaran.unique', ['transaksi' => $transaksi]),
            'tanggal.required' => __('messages.validasi.pembayaran.tanggal_required'),
            'tanggal.date' => __('messages.validasi.pembayaran.tanggal_date'),
            'metode_pembayaran.required' => __('messages.validasi.pembayaran.metode_required'),
            'metode_pembayaran.enum' => __('messages.validasi.pembayaran.metode_enum'),
        ];
    }
}
