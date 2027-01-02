<?php

namespace App\Services\Laporan;

use App\Models\DetailPenjualan;
use App\Models\DetailRetur;
use App\Models\Pakaian;
use Illuminate\Database\Eloquent\Builder;

class LaporanStokService
{
    public function __construct(
        protected LaporanSupport $support,
    ) {}

    public function stokPakaian(array $query): array
    {
        $filter = $this->support->resolveFilter($query);
        [$mulai, $selesai] = [$filter['mulai'], $filter['selesai']];

        return [
            'filter' => $filter,
            'snapshot' => [
                'tersedia' => $this->support->kpi(__('laporan.kpi.tersedia'), Pakaian::tersedia()->count()),
                'terjual' => $this->support->kpi(__('laporan.kpi.terjual'), Pakaian::terjual()->count()),
                'modal_tersedia' => $this->support->kpi(
                    __('laporan.kpi.total_modal_tersedia'),
                    (int) Pakaian::tersedia()->sum('harga_beli')
                ),
            ],
            'pergerakan' => [
                'masuk' => $this->support->kpi(
                    __('laporan.kpi.masuk'),
                    Pakaian::query()
                        ->whereHas('pembelian', fn (Builder $pembelian) => $pembelian->whereBetween('tanggal', [$mulai, $selesai]))
                        ->count()
                ),
                'terjual' => $this->support->kpi(
                    __('laporan.kpi.terjual'),
                    DetailPenjualan::query()
                        ->whereHas('penjualan', fn (Builder $penjualan) => $penjualan->whereBetween('tanggal', [$mulai, $selesai]))
                        ->count()
                ),
                'diretur' => $this->support->kpi(
                    __('laporan.kpi.diretur'),
                    DetailRetur::query()
                        ->whereHas('retur', fn (Builder $retur) => $retur->whereBetween('tanggal', [$mulai, $selesai]))
                        ->count()
                ),
            ],
        ];
    }
}
