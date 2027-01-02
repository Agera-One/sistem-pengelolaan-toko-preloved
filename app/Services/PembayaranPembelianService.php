<?php

namespace App\Services;

use App\Enums\PembelianStatus;
use App\Models\PembayaranPembelian;
use App\Models\Pembelian;

class PembayaranPembelianService extends PembayaranService
{
    protected function modelPembayaran(): string
    {
        return PembayaranPembelian::class;
    }

    protected function modelTransaksi(): string
    {
        return Pembelian::class;
    }

    protected function relasiPihak(): string
    {
        return 'supplier';
    }

    protected function kunciTransaksi(): string
    {
        return 'pembelian';
    }

    protected function fieldTransaksi(): string
    {
        return 'pembelian_id';
    }

    protected function statusBelumBayar(): PembelianStatus
    {
        return PembelianStatus::BELUM_BAYAR;
    }

    protected function generateKode(): string
    {
        return $this->codeGenerator->pembayaranPembelian();
    }
}
