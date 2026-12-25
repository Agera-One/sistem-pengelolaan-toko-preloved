<?php

namespace App\Services\Laporan;

use App\Enums\PenjualanStatus;
use App\Models\Penjualan;
use App\Models\Retur;
use Illuminate\Support\Facades\DB;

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

        $sales = Penjualan::with('pelanggan')->where('status', PenjualanStatus::SUDAH_BAYAR->value)->whereBetween('tanggal', [$mulai, $selesai])->get();
        $returs = Retur::with('penjualan.pelanggan')->whereBetween('tanggal', [$mulai, $selesai])->get();
        $omzet = (int) $sales->sum('subtotal');
        $refund = (int) $returs->sum('total_refund');
        $hppPenjualan = (int) $this->hppPenjualan($mulai, $selesai);
        $hppRetur = (int) $this->hppRetur($mulai, $selesai);
        $hpp = $hppPenjualan - $hppRetur;

        return ['filter' => $filter, 'summary' => ['omzet' => $omzet, 'refund' => $refund, 'pendapatan_bersih' => $omzet - $refund, 'hpp' => $hpp, 'laba' => $omzet - $refund - $hpp], 'details' => ['omzet' => $sales, 'refund' => $returs, 'hpp_penjualan' => $hppPenjualan, 'hpp_retur' => $hppRetur]];
    }

    private function hppPenjualan(string $mulai, string $selesai): int
    {
        return (int) DB::table('detail_penjualan')
            ->join('penjualan', 'penjualan.id', '=', 'detail_penjualan.penjualan_id')
            ->join('pakaian', 'pakaian.id', '=', 'detail_penjualan.pakaian_id')
            ->where('penjualan.status', PenjualanStatus::SUDAH_BAYAR->value)
            ->whereBetween('penjualan.tanggal', [$mulai, $selesai])
            ->sum('pakaian.harga_beli');
    }

    private function hppRetur(string $mulai, string $selesai): int
    {
        return (int) DB::table('detail_retur')
            ->join('detail_penjualan', 'detail_penjualan.id', '=', 'detail_retur.detail_penjualan_id')
            ->join('pakaian', 'pakaian.id', '=', 'detail_penjualan.pakaian_id')
            ->join('retur', 'retur.id', '=', 'detail_retur.retur_id')
            ->whereBetween('retur.tanggal', [$mulai, $selesai])
            ->sum('pakaian.harga_beli');
    }
}
