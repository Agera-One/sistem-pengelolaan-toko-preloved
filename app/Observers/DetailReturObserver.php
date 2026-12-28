<?php

namespace App\Observers;

use App\Enums\PakaianStatus;
use App\Models\DetailRetur;

class DetailReturObserver
{
    public function updating(DetailRetur $detailRetur): bool
    {
        if ($detailRetur->isDirty('nominal_refund')) {
            throw new \RuntimeException('Kolom nominal_refund bersifat immutable dan tidak dapat diubah setelah record dibuat.');
        }

        return true;
    }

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
