<?php

namespace Tests\Feature;

use App\Enums\PakaianStatus;
use App\Models\DetailPenjualan;
use App\Models\DetailRetur;
use App\Models\Pakaian;
use App\Models\Pelanggan;
use App\Models\PembayaranPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Retur;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusTransisiPakaianTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Pelanggan $pelanggan;

    protected Supplier $supplier;

    protected Pembelian $pembelian;

    protected Penjualan $penjualan;

    protected Pakaian $pakaian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = new User;
        $this->user->name = 'Test User';
        $this->user->email = 'test@test.com';
        $this->user->password = bcrypt('password');
        $this->user->save();

        $this->pelanggan = new Pelanggan;
        $this->pelanggan->kode = 'PLG-0001';
        $this->pelanggan->nama = 'Test Pelanggan';
        $this->pelanggan->nomor_telepon = '081234567890';
        $this->pelanggan->alamat = 'Jl. Test No. 1';
        $this->pelanggan->save();

        $this->supplier = new Supplier;
        $this->supplier->kode = 'SUP-0001';
        $this->supplier->nama = 'Test Supplier';
        $this->supplier->nomor_telepon = '081234567891';
        $this->supplier->kabupaten_kota = 'Jakarta';
        $this->supplier->save();

        $this->pembelian = Pembelian::create([
            'supplier_id' => $this->supplier->id,
            'user_id' => $this->user->id,
            'kode' => 'BEL-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDay(),
            'total' => 800000,
            'status' => 'sudah bayar',
        ]);

        $this->penjualan = Penjualan::create([
            'user_id' => $this->user->id,
            'pelanggan_id' => $this->pelanggan->id,
            'kode' => 'JUA-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDay(),
            'subtotal' => 1000000,
            'ongkir' => 0,
            'total' => 1000000,
            'status' => 'sudah bayar',
        ]);

        PembayaranPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'MSK-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDay(),
            'nominal' => 1000000,
            'metode_pembayaran' => 'tunai',
        ]);

        // Pakaian fresh dari pembelian (belum terjual)
        $this->pakaian = Pakaian::create([
            'pembelian_id' => $this->pembelian->id,
            'kode' => 'PAK001',
            'nama' => 'Batik',
            'lingkar' => 30,
            'panjang' => 60,
            'kategori' => 'atasan',
            'harga_beli' => 500000,
            'harga_jual' => 800000,
            'status' => 'tersedia',
        ]);
    }

    public function test_penjualan_detail_menciptakan_status_terjual(): void
    {
        $this->assertEquals(PakaianStatus::TERSEDIA, $this->pakaian->status);

        DetailPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'pakaian_id' => $this->pakaian->id,
            'harga_jual' => 800000,
        ]);

        $this->assertEquals(PakaianStatus::TERJUAL, $this->pakaian->refresh()->status);
    }

    public function test_retur_dibuat_menciptakan_status_tersedia(): void
    {
        // Pertama harus ada detail penjualan agar pakaian menjadi TERJUAL
        $detailPenjualan = DetailPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'pakaian_id' => $this->pakaian->id,
            'harga_jual' => 800000,
        ]);
        $this->assertEquals(PakaianStatus::TERJUAL, $this->pakaian->refresh()->status);

        // Buat retur (wajib penjualan sudah bayar)
        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'user_id' => $this->user->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->toDateString(),
            'total_refund' => 300000,
            'metode_refund' => 'tunai',
        ]);

        // Buat detail retur merujuk detail_penjualan
        DetailRetur::create([
            'retur_id' => $retur->id,
            'detail_penjualan_id' => $detailPenjualan->id,
            'nominal_refund' => 300000,
            'alasan' => 'Salah ukuran',
        ]);

        // Observer created: jika tidak ada detail penjualan lain untuk pakaian ini → TERSEDIA
        $this->assertEquals(PakaianStatus::TERSEDIA, $this->pakaian->refresh()->status);
    }

    public function test_retur_dihapus_kembali_ke_status_terjual(): void
    {
        // Siapkan detail penjualan + retur agar pakaian jadi TERSEDIA
        $detailPenjualan = DetailPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'pakaian_id' => $this->pakaian->id,
            'harga_jual' => 800000,
        ]);

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'user_id' => $this->user->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->toDateString(),
            'total_refund' => 300000,
            'metode_refund' => 'tunai',
        ]);

        $detailRetur = DetailRetur::create([
            'retur_id' => $retur->id,
            'detail_penjualan_id' => $detailPenjualan->id,
            'nominal_refund' => 300000,
            'alasan' => 'Salah ukuran',
        ]);
        $this->assertEquals(PakaianStatus::TERSEDIA, $this->pakaian->refresh()->status);

        // Hapus detail retur (retur dibatalkan) - gunakan model delete agar observer deleted() terpicu
        $detailRetur->delete();

        // Observer deleted: jika tidak ada detail penjualan lain untuk pakaian ini → TERJUAL
        $this->assertEquals(PakaianStatus::TERJUAL, $this->pakaian->refresh()->status);
    }
}
