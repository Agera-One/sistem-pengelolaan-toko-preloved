<?php

namespace App\Http\Requests;

class PembayaranPembelianRequest extends PembayaranRequest
{
    protected function fieldTransaksi(): string
    {
        return 'pembelian_id';
    }

    protected function tabelTransaksi(): string
    {
        return 'pembelian';
    }

    protected function tabelPembayaran(): string
    {
        return 'pembayaran_pembelian';
    }

    protected function namaTransaksi(): string
    {
        return 'Pembelian';
    }
}
