<?php

namespace App\Http\Requests;

class PembayaranPenjualanRequest extends PembayaranRequest
{
    protected function fieldTransaksi(): string
    {
        return 'penjualan_id';
    }

    protected function tabelTransaksi(): string
    {
        return 'penjualan';
    }

    protected function tabelPembayaran(): string
    {
        return 'pembayaran_penjualan';
    }

    protected function namaTransaksi(): string
    {
        return 'Penjualan';
    }
}
