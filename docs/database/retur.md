# Domain Retur

Modul lengkap: model, migration, service, request, controller, observer, view, route. Dikerjakan selama Phase 1.

## Sumber Aktual

### Migrasi (sudah diterapkan ke DB `toko_preloved`)

- `2026_12_24_000001_alter_retur_table.php`: `metode_refund` nullable, UNIQUE `retur_penjualan_id_unique` (meliputi `kode` tetap UNIQUE & `metode_refund` boleh null).
- `2026_12_24_000002_alter_detail_retur_table.php`: UNIQUE `detail_retur_detail_penjualan_id_unique` pada `detail_penjualan_id`.

### Model & Enum

- `app/Models/Retur.php`: relasi `penjualan`, `user`, `detailRetur`, `hasResoldItems()`, `$guarded = []`, casts `metode_refund => MetodePembayaran::class`.
- `app/Models/DetailRetur.php`: relasi `retur`, `detail_penjualan`, `harga`, `alasan`.
- `app/Enums/MetodePembayaran.php`: cases `tunai`, `ewallet`, `bank`; `label()`, `badgeColor()`, `dotColor()`.
- `app/Enums/PakaianStatus.php`: `TERSEDIA`, `TERJUAL`; `badgeColor()`, `dotColor()`.

### Service (terintegrasi guard)

- `app/Services/ReturService.php`: `index`, `show`, `create`, `store` (DB transaction, `lockForUpdate`, validasi kronologi A1/A2, sinkronisasi `pakaian.status => tersedia` setelah create/update), `edit`, `update` (tolak pindah `penjualan_id`, resolve metode refund ke enum atau null, sinkronisasi status), `destroy` (assertMutable — blokir jika pakaian sudah dijual kembali).

### Request (validasi)

- `app/Http/Requests/ReturRequest.php`: `penjualan_id` required|exists, `tanggal` required|date, `metode_refund` nullable|in:tunai,ewallet,bank, `detail_items` required|array|min:1, `detail_items.*.detail_penjualan_id` required|distinct|integer, `detail_items.*.alasan` required|string|max:255.

### Controller (alur lengkap)

- `app/Http/Controllers/ReturController.php`: `index`, `show`, `create`, `store` (service+redirect), `show`, `edit`, `update` (catch ValidationException → back with errors), `destroy` (catch ValidationException → back with errors).

### Observer (sinkronisasi status)

- `app/Observers/DetailReturObserver.php`: `created` → jika `pakaian` tidak ada yg terjual di detail lain → update status `tersedia`; `deleted` → jika tidak ada lagi yg terjual → update status `terjual`.

### View (index/create/edit/detail)

- `resources/views/pages/retur/index.blade.php`: daftar retur, filter metode refresh, menu aksi.
- `resources/views/pages/retur/create.blade.php`: form penjualan/tanggal/metode refund + JS dinamis baris barang (ambil dari penjualanOptions).
- `resources/views/pages/retur/edit.blade.php`: form alasan per item, tabel `id="tabel-barang-retur"` + JS sinkronisasi checkbox, `textarea` alasan, select penjualan yang filter sudah punya item & belum punya retur lain.
- `resources/views/pages/retur/detail.blade.php`: read-only detail retur dengan `format_rupiah()`, badge metode refund, `inisial` pembuat, tombol batal/ubah (terkunci jika `hasResoldItems`).

### Route

- `routes/web.php`: `Route::resource('retur', ReturController::class)` (terdapat show, store, update, destroy).

## Kontrak Implementasi vs PRD US-07

| Kebutuhan | Implementasi Saat Ini | Catatan |
|---|---|---|
| `pembayaran_penjualan.tanggal <= retur.tanggal <= min(hari ini, penjualan.tanggal + 5 hari)` (inklusif) | `ReturService::validateKronologi()` mengecek: `tanggal >= penjualan`, `tanggal >= pembayaran` (jika ada), `tanggal <= min(hari ini, penjualan + 5)`. | |
| HPP Laba Rugi: Σ `pakaian.harga_beli` detail_penjualan − Σ detail_retur, berdasarkan `detail_penjualan_id` | Implementasi belum menghitung HPP laba rugi (hanya service retur); data `harga_beli` ada di pakaian. | |
| `metode_refund` nullable; UNIQUE `retur.penjualan_id`; UNIQUE `detail_retur.detail_penjualan_id` | Migrasi 000001 (nullable metode_refund + UNIQUE penjualan_id) & 000002 (UNIQUE detail_penjualan_id) diterapkan ke DB. | |
| Retur hanya untuk penjualan `sudah bayar` | `ReturService::assertEligiblePenjualan()` memverifikasi `status === SUDAH_BAYAR` dan tidak ada retur lain. | |
| Satu retur per penjualan | Validasi di service: jika ada retur lain (kecuali `ignoreReturId`) → gagal. | |
| Item tidak boleh diretur dua kali | Validasi UNIQUE `detail_retur.detail_penjualan_id` di migrasi + `lockAndValidateDetails` mengecek `existing->retur_id !== $returId`. | |
| A1: Retur tidak boleh diubah/hapus jika item sudah dijual kembali | `ReturService::assertMutable()` memanggil `hasResoldItems()` → throw ValidationException. | |
| A2: Kunci `harga_beli` item berriwayat | `PembelianService::update` memakai `Arr::except($attributes, ['harga_beli'])`, `UpdateRequest::normalizeRow()` mengembalikan nilai lama, dan keduanya mengunci pakaian berstatus `!= tersedia` **atau** punya riwayat `detail_penjualan`; item berriwayat tidak bisa dihapus dari pembelian. | Sudah mencakup pakaian berriwayat yang kembali `tersedia` (mis. hasil retur). |
| Observer sinkronisasi status pakaian saat retur dibuat/dihapus | `DetailReturObserver`: `created` → `tersedia` (jika tidak ada detail penjualan lain); `deleted` → `terjual` (jika tidak ada penjualan tersisa). | |
| `metode_refund` null → tampil `-` di UI | Komponen `x-metode-pembayaran-badge` menampilkan `-` saat nilainya null. | |
| Form create/edit retur penuh | View create menggunakan JS memilih barang dari penjualanOptions; view edit menampilkan item retur saat ini + textarea alasan. | |
| Pembayaran penjualan destroy diblokir jika ada retur terkait | `PembayaranPenjualanController::destroy` cek `retur()->exists()` → throw ValidationException. | |
| Penjualan destroy diblokir jika ada retur terkait | `PenjualanService::destroy` cek `retur()->exists()` → throw ValidationException. | |
| Pakaian destroy diblokir jika sudah punya riwayat penjualan | `PakaianService::destroy` cek `detailPenjualan()->exists()` → throw ValidationException. | |
| Supplier destroy diblokir jika sudah punya pembelian | `SupplierController::destroy` cek `pembelian()->exists()` → throw ValidationException. | |
| Pelanggan destroy diblokir jika sudah punya penjualan | `PelangganController::destroy` cek `penjualan()->exists()` → throw ValidationException. | |

## Gotchas AI

- Jangan hardcode string status/metode; pakailah `PakaianStatus`, `MetodePembayaran`, `PenjualanStatus`.
- Validasi kronolikinkronologi B2/R4: `pembayaran_penjualan.tanggal <= retur.tanggal <= min(hari ini, penjualan.tanggal + 5 hari)` inklusif. Validasi di `ReturService::validateKronologi()`.
- Gunakan `lockForUpdate` di service saat lock detail penjualan & pakaian untuk mencegah race condition retur ganda.
- `CodeGeneratorService::retur()` pakai prefix `RTR` pola `RTR-YYYYMM-0001`.
- `format_rupiah()` untuk output nilai uang; `PakaianStatus::badgeColor()` untuk warna badge status.
- `metode_refund` null tampil `-` di view; hindari `null` di form validation — gunakan `nullable|in:tunai,ewallet,bank`.
- Jangan lupa `withErrors` di controller saat `ValidationException` agar pesan muncul di view.
