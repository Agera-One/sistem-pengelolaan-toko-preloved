<?php

namespace App\Observers;

use App\Enums\PembelianStatus;
use App\Enums\PenjualanStatus;
use App\Models\PembayaranPembelian;
use App\Models\PembayaranPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;

class PembayaranObserver
{
    public function created(PembayaranPembelian|PembayaranPenjualan $pembayaran): void
    {
        $transaksi = $this->konfigurasiTransaksi($pembayaran);

        $this->setStatus(
            $transaksi['model'],
            $pembayaran->{$transaksi['foreign_key']},
            $transaksi['status_sudah_bayar']
        );
    }

    public function updated(PembayaranPembelian|PembayaranPenjualan $pembayaran): void
    {
        $transaksi = $this->konfigurasiTransaksi($pembayaran);
        $foreignKey = $transaksi['foreign_key'];

        if ($pembayaran->wasChanged($foreignKey)) {
            $transaksiLamaId = $pembayaran->getOriginal($foreignKey);
            $masihAda = $pembayaran->newQuery()
                ->where($foreignKey, $transaksiLamaId)
                ->exists();

            $this->setStatus(
                $transaksi['model'],
                $transaksiLamaId,
                $masihAda ? $transaksi['status_sudah_bayar'] : $transaksi['status_belum_bayar']
            );
        }

        $this->setStatus(
            $transaksi['model'],
            $pembayaran->{$foreignKey},
            $transaksi['status_sudah_bayar']
        );
    }

    public function deleted(PembayaranPembelian|PembayaranPenjualan $pembayaran): void
    {
        $transaksi = $this->konfigurasiTransaksi($pembayaran);
        $foreignKey = $transaksi['foreign_key'];
        $transaksiId = $pembayaran->{$foreignKey};

        $masihAda = $pembayaran->newQuery()
            ->where($foreignKey, $transaksiId)
            ->exists();

        $this->setStatus(
            $transaksi['model'],
            $transaksiId,
            $masihAda ? $transaksi['status_sudah_bayar'] : $transaksi['status_belum_bayar']
        );
    }

    private function konfigurasiTransaksi(PembayaranPembelian|PembayaranPenjualan $pembayaran): array
    {
        if ($pembayaran instanceof PembayaranPembelian) {
            return [
                'model' => Pembelian::class,
                'foreign_key' => 'pembelian_id',
                'status_sudah_bayar' => PembelianStatus::SUDAH_BAYAR,
                'status_belum_bayar' => PembelianStatus::BELUM_BAYAR,
            ];
        }

        return [
            'model' => Penjualan::class,
            'foreign_key' => 'penjualan_id',
            'status_sudah_bayar' => PenjualanStatus::SUDAH_BAYAR,
            'status_belum_bayar' => PenjualanStatus::BELUM_BAYAR,
        ];
    }

    private function setStatus(
        string $model,
        int|string|null $id,
        PembelianStatus|PenjualanStatus $status,
    ): void {
        $model::query()->find($id)?->update(['status' => $status]);
    }
}
