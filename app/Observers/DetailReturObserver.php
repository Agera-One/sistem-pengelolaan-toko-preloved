<?php

namespace App\Observers;

use App\Enums\PakaianStatus;
use App\Models\DetailRetur;

class DetailReturObserver
{
    public function created(DetailRetur $detailRetur): void
    {
        $pakaian = $detailRetur->detailPenjualan?->pakaian;

        if (! $pakaian) {
            return;
        }

        $stillSold = $pakaian->detailPenjualan()
            ->whereKeyNot($detailRetur->detail_penjualan_id)
            ->exists();

        if ($stillSold) {
            return;
        }

        $pakaian->update([
            'status' => PakaianStatus::TERSEDIA->value,
        ]);
    }

    public function deleted(DetailRetur $detailRetur): void
    {
        $pakaian = $detailRetur->detailPenjualan?->pakaian;

        if (! $pakaian) {
            return;
        }

        $stillSold = $pakaian->detailPenjualan()
            ->whereKeyNot($detailRetur->detail_penjualan_id)
            ->exists();

        if (! $stillSold) {
            $pakaian->update([
                'status' => PakaianStatus::TERJUAL->value,
            ]);
        }
    }
}
