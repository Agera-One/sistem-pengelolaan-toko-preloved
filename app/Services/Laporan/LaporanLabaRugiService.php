<?php

namespace App\Services\Laporan;

use App\Models\DetailPenjualan;
use App\Models\DetailRetur;
use App\Models\Penjualan;
use App\Models\Retur;
use Illuminate\Database\Eloquent\Builder;

class LaporanLabaRugiService
{
    public function __construct(
        protected LaporanSupport $support,
    ) {}

    public function labaRugi(array $query): array
    {
        $filter = $this->support->resolveFilter($query, false, ['jenis' => $query['jenis'] ?? null]);
        $mulai = $filter['mulai'];
        $selesai = $filter['selesai'];

        $sales = Penjualan::query()
            ->with('pelanggan')
            ->sudahBayar()
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->get();

        $returs = Retur::query()
            ->with('penjualan.pelanggan')
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->get();

        $omzet = (int) $sales->sum('subtotal');
        $refund = (int) $returs->sum('total_refund');
        $hppPenjualan = $this->hppPenjualan($mulai, $selesai);
        $hppRetur = $this->hppRetur($mulai, $selesai);
        $hpp = $hppPenjualan - $hppRetur;

        return [
            'filter' => $filter,
            'summary' => [
                'omzet' => $omzet,
                'refund' => $refund,
                'pendapatan_bersih' => $omzet - $refund,
                'hpp' => $hpp,
                'laba' => $omzet - $refund - $hpp,
            ],
            'details' => [
                'omzet' => $sales,
                'refund' => $returs,
                'hpp_penjualan' => $hppPenjualan,
                'hpp_retur' => $hppRetur,
            ],
        ];
    }

    private function hppPenjualan(string $mulai, string $selesai): int
    {
        return (int) DetailPenjualan::query()
            ->whereHas('penjualan', fn (Builder $penjualan) => $penjualan
                ->sudahBayar()
                ->whereBetween('tanggal', [$mulai, $selesai]))
            ->with('pakaian:id,harga_beli')
            ->get()
            ->sum(fn (DetailPenjualan $detail) => (int) $detail->pakaian?->harga_beli);
    }

    private function hppRetur(string $mulai, string $selesai): int
    {
        return (int) DetailRetur::query()
            ->whereHas('retur', fn (Builder $retur) => $retur->whereBetween('tanggal', [$mulai, $selesai]))
            ->with('detailPenjualan.pakaian:id,harga_beli')
            ->get()
            ->sum(fn (DetailRetur $detail) => (int) $detail->detailPenjualan?->pakaian?->harga_beli);
    }
}
