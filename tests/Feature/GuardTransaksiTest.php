<?php

namespace Tests\Feature;

use App\Enums\PakaianStatus;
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
use App\Services\PembelianService;
use App\Services\PenjualanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GuardTransaksiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Supplier $supplier;

    protected Pelanggan $pelanggan;

    protected Pembelian $pembelian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = new User;
        $this->user->name = 'Test User';
        $this->user->email = 'test@test.com';
        $this->user->password = bcrypt('password');
        $this->user->save();

        $this->supplier = Supplier::create([
            'kode' => 'SPL-202612-0001',
            'nama' => 'Test Supplier',
            'nomor_telepon' => '081234567891',
            'kabupaten_kota' => 'Jakarta',
        ]);

        $this->pelanggan = Pelanggan::create([
            'kode' => 'PLG-202612-0001',
            'nama' => 'Test Pelanggan',
            'nomor_telepon' => '081234567890',
            'alamat' => 'Jl. Test No. 1',
        ]);

        $this->pembelian = Pembelian::create([
            'supplier_id' => $this->supplier->id,
            'user_id' => $this->user->id,
            'kode' => 'BEL-202612-0001',
            'tanggal' => now()->subDay(),
            'total' => 500000,
            'status' => 'belum bayar',
        ]);
    }

    protected function buatPakaian(string $kode, array $attributes = []): Pakaian
    {
        return Pakaian::create($attributes + [
            'pembelian_id' => $this->pembelian->id,
            'kode' => $kode,
            'nama' => 'Pakaian '.$kode,
            'lingkar' => 90,
            'panjang' => 65,
            'kategori' => 'atasan',
            'harga_beli' => 300000,
            'harga_jual' => 500000,
            'status' => PakaianStatus::TERSEDIA,
        ]);
    }

    protected function buatPenjualan(string $kode, array $attributes = []): Penjualan
    {
        return Penjualan::create($attributes + [
            'user_id' => $this->user->id,
            'pelanggan_id' => $this->pelanggan->id,
            'kode' => $kode,
            'tanggal' => now()->subDay(),
            'subtotal' => 500000,
            'ongkir' => 0,
            'total' => 500000,
            'status' => 'belum bayar',
        ]);
    }

    public function test_simpan_penjualan_menolak_pakaian_sudah_terjual(): void
    {
        $pakaian = $this->buatPakaian('PAK-TERJUAL', ['status' => PakaianStatus::TERJUAL]);

        $response = $this->actingAs($this->user)
            ->post(route('penjualan.store'), [
                'tanggal' => now()->toDateString(),
                'pelanggan_id' => $this->pelanggan->id,
                'ongkir' => 0,
                'items' => [
                    ['pakaian_id' => $pakaian->id, 'harga_jual' => 500000],
                ],
            ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('items.0.pakaian_id');

        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseCount('detail_penjualan', 0);
        $this->assertEquals(PakaianStatus::TERJUAL, $pakaian->refresh()->status);
    }

    public function test_service_penjualan_menolak_jumlah_pakaian_terkunci_tidak_cocok(): void
    {
        $pakaian = $this->buatPakaian('PAK-RACE', ['status' => PakaianStatus::TERJUAL]);

        try {
            app(PenjualanService::class)->store([
                'tanggal' => now()->toDateString(),
                'pelanggan_id' => $this->pelanggan->id,
                'ongkir' => 0,
                'items' => [
                    ['pakaian_id' => $pakaian->id, 'harga_jual' => 500000],
                ],
            ], $this->user->id);

            $this->fail('Penjualan seharusnya ditolak ketika pakaian tidak tersedia.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }

        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseCount('detail_penjualan', 0);
    }

    public function test_ubah_penjualan_belum_bayar_menolak_pakaian_sudah_terjual(): void
    {
        $pakaianSendiri = $this->buatPakaian('PAK-SENDIRI');
        $pakaianLain = $this->buatPakaian('PAK-LAIN');

        $penjualan = $this->buatPenjualan('JUA-202612-0001');
        DetailPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'pakaian_id' => $pakaianSendiri->id,
            'harga_jual' => 500000,
        ]);

        DetailPenjualan::create([
            'penjualan_id' => $this->buatPenjualan('JUA-202612-0002')->id,
            'pakaian_id' => $pakaianLain->id,
            'harga_jual' => 500000,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('penjualan.update', $penjualan), [
                'tanggal' => now()->toDateString(),
                'pelanggan_id' => $this->pelanggan->id,
                'ongkir' => 0,
                'items' => [
                    ['pakaian_id' => $pakaianLain->id, 'harga_jual' => 500000],
                ],
            ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('items.0.pakaian_id');

        $this->assertEquals($pakaianSendiri->id, $penjualan->detailPenjualan()->first()->pakaian_id);
        $this->assertEquals(PakaianStatus::TERJUAL, $pakaianSendiri->refresh()->status);
    }

    public function test_ubah_penjualan_belum_bayar_tetap_bisa_memakai_item_sendiri(): void
    {
        $pakaian = $this->buatPakaian('PAK-UPDATE');
        $penjualan = $this->buatPenjualan('JUA-202612-0003');

        DetailPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'pakaian_id' => $pakaian->id,
            'harga_jual' => 500000,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('penjualan.update', $penjualan), [
                'tanggal' => now()->toDateString(),
                'pelanggan_id' => $this->pelanggan->id,
                'ongkir' => 10000,
                'items' => [
                    ['pakaian_id' => $pakaian->id, 'harga_jual' => 550000],
                ],
            ]);

        $response->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertEquals(550000, (int) $penjualan->detailPenjualan()->first()->harga_jual);
        $this->assertEquals(560000, (int) $penjualan->refresh()->total);
        $this->assertEquals(PakaianStatus::TERJUAL, $pakaian->refresh()->status);
    }

    public function test_penjualan_sudah_bayar_tidak_bisa_diubah_atau_dihapus(): void
    {
        $pakaian = $this->buatPakaian('PAK-PAID');
        $penjualan = $this->buatPenjualan('JUA-202612-0004');

        DetailPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'pakaian_id' => $pakaian->id,
            'harga_jual' => 500000,
        ]);

        PembayaranPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'kode' => 'MSK-202612-0001',
            'tanggal' => now(),
            'nominal' => 500000,
            'metode_pembayaran' => 'tunai',
        ]);

        $this->assertEquals('sudah bayar', $penjualan->refresh()->status->value);

        $this->actingAs($this->user)
            ->get(route('penjualan.edit', $penjualan))
            ->assertRedirect(route('penjualan.index'))
            ->assertSessionHasErrors('penjualan')
            ->assertSessionHas('error');

        $this->actingAs($this->user)
            ->put(route('penjualan.update', $penjualan), [
                'tanggal' => now()->toDateString(),
                'pelanggan_id' => $this->pelanggan->id,
                'ongkir' => 25000,
                'items' => [
                    ['pakaian_id' => $pakaian->id, 'harga_jual' => 999999],
                ],
            ])
            ->assertRedirect(route('penjualan.index'))
            ->assertSessionHasErrors('penjualan');

        $this->actingAs($this->user)
            ->delete(route('penjualan.destroy', $penjualan))
            ->assertRedirect(route('penjualan.index'))
            ->assertSessionHasErrors('penjualan');

        $penjualan->refresh();
        $this->assertEquals(0, (int) $penjualan->ongkir);
        $this->assertEquals(500000, (int) $penjualan->total);
        $this->assertEquals(500000, (int) $penjualan->detailPenjualan()->first()->harga_jual);
        $this->assertEquals(PakaianStatus::TERJUAL, $pakaian->refresh()->status);

        PembayaranPenjualan::firstOrFail()->delete();
        $this->assertEquals('belum bayar', $penjualan->refresh()->status->value);

        $this->actingAs($this->user)
            ->get(route('penjualan.edit', $penjualan))
            ->assertOk();
    }

    public function test_pembelian_sudah_bayar_tidak_bisa_diubah_atau_dihapus(): void
    {
        $pakaian = $this->buatPakaian('PAK-BELI-PAID', [
            'pembelian_id' => $this->pembelian->id,
            'nama' => 'Nama Awal',
            'harga_beli' => 300000,
            'harga_jual' => 500000,
        ]);

        PembayaranPembelian::create([
            'pembelian_id' => $this->pembelian->id,
            'kode' => 'KLR-202612-0001',
            'tanggal' => now(),
            'nominal' => 500000,
            'metode_pembayaran' => 'tunai',
        ]);

        $this->assertEquals('sudah bayar', $this->pembelian->refresh()->status->value);

        $this->actingAs($this->user)
            ->get(route('pembelian.edit', $this->pembelian))
            ->assertRedirect(route('pembelian.index'))
            ->assertSessionHasErrors('pembelian')
            ->assertSessionHas('error');

        $this->actingAs($this->user)
            ->put(route('pembelian.update', $this->pembelian), [
                'tanggal' => now()->toDateString(),
                'supplier_id' => $this->supplier->id,
                'items' => [
                    [
                        'id' => $pakaian->id,
                        'nama' => 'Nama Baru',
                        'kategori' => 'atasan',
                        'lingkar' => 90,
                        'panjang' => 65,
                        'harga_beli' => 350000,
                        'harga_jual' => 600000,
                    ],
                ],
            ])
            ->assertRedirect(route('pembelian.index'))
            ->assertSessionHasErrors('pembelian');

        $this->actingAs($this->user)
            ->delete(route('pembelian.destroy', $this->pembelian))
            ->assertRedirect(route('pembelian.index'))
            ->assertSessionHasErrors('pembelian');

        $this->assertEquals('Nama Awal', $pakaian->refresh()->nama);
        $this->assertEquals(300000, (int) $pakaian->harga_beli);
        $this->assertDatabaseHas('pembelian', ['id' => $this->pembelian->id]);

        PembayaranPembelian::firstOrFail()->delete();
        $this->assertEquals('belum bayar', $this->pembelian->refresh()->status->value);

        $this->actingAs($this->user)
            ->get(route('pembelian.edit', $this->pembelian))
            ->assertOk();
    }

    public function test_harga_beli_pakaian_berriwayat_terkunci_saat_edit_pembelian(): void
    {
        $pakaianRiwayat = $this->buatPakaian('PAK-RIWAYAT', [
            'nama' => 'Pakaian Riwayat',
            'harga_beli' => 300000,
            'harga_jual' => 500000,
        ]);
        $pakaianBaru = $this->buatPakaian('PAK-BARU', [
            'nama' => 'Pakaian Baru',
            'harga_beli' => 200000,
            'harga_jual' => 400000,
        ]);

        $penjualan = $this->buatPenjualan('JUA-202612-0005', ['status' => 'sudah bayar']);
        $detail = DetailPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'pakaian_id' => $pakaianRiwayat->id,
            'harga_jual' => 500000,
        ]);

        $retur = Retur::create([
            'penjualan_id' => $penjualan->id,
            'user_id' => $this->user->id,
            'kode' => 'RTR-202612-0001',
            'tanggal' => now()->subDay(),
            'total_refund' => 500000,
            'metode_refund' => 'tunai',
        ]);
        DetailRetur::create([
            'retur_id' => $retur->id,
            'detail_penjualan_id' => $detail->id,
            'harga' => 500000,
            'alasan' => 'Salah ukuran',
        ]);

        $this->assertEquals(PakaianStatus::TERSEDIA, $pakaianRiwayat->refresh()->status);

        $this->actingAs($this->user)
            ->get(route('pembelian.edit', $this->pembelian))
            ->assertOk()
            ->assertViewHas('lockedIds', fn (array $ids) => in_array($pakaianRiwayat->id, $ids)
                && ! in_array($pakaianBaru->id, $ids));

        $response = $this->actingAs($this->user)
            ->put(route('pembelian.update', $this->pembelian), [
                'tanggal' => now()->subDay()->toDateString(),
                'supplier_id' => $this->supplier->id,
                'items' => [
                    [
                        'id' => $pakaianRiwayat->id,
                        'nama' => 'Nama Dikoreksi',
                        'kategori' => 'atasan',
                        'lingkar' => 90,
                        'panjang' => 65,
                        'harga_beli' => 999999,
                        'harga_jual' => 550000,
                    ],
                    [
                        'id' => $pakaianBaru->id,
                        'nama' => 'Pakaian Baru',
                        'kategori' => 'atasan',
                        'lingkar' => 90,
                        'panjang' => 65,
                        'harga_beli' => 250000,
                        'harga_jual' => 400000,
                    ],
                ],
            ]);

        $response->assertStatus(302)
            ->assertSessionHas('success');

        $pakaianRiwayat->refresh();
        $this->assertEquals(300000, (int) $pakaianRiwayat->harga_beli);
        $this->assertEquals('Nama Dikoreksi', $pakaianRiwayat->nama);
        $this->assertEquals(550000, (int) $pakaianRiwayat->harga_jual);
        $this->assertEquals(250000, (int) $pakaianBaru->refresh()->harga_beli);
        $this->assertEquals(550000, (int) $this->pembelian->refresh()->total);
    }

    public function test_item_berriwayat_tidak_bisa_dihapus_dari_pembelian(): void
    {
        $pakaianRiwayat = $this->buatPakaian('PAK-HAPUS', ['harga_beli' => 300000]);
        $pakaianLain = $this->buatPakaian('PAK-LEWAT', ['harga_beli' => 200000]);

        $penjualan = $this->buatPenjualan('JUA-202612-0006', ['status' => 'sudah bayar']);
        $detail = DetailPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'pakaian_id' => $pakaianRiwayat->id,
            'harga_jual' => 500000,
        ]);

        $retur = Retur::create([
            'penjualan_id' => $penjualan->id,
            'user_id' => $this->user->id,
            'kode' => 'RTR-202612-0002',
            'tanggal' => now()->subDay(),
            'total_refund' => 500000,
            'metode_refund' => 'tunai',
        ]);
        DetailRetur::create([
            'retur_id' => $retur->id,
            'detail_penjualan_id' => $detail->id,
            'harga' => 500000,
            'alasan' => 'Salah ukuran',
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('pembelian.update', $this->pembelian), [
                'tanggal' => now()->subDay()->toDateString(),
                'supplier_id' => $this->supplier->id,
                'items' => [
                    [
                        'id' => $pakaianLain->id,
                        'nama' => 'Pakaian Lain',
                        'kategori' => 'atasan',
                        'lingkar' => 90,
                        'panjang' => 65,
                        'harga_beli' => 250000,
                        'harga_jual' => 400000,
                    ],
                ],
            ]);

        $response->assertRedirect(route('pembelian.index'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseHas('pakaian', ['id' => $pakaianRiwayat->id]);
        $this->assertEquals(200000, (int) $pakaianLain->refresh()->harga_beli);
    }

    public function test_service_pembelian_menolak_ubah_harga_beli_pakaian_berriwayat(): void
    {
        $pakaianRiwayat = $this->buatPakaian('PAK-SVC', ['harga_beli' => 300000]);
        $penjualan = $this->buatPenjualan('JUA-202612-0007');
        DetailPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'pakaian_id' => $pakaianRiwayat->id,
            'harga_jual' => 500000,
        ]);

        try {
            app(PembelianService::class)->update($this->pembelian, [
                'tanggal' => now()->subDay()->toDateString(),
                'supplier_id' => $this->supplier->id,
                'items' => [
                    [
                        'id' => $pakaianRiwayat->id,
                        'nama' => 'Pakaian Riwayat',
                        'kategori' => 'atasan',
                        'lingkar' => 90,
                        'panjang' => 65,
                        'harga_beli' => 999999,
                        'harga_jual' => 500000,
                    ],
                ],
            ]);

            $this->fail('Perubahan harga beli pakaian berriwayat seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }

        $this->assertEquals(300000, (int) $pakaianRiwayat->refresh()->harga_beli);
    }

    public function test_pakaian_berriwayat_tersedia_tidak_bisa_dihapus(): void
    {
        $pakaian = $this->buatPakaian('PAK-JAGA');
        $penjualan = $this->buatPenjualan('JUA-202612-0008');
        $detail = DetailPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'pakaian_id' => $pakaian->id,
            'harga_jual' => 500000,
        ]);

        $retur = Retur::create([
            'penjualan_id' => $penjualan->id,
            'user_id' => $this->user->id,
            'kode' => 'RTR-202612-0003',
            'tanggal' => now()->subDay(),
            'total_refund' => 500000,
            'metode_refund' => 'tunai',
        ]);
        DetailRetur::create([
            'retur_id' => $retur->id,
            'detail_penjualan_id' => $detail->id,
            'harga' => 500000,
            'alasan' => 'Salah ukuran',
        ]);

        $this->assertEquals(PakaianStatus::TERSEDIA, $pakaian->refresh()->status);

        $response = $this->actingAs($this->user)
            ->delete(route('pakaian.destroy', $pakaian));

        $response->assertStatus(302)
            ->assertSessionHasErrors('pakaian');

        $this->assertDatabaseHas('pakaian', ['id' => $pakaian->id]);
    }
}
