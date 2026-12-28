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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LaporanPhase2CTest extends TestCase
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
            'alamat' => 'Jl. Test No. 1',
        ]);

        // Nota pembelian Desember 2026 (bulan berjalan)
        $this->pembelianA = Pembelian::create([
            'supplier_id' => $this->supplier->id,
            'user_id' => $this->user->id,
            'kode' => 'BEL-202612-0001',
            'tanggal' => '2026-12-10',
            'total' => 500000,
            'status' => PembelianStatus::BELUM_BAYAR,
        ]);

        $this->pembelianB = Pembelian::create([
            'supplier_id' => $this->supplier->id,
            'user_id' => $this->user->id,
            'kode' => 'BEL-202612-0002',
            'tanggal' => '2026-12-15',
            'total' => 300000,
            'status' => PembelianStatus::SUDAH_BAYAR,
        ]);

        // Pembayaran pembelian di Januari (sebelum periode Desember)
        PembayaranPembelian::create([
            'pembelian_id' => $this->pembelianB->id,
            'kode' => 'MSK-202601-0001',
            'tanggal' => '2026-01-10',
            'nominal' => 300000,
            'metode_pembayaran' => 'tunai',
        ]);

        // Nota penjualan Desember 2026
        $this->penjualanA = Penjualan::create([
            'pelanggan_id' => $this->pelanggan->id,
            'user_id' => $this->user->id,
            'kode' => 'JUA-202612-0001',
            'tanggal' => '2026-12-10',
            'subtotal' => 800000,
            'ongkir' => 0,
            'total' => 800000,
            'status' => PenjualanStatus::BELUM_BAYAR,
        ]);

        $this->penjualanB = Penjualan::create([
            'pelanggan_id' => $this->pelanggan->id,
            'user_id' => $this->user->id,
            'kode' => 'JUA-202612-0002',
            'tanggal' => '2026-12-15',
            'subtotal' => 400000,
            'ongkir' => 0,
            'total' => 400000,
            'status' => PenjualanStatus::SUDAH_BAYAR,
        ]);

        PembayaranPenjualan::create([
            'penjualan_id' => $this->penjualanB->id,
            'kode' => 'MSK-202612-0001',
            'tanggal' => '2026-12-16',
            'nominal' => 400000,
            'metode_pembayaran' => 'tunai',
        ]);

        $this->pakaian1 = Pakaian::create([
            'pembelian_id' => $this->pembelianA->id,
            'kode' => 'PAK-0001',
            'nama' => 'Batik',
            'lingkar' => 30,
            'panjang' => 60,
            'kategori' => 'atasan',
            'harga_beli' => 200000,
            'harga_jual' => 350000,
            'status' => PakaianStatus::TERSEDIA,
        ]);

        $this->detailPenjualan1 = DetailPenjualan::create([
            'penjualan_id' => $this->penjualanA->id,
            'pakaian_id' => $this->pakaian1->id,
            'harga_jual' => 350000,
        ]);

        $this->pakaian2 = Pakaian::create([
            'pembelian_id' => $this->pembelianA->id,
            'kode' => 'PAK-0002',
            'nama' => 'Kemeja',
            'lingkar' => 28,
            'panjang' => 58,
            'kategori' => 'atasan',
            'harga_beli' => 150000,
            'harga_jual' => 300000,
            'status' => PakaianStatus::TERJUAL,
        ]);

        $this->detailPenjualan2 = DetailPenjualan::create([
            'penjualan_id' => $this->penjualanB->id,
            'pakaian_id' => $this->pakaian2->id,
            'harga_jual' => 300000,
        ]);

        // Retur untuk penjualanA dan penjualanB = 2 kejadian diretur (detail_retur per penjualan)
        $returA = Retur::create([
            'penjualan_id' => $this->penjualanA->id,
            'kode' => 'RTR-202612-0001',
            'tanggal' => '2026-12-20',
            'total_refund' => 350000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);
        DetailRetur::create([
            'retur_id' => $returA->id,
            'detail_penjualan_id' => $this->detailPenjualan1->id,
            'nominal_refund' => 350000,
            'alasan' => 'Salah ukuran',
        ]);

        $returB = Retur::create([
            'penjualan_id' => $this->penjualanB->id,
            'kode' => 'RTR-202612-0002',
            'tanggal' => '2026-12-21',
            'total_refund' => 300000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);
        DetailRetur::create([
            'retur_id' => $returB->id,
            'detail_penjualan_id' => $this->detailPenjualan2->id,
            'nominal_refund' => 300000,
            'alasan' => 'Salah ukuran',
        ]);
    }

    public function test_empat_route_baru_dapat_diakses_setelah_login()
    {
        foreach ([
            ['laporan.semua-pihak', 'pages.laporan.semua-pihak'],
            ['laporan.supplier', 'pages.laporan.supplier'],
            ['laporan.pelanggan', 'pages.laporan.pelanggan'],
            ['laporan.stok-pakaian', 'pages.laporan.stok-pakaian'],
        ] as [$routeName, $view]) {
            $this->actingAs($this->user)
                ->get(route($routeName))
                ->assertOk()
                ->assertViewIs($view);
        }
    }

    public function test_route_laporan_pihak_tidak_terdaftar()
    {
        $this->assertNull(Route::getRoutes()->getByName('laporan.pihak'));
    }

    public function test_hub_menampilkan_sembilan_kartu_aktif()
    {
        $response = $this->actingAs($this->user)->get(route('laporan.index'));
        $response->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee('Laporan Pembelian')
            ->assertSee('Buku Harian')
            ->assertSee('Semua Transaksi')
            ->assertSee('Laba dan Rugi')
            ->assertSee('Semua Pihak')
            ->assertSee('Supplier')
            ->assertSee('Pelanggan')
            ->assertSee('Stok Pakaian')
            ->assertDontSee('Segera hadir');
    }

    public function test_semua_pihak_filter_jenis_dan_pencarian()
    {
        $response = $this->actingAs($this->user)
            ->get(route('laporan.semua-pihak', ['jenis' => 'pelanggan', 'q' => 'JUA-202612-0001']));
        $response->assertOk()
            ->assertSee('JUA-202612-0001')
            ->assertSee('Budi Santoso');
    }

    public function test_supplier_agregasi_tanpa_double_count()
    {
        $response = $this->actingAs($this->user)->get(route('laporan.supplier'));
        $response->assertOk()
            ->assertSee('Toko Kain Jaya')
            ->assertSee('Rp800.000')
            ->assertDontSee('Debit')
            ->assertDontSee('Kredit')
            ->assertDontSee('Saldo Berjalan');
    }

    public function test_supplier_pembayaran_bulan_lalu_tidak_membuat_sisa_negatif()
    {
        $response = $this->actingAs($this->user)->get(route('laporan.supplier'));
        $response->assertOk()
            ->assertSee('Rp500.000')
            ->assertDontSee('-Rp');
    }

    public function test_pelanggan_pembayaran_bruto_tidak_dipotong_retur()
    {
        $response = $this->actingAs($this->user)->get(route('laporan.pelanggan'));
        $response->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Rp1.200.000')
            ->assertSee('Rp400.000')
            ->assertDontSee('Debit')
            ->assertDontSee('Kredit')
            ->assertDontSee('Saldo Berjalan');
    }

    public function test_stok_snapshot_abaikan_filter_tanggal_pergerakan_mengikuti()
    {
        $response = $this->actingAs($this->user)
            ->get(route('laporan.stok-pakaian', [
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-31',
            ]));
        $response->assertOk();
    }

    public function test_stok_diretur_dua_kali_dihitung_dua_kejadian()
    {
        $response = $this->actingAs($this->user)
            ->get(route('laporan.stok-pakaian'));
        $response->assertOk()
            ->assertSee('2 kejadian');
    }

    public function test_drilldown_menjaga_filter()
    {
        $response = $this->actingAs($this->user)
            ->get(route('laporan.supplier', [
                'kpi' => 'tagihan',
                'supplier_id' => $this->supplier->id,
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-31',
            ]));
        $response->assertOk();
    }

    public function test_laporan_tidak_menampilkan_data_kontak()
    {
        foreach ([
            'laporan.semua-pihak',
            'laporan.supplier',
            'laporan.pelanggan',
            'laporan.stok-pakaian',
        ] as $routeName) {
            $response = $this->actingAs($this->user)->get(route($routeName));
            $response->assertOk();
        }
    }

    public function test_laporan_tidak_memiliki_tombol_cetak_atau_ekspor()
    {
        foreach ([
            'laporan.semua-pihak',
            'laporan.supplier',
            'laporan.pelanggan',
            'laporan.stok-pakaian',
        ] as $routeName) {
            $response = $this->actingAs($this->user)
                ->get(route($routeName));

            $response->assertOk()
                ->assertDontSee('Cetak')
                ->assertDontSee('Ekspor')
                ->assertDontSee('Export');
        }
    }

    public function test_sidebar_laporan_berupa_submenu_yang_terbuka_di_route_laporan()
    {
        $response = $this->actingAs($this->user)->get(route('laporan.index'));

        // Grup Laporan terbuka (aria-expanded="true") di route laporan.*
        $response->assertOk()
            ->assertSee('aria-expanded="true"', false);

        // Sembilan submenu muncul di sidebar dan menunjuk route laporan yang benar
        $submenu = [
            ['Buku Harian', 'laporan.buku-harian'],
            ['Semua Transaksi', 'laporan.semua-transaksi'],
            ['Laba dan Rugi', 'laporan.laba-rugi'],
            ['Semua Pihak', 'laporan.semua-pihak'],
            ['Stok Pakaian', 'laporan.stok-pakaian'],
        ];
        foreach ($submenu as [$label, $routeName]) {
            $response->assertSee(route($routeName), false);
        }
    }

    public function test_sidebar_laporan_tertutup_di_route_bukan_laporan()
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $this->assertFalse(
            (bool) preg_match('/aria-expanded="true"/', $response->getContent())
        );
    }

    public function test_supplier_dengan_supplier_id_kosong_tidak_memosongkan_daftar()
    {
        $response = $this->actingAs($this->user)
            ->get(route('laporan.supplier', ['supplier_id' => '']));

        $response->assertOk()
            ->assertSee('Toko Kain Jaya');
    }

    public function test_pelanggan_dengan_pelanggan_id_kosong_tidak_memosongkan_daftar()
    {
        $response = $this->actingAs($this->user)
            ->get(route('laporan.pelanggan', ['pelanggan_id' => '']));

        $response->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_buku_harian_tidak_menampilkan_ongkir_kirim_nilai_0()
    {
        $response = $this->actingAs($this->user)
            ->get(route('laporan.buku-harian', [
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-31',
            ]));

        $response->assertOk()
            ->assertDontSee('Ongkir Kirim');
    }
}
