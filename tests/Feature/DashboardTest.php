<?php

namespace Tests\Feature;

use App\Enums\PakaianStatus;
use App\Enums\PembelianStatus;
use App\Enums\PenjualanStatus;
use App\Models\DetailPenjualan;
use App\Models\DetailRetur;
use App\Models\Pakaian;
use App\Models\Pelanggan;
use App\Models\PembayaranPembelian;
use App\Models\PembayaranPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Retur;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Laporan\LaporanArusKasService;
use App\Services\Laporan\LaporanLabaRugiService;
use App\Services\Laporan\LaporanNotaService;
use App\Services\Laporan\LaporanPihakService;
use App\Services\Laporan\LaporanStokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = new User;
        $this->user->name = 'Test User';
        $this->user->email = 'test@test.com';
        $this->user->password = bcrypt('password');
        $this->user->save();

        $this->supplier = Supplier::create([
            'kode' => 'SPL-0001',
            'nama' => 'Toko Kain Jaya',
            'nomor_telepon' => '081234567891',
            'kabupaten_kota' => 'Jakarta',
        ]);

        $this->pelanggan = Pelanggan::create([
            'kode' => 'PLG-0001',
            'nama' => 'Budi Santoso',
            'nomor_telepon' => '081234567890',
            'alamat' => 'Jl. Rahasia No. 1',
        ]);

        $bulanIni = now()->format('Y-m');
        $bulanLalu = now()->subMonth()->format('Y-m');

        // Pembelian bulan ini, belum bayar -> tagihan supplier
        $this->pembelianBelumBayar = Pembelian::create([
            'supplier_id' => $this->supplier->id,
            'user_id' => $this->user->id,
            'kode' => 'BEL-THIS-0001',
            'tanggal' => $bulanIni.'-05',
            'total' => 500000,
            'status' => PembelianStatus::BELUM_BAYAR,
        ]);

        // Pembelian bulan lalu, dibayar bulan ini -> kas keluar bulan ini
        $pembelianLalu = Pembelian::create([
            'supplier_id' => $this->supplier->id,
            'user_id' => $this->user->id,
            'kode' => 'BEL-LAST-0001',
            'tanggal' => $bulanLalu.'-20',
            'total' => 300000,
            'status' => PembelianStatus::SUDAH_BAYAR,
        ]);

        PembayaranPembelian::create([
            'pembelian_id' => $pembelianLalu->id,
            'kode' => 'MSK-THIS-0001',
            'tanggal' => $bulanIni.'-10',
            'nominal' => 300000,
            'metode_pembayaran' => 'tunai',
        ]);

        // Pakaian tersedia (stok saat ini)
        $pakaianTersedia = Pakaian::create([
            'pembelian_id' => $this->pembelianBelumBayar->id,
            'kode' => 'PAK-0001',
            'nama' => 'Batik',
            'lingkar' => 30,
            'panjang' => 60,
            'kategori' => 'atasan',
            'harga_beli' => 100000,
            'harga_jual' => 350000,
            'status' => PakaianStatus::TERSEDIA,
        ]);

        // Penjualan bulan ini, belum bayar + ongkir -> tagihan pelanggan,
        // ongkir jadi kas keluar bulan ini
        $this->penjualanBelumBayar = Penjualan::create([
            'pelanggan_id' => $this->pelanggan->id,
            'user_id' => $this->user->id,
            'kode' => 'JUA-THIS-0001',
            'tanggal' => $bulanIni.'-12',
            'subtotal' => 350000,
            'ongkir' => 20000,
            'total' => 370000,
            'status' => PenjualanStatus::BELUM_BAYAR,
        ]);

        DetailPenjualan::create([
            'penjualan_id' => $this->penjualanBelumBayar->id,
            'pakaian_id' => $pakaianTersedia->id,
            'harga_jual' => 350000,
        ]);

        // Penjualan bulan lalu, multi-item, dibayar bulan ini -> kas masuk
        $this->penjualanLalu = Penjualan::create([
            'pelanggan_id' => $this->pelanggan->id,
            'user_id' => $this->user->id,
            'kode' => 'JUA-LAST-0001',
            'tanggal' => $bulanLalu.'-15',
            'subtotal' => 450000,
            'ongkir' => 0,
            'total' => 450000,
            'status' => PenjualanStatus::SUDAH_BAYAR,
        ]);

        $pakaianTerjualA = Pakaian::create([
            'pembelian_id' => $this->pembelianBelumBayar->id,
            'kode' => 'PAK-0002',
            'nama' => 'Kemeja',
            'lingkar' => 28,
            'panjang' => 58,
            'kategori' => 'atasan',
            'harga_beli' => 150000,
            'harga_jual' => 300000,
            'status' => PakaianStatus::TERJUAL,
        ]);

        $pakaianTerjualB = Pakaian::create([
            'pembelian_id' => $this->pembelianBelumBayar->id,
            'kode' => 'PAK-0003',
            'nama' => 'Dress',
            'lingkar' => 32,
            'panjang' => 80,
            'kategori' => 'terusan',
            'harga_beli' => 100000,
            'harga_jual' => 150000,
            'status' => PakaianStatus::TERJUAL,
        ]);

        $detailLaluA = DetailPenjualan::create([
            'penjualan_id' => $this->penjualanLalu->id,
            'pakaian_id' => $pakaianTerjualA->id,
            'harga_jual' => 300000,
        ]);

        DetailPenjualan::create([
            'penjualan_id' => $this->penjualanLalu->id,
            'pakaian_id' => $pakaianTerjualB->id,
            'harga_jual' => 150000,
        ]);

        PembayaranPenjualan::create([
            'penjualan_id' => $this->penjualanLalu->id,
            'kode' => 'KLR-THIS-0001',
            'tanggal' => $bulanIni.'-14',
            'nominal' => 450000,
            'metode_pembayaran' => 'tunai',
        ]);

        // Retur sebagian bulan ini dari penjualan lalu -> refund kas keluar
        $retur = Retur::create([
            'penjualan_id' => $this->penjualanLalu->id,
            'kode' => 'RTR-THIS-0001',
            'tanggal' => $bulanIni.'-16',
            'total_refund' => 300000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        DetailRetur::create([
            'retur_id' => $retur->id,
            'detail_penjualan_id' => $detailLaluA->id,
            'nominal_refund' => 300000,
            'alasan' => 'Salah ukuran',
        ]);

        $this->rentang = [
            'tanggal_mulai' => now()->startOfMonth()->toDateString(),
            'tanggal_selesai' => now()->endOfMonth()->toDateString(),
        ];
    }

    public function test_tamu_diarahkan_ke_halaman_login()
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_menampilkan_enam_kartu_dan_dua_blok_tagihan()
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('pages.dashboard')
            ->assertSee('Penjualan Bulan Ini')
            ->assertSee('Pemasukan Bulan Ini')
            ->assertSee('Pengeluaran Bulan Ini')
            ->assertSee('Laba Bulan Ini')
            ->assertSee('Pakaian Tersedia')
            ->assertSee('Tagihan Belum Dibayar')
            ->assertSee('Tagihan Pelanggan')
            ->assertSee('Tagihan ke Supplier')
            ->assertSee('Ringkasan Bulan Ini')
            ->assertSee('Belum termasuk biaya operasional');
    }

    public function test_tidak_ada_referensi_laporan_pihak()
    {
        $this->assertNull(Route::getRoutes()->getByName('laporan.pihak'));

        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertOk();

        $this->assertStringNotContainsString('laporan.pihak', $response->getContent());
        $this->assertStringNotContainsString('Laporan Pihak', $response->getContent());
    }

    public function test_angka_penjualan_bulan_ini_identik_dengan_laporan_penjualan()
    {
        $laporan = app(LaporanNotaService::class)->penjualan($this->rentang);
        $totalLaporan = $laporan['kpi']['total']['value'];

        // 370000 (belum bayar) + 0 (penjualan lalu di luar rentang) = 370000
        $this->assertSame(370000, $totalLaporan);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(format_rupiah($totalLaporan));
    }

    public function test_pemasukan_dan_pengeluaran_identik_dengan_buku_harian()
    {
        $buku = app(LaporanArusKasService::class)->bukuHarian($this->rentang);
        $kasMasuk = (int) $buku['entries']->sum('masuk');
        $kasKeluar = (int) $buku['entries']->sum('keluar');

        // Masuk: pelunasan nota bulan lalu 450000.
        // Keluar: bayar supplier 300000 + refund 300000 + ongkir 20000.
        $this->assertSame(450000, $kasMasuk);
        $this->assertSame(620000, $kasKeluar);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(format_rupiah($kasMasuk))
            ->assertSee(format_rupiah($kasKeluar));
    }

    public function test_laba_bulan_ini_identik_dengan_laporan_laba_rugi()
    {
        $labaRugi = app(LaporanLabaRugiService::class)->labaRugi($this->rentang);
        $laba = $labaRugi['summary']['laba'];

        // Omzet 0 (penjualan lalu di luar rentang, meski sudah dibayar bulan ini),
        // refund 300000, HPP penjualan 0, HPP retur 150000 -> rugi 150000.
        $this->assertSame(-150000, $laba);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(format_rupiah($laba));
    }

    public function test_pakaian_tersedia_identik_dengan_laporan_stok()
    {
        $stok = app(LaporanStokService::class)->stokPakaian($this->rentang);
        $tersedia = $stok['snapshot']['tersedia']['value'];

        $this->assertSame(1, $tersedia);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee($tersedia.' pakaian');
    }

    public function test_tagihan_belum_dibayar_identik_dengan_laporan_semua_pihak()
    {
        $semuaPihak = app(LaporanPihakService::class)->semuaPihak([]);
        $total = $semuaPihak['kpi']['total']['value'];
        $piutang = $semuaPihak['kpi']['pelanggan']['value'];
        $utang = $semuaPihak['kpi']['supplier']['value'];

        $this->assertSame(370000, $piutang);
        $this->assertSame(500000, $utang);
        $this->assertSame(870000, $total);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(format_rupiah($total))
            ->assertSee(format_rupiah($piutang))
            ->assertSee(format_rupiah($utang))
            ->assertSee('JUA-THIS-0001')
            ->assertSee('BEL-THIS-0001')
            ->assertDontSee('JUA-LAST-0001')
            ->assertDontSee('BEL-LAST-0001');
    }

    public function test_blok_tagihan_privasi_hanya_identitas_operasional()
    {
        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Toko Kain Jaya')
            ->assertDontSee('081234567890')
            ->assertDontSee('081234567891')
            ->assertDontSee('Jl. Rahasia No. 1');
    }

    public function test_dashboard_batasan_mvp_tanpa_grafik_filter_dan_cetak()
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $html = $response->getContent();

        $response->assertOk();
        $this->assertStringNotContainsString('<canvas', $html);
        $this->assertStringNotContainsString('svg-chart', $html);
        $this->assertStringNotContainsString('Cetak', $html);
        $this->assertStringNotContainsString('Unduh', $html);
        $this->assertStringNotContainsString('Ekspor', $html);
        $this->assertStringNotContainsString('name="tanggal_mulai"', $html);
        $this->assertStringNotContainsString('type="date"', $html);
    }

    public function test_seluruh_tautan_pintasan_mengarah_ke_route_aktif()
    {
        $rentang = $this->rentang;
        $notaUrl = [
            route('laporan.penjualan', $rentang),
            route('pembayaran-penjualan.index', $rentang),
            route('laporan.index'),
            route('laporan.laba-rugi', $rentang),
            route('laporan.stok-pakaian'),
            route('laporan.semua-pihak'),
            route('laporan.semua-pihak', ['jenis' => 'pelanggan']),
            route('laporan.semua-pihak', ['jenis' => 'supplier']),
            route('penjualan.show', $this->penjualanBelumBayar),
            route('pembelian.show', $this->pembelianBelumBayar),
        ];

        foreach ($notaUrl as $url) {
            $this->actingAs($this->user)->get($url)->assertOk();
        }

        $html = html_entity_decode($this->actingAs($this->user)->get(route('dashboard'))->getContent());
        foreach ($notaUrl as $url) {
            $this->assertStringContainsString($url, $html);
        }
    }

    public function test_dashboard_tanpa_n_plus_1_query()
    {
        DB::enableQueryLog();
        $this->actingAs($this->user)->get(route('dashboard'))->assertOk();
        $jumlah = count(DB::getQueryLog());
        DB::disableQueryLog();

        // ~11 query agregasi/daftar + beberapa query sesi/auth.
        $this->assertLessThanOrEqual(20, $jumlah);
    }

    public function test_dashboard_kosong_menampilkan_empty_state()
    {
        DetailRetur::query()->delete();
        Retur::query()->delete();
        DetailPenjualan::query()->delete();
        PembayaranPenjualan::query()->delete();
        PembayaranPembelian::query()->delete();
        Pakaian::query()->delete();
        Penjualan::query()->delete();
        Pembelian::query()->delete();

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada tagihan pelanggan')
            ->assertSee('Tidak ada tagihan supplier')
            ->assertSee(format_rupiah(0));
    }
}
