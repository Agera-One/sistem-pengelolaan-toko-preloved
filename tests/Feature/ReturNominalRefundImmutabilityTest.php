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
use App\Services\DashboardService;
use App\Services\Laporan\LaporanLabaRugiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturNominalRefundImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Pelanggan $pelanggan;

    protected Supplier $supplier;

    protected Pembelian $pembelian;

    protected Penjualan $penjualan;

    protected PembayaranPenjualan $pembayaran;

    protected Pakaian $pakaian1;

    protected Pakaian $pakaian2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => bcrypt('password'),
        ]);

        $this->pelanggan = Pelanggan::create([
            'kode' => 'PLG-0001',
            'nama' => 'Test Pelanggan',
            'nomor_telepon' => '081234567890',
            'alamat' => 'Jl. Test No. 1',
        ]);

        $this->supplier = Supplier::create([
            'kode' => 'SUP-0001',
            'nama' => 'Test Supplier',
            'nomor_telepon' => '081234567891',
            'kabupaten_kota' => 'Jakarta',
        ]);

        $this->pembelian = Pembelian::create([
            'supplier_id' => $this->supplier->id,
            'user_id' => $this->user->id,
            'kode' => 'BEL-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDays(10),
            'total' => 800000,
            'status' => 'sudah bayar',
        ]);

        $this->pakaian1 = Pakaian::create([
            'pembelian_id' => $this->pembelian->id,
            'kode' => 'PAK001',
            'nama' => 'Batik Original',
            'lingkar' => 30,
            'panjang' => 60,
            'kategori' => 'atasan',
            'harga_beli' => 500000,
            'harga_jual' => 800000,
            'status' => PakaianStatus::TERJUAL->value,
        ]);

        $this->pakaian2 = Pakaian::create([
            'pembelian_id' => $this->pembelian->id,
            'kode' => 'PAK002',
            'nama' => 'Kemeja Linen',
            'lingkar' => 28,
            'panjang' => 58,
            'kategori' => 'atasan',
            'harga_beli' => 300000,
            'harga_jual' => 600000,
            'status' => PakaianStatus::TERJUAL->value,
        ]);

        $this->penjualan = Penjualan::create([
            'user_id' => $this->user->id,
            'pelanggan_id' => $this->pelanggan->id,
            'kode' => 'JUA-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDays(5),
            'subtotal' => 1400000,
            'ongkir' => 50000,
            'total' => 1450000,
            'status' => 'sudah bayar',
        ]);

        DetailPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'pakaian_id' => $this->pakaian1->id,
            'harga_jual' => 800000,
        ]);

        DetailPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'pakaian_id' => $this->pakaian2->id,
            'harga_jual' => 600000,
        ]);

        $this->pembayaran = PembayaranPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'MSK-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDays(5),
            'nominal' => 1450000,
            'metode_pembayaran' => 'tunai',
        ]);
    }

    public function test_create_retur_snapshot_nominal_refund_dari_detail_penjualan_harga_jual(): void
    {
        $detailPenjualan = $this->pakaian1->detailPenjualan()->first();

        $response = $this->actingAs($this->user)->post(route('retur.store'), [
            'penjualan_id' => $this->penjualan->id,
            'tanggal' => now()->subDays(3)->format('Y-m-d'),
            'metode_refund' => 'tunai',
            'detail_items' => [
                [
                    'detail_penjualan_id' => $detailPenjualan->id,
                    'alasan' => 'Cacat produksi',
                ],
            ],
        ]);

        $response->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseCount('retur', 1);
        $this->assertDatabaseCount('detail_retur', 1);

        $detailRetur = DetailRetur::first();
        $this->assertEquals(800000, $detailRetur->nominal_refund);
        $this->assertEquals($detailPenjualan->harga_jual, $detailRetur->nominal_refund);

        $retur = Retur::first();
        $this->assertEquals(800000, $retur->total_refund);
    }

    public function test_update_retur_mempertahankan_nominal_refund_item_lama(): void
    {
        $detailPenjualan1 = $this->pakaian1->detailPenjualan()->first();
        $detailPenjualan2 = $this->pakaian2->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDays(3),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $retur->detailRetur()->create([
            'detail_penjualan_id' => $detailPenjualan1->id,
            'nominal_refund' => 800000,
            'alasan' => 'Cacat produksi',
        ]);

        $originalNominalRefund = 800000;

        $response = $this->actingAs($this->user)->put(route('retur.update', $retur), [
            'penjualan_id' => $this->penjualan->id,
            'tanggal' => now()->subDays(2)->format('Y-m-d'),
            'metode_refund' => 'ewallet',
            'detail_items' => [
                [
                    'detail_penjualan_id' => $detailPenjualan2->id,
                    'alasan' => 'Salah ukuran',
                ],
            ],
        ]);

        $response->assertStatus(302)
            ->assertSessionHas('success');

        $retur->refresh();
        $this->assertEquals(1, $retur->detailRetur()->count());

        $detailReturBaru = $retur->detailRetur()->first();
        $this->assertEquals($detailPenjualan2->id, $detailReturBaru->detail_penjualan_id);
        $this->assertEquals(600000, $detailReturBaru->nominal_refund);
        $this->assertEquals(600000, $retur->total_refund);
    }

    public function test_perubahan_pakaian_harga_jual_tidak_mengubah_nominal_refund(): void
    {
        $detailPenjualan = $this->pakaian1->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDays(3),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $detailRetur = $retur->detailRetur()->create([
            'detail_penjualan_id' => $detailPenjualan->id,
            'nominal_refund' => 800000,
            'alasan' => 'Cacat produksi',
        ]);

        $this->pakaian1->update(['harga_jual' => 1000000]);

        $detailRetur->refresh();
        $this->assertEquals(800000, $detailRetur->nominal_refund);
        $this->assertEquals(800000, $retur->fresh()->total_refund);
        $this->assertNotEquals($this->pakaian1->fresh()->harga_jual, $detailRetur->nominal_refund);
    }

    public function test_perubahan_detail_penjualan_harga_jual_tidak_mengubah_nominal_refund(): void
    {
        $detailPenjualan = $this->pakaian1->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDays(3),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $detailRetur = $retur->detailRetur()->create([
            'detail_penjualan_id' => $detailPenjualan->id,
            'nominal_refund' => 800000,
            'alasan' => 'Cacat produksi',
        ]);

        $detailPenjualan->update(['harga_jual' => 900000]);

        $detailRetur->refresh();
        $this->assertEquals(800000, $detailRetur->nominal_refund);
        $this->assertEquals(800000, $retur->fresh()->total_refund);
        $this->assertNotEquals($detailPenjualan->fresh()->harga_jual, $detailRetur->nominal_refund);
    }

    public function test_direct_update_nominal_refund_via_model_diblokir(): void
    {
        $detailPenjualan = $this->pakaian1->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDays(3),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $detailRetur = $retur->detailRetur()->create([
            'detail_penjualan_id' => $detailPenjualan->id,
            'nominal_refund' => 800000,
            'alasan' => 'Cacat produksi',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Kolom nominal_refund bersifat immutable dan tidak dapat diubah setelah record dibuat.');

        $detailRetur->update(['nominal_refund' => 700000]);
    }

    public function test_laporan_laba_rugi_menggunakan_snapshot_nominal_refund(): void
    {
        $detailPenjualan = $this->pakaian1->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDays(3),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $detailRetur = $retur->detailRetur()->create([
            'detail_penjualan_id' => $detailPenjualan->id,
            'nominal_refund' => 800000,
            'alasan' => 'Cacat produksi',
        ]);

        $this->pakaian1->update(['harga_jual' => 1200000]);

        $labaRugiService = app(LaporanLabaRugiService::class);
        $result = $labaRugiService->labaRugi([
            'tanggal_mulai' => now()->subDays(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->format('Y-m-d'),
        ]);

        $this->assertEquals(800000, $result['summary']['refund']);
        $this->assertNotEquals(1200000, $result['summary']['refund']);
    }

    public function test_dashboard_pengeluaran_menggunakan_snapshot_total_refund(): void
    {
        $detailPenjualan = $this->pakaian1->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now(),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $detailRetur = $retur->detailRetur()->create([
            'detail_penjualan_id' => $detailPenjualan->id,
            'nominal_refund' => 800000,
            'alasan' => 'Cacat produksi',
        ]);

        $this->pakaian1->update(['harga_jual' => 1500000]);

        $dashboardService = app(DashboardService::class);
        $result = $dashboardService->build();

        $pengeluaran = $result['kartu'][2]['nilai'];
        $this->assertStringContainsString('850.000', $pengeluaran);
    }
}
