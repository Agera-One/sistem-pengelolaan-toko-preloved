<?php

namespace Tests\Feature;

use App\Enums\PakaianStatus;
use App\Models\DetailPenjualan;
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

class ReturTest extends TestCase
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

        $this->pembayaran_penjualan = PembayaranPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'MSK-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDay(),
            'nominal' => 1000000,
            'metode_pembayaran' => 'tunai',
        ]);

        $this->pakaian1 = Pakaian::create([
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

        $this->pakaian2 = Pakaian::create([
            'pembelian_id' => $this->pembelian->id,
            'kode' => 'PAK002',
            'nama' => 'Kemeja',
            'lingkar' => 28,
            'panjang' => 58,
            'kategori' => 'atasan',
            'harga_beli' => 300000,
            'harga_jual' => 600000,
            'status' => 'tersedia',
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
    }

    public function test_create_retur_valid()
    {
        $response = $this->actingAs($this->user)
            ->post(route('retur.store'), [
                'penjualan_id' => $this->penjualan->id,
                'tanggal' => now()->subDay()->format('Y-m-d'),
                'metode_refund' => 'tunai',
                'detail_items' => [
                    [
                        'detail_penjualan_id' => $this->pakaian1->detailPenjualan()->first()->id,
                        'alasan' => 'Salah ukuran',
                    ],
                ],
            ]);

        $response->assertStatus(302)
            ->assertSessionHas('success', 'Data retur berhasil ditambahkan');

        $this->assertDatabaseCount('retur', 1);
        $retur = Retur::first();
        $this->assertEquals($this->penjualan->id, $retur->penjualan_id);
        $this->assertEquals(1, $retur->detailRetur()->count());

        // Pakaian status berubah ke tersedia
        $this->assertEquals(PakaianStatus::TERSEDIA, $this->pakaian1->refresh()->status);
    }

    public function test_create_retur_invalid_kronologi_sebelum_penjualan()
    {
        $response = $this->actingAs($this->user)
            ->post(route('retur.store'), [
                'penjualan_id' => $this->penjualan->id,
                'tanggal' => now()->subWeek()->format('Y-m-d'),
                'metode_refund' => 'tunai',
                'detail_items' => [
                    [
                        'detail_penjualan_id' => $this->pakaian1->detailPenjualan()->first()->id,
                        'alasan' => 'Salah ukuran',
                    ],
                ],
            ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('retur', 0);
    }

    public function test_create_retur_invalid_kronologi_lima_hari()
    {
        $response = $this->actingAs($this->user)
            ->post(route('retur.store'), [
                'penjualan_id' => $this->penjualan->id,
                'tanggal' => now()->subDay()->addDays(6)->format('Y-m-d'),
                'metode_refund' => 'tunai',
                'detail_items' => [
                    [
                        'detail_penjualan_id' => $this->pakaian1->detailPenjualan()->first()->id,
                        'alasan' => 'Salah ukuran',
                    ],
                ],
            ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('retur', 0);
    }

    public function test_update_retur_valid()
    {
        $detail1 = $this->pakaian1->detailPenjualan()->first();
        $detail2 = $this->pakaian2->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDay(),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $retur->detailRetur()->create([
            'detail_penjualan_id' => $detail1->id,
            'nominal_refund' => 800000,
            'alasan' => 'Salah ukuran',
        ]);

        // Update retur
        $response = $this->actingAs($this->user)
            ->put(route('retur.update', $retur), [
                'penjualan_id' => $this->penjualan->id,
                'tanggal' => now()->toDateString(),
                'metode_refund' => 'tunai',
                'detail_items' => [
                    [
                        'detail_penjualan_id' => $detail2->id,
                        'alasan' => 'Salah ukuran',
                    ],
                ],
            ]);

        $response->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertEquals(1, $retur->fresh()->detailRetur()->count());
    }

    public function test_update_retur_tanpa_metode_refund_ditolak()
    {
        $detail1 = $this->pakaian1->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDay(),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $retur->detailRetur()->create([
            'detail_penjualan_id' => $detail1->id,
            'nominal_refund' => 800000,
            'alasan' => 'Salah ukuran',
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('retur.update', $retur), [
                'penjualan_id' => $this->penjualan->id,
                'tanggal' => now()->toDateString(),
                'detail_items' => [
                    [
                        'detail_penjualan_id' => $detail1->id,
                        'alasan' => 'Salah ukuran',
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('metode_refund');
        $this->assertEquals('tunai', $retur->fresh()->metode_refund->value);
    }

    public function test_destroy_retur_with_resold_item_a1_guard()
    {
        $detail1 = $this->pakaian1->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDay(),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $retur->detailRetur()->create([
            'detail_penjualan_id' => $detail1->id,
            'nominal_refund' => 800000,
            'alasan' => 'Salah ukuran',
        ]);

        // Simulasi pakaian sudah dijual kembali (detail penjualan baru)
        $penjualanBaru = Penjualan::create([
            'user_id' => $this->user->id,
            'pelanggan_id' => $this->pelanggan->id,
            'kode' => 'JUA-'.now()->format('Ymd').'-0002',
            'tanggal' => now(),
            'subtotal' => 800000,
            'ongkir' => 0,
            'total' => 800000,
            'status' => 'belum bayar',
        ]);

        DetailPenjualan::create([
            'penjualan_id' => $penjualanBaru->id,
            'pakaian_id' => $this->pakaian1->id,
            'harga_jual' => 800000,
        ]);

        // Guard A1: retur tidak dapat dihapus karena pakaian sudah dijual kembali
        $response = $this->actingAs($this->user)
            ->delete(route('retur.destroy', $retur));

        $response->assertStatus(302)
            ->assertSessionHasErrors('retur');

        $this->assertDatabaseCount('retur', 1);
    }

    public function test_destroy_retur_blocked_when_pembayaran_penjualan_exists()
    {
        $detail1 = $this->pakaian1->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDay(),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $retur->detailRetur()->create([
            'detail_penjualan_id' => $detail1->id,
            'nominal_refund' => 800000,
            'alasan' => 'Salah ukuran',
        ]);

        // Pembayaran penjualan tidak dapat dihapus karena sudah ada retur
        $response = $this->actingAs($this->user)
            ->delete(route('pembayaran-penjualan.destroy', $this->pembayaran_penjualan));

        $response->assertStatus(302)
            ->assertSessionHasErrors('pembayaran_penjualan');
    }

    public function test_penjualan_destroy_blocked_when_retur_exists()
    {
        $detail1 = $this->pakaian1->detailPenjualan()->first();

        $retur = Retur::create([
            'penjualan_id' => $this->penjualan->id,
            'kode' => 'RTR-'.now()->format('Ymd').'-0001',
            'tanggal' => now()->subDay(),
            'total_refund' => 800000,
            'metode_refund' => 'tunai',
            'user_id' => $this->user->id,
        ]);

        $retur->detailRetur()->create([
            'detail_penjualan_id' => $detail1->id,
            'nominal_refund' => 800000,
            'alasan' => 'Salah ukuran',
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('penjualan.destroy', $this->penjualan));

        $response->assertStatus(302)
            ->assertSessionHasErrors('penjualan');
    }

    public function test_pakaian_destroy_blocked_when_has_detail_penjualan()
    {
        $detail1 = $this->pakaian1->detailPenjualan()->first();

        $response = $this->actingAs($this->user)
            ->delete(route('pakaian.destroy', $this->pakaian1));

        $response->assertStatus(302)
            ->assertSessionHasErrors('pakaian');
    }

    public function test_supplier_destroy_blocked_when_has_pembelian()
    {
        // supplier sudah memiliki pembelian dari setUp
        $response = $this->actingAs($this->user)
            ->delete(route('supplier.destroy', $this->supplier));

        $response->assertStatus(302)
            ->assertSessionHasErrors('supplier');
    }

    public function test_pelanggan_destroy_blocked_when_has_penjualan()
    {
        $response = $this->actingAs($this->user)
            ->delete(route('pelanggan.destroy', $this->pelanggan));

        $response->assertStatus(302)
            ->assertSessionHasErrors('pelanggan');
    }
}
