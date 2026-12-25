<?php

namespace App\Services;

use App\Enums\PenjualanStatus;
use App\Models\PembayaranPembelian;
use App\Models\PembayaranPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Retur;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanPhase2BService
{
    public function bukuHarian(array $query): array
    {
        $filter = $this->filter($query, true);
        $rows = collect();
        $this->append($rows, PembayaranPenjualan::with('penjualan.pelanggan')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get(), 'Uang Masuk', 'Pembayaran Penjualan', fn ($item) => $item->penjualan?->pelanggan?->nama, fn ($item) => $item->nominal, fn () => 0);
        $this->append($rows, PembayaranPembelian::with('pembelian.supplier')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get(), 'Uang Keluar', 'Bayar Supplier', fn ($item) => $item->pembelian?->supplier?->nama, fn () => 0, fn ($item) => $item->nominal);
        $this->append($rows, Retur::with('penjualan.pelanggan')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get(), 'Uang Keluar', 'Refund Retur', fn ($item) => $item->penjualan?->pelanggan?->nama, fn () => 0, fn ($item) => $item->total_refund);
        $this->append($rows, Penjualan::with('pelanggan')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get(), 'Uang Keluar', 'Ongkir Kirim', fn ($item) => $item->pelanggan?->nama, fn () => 0, fn ($item) => $item->ongkir);

        if ($filter['jenis']) {
            $rows = $rows->where('kategori', $filter['jenis']);
        }
        if ($filter['q']) {
            $rows = $rows->filter(fn ($row) => str_contains(strtolower($row['kode'].' '.$row['nama']), strtolower($filter['q'])));
        }

        return ['filter' => $filter, 'entries' => $this->paginate($this->sort($rows))];
    }

    public function semuaTransaksi(array $query): array
    {
        $filter = $this->filter($query);
        $rows = collect();
        $this->append($rows, Pembelian::with('supplier')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get(), 'Pembelian', 'Pembelian', fn ($item) => $item->supplier?->nama, fn ($item) => $item->total, fn () => 0, fn ($item) => $item->status->label());
        $this->append($rows, Penjualan::with('pelanggan')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get(), 'Penjualan', 'Penjualan', fn ($item) => $item->pelanggan?->nama, fn ($item) => $item->total, fn () => 0, fn ($item) => $item->status->label());
        $this->append($rows, PembayaranPembelian::with('pembelian.supplier')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get(), 'Pembayaran Pembelian', 'Pembayaran Pembelian', fn ($item) => $item->pembelian?->supplier?->nama, fn ($item) => $item->nominal, fn () => 0, fn () => 'Tercatat');
        $this->append($rows, PembayaranPenjualan::with('penjualan.pelanggan')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get(), 'Pembayaran Penjualan', 'Pembayaran Penjualan', fn ($item) => $item->penjualan?->pelanggan?->nama, fn ($item) => $item->nominal, fn () => 0, fn () => 'Tercatat');
        $this->append($rows, Retur::with('penjualan.pelanggan')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get(), 'Retur', 'Retur', fn ($item) => $item->penjualan?->pelanggan?->nama, fn ($item) => $item->total_refund, fn () => 0, fn () => 'Tercatat');
        if ($filter['jenis']) {
            $rows = $rows->where('kategori', $filter['jenis']);
        }
        if ($filter['q']) {
            $rows = $rows->filter(fn ($row) => str_contains(strtolower($row['kode'].' '.$row['nama']), strtolower($filter['q'])));
        }

        return ['filter' => $filter, 'transactions' => $this->paginate($this->sort($rows))];
    }

    public function labaRugi(array $query): array
    {
        $filter = $this->filter($query);
        $sales = Penjualan::with('pelanggan')->where('status', PenjualanStatus::SUDAH_BAYAR->value)->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get();
        $returs = Retur::with('penjualan.pelanggan')->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])->get();
        $omzet = $sales->sum('subtotal');
        $refund = $returs->sum('total_refund');
        $hppPenjualan = $this->hppPenjualan($filter);
        $hppRetur = $this->hppRetur($filter);
        $hpp = $hppPenjualan - $hppRetur;

        return ['filter' => $filter, 'summary' => ['omzet' => $omzet, 'refund' => $refund, 'pendapatan_bersih' => $omzet - $refund, 'hpp' => $hpp, 'laba' => $omzet - $refund - $hpp], 'details' => ['omzet' => $sales, 'refund' => $returs, 'hpp_penjualan' => $hppPenjualan, 'hpp_retur' => $hppRetur]];
    }

    private function hppPenjualan(array $filter): int
    {
        return DB::table('detail_penjualan')->join('penjualan', 'penjualan.id', '=', 'detail_penjualan.penjualan_id')->join('pakaian', 'pakaian.id', '=', 'detail_penjualan.pakaian_id')->where('penjualan.status', PenjualanStatus::SUDAH_BAYAR->value)->whereBetween('penjualan.tanggal', [$filter['mulai'], $filter['selesai']])->sum('pakaian.harga_beli');
    }

    private function hppRetur(array $filter): int
    {
        return DB::table('detail_retur')->join('detail_penjualan', 'detail_penjualan.id', '=', 'detail_retur.detail_penjualan_id')->join('pakaian', 'pakaian.id', '=', 'detail_penjualan.pakaian_id')->join('retur', 'retur.id', '=', 'detail_retur.retur_id')->whereBetween('retur.tanggal', [$filter['mulai'], $filter['selesai']])->sum('pakaian.harga_beli');
    }

    private function filter(array $query, bool $today = false): array
    {
        $start = $today ? now()->toDateString() : now()->startOfMonth()->toDateString();
        $end = $today ? $start : now()->endOfMonth()->toDateString();

        return ['q' => $query['q'] ?? null, 'jenis' => $query['jenis'] ?? null, 'mulai' => $query['tanggal_mulai'] ?? $start, 'selesai' => $query['tanggal_selesai'] ?? $end];
    }

    private function append(Collection &$rows, Collection $items, string $kategori, string $jenis, callable $nama, callable $masuk, callable $keluar, ?callable $status = null): void
    {
        $rows = $rows->concat($items->map(fn ($item) => ['tanggal' => $item->tanggal, 'kategori' => $kategori, 'jenis' => $jenis, 'kode' => $item->kode, 'nama' => $nama($item), 'masuk' => $masuk($item), 'keluar' => $keluar($item), 'status' => $status ? $status($item) : null, 'nominal' => $masuk($item) ?: $keluar($item)]));
    }

    private function sort(Collection $items): Collection
    {
        return $items->sortBy(fn ($item) => [$item['tanggal']->toDateString(), $item['jenis'], $item['kode']])->values();
    }

    private function paginate(Collection $items): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator($items->forPage($page, 10)->values(), $items->count(), 10, $page, ['path' => request()->url(), 'query' => request()->query()]);
    }
}
