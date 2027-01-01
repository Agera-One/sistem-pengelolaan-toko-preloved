<?php

namespace App\Observers;

use App\Enums\PakaianStatus;
use App\Models\DetailPenjualan;
use App\Models\Pakaian;

class DetailPenjualanObserver
{
    public function created(DetailPenjualan $detailPenjualan): void
    {
        $this->perbaruiStatusPakaian($detailPenjualan->pakaian_id, PakaianStatus::TERJUAL);
    }

    public function updated(DetailPenjualan $detailPenjualan): void
    {
        if (! $detailPenjualan->wasChanged('pakaian_id')) {
            return;
        }

        $pakaianLamaId = $detailPenjualan->getOriginal('pakaian_id');

        if ($pakaianLamaId) {
            $this->perbaruiStatusPakaian($pakaianLamaId, PakaianStatus::TERSEDIA);
        }

        $this->perbaruiStatusPakaian($detailPenjualan->pakaian_id, PakaianStatus::TERJUAL);
    }

    public function deleted(DetailPenjualan $detailPenjualan): void
    {
        $this->perbaruiStatusPakaian($detailPenjualan->pakaian_id, PakaianStatus::TERSEDIA);
    }

    private function perbaruiStatusPakaian(int|string|null $pakaianId, PakaianStatus $status): void
    {
        Pakaian::query()->find($pakaianId)?->update(['status' => $status]);
    }
}
