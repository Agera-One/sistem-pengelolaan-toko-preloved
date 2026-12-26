<?php

namespace App\Services\Laporan;

use App\Enums\PembelianStatus;
use App\Enums\PenjualanStatus;
use App\Models\Pelanggan;
use App\Models\PembayaranPembelian;
use App\Models\PembayaranPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Retur;
use App\Models\Supplier;
use Illuminate\Support\Collection;

class LaporanPihakService
{
    public function __construct(
        protected LaporanSupport $support,
    ) {}

    /**
     * Laporan Semua Pihak: daftar tagihan terbuka lintas periode
     * berdasarkan status saat ini (belum bayar).
     */
    public function semuaPihak(array $query): array
    {
        $rawJenis = $query['jenis'] ?? 'semua';
        $jenis = in_array($rawJenis, ['semua', 'pelanggan', 'supplier'], true) ? $rawJenis : 'semua';
        $q = $query['q'] ?? null;

        $rows = collect();

        if (in_array($jenis, ['semua', 'pelanggan'], true)) {
            Penjualan::with('pelanggan')
                ->where('status', PenjualanStatus::BELUM_BAYAR->value)
                ->when($q, function ($builder) use ($q) {
                    $builder->where(function ($sub) use ($q) {
                        $sub->where('kode', 'like', "%{$q}%")
                            ->orWhereHas('pelanggan', fn ($pelanggan) => $pelanggan->where('nama', 'like', "%{$q}%"));
                    });
                })
                ->orderBy('tanggal')
                ->get()
                ->each(function (Penjualan $penjualan) use ($rows) {
                    $rows->push([
                        'kode' => $penjualan->kode,
                        'nama' => $penjualan->pelanggan?->nama ?? '-',
                        'jenis' => 'Pelanggan',
                        'tanggal' => $penjualan->tanggal,
                        'tagihan' => (int) $penjualan->total,
                        'pembayaran' => 0,
                        'sisa' => (int) $penjualan->total,
                        'url' => route('penjualan.show', $penjualan),
                    ]);
                });
        }

        if (in_array($jenis, ['semua', 'supplier'], true)) {
            Pembelian::with('supplier')
                ->where('status', PembelianStatus::BELUM_BAYAR->value)
                ->when($q, function ($builder) use ($q) {
                    $builder->where(function ($sub) use ($q) {
                        $sub->where('kode', 'like', "%{$q}%")
                            ->orWhereHas('supplier', fn ($supplier) => $supplier->where('nama', 'like', "%{$q}%"));
                    });
                })
                ->orderBy('tanggal')
                ->get()
                ->each(function (Pembelian $pembelian) use ($rows) {
                    $rows->push([
                        'kode' => $pembelian->kode,
                        'nama' => $pembelian->supplier?->nama ?? '-',
                        'jenis' => 'Supplier',
                        'tanggal' => $pembelian->tanggal,
                        'tagihan' => (int) $pembelian->total,
                        'pembayaran' => 0,
                        'sisa' => (int) $pembelian->total,
                        'url' => route('pembelian.show', $pembelian),
                    ]);
                });
        }

        $rows = $rows->sortBy('tanggal')->values();

        return [
            'filter' => ['jenis' => $jenis, 'q' => $q],
            'jenis' => $jenis,
            'q' => $q,
            'entries' => $this->support->paginateCollection($rows),
            'kpi' => [
                'total' => $this->support->kpi('Total Tagihan Terbuka', $rows->sum('tagihan')),
                'pelanggan' => $this->support->kpi('Tagihan Pelanggan', $rows->where('jenis', 'Pelanggan')->sum('tagihan')),
                'supplier' => $this->support->kpi('Tagihan ke Supplier', $rows->where('jenis', 'Supplier')->sum('tagihan')),
            ],
        ];
    }

    /**
     * Laporan Supplier: agregasi Tagihan, Pembayaran, dan Sisa
     * per supplier. Setiap kolom dihitung lewat query agregasi GROUP BY
     * terpisah (tanpa join ke detail_penjualan/detail_retur) agar tidak
     * ada double-counting dan tidak ada N+1 query di dalam loop.
     */
    public function supplier(array $query): array
    {
        $filter = $this->support->resolveFilter($query);
        $supplierId = ($raw = $query['supplier_id'] ?? null) !== null && $raw !== '' && (int) $raw > 0 ? (int) $raw : null;
        $q = $query['q'] ?? null;
        $mulai = $filter['mulai'];
        $selesai = $filter['selesai'];

        $suppliers = Supplier::orderBy('nama')->get();
        $agregasiIds = $supplierId !== null ? collect([$supplierId]) : $suppliers->pluck('id');

        $tagihanMap = $this->tagihanPembelianPerSupplier($agregasiIds, $mulai, $selesai);
        $pembayaranMap = $this->pembayaranPembelianPerSupplier($agregasiIds, $mulai, $selesai);
        $sisaMap = $this->sisaPembelianPerSupplier($agregasiIds, $mulai, $selesai);

        $rows = collect();

        foreach ($suppliers as $supplier) {
            if ($supplierId !== null && $supplier->id !== $supplierId) {
                continue;
            }

            $tagihan = $tagihanMap[$supplier->id] ?? 0;
            $pembayaran = $pembayaranMap[$supplier->id] ?? 0;
            $sisa = $sisaMap[$supplier->id] ?? 0;

            if ($q && ! $this->supplierCocokDenganCari($supplier, $q, $filter)) {
                continue;
            }

            $rows->push([
                'kode' => $supplier->kode,
                'nama' => $supplier->nama,
                'supplier_id' => $supplier->id,
                'tagihan' => $tagihan,
                'pembayaran' => $pembayaran,
                'sisa' => $sisa,
                'catatan' => null,
            ]);
        }

        $rows = $rows->sortBy('nama')->values();

        return [
            'filter' => $filter,
            'supplierId' => $supplierId,
            'q' => $q,
            'suppliers' => $suppliers,
            'rows' => $this->support->paginateCollection($rows),
            'kpi' => [
                'tagihan' => $this->support->kpi('Tagihan', $rows->sum('tagihan')),
                'pembayaran' => $this->support->kpi('Pembayaran', $rows->sum('pembayaran')),
                'sisa' => $this->support->kpi('Sisa', $rows->sum('sisa')),
            ],
            'catatan' => $this->catatanPembayaranNotaLalu('pembelian', $filter),
            'drilldown' => $this->supplierDrilldown($query, $filter, $supplierId, $q),
        ];
    }

    /**
     * Laporan Pelanggan: agregasi Tagihan, Pembayaran, dan Sisa
     * per pelanggan, plus catatan retur yang ditampilkan terpisah
     * (tidak memotong nilai Pembayaran bruto).
     */
    public function pelanggan(array $query): array
    {
        $filter = $this->support->resolveFilter($query);
        $pelangganId = ($raw = $query['pelanggan_id'] ?? null) !== null && $raw !== '' && (int) $raw > 0 ? (int) $raw : null;
        $q = $query['q'] ?? null;
        $mulai = $filter['mulai'];
        $selesai = $filter['selesai'];

        $pelangganList = Pelanggan::orderBy('nama')->get();
        $agregasiIds = $pelangganId !== null ? collect([$pelangganId]) : $pelangganList->pluck('id');

        $tagihanMap = $this->tagihanPenjualanPerPelanggan($agregasiIds, $mulai, $selesai);
        $pembayaranMap = $this->pembayaranPenjualanPerPelanggan($agregasiIds, $mulai, $selesai);
        $sisaMap = $this->sisaPenjualanPerPelanggan($agregasiIds, $mulai, $selesai);
        $returMap = $this->returPerPelanggan($agregasiIds, $mulai, $selesai);

        $rows = collect();

        foreach ($pelangganList as $pelanggan) {
            if ($pelangganId !== null && $pelanggan->id !== $pelangganId) {
                continue;
            }

            $tagihan = $tagihanMap[$pelanggan->id] ?? 0;
            $pembayaran = $pembayaranMap[$pelanggan->id] ?? 0;
            $sisa = $sisaMap[$pelanggan->id] ?? 0;
            $retur = $returMap[$pelanggan->id] ?? 0;

            if ($q && ! $this->pelangganCocokDenganCari($pelanggan, $q, $filter)) {
                continue;
            }

            $rows->push([
                'kode' => $pelanggan->kode,
                'nama' => $pelanggan->nama,
                'pelanggan_id' => $pelanggan->id,
                'tagihan' => $tagihan,
                'pembayaran' => $pembayaran,
                'sisa' => $sisa,
                'catatan' => $retur > 0 ? 'Termasuk retur '.format_rupiah($retur).' yang tidak mengurangi nilai Pembayaran.' : null,
            ]);
        }

        $rows = $rows->sortBy('nama')->values();

        return [
            'filter' => $filter,
            'pelangganId' => $pelangganId,
            'q' => $q,
            'pelanggan' => $pelangganList,
            'rows' => $this->support->paginateCollection($rows),
            'kpi' => [
                'tagihan' => $this->support->kpi('Tagihan', $rows->sum('tagihan')),
                'pembayaran' => $this->support->kpi('Pembayaran', $rows->sum('pembayaran')),
                'sisa' => $this->support->kpi('Sisa', $rows->sum('sisa')),
            ],
            'catatan' => $this->catatanPembayaranNotaLalu('penjualan', $filter),
            'drilldown' => $this->pelangganDrilldown($query, $filter, $pelangganId, $q),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Agregasi bulk (GROUP BY) per pihak — dipetakan via keyBy */
    /* ------------------------------------------------------------------ */

    private function tagihanPembelianPerSupplier(Collection $supplierIds, string $mulai, string $selesai): array
    {
        if ($supplierIds->isEmpty()) {
            return [];
        }

        return Pembelian::query()
            ->whereIn('supplier_id', $supplierIds)
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->groupBy('supplier_id')
            ->selectRaw('supplier_id, COALESCE(SUM(total), 0) as total')
            ->get()
            ->keyBy('supplier_id')
            ->map(fn ($row) => (int) $row->total)
            ->toArray();
    }

    private function pembayaranPembelianPerSupplier(Collection $supplierIds, string $mulai, string $selesai): array
    {
        if ($supplierIds->isEmpty()) {
            return [];
        }

        return PembayaranPembelian::query()
            ->join('pembelian', 'pembelian.id', '=', 'pembayaran_pembelian.pembelian_id')
            ->whereIn('pembelian.supplier_id', $supplierIds)
            ->whereBetween('pembayaran_pembelian.tanggal', [$mulai, $selesai])
            ->groupBy('pembelian.supplier_id')
            ->selectRaw('pembelian.supplier_id as supplier_id, COALESCE(SUM(nominal), 0) as total')
            ->get()
            ->keyBy('supplier_id')
            ->map(fn ($row) => (int) $row->total)
            ->toArray();
    }

    private function sisaPembelianPerSupplier(Collection $supplierIds, string $mulai, string $selesai): array
    {
        if ($supplierIds->isEmpty()) {
            return [];
        }

        return Pembelian::query()
            ->whereIn('supplier_id', $supplierIds)
            ->where('status', PembelianStatus::BELUM_BAYAR->value)
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->groupBy('supplier_id')
            ->selectRaw('supplier_id, COALESCE(SUM(total), 0) as total')
            ->get()
            ->keyBy('supplier_id')
            ->map(fn ($row) => (int) $row->total)
            ->toArray();
    }

    private function tagihanPenjualanPerPelanggan(Collection $pelangganIds, string $mulai, string $selesai): array
    {
        if ($pelangganIds->isEmpty()) {
            return [];
        }

        return Penjualan::query()
            ->whereIn('pelanggan_id', $pelangganIds)
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->groupBy('pelanggan_id')
            ->selectRaw('pelanggan_id, COALESCE(SUM(total), 0) as total')
            ->get()
            ->keyBy('pelanggan_id')
            ->map(fn ($row) => (int) $row->total)
            ->toArray();
    }

    private function pembayaranPenjualanPerPelanggan(Collection $pelangganIds, string $mulai, string $selesai): array
    {
        if ($pelangganIds->isEmpty()) {
            return [];
        }

        return PembayaranPenjualan::query()
            ->join('penjualan', 'penjualan.id', '=', 'pembayaran_penjualan.penjualan_id')
            ->whereIn('penjualan.pelanggan_id', $pelangganIds)
            ->whereBetween('pembayaran_penjualan.tanggal', [$mulai, $selesai])
            ->groupBy('penjualan.pelanggan_id')
            ->selectRaw('penjualan.pelanggan_id as pelanggan_id, COALESCE(SUM(nominal), 0) as total')
            ->get()
            ->keyBy('pelanggan_id')
            ->map(fn ($row) => (int) $row->total)
            ->toArray();
    }

    private function sisaPenjualanPerPelanggan(Collection $pelangganIds, string $mulai, string $selesai): array
    {
        if ($pelangganIds->isEmpty()) {
            return [];
        }

        return Penjualan::query()
            ->whereIn('pelanggan_id', $pelangganIds)
            ->where('status', PenjualanStatus::BELUM_BAYAR->value)
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->groupBy('pelanggan_id')
            ->selectRaw('pelanggan_id, COALESCE(SUM(total), 0) as total')
            ->get()
            ->keyBy('pelanggan_id')
            ->map(fn ($row) => (int) $row->total)
            ->toArray();
    }

    /**
     * Retur per pelanggan: join retur -> penjualan (1:1) tanpa menyentuh
     * detail_retur, jadi tidak ada double-counting.
     */
    private function returPerPelanggan(Collection $pelangganIds, string $mulai, string $selesai): array
    {
        if ($pelangganIds->isEmpty()) {
            return [];
        }

        return Retur::query()
            ->join('penjualan', 'penjualan.id', '=', 'retur.penjualan_id')
            ->whereIn('penjualan.pelanggan_id', $pelangganIds)
            ->whereBetween('retur.tanggal', [$mulai, $selesai])
            ->groupBy('penjualan.pelanggan_id')
            ->selectRaw('penjualan.pelanggan_id as pelanggan_id, COALESCE(SUM(retur.total_refund), 0) as total')
            ->get()
            ->keyBy('pelanggan_id')
            ->map(fn ($row) => (int) $row->total)
            ->toArray();
    }

    /* ------------------------------------------------------------------ */
    /* Helper */
    /* ------------------------------------------------------------------ */

    /**
     * Pencarian supplier: cocok bila kode/nama supplier cocok,
     * atau punya nota pembelian berkode cocok pada rentang filter.
     */
    private function supplierCocokDenganCari(Supplier $supplier, string $q, array $filter): bool
    {
        if (str_contains(strtolower($supplier->kode.' '.$supplier->nama), strtolower($q))) {
            return true;
        }

        return Pembelian::query()
            ->where('supplier_id', $supplier->id)
            ->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])
            ->where('kode', 'like', "%{$q}%")
            ->exists();
    }

    /**
     * Pencarian pelanggan: cocok bila kode/nama pelanggan cocok,
     * atau punya nota penjualan berkode cocok pada rentang filter.
     */
    private function pelangganCocokDenganCari(Pelanggan $pelanggan, string $q, array $filter): bool
    {
        if (str_contains(strtolower($pelanggan->kode.' '.$pelanggan->nama), strtolower($q))) {
            return true;
        }

        return Penjualan::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])
            ->where('kode', 'like', "%{$q}%")
            ->exists();
    }

    /**
     * Catatan bila periode memuat pembayaran untuk nota
     * dari periode sebelumnya, sehingga nilai Pembayaran
     * bisa melebihi Tagihan pada periode ini.
     */
    private function catatanPembayaranNotaLalu(string $jenis, array $filter): ?string
    {
        $tabelNota = $jenis === 'pembelian' ? 'pembelian' : 'penjualan';
        $model = $jenis === 'pembelian' ? PembayaranPembelian::query() : PembayaranPenjualan::query();

        $ada = $model
            ->join($tabelNota, "{$tabelNota}.id", '=', "pembayaran_{$jenis}.{$tabelNota}_id")
            ->whereBetween("pembayaran_{$jenis}.tanggal", [$filter['mulai'], $filter['selesai']])
            ->where("{$tabelNota}.tanggal", '<', $filter['mulai'])
            ->exists();

        if ($ada) {
            return 'Periode ini juga mencatat pembayaran untuk nota dari periode sebelumnya, sehingga nilai Pembayaran dapat lebih besar dari Tagihan.';
        }

        return null;
    }

    private function supplierDrilldown(array $query, array $filter, ?int $supplierId, ?string $q): ?array
    {
        $kpi = $query['kpi'] ?? null;
        if (! in_array($kpi, ['tagihan', 'pembayaran', 'sisa'], true) || $supplierId === null) {
            return null;
        }

        if ($kpi === 'pembayaran') {
            $nota = PembayaranPembelian::query()
                ->join('pembelian', 'pembelian.id', '=', 'pembayaran_pembelian.pembelian_id')
                ->where('pembelian.supplier_id', $supplierId)
                ->whereBetween('pembayaran_pembelian.tanggal', [$filter['mulai'], $filter['selesai']])
                ->when($q, fn ($builder) => $builder->where('pembelian.kode', 'like', "%{$q}%"))
                ->select('pembayaran_pembelian.*')
                ->with('pembelian.supplier')
                ->latest('pembayaran_pembelian.id');

            $judul = 'Pembayaran Pembelian';
            $kolom = 'nominal';
        } else {
            $nota = Pembelian::query()
                ->with('supplier')
                ->where('supplier_id', $supplierId)
                ->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])
                ->when($q, fn ($builder) => $builder->where('kode', 'like', "%{$q}%"))
                ->when($kpi === 'sisa', fn ($builder) => $builder->where('status', PembelianStatus::BELUM_BAYAR->value))
                ->latest('id');

            $judul = $kpi === 'tagihan' ? 'Tagihan Pembelian' : 'Sisa Tagihan (Belum Bayar)';
            $kolom = 'total';
        }

        return [
            'kpi' => $kpi,
            'judul' => $judul,
            'kolom' => $kolom,
            'transaksi' => $nota->paginate(10, ['*'], 'kpi_page')->withQueryString(),
        ];
    }

    private function pelangganDrilldown(array $query, array $filter, ?int $pelangganId, ?string $q): ?array
    {
        $kpi = $query['kpi'] ?? null;
        if (! in_array($kpi, ['tagihan', 'pembayaran', 'sisa'], true) || $pelangganId === null) {
            return null;
        }

        if ($kpi === 'pembayaran') {
            $nota = PembayaranPenjualan::query()
                ->join('penjualan', 'penjualan.id', '=', 'pembayaran_penjualan.penjualan_id')
                ->where('penjualan.pelanggan_id', $pelangganId)
                ->whereBetween('pembayaran_penjualan.tanggal', [$filter['mulai'], $filter['selesai']])
                ->when($q, fn ($builder) => $builder->where('penjualan.kode', 'like', "%{$q}%"))
                ->select('pembayaran_penjualan.*')
                ->with('penjualan.pelanggan')
                ->latest('pembayaran_penjualan.id');

            $judul = 'Pembayaran Penjualan';
            $kolom = 'nominal';
        } else {
            $nota = Penjualan::query()
                ->with('pelanggan')
                ->where('pelanggan_id', $pelangganId)
                ->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])
                ->when($q, fn ($builder) => $builder->where('kode', 'like', "%{$q}%"))
                ->when($kpi === 'sisa', fn ($builder) => $builder->where('status', PenjualanStatus::BELUM_BAYAR->value))
                ->latest('id');

            $judul = $kpi === 'tagihan' ? 'Tagihan Penjualan' : 'Sisa Tagihan (Belum Bayar)';
            $kolom = 'total';
        }

        return [
            'kpi' => $kpi,
            'judul' => $judul,
            'kolom' => $kolom,
            'transaksi' => $nota->paginate(10, ['*'], 'kpi_page')->withQueryString(),
        ];
    }
}
