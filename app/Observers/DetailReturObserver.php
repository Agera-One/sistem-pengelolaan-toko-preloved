<?php

namespace App\Observers;

use App\Enums\PakaianStatus;
use App\Models\DetailRetur;
use App\Models\Pakaian;

class DetailReturObserver
{
    public function updating(DetailRetur $detailRetur): bool
    {
        if ($detailRetur->isDirty('nominal_refund')) {
            throw new \RuntimeException(__('messages.layanan.retur.nominal_immutable'));
        }

        return true;
    }

    public function created(DetailRetur $detailRetur): void
    {
        $pakaian = $detailRetur->detailPenjualan?->pakaian;

        if ($pakaian && ! $this->masihTerjual($pakaian, $detailRetur->detail_penjualan_id)) {
            $pakaian->update(['status' => PakaianStatus::TERSEDIA]);
        }
    }

    public function deleted(DetailRetur $detailRetur): void
    {
        $pakaian = $detailRetur->detailPenjualan?->pakaian;

        if ($pakaian && ! $this->masihTerjual($pakaian, $detailRetur->detail_penjualan_id)) {
            $pakaian->update(['status' => PakaianStatus::TERJUAL]);
        }
    }

    private function masihTerjual(Pakaian $pakaian, int|string $detailPenjualanId): bool
    {
        return $pakaian->detailPenjualan()
            ->whereKeyNot($detailPenjualanId)
            ->exists();
    }
}
