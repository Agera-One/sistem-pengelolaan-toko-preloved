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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class LaporanPihakService
{
    public function __construct(
        protected LaporanSupport $support,
    ) {}

    public function semuaPihak(array $query): array
    {
        $rawJenis = $query['jenis'] ?? 'semua';
        $jenis = in_array($rawJenis, ['semua', 'pelanggan', 'supplier'], true) ? $rawJenis : 'semua';
        $q = $query['q'] ?? null;

        $rows = collect();

        if (in_array($jenis, ['semua', 'pelanggan'], true)) {
            $rows = $rows->concat(
                $this->cariNota(
                    Penjualan::query()->with('pelanggan')->belumBayar(),
                    $q,
                    'pelanggan'
                )
                    ->orderBy('tanggal')
                    ->get()
                    ->map(fn (Penjualan $penjualan) => [
                        'kode' => $penjualan->kode,
                        'nama' => $penjualan->pelanggan?->nama ?? '-',
                        'jenis' => __('laporan.pihak.pelanggan'),
                        'tanggal' => $penjualan->tanggal,
                        'tagihan' => (int) $penjualan->total,
                        'pembayaran' => 0,
                        'sisa' => (int) $penjualan->total,
                        'url' => route('penjualan.show', $penjualan),
                    ])
            );
        }

        if (in_array($jenis, ['semua', 'supplier'], true)) {
            $rows = $rows->concat(
                $this->cariNota(
                    Pembelian::query()->with('supplier')->belumBayar(),
                    $q,
                    'supplier'
                )
                    ->orderBy('tanggal')
                    ->get()
                    ->map(fn (Pembelian $pembelian) => [
                        'kode' => $pembelian->kode,
                        'nama' => $pembelian->supplier?->nama ?? '-',
                        'jenis' => __('laporan.pihak.supplier'),
                        'tanggal' => $pembelian->tanggal,
                        'tagihan' => (int) $pembelian->total,
                        'pembayaran' => 0,
                        'sisa' => (int) $pembelian->total,
                        'url' => route('pembelian.show', $pembelian),
                    ])
            );
        }

        $rows = $rows->sortBy('tanggal')->values();

        return [
            'filter' => ['jenis' => $jenis, 'q' => $q],
            'jenis' => $jenis,
            'q' => $q,
            'entries' => $this->support->paginateCollection($rows),
            'kpi' => [
                'total' => $this->support->kpi(__('laporan.kpi.total_tagihan_terbuka'), $rows->sum('tagihan')),
                'pelanggan' => $this->support->kpi(
                    __('laporan.kpi.tagihan_pelanggan'),
                    $rows->where('jenis', __('laporan.pihak.pelanggan'))->sum('tagihan')
                ),
                'supplier' => $this->support->kpi(
                    __('laporan.kpi.tagihan_supplier'),
                    $rows->where('jenis', __('laporan.pihak.supplier'))->sum('tagihan')
                ),
            ],
        ];
    }

    public function supplier(array $query): array
    {
        $filter = $this->support->resolveFilter($query);
        $supplierId = $this->resolvePihakId($query['supplier_id'] ?? null);
        $q = $query['q'] ?? null;
        $mulai = $filter['mulai'];
        $selesai = $filter['selesai'];

        $suppliers = Supplier::orderBy('nama')->get();
        $agregasiIds = $supplierId !== null ? collect([$supplierId]) : $suppliers->pluck('id');

        $pembelianPerSupplier = $this->pembelianDalamPeriode($agregasiIds, $mulai, $selesai)
            ->groupBy('supplier_id');

        $tagihanMap = $pembelianPerSupplier
            ->map(fn (Collection $items) => (int) $items->sum('total'));

        $sisaMap = $pembelianPerSupplier
            ->map(fn (Collection $items) => (int) $items
                ->filter(fn (Pembelian $pembelian) => $pembelian->status === PembelianStatus::BELUM_BAYAR)
                ->sum('total'));

        $pembayaranMap = $this->pembayaranPembelianDalamPeriode($agregasiIds, $mulai, $selesai)
            ->filter(fn (PembayaranPembelian $pembayaran) => $pembayaran->pembelian !== null)
            ->groupBy(fn (PembayaranPembelian $pembayaran) => $pembayaran->pembelian->supplier_id)
            ->map(fn (Collection $items) => (int) $items->sum('nominal'));

        $rows = $suppliers
            ->when($supplierId !== null, fn (Collection $items) => $items->where('id', $supplierId))
            ->filter(fn (Supplier $supplier) => ! $q || $this->pihakCocokDenganCari(
                $supplier->kode,
                $supplier->nama,
                $pembelianPerSupplier->get($supplier->id, collect()),
                $q
            ))
            ->map(fn (Supplier $supplier) => [
                'kode' => $supplier->kode,
                'nama' => $supplier->nama,
                'supplier_id' => $supplier->id,
                'tagihan' => $tagihanMap->get($supplier->id, 0),
                'pembayaran' => $pembayaranMap->get($supplier->id, 0),
                'sisa' => $sisaMap->get($supplier->id, 0),
                'catatan' => null,
            ])
            ->sortBy('nama')
            ->values();

        return [
            'filter' => $filter,
            'supplierId' => $supplierId,
            'q' => $q,
            'suppliers' => $suppliers,
            'rows' => $this->support->paginateCollection($rows),
            'kpi' => [
                'tagihan' => $this->support->kpi(__('laporan.kpi.tagihan'), $rows->sum('tagihan')),
                'pembayaran' => $this->support->kpi(__('laporan.kpi.pembayaran'), $rows->sum('pembayaran')),
                'sisa' => $this->support->kpi(__('laporan.kpi.sisa'), $rows->sum('sisa')),
            ],
            'catatan' => $this->catatanPembayaranNotaLalu('pembelian', $filter),
            'drilldown' => $this->supplierDrilldown($query, $filter, $supplierId, $q),
        ];
    }

    public function pelanggan(array $query): array
    {
        $filter = $this->support->resolveFilter($query);
        $pelangganId = $this->resolvePihakId($query['pelanggan_id'] ?? null);
        $q = $query['q'] ?? null;
        $mulai = $filter['mulai'];
        $selesai = $filter['selesai'];

        $pelangganList = Pelanggan::orderBy('nama')->get();
        $agregasiIds = $pelangganId !== null ? collect([$pelangganId]) : $pelangganList->pluck('id');

        $penjualanPerPelanggan = $this->penjualanDalamPeriode($agregasiIds, $mulai, $selesai)
            ->groupBy('pelanggan_id');

        $tagihanMap = $penjualanPerPelanggan
            ->map(fn (Collection $items) => (int) $items->sum('total'));

        $sisaMap = $penjualanPerPelanggan
            ->map(fn (Collection $items) => (int) $items
                ->filter(fn (Penjualan $penjualan) => $penjualan->status === PenjualanStatus::BELUM_BAYAR)
                ->sum('total'));

        $pembayaranMap = $this->pembayaranPenjualanDalamPeriode($agregasiIds, $mulai, $selesai)
            ->filter(fn (PembayaranPenjualan $pembayaran) => $pembayaran->penjualan !== null)
            ->groupBy(fn (PembayaranPenjualan $pembayaran) => $pembayaran->penjualan->pelanggan_id)
            ->map(fn (Collection $items) => (int) $items->sum('nominal'));

        $returMap = $this->returDalamPeriode($agregasiIds, $mulai, $selesai)
            ->filter(fn (Retur $retur) => $retur->penjualan !== null)
            ->groupBy(fn (Retur $retur) => $retur->penjualan->pelanggan_id)
            ->map(fn (Collection $items) => (int) $items->sum('total_refund'));

        $rows = $pelangganList
            ->when($pelangganId !== null, fn (Collection $items) => $items->where('id', $pelangganId))
            ->filter(fn (Pelanggan $pelanggan) => ! $q || $this->pihakCocokDenganCari(
                $pelanggan->kode,
                $pelanggan->nama,
                $penjualanPerPelanggan->get($pelanggan->id, collect()),
                $q
            ))
            ->map(function (Pelanggan $pelanggan) use ($tagihanMap, $pembayaranMap, $sisaMap, $returMap) {
                $retur = $returMap->get($pelanggan->id, 0);

                return [
                    'kode' => $pelanggan->kode,
                    'nama' => $pelanggan->nama,
                    'pelanggan_id' => $pelanggan->id,
                    'tagihan' => $tagihanMap->get($pelanggan->id, 0),
                    'pembayaran' => $pembayaranMap->get($pelanggan->id, 0),
                    'sisa' => $sisaMap->get($pelanggan->id, 0),
                    'catatan' => $retur > 0
                        ? __('laporan.catatan.retur_pelanggan', ['nominal' => format_rupiah($retur)])
                        : null,
                ];
            })
            ->sortBy('nama')
            ->values();

        return [
            'filter' => $filter,
            'pelangganId' => $pelangganId,
            'q' => $q,
            'pelanggan' => $pelangganList,
            'rows' => $this->support->paginateCollection($rows),
            'kpi' => [
                'tagihan' => $this->support->kpi(__('laporan.kpi.tagihan'), $rows->sum('tagihan')),
                'pembayaran' => $this->support->kpi(__('laporan.kpi.pembayaran'), $rows->sum('pembayaran')),
                'sisa' => $this->support->kpi(__('laporan.kpi.sisa'), $rows->sum('sisa')),
            ],
            'catatan' => $this->catatanPembayaranNotaLalu('penjualan', $filter),
            'drilldown' => $this->pelangganDrilldown($query, $filter, $pelangganId, $q),
        ];
    }

    private function resolvePihakId(mixed $raw): ?int
    {
        return $raw !== null && $raw !== '' && (int) $raw > 0 ? (int) $raw : null;
    }

    private function cariNota(Builder $query, ?string $q, string $relasi): Builder
    {
        return $query->when($q, function (Builder $builder) use ($q, $relasi) {
            $builder->where(function (Builder $sub) use ($q, $relasi) {
                $sub->where('kode', 'like', "%{$q}%")
                    ->orWhereHas($relasi, fn (Builder $pihak) => $pihak->where('nama', 'like', "%{$q}%"));
            });
        });
    }

    private function pembelianDalamPeriode(Collection $supplierIds, string $mulai, string $selesai): Collection
    {
        if ($supplierIds->isEmpty()) {
            return collect();
        }

        return Pembelian::query()
            ->whereIn('supplier_id', $supplierIds)
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->get();
    }

    private function pembayaranPembelianDalamPeriode(Collection $supplierIds, string $mulai, string $selesai): Collection
    {
        if ($supplierIds->isEmpty()) {
            return collect();
        }

        return PembayaranPembelian::query()
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->whereHas('pembelian', fn (Builder $pembelian) => $pembelian->whereIn('supplier_id', $supplierIds))
            ->with('pembelian:id,supplier_id')
            ->get();
    }

    private function penjualanDalamPeriode(Collection $pelangganIds, string $mulai, string $selesai): Collection
    {
        if ($pelangganIds->isEmpty()) {
            return collect();
        }

        return Penjualan::query()
            ->whereIn('pelanggan_id', $pelangganIds)
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->get();
    }

    private function pembayaranPenjualanDalamPeriode(Collection $pelangganIds, string $mulai, string $selesai): Collection
    {
        if ($pelangganIds->isEmpty()) {
            return collect();
        }

        return PembayaranPenjualan::query()
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->whereHas('penjualan', fn (Builder $penjualan) => $penjualan->whereIn('pelanggan_id', $pelangganIds))
            ->with('penjualan:id,pelanggan_id')
            ->get();
    }

    private function returDalamPeriode(Collection $pelangganIds, string $mulai, string $selesai): Collection
    {
        if ($pelangganIds->isEmpty()) {
            return collect();
        }

        return Retur::query()
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->whereHas('penjualan', fn (Builder $penjualan) => $penjualan->whereIn('pelanggan_id', $pelangganIds))
            ->with('penjualan:id,pelanggan_id')
            ->get();
    }

    private function pihakCocokDenganCari(string $kode, string $nama, Collection $nota, string $q): bool
    {
        if (str_contains(strtolower($kode.' '.$nama), strtolower($q))) {
            return true;
        }

        return $nota->contains(fn ($item) => str_contains(strtolower($item->kode), strtolower($q)));
    }

    private function catatanPembayaranNotaLalu(string $jenis, array $filter): ?string
    {
        $model = $jenis === 'pembelian' ? PembayaranPembelian::class : PembayaranPenjualan::class;
        $relasi = $jenis === 'pembelian' ? 'pembelian' : 'penjualan';

        $ada = $model::query()
            ->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])
            ->whereHas($relasi, fn (Builder $nota) => $nota->where('tanggal', '<', $filter['mulai']))
            ->exists();

        return $ada ? __('laporan.catatan.pembayaran_nota_lalu') : null;
    }

    private function supplierDrilldown(array $query, array $filter, ?int $supplierId, ?string $q): ?array
    {
        $kpi = $query['kpi'] ?? null;
        if (! in_array($kpi, ['tagihan', 'pembayaran', 'sisa'], true) || $supplierId === null) {
            return null;
        }

        if ($kpi === 'pembayaran') {
            $nota = PembayaranPembelian::query()
                ->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])
                ->whereHas('pembelian', fn (Builder $pembelian) => $pembelian
                    ->where('supplier_id', $supplierId)
                    ->when($q, fn (Builder $builder) => $builder->where('kode', 'like', "%{$q}%")))
                ->with('pembelian.supplier')
                ->latest('id');

            $judul = __('laporan.drilldown.pembayaran_pembelian');
            $kolom = 'nominal';
        } else {
            $nota = Pembelian::query()
                ->with('supplier')
                ->where('supplier_id', $supplierId)
                ->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])
                ->when($q, fn (Builder $builder) => $builder->where('kode', 'like', "%{$q}%"))
                ->when($kpi === 'sisa', fn (Builder $builder) => $builder->belumBayar())
                ->latest('id');

            $judul = $kpi === 'tagihan'
                ? __('laporan.drilldown.tagihan_pembelian')
                : __('laporan.drilldown.sisa_tagihan');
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
                ->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])
                ->whereHas('penjualan', fn (Builder $penjualan) => $penjualan
                    ->where('pelanggan_id', $pelangganId)
                    ->when($q, fn (Builder $builder) => $builder->where('kode', 'like', "%{$q}%")))
                ->with('penjualan.pelanggan')
                ->latest('id');

            $judul = __('laporan.drilldown.pembayaran_penjualan');
            $kolom = 'nominal';
        } else {
            $nota = Penjualan::query()
                ->with('pelanggan')
                ->where('pelanggan_id', $pelangganId)
                ->whereBetween('tanggal', [$filter['mulai'], $filter['selesai']])
                ->when($q, fn (Builder $builder) => $builder->where('kode', 'like', "%{$q}%"))
                ->when($kpi === 'sisa', fn (Builder $builder) => $builder->belumBayar())
                ->latest('id');

            $judul = $kpi === 'tagihan'
                ? __('laporan.drilldown.tagihan_penjualan')
                : __('laporan.drilldown.sisa_tagihan');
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
