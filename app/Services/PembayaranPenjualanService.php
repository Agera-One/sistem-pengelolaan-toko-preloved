<?php

namespace App\Services;

use App\Enums\PenjualanStatus;
use App\Models\PembayaranPenjualan;
use App\Models\Penjualan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class PembayaranPenjualanService extends PembayaranService
{
    protected function modelPembayaran(): string
    {
        return PembayaranPenjualan::class;
    }

    protected function modelTransaksi(): string
    {
        return Penjualan::class;
    }

    protected function relasiPihak(): string
    {
        return 'pelanggan';
    }

    protected function kunciTransaksi(): string
    {
        return 'penjualan';
    }

    protected function fieldTransaksi(): string
    {
        return 'penjualan_id';
    }

    protected function statusBelumBayar(): PenjualanStatus
    {
        return PenjualanStatus::BELUM_BAYAR;
    }

    protected function generateKode(): string
    {
        return $this->codeGenerator->pembayaranPenjualan();
    }

    protected function pastikanBolehDihapus(Model $pembayaran): void
    {
        if ($pembayaran->penjualan->retur()->exists()) {
            throw ValidationException::withMessages([
                'pembayaran_penjualan' => __('messages.layanan.pembayaran_penjualan.tidak_bisa_dihapus'),
            ]);
        }
    }
}
