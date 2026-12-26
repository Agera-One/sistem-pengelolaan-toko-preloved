<?php

namespace App\Services;

use App\Enums\PakaianStatus;
use App\Enums\PembelianStatus;
use App\Enums\PenjualanStatus;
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

    /**
     * Satu-satunya tempat agregasi metrik Dashboard (D1–D5, MVP).
     * Semua nilai rupiah di-cast (int); tanpa join tabel detail
     * agar tidak terjadi double-counting.
     */
    public function build(): array
    {
        $mulai = now()->startOfMonth()->toDateString();
        $selesai = now()->endOfMonth()->toDateString();
        $rentang = ['tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai];

        $penjualanBulanIni = (int) Penjualan::query()
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->sum('total');

        $pemasukanBulanIni = (int) PembayaranPenjualan::query()
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->sum('nominal');

        $pengeluaranBulanIni = (int) PembayaranPembelian::query()
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->sum('nominal')
            + (int) Retur::query()
                ->whereBetween('tanggal', [$mulai, $selesai])
                ->sum('total_refund')
            + (int) Penjualan::query()
                ->whereBetween('tanggal', [$mulai, $selesai])
                ->sum('ongkir');

        // Rumus laba dipakai ulang dari Laporan Laba dan Rugi agar
        // angka Laba Bulan Ini identik dengan /laporan/laba-rugi.
        $laba = (int) $this->labaRugiService->labaRugi($rentang)['summary']['laba'];

        $pakaianTersedia = Pakaian::query()
            ->where('status', PakaianStatus::TERSEDIA->value)
            ->count();

        $tagihanPelanggan = $this->tagihanPelanggan();
        $tagihanSupplier = $this->tagihanSupplier();

        return [
            'rentang' => $rentang,
            'kartu' => [
                [
                    'label' => 'Penjualan Bulan Ini',
                    'nilai' => format_rupiah($penjualanBulanIni),
                    'keterangan' => 'Total nilai nota penjualan bulan ini, termasuk ongkir.',
                    'url' => route('laporan.penjualan', $rentang),
                ],
                [
                    'label' => 'Pemasukan Bulan Ini',
                    'nilai' => format_rupiah($pemasukanBulanIni),
                    'keterangan' => 'Total pembayaran penjualan yang diterima bulan ini.',
                    'url' => route('pembayaran-penjualan.index', $rentang),
                ],
                [
                    'label' => 'Pengeluaran Bulan Ini',
                    'nilai' => format_rupiah($pengeluaranBulanIni),
                    'keterangan' => 'Bayar supplier, refund retur, dan ongkir bulan ini.',
                    'url' => route('laporan.index'),
                ],
                [
                    'label' => 'Laba Bulan Ini',
                    'nilai' => format_rupiah($laba),
                    'keterangan' => 'Belum termasuk biaya operasional.',
                    'url' => route('laporan.laba-rugi', $rentang),
                ],
                [
                    'label' => 'Pakaian Tersedia',
                    'nilai' => (string) $pakaianTersedia.' pakaian',
                    'keterangan' => 'Jumlah pakaian berstatus Tersedia saat ini.',
                    'url' => route('laporan.stok-pakaian'),
                ],
                [
                    'label' => 'Tagihan Belum Dibayar',
                    'nilai' => format_rupiah($tagihanPelanggan['total'] + $tagihanSupplier['total']),
                    'keterangan' => sprintf('Piutang pelanggan %s, utang supplier %s.', format_rupiah($tagihanPelanggan['total']), format_rupiah($tagihanSupplier['total'])),
                    'url' => route('laporan.semua-pihak'),
                ],
            ],
            'tagihan' => [
                'pelanggan' => $tagihanPelanggan,
                'supplier' => $tagihanSupplier,
            ],
        ];
    }

    /**
     * Nota penjualan belum bayar lintas periode, tanggal terlama dulu,
     * maksimal 5 baris. Hanya kolom operasional (L10): kode, nama,
     * tanggal, nominal — tanpa nomor telepon/alamat.
     */
    private function tagihanPelanggan(): array
    {
        $nota = Penjualan::query()
            ->with('pelanggan:id,nama')
            ->where('status', PenjualanStatus::BELUM_BAYAR->value)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->limit(5)
            ->get(['id', 'kode', 'pelanggan_id', 'tanggal', 'total', 'status']);

        $total = (int) Penjualan::query()
            ->where('status', PenjualanStatus::BELUM_BAYAR->value)
            ->sum('total');

        $jumlah = Penjualan::query()
            ->where('status', PenjualanStatus::BELUM_BAYAR->value)
            ->count();

        return [
            'nota' => $nota->map(fn (Penjualan $penjualan) => [
                'kode' => $penjualan->kode,
                'nama' => $penjualan->pelanggan?->nama ?? '-',
                'tanggal' => $penjualan->tanggal,
                'total' => (int) $penjualan->total,
                'status' => $penjualan->status->label(),
                'url' => route('penjualan.show', $penjualan),
            ]),
            'total' => $total,
            'jumlah' => $jumlah,
            'url_semua' => route('laporan.semua-pihak', ['jenis' => 'pelanggan']),
        ];
    }

    private function tagihanSupplier(): array
    {
        $nota = Pembelian::query()
            ->with('supplier:id,nama')
            ->where('status', PembelianStatus::BELUM_BAYAR->value)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->limit(5)
            ->get(['id', 'kode', 'supplier_id', 'tanggal', 'total', 'status']);

        $total = (int) Pembelian::query()
            ->where('status', PembelianStatus::BELUM_BAYAR->value)
            ->sum('total');

        $jumlah = Pembelian::query()
            ->where('status', PembelianStatus::BELUM_BAYAR->value)
            ->count();

        return [
            'nota' => $nota->map(fn (Pembelian $pembelian) => [
                'kode' => $pembelian->kode,
                'nama' => $pembelian->supplier?->nama ?? '-',
                'tanggal' => $pembelian->tanggal,
                'total' => (int) $pembelian->total,
                'status' => $pembelian->status->label(),
                'url' => route('pembelian.show', $pembelian),
            ]),
            'total' => $total,
            'jumlah' => $jumlah,
            'url_semua' => route('laporan.semua-pihak', ['jenis' => 'supplier']),
        ];
    }
}
