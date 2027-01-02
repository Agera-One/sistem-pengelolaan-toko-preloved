<?php

namespace App\Services;

use App\Models\Pakaian;
use App\Models\PembayaranPembelian;
use App\Models\PembayaranPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Retur;
use App\Services\Laporan\LaporanLabaRugiService;

class DashboardService
{
    public function __construct(
        protected LaporanLabaRugiService $labaRugiService,
    ) {}

    public function build(): array
    {
        $mulai = now()->startOfMonth();
        $selesai = now()->endOfMonth();
        $mulaiTanggal = $mulai->toDateString();
        $selesaiTanggal = $selesai->toDateString();

        $rentang = [
            'tanggal_mulai' => $mulaiTanggal,
            'tanggal_selesai' => $selesaiTanggal,
        ];

        $penjualanBulanIni = (int) Penjualan::query()
            ->whereBetween('tanggal', [$mulaiTanggal, $selesaiTanggal])
            ->sum('total');

        $pemasukanBulanIni = (int) PembayaranPenjualan::query()
            ->whereBetween('tanggal', [$mulaiTanggal, $selesaiTanggal])
            ->sum('nominal');

        $pengeluaranBulanIni = (int) PembayaranPembelian::query()
            ->whereBetween('tanggal', [$mulaiTanggal, $selesaiTanggal])
            ->sum('nominal')
            + (int) Retur::query()
                ->whereBetween('tanggal', [$mulaiTanggal, $selesaiTanggal])
                ->sum('total_refund')
            + (int) Penjualan::query()
                ->whereBetween('tanggal', [$mulaiTanggal, $selesaiTanggal])
                ->sum('ongkir');

        $laba = (int) $this->labaRugiService->labaRugi($rentang)['summary']['laba'];
        $pakaianTersedia = Pakaian::tersedia()->count();
        $tagihanPelanggan = $this->tagihan(Penjualan::class, 'pelanggan', 'penjualan.show', 'pelanggan');
        $tagihanSupplier = $this->tagihan(Pembelian::class, 'supplier', 'pembelian.show', 'supplier');

        return [
            'rentang' => $rentang,
            'kartu' => [
                [
                    'label' => __('dashboard.kartu.penjualan.label'),
                    'nilai' => format_rupiah($penjualanBulanIni),
                    'keterangan' => __('dashboard.kartu.penjualan.keterangan'),
                    'url' => route('laporan.penjualan', $rentang),
                ],
                [
                    'label' => __('dashboard.kartu.pemasukan.label'),
                    'nilai' => format_rupiah($pemasukanBulanIni),
                    'keterangan' => __('dashboard.kartu.pemasukan.keterangan'),
                    'url' => route('pembayaran-penjualan.index', $rentang),
                ],
                [
                    'label' => __('dashboard.kartu.pengeluaran.label'),
                    'nilai' => format_rupiah($pengeluaranBulanIni),
                    'keterangan' => __('dashboard.kartu.pengeluaran.keterangan'),
                    'url' => route('laporan.index'),
                ],
                [
                    'label' => __('dashboard.kartu.laba.label'),
                    'nilai' => format_rupiah($laba),
                    'keterangan' => __('dashboard.kartu.laba.keterangan'),
                    'url' => route('laporan.laba-rugi', $rentang),
                ],
                [
                    'label' => __('dashboard.kartu.pakaian_tersedia.label'),
                    'nilai' => __('dashboard.kartu.pakaian_tersedia.nilai', ['jumlah' => $pakaianTersedia]),
                    'keterangan' => __('dashboard.kartu.pakaian_tersedia.keterangan'),
                    'url' => route('laporan.stok-pakaian'),
                ],
                [
                    'label' => __('dashboard.kartu.tagihan.label'),
                    'nilai' => format_rupiah($tagihanPelanggan['total'] + $tagihanSupplier['total']),
                    'keterangan' => __('dashboard.kartu.tagihan.keterangan', [
                        'piutang' => format_rupiah($tagihanPelanggan['total']),
                        'utang' => format_rupiah($tagihanSupplier['total']),
                    ]),
                    'url' => route('laporan.semua-pihak'),
                ],
            ],
            'tagihan' => [
                'pelanggan' => $tagihanPelanggan,
                'supplier' => $tagihanSupplier,
            ],
        ];
    }

    private function tagihan(
        string $model,
        string $relasi,
        string $routeDetail,
        string $jenis,
    ): array {
        $transaksi = $model::query()
            ->belumBayar()
            ->with("{$relasi}:id,nama")
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get(['id', 'kode', "{$relasi}_id", 'tanggal', 'total', 'status']);

        return [
            'nota' => $transaksi->take(5)->map(fn ($nota) => [
                'kode' => $nota->kode,
                'nama' => $nota->{$relasi}?->nama ?? '-',
                'tanggal' => $nota->tanggal,
                'total' => (int) $nota->total,
                'status' => $nota->status->label(),
                'url' => route($routeDetail, $nota),
            ]),
            'total' => (int) $transaksi->sum('total'),
            'jumlah' => $transaksi->count(),
            'url_semua' => route('laporan.semua-pihak', ['jenis' => $jenis]),
        ];
    }
}
