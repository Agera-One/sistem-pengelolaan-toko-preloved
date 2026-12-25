<?php

namespace App\Services\Laporan;

use App\Models\PembayaranPembelian;
use App\Models\PembayaranPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Retur;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class LaporanArusKasService
{
    public function __construct(
        protected LaporanSupport $support,
    ) {}

    public function bukuHarian(array $query): array
    {
        $filter = $this->support->resolveFilter($query, true, ['jenis' => $query['jenis'] ?? null]);
        $q = $filter['q'];
        $jenis = $filter['jenis'];
        $mulai = $filter['mulai'];
        $selesai = $filter['selesai'];

        $rows = collect();

        if ($jenis === null || $jenis === '' || $jenis === 'Uang Masuk') {
            $queryMasuk = PembayaranPenjualan::with('penjualan.pelanggan')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryMasuk, $q, 'penjualan.pelanggan');
            $this->append($rows, $queryMasuk->get(), 'Uang Masuk', 'Pembayaran Penjualan', fn ($item) => $item->penjualan?->pelanggan?->nama, fn () => 0, fn ($item) => $item->nominal);
        }

        if ($jenis === null || $jenis === '' || $jenis === 'Uang Keluar') {
            $querySupplier = PembayaranPembelian::with('pembelian.supplier')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($querySupplier, $q, 'pembelian.supplier');
            $this->append($rows, $querySupplier->get(), 'Uang Keluar', 'Bayar Supplier', fn ($item) => $item->pembelian?->supplier?->nama, fn () => 0, fn ($item) => $item->nominal);

            $queryRefund = Retur::with('penjualan.pelanggan')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryRefund, $q, 'penjualan.pelanggan');
            $this->append($rows, $queryRefund->get(), 'Uang Keluar', 'Refund Retur', fn ($item) => $item->penjualan?->pelanggan?->nama, fn () => 0, fn ($item) => $item->total_refund);

            $queryOngkir = Penjualan::with('pelanggan')
                ->whereBetween('tanggal', [$mulai, $selesai])
                ->where('ongkir', '>', 0);
            $this->applySearch($queryOngkir, $q, 'pelanggan');
            $this->append($rows, $queryOngkir->get(), 'Uang Keluar', 'Ongkir Kirim', fn ($item) => $item->pelanggan?->nama, fn () => 0, fn ($item) => $item->ongkir);
        }

        return ['filter' => $filter, 'entries' => $this->support->paginateCollection($this->sort($rows))];
    }

    public function semuaTransaksi(array $query): array
    {
        $filter = $this->support->resolveFilter($query, false, ['jenis' => $query['jenis'] ?? null]);
        $q = $filter['q'];
        $jenis = $filter['jenis'];
        $mulai = $filter['mulai'];
        $selesai = $filter['selesai'];

        $rows = collect();

        if ($jenis === null || $jenis === '' || $jenis === 'Pembelian') {
            $queryPembelian = Pembelian::with('supplier')->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryPembelian, $q, 'supplier');
            $this->append($rows, $queryPembelian->get(), 'Pembelian', 'Pembelian', fn ($item) => $item->supplier?->nama, fn ($item) => $item->total, fn () => 0, fn ($item) => $item->status->label());
        }

        if ($jenis === null || $jenis === '' || $jenis === 'Penjualan') {
            $queryPenjualan = Penjualan::with('pelanggan')->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryPenjualan, $q, 'pelanggan');
            $this->append($rows, $queryPenjualan->get(), 'Penjualan', 'Penjualan', fn ($item) => $item->pelanggan?->nama, fn ($item) => $item->total, fn () => 0, fn ($item) => $item->status->label());
        }

        if ($jenis === null || $jenis === '' || $jenis === 'Pembayaran Pembelian') {
            $queryPembayaranPembelian = PembayaranPembelian::with('pembelian.supplier')->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryPembayaranPembelian, $q, 'pembelian.supplier');
            $this->append($rows, $queryPembayaranPembelian->get(), 'Pembayaran Pembelian', 'Pembayaran Pembelian', fn ($item) => $item->pembelian?->supplier?->nama, fn ($item) => $item->nominal, fn () => 0, fn () => 'Tercatat');
        }

        if ($jenis === null || $jenis === '' || $jenis === 'Pembayaran Penjualan') {
            $queryPembayaranPenjualan = PembayaranPenjualan::with('penjualan.pelanggan')->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryPembayaranPenjualan, $q, 'penjualan.pelanggan');
            $this->append($rows, $queryPembayaranPenjualan->get(), 'Pembayaran Penjualan', 'Pembayaran Penjualan', fn ($item) => $item->penjualan?->pelanggan?->nama, fn ($item) => $item->nominal, fn () => 0, fn () => 'Tercatat');
        }

        if ($jenis === null || $jenis === '' || $jenis === 'Retur') {
            $queryRetur = Retur::with('penjualan.pelanggan')->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryRetur, $q, 'penjualan.pelanggan');
            $this->append($rows, $queryRetur->get(), 'Retur', 'Retur', fn ($item) => $item->penjualan?->pelanggan?->nama, fn ($item) => $item->total_refund, fn () => 0, fn () => 'Tercatat');
        }

        return ['filter' => $filter, 'transactions' => $this->support->paginateCollection($this->sort($rows))];
    }

    /**
     * Dorong filter q ke SQL agar baris tak relevan tidak dimuat ke memori.
     */
    private function applySearch(Builder $query, ?string $q, ?string $relation): void
    {
        if ($q === null || trim($q) === '') {
            return;
        }

        $query->where(function (Builder $builder) use ($q, $relation) {
            $builder->where('kode', 'like', "%{$q}%");

            if ($relation !== null) {
                $builder->orWhereHas($relation, fn (Builder $related) => $related->where('nama', 'like', "%{$q}%"));
            }
        });
    }

    private function append(Collection &$rows, Collection $items, string $kategori, string $jenis, callable $nama, callable $masuk, callable $keluar, ?callable $status = null): void
    {
        $rows = $rows->concat($items->map(fn ($item) => ['tanggal' => $item->tanggal, 'kategori' => $kategori, 'jenis' => $jenis, 'kode' => $item->kode, 'nama' => $nama($item), 'masuk' => $masuk($item), 'keluar' => $keluar($item), 'status' => $status ? $status($item) : null, 'nominal' => $masuk($item) ?: $keluar($item)]));
    }

    private function sort(Collection $items): Collection
    {
        return $items->sortBy(fn ($item) => [$item['tanggal']->toDateString(), $item['jenis'], $item['kode']])->values();
    }
}
