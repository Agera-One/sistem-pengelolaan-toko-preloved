<?php

namespace Tests\Feature;

use App\Models\DetailPenjualan;
use App\Models\Pakaian;
use App\Models\Pelanggan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Retur;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturCreateTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Pelanggan $pelanggan;

    protected Pembelian $pembelian;

    protected Penjualan $penjualan;

    protected DetailPenjualan $detail1;

    protected DetailPenjualan $detail2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = new User;
        $this->user->name = 'Test User';
        $this->user->email = 'test@test.com';
        $this->user->password = bcrypt('password');
        $this->user->save();

        $this->pelanggan = new Pelanggan;
        $this->pelanggan->kode = 'PLG-202612-0001';
        $this->pelanggan->nama = 'Test Pelanggan';
        $this->pelanggan->nomor_telepon = '081234567890';
        $this->pelanggan->alamat = 'Jl. Test No. 1';
        $this->pelanggan->save();

        $supplier = new Supplier;
        $supplier->kode = 'SPL-202612-0001';
        $supplier->nama = 'Test Supplier';
        $supplier->nomor_telepon = '081234567891';
        $supplier->kabupaten_kota = 'Jakarta';
        $supplier->save();

        $this->pembelian = Pembelian::create([
            'supplier_id' => $supplier->id,
            'user_id' => $this->user->id,
            'kode' => 'BEL-202612-0001',
            'tanggal' => now()->subDay(),
            'total' => 800000,
            'status' => 'sudah bayar',
        ]);

        $this->penjualan = Penjualan::create([
            'user_id' => $this->user->id,
            'pelanggan_id' => $this->pelanggan->id,
            'kode' => 'JUA-202612-0001',
            'tanggal' => now()->subDay(),
            'subtotal' => 1400000,
            'ongkir' => 0,
            'total' => 1400000,
            'status' => 'sudah bayar',
        ]);

        $pakaian1 = Pakaian::create([
            'pembelian_id' => $this->pembelian->id,
            'kode' => 'PAK-202612-0001',
            'nama' => 'Kaos Polos',
            'lingkar' => 90,
            'panjang' => 65,
            'kategori' => 'atasan',
            'harga_beli' => 300000,
            'harga_jual' => 800000,
            'status' => 'terjual',
        ]);

        $pakaian2 = Pakaian::create([
            'pembelian_id' => $this->pembelian->id,
            'kode' => 'PAK-202612-0002',
            'nama' => 'Celana Jeans',
            'lingkar' => 100,
            'panjang' => 105,
            'kategori' => 'bawahan',
            'harga_beli' => 400000,
            'harga_jual' => 600000,
            'status' => 'terjual',
        ]);

        $this->detail1 = DetailPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'pakaian_id' => $pakaian1->id,
            'harga_jual' => 800000,
        ]);

        $this->detail2 = DetailPenjualan::create([
            'penjualan_id' => $this->penjualan->id,
            'pakaian_id' => $pakaian2->id,
            'harga_jual' => 600000,
        ]);
    }

    /**
     * Simulasi form HTML: semua baris dicentang, hidden + alasan terkirim.
     */
    public function test_create_retur_penuh_semua_item_dikirim(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('retur.store'), [
                'penjualan_id' => $this->penjualan->id,
                'tanggal' => now()->toDateString(),
                'metode_refund' => 'tunai',
                'detail_items' => [
                    [
                        'detail_penjualan_id' => (string) $this->detail1->id,
                        'alasan' => 'Salah ukuran',
                    ],
                    [
                        'detail_penjualan_id' => (string) $this->detail2->id,
                        'alasan' => 'Ada noda',
                    ],
                ],
            ]);

        $response->assertRedirect(route('retur.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('retur', 1);
        $this->assertDatabaseCount('detail_retur', 2);
    }

    /**
     * Retur sebagian: baris yang tidak dicentang di-disable oleh JS sehingga
     * tidak ikut terkirim — payload hanya berisi satu item valid.
     */
    public function test_create_retur_sebagian_baris_tidak_dicentang_tidak_terkirim(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('retur.store'), [
                'penjualan_id' => $this->penjualan->id,
                'tanggal' => now()->toDateString(),
                'metode_refund' => 'tunai',
                'detail_items' => [
                    [
                        'detail_penjualan_id' => (string) $this->detail1->id,
                        'alasan' => 'Salah ukuran',
                    ],
                ],
            ]);

        $response->assertRedirect(route('retur.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('retur', 1);
        $this->assertDatabaseCount('detail_retur', 1);
        $this->assertDatabaseHas('detail_retur', [
            'detail_penjualan_id' => $this->detail1->id,
        ]);
    }

    /**
     * Regresi root cause: hidden input `disabled` oleh browser tidak terkirim,
     * baris terkirim tanpa `detail_penjualan_id` → harus gagal validasi.
     */
    public function test_create_retur_baris_tanpa_detail_penjualan_id_ditolak(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('retur.store'), [
                'penjualan_id' => $this->penjualan->id,
                'tanggal' => now()->toDateString(),
                'metode_refund' => 'tunai',
                'detail_items' => [
                    [
                        'alasan' => 'Salah ukuran',
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('detail_items.0.detail_penjualan_id');
        $this->assertDatabaseCount('retur', 0);
    }

    public function test_create_retur_tanpa_metode_refund_ditolak(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('retur.store'), [
                'penjualan_id' => $this->penjualan->id,
                'tanggal' => now()->toDateString(),
                'detail_items' => [
                    [
                        'detail_penjualan_id' => (string) $this->detail1->id,
                        'alasan' => 'Salah ukuran',
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('metode_refund');
        $this->assertDatabaseCount('retur', 0);
    }
}
