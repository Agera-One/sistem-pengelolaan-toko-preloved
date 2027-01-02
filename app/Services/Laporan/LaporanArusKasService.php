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

        if ($this->jenisTermasuk($jenis, 'uang_masuk')) {
            $queryMasuk = PembayaranPenjualan::query()
                ->with('penjualan.pelanggan')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryMasuk, $q, 'penjualan.pelanggan');
            $this->append(
                $rows,
                $queryMasuk->get(),
                __('laporan.jenis.uang_masuk'),
                __('laporan.kategori.pembayaran_penjualan'),
                fn (PembayaranPenjualan $item) => $item->penjualan?->pelanggan?->nama,
                fn (PembayaranPenjualan $item) => $item->nominal,
                fn () => 0,
            );
        }

        if ($this->jenisTermasuk($jenis, 'uang_keluar')) {
            $querySupplier = PembayaranPembelian::query()
                ->with('pembelian.supplier')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($querySupplier, $q, 'pembelian.supplier');
            $this->append(
                $rows,
                $querySupplier->get(),
                __('laporan.jenis.uang_keluar'),
                __('laporan.kategori.bayar_supplier'),
                fn (PembayaranPembelian $item) => $item->pembelian?->supplier?->nama,
                fn () => 0,
                fn (PembayaranPembelian $item) => $item->nominal,
            );

            $queryRefund = Retur::query()
                ->with('penjualan.pelanggan')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryRefund, $q, 'penjualan.pelanggan');
            $this->append(
                $rows,
                $queryRefund->get(),
                __('laporan.jenis.uang_keluar'),
                __('laporan.kategori.refund_retur'),
                fn (Retur $item) => $item->penjualan?->pelanggan?->nama,
                fn () => 0,
                fn (Retur $item) => $item->total_refund,
            );

            $queryOngkir = Penjualan::query()
                ->with('pelanggan')
                ->whereBetween('tanggal', [$mulai, $selesai])
                ->where('ongkir', '>', 0);
            $this->applySearch($queryOngkir, $q, 'pelanggan');
            $this->append(
                $rows,
                $queryOngkir->get(),
                __('laporan.jenis.uang_keluar'),
                __('laporan.kategori.ongkir_kirim'),
                fn (Penjualan $item) => $item->pelanggan?->nama,
                fn () => 0,
                fn (Penjualan $item) => $item->ongkir,
            );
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

        if ($this->jenisTermasuk($jenis, 'pembelian')) {
            $queryPembelian = Pembelian::query()
                ->with('supplier')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryPembelian, $q, 'supplier');
            $this->append(
                $rows,
                $queryPembelian->get(),
                __('laporan.jenis.pembelian'),
                __('laporan.jenis.pembelian'),
                fn (Pembelian $item) => $item->supplier?->nama,
                fn (Pembelian $item) => $item->total,
                fn () => 0,
                fn (Pembelian $item) => $item->status->label(),
            );
        }

        if ($this->jenisTermasuk($jenis, 'penjualan')) {
            $queryPenjualan = Penjualan::query()
                ->with('pelanggan')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryPenjualan, $q, 'pelanggan');
            $this->append(
                $rows,
                $queryPenjualan->get(),
                __('laporan.jenis.penjualan'),
                __('laporan.jenis.penjualan'),
                fn (Penjualan $item) => $item->pelanggan?->nama,
                fn (Penjualan $item) => $item->total,
                fn () => 0,
                fn (Penjualan $item) => $item->status->label(),
            );
        }

        if ($this->jenisTermasuk($jenis, 'pembayaran_pembelian')) {
            $queryPembayaranPembelian = PembayaranPembelian::query()
                ->with('pembelian.supplier')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryPembayaranPembelian, $q, 'pembelian.supplier');
            $this->append(
                $rows,
                $queryPembayaranPembelian->get(),
                __('laporan.jenis.pembayaran_pembelian'),
                __('laporan.jenis.pembayaran_pembelian'),
                fn (PembayaranPembelian $item) => $item->pembelian?->supplier?->nama,
                fn (PembayaranPembelian $item) => $item->nominal,
                fn () => 0,
                fn () => __('laporan.status.tercatat'),
            );
        }

        if ($this->jenisTermasuk($jenis, 'pembayaran_penjualan')) {
            $queryPembayaranPenjualan = PembayaranPenjualan::query()
                ->with('penjualan.pelanggan')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryPembayaranPenjualan, $q, 'penjualan.pelanggan');
            $this->append(
                $rows,
                $queryPembayaranPenjualan->get(),
                __('laporan.jenis.pembayaran_penjualan'),
                __('laporan.jenis.pembayaran_penjualan'),
                fn (PembayaranPenjualan $item) => $item->penjualan?->pelanggan?->nama,
                fn (PembayaranPenjualan $item) => $item->nominal,
                fn () => 0,
                fn () => __('laporan.status.tercatat'),
            );
        }

        if ($this->jenisTermasuk($jenis, 'retur')) {
            $queryRetur = Retur::query()
                ->with('penjualan.pelanggan')
                ->whereBetween('tanggal', [$mulai, $selesai]);
            $this->applySearch($queryRetur, $q, 'penjualan.pelanggan');
            $this->append(
                $rows,
                $queryRetur->get(),
                __('laporan.jenis.retur'),
                __('laporan.jenis.retur'),
                fn (Retur $item) => $item->penjualan?->pelanggan?->nama,
                fn (Retur $item) => $item->total_refund,
                fn () => 0,
                fn () => __('laporan.status.tercatat'),
            );
        }

        return ['filter' => $filter, 'transactions' => $this->support->paginateCollection($this->sort($rows))];
    }

    private function jenisTermasuk(?string $jenis, string $kunci): bool
    {
        return $jenis === null || $jenis === '' || $jenis === __('laporan.jenis.'.$kunci);
    }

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

    private function append(
        Collection &$rows,
        Collection $items,
        string $kategori,
        string $jenis,
        callable $nama,
        callable $masuk,
        callable $keluar,
        ?callable $status = null,
    ): void {
        $rows = $rows->concat($items->map(function ($item) use ($kategori, $jenis, $nama, $masuk, $keluar, $status) {
            $nilaiMasuk = (int) $masuk($item);
            $nilaiKeluar = (int) $keluar($item);

            return [
                'tanggal' => $item->tanggal,
                'kategori' => $kategori,
                'jenis' => $jenis,
                'kode' => $item->kode,
                'nama' => $nama($item),
                'masuk' => $nilaiMasuk,
                'keluar' => $nilaiKeluar,
                'status' => $status ? $status($item) : null,
                'nominal' => $nilaiMasuk ?: $nilaiKeluar,
            ];
        }));
    }

    private function sort(Collection $items): Collection
    {
        return $items->sortBy(fn ($item) => [$item['tanggal']->toDateString(), $item['jenis'], $item['kode']])->values();
    }
}
