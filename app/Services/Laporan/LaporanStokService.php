<?php

namespace App\Services\Laporan;

use App\Enums\PakaianStatus;
use App\Models\Pakaian;
use Illuminate\Support\Facades\DB;

class LaporanStokService
{
    public function __construct(
        protected LaporanSupport $support,
    ) {}

    public function stokPakaian(array $query): array
    {
        $filter = $this->support->resolveFilter($query);
        [$mulai, $selesai] = [$filter['mulai'], $filter['selesai']];

        $snapshot = [
            'tersedia' => $this->support->kpi('Tersedia', Pakaian::where('status', PakaianStatus::TERSEDIA->value)->count()),
            'terjual' => $this->support->kpi('Terjual', Pakaian::where('status', PakaianStatus::TERJUAL->value)->count()),
            'modal_tersedia' => $this->support->kpi(
                'Total Modal Tersedia',
                (int) Pakaian::where('status', PakaianStatus::TERSEDIA->value)->sum('harga_beli')
            ),
        ];

        $masuk = (int) DB::table('pakaian')
            ->join('pembelian', 'pembelian.id', '=', 'pakaian.pembelian_id')
            ->whereBetween('pembelian.tanggal', [$mulai, $selesai])
            ->count('pakaian.id');

        $terjual = (int) DB::table('detail_penjualan')
            ->join('penjualan', 'penjualan.id', '=', 'detail_penjualan.penjualan_id')
            ->whereBetween('penjualan.tanggal', [$mulai, $selesai])
            ->count('detail_penjualan.id');

        $diretur = (int) DB::table('detail_retur')
            ->join('retur', 'retur.id', '=', 'detail_retur.retur_id')
            ->whereBetween('retur.tanggal', [$mulai, $selesai])
            ->count('detail_retur.id');

        return [
            'filter' => $filter,
            'snapshot' => $snapshot,
            'pergerakan' => [
                'masuk' => $this->support->kpi('Masuk', $masuk),
                'terjual' => $this->support->kpi('Terjual', $terjual),
                'diretur' => $this->support->kpi('Diretur', $diretur),
            ],
        ];
    }
}
