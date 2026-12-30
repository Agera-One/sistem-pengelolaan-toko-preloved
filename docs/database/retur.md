# Domain Retur

Modul lengkap: model, migration, service, request, controller, observer, view, route. Dikerjakan selama Phase 1.

## Skema Aktual

### Tabel `retur`

Fungsi: header retur/refund untuk satu penjualan (maksimal satu retur per penjualan).

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| penjualan_id | bigint unsigned | no | - | FK -> penjualan.id, UNIQUE `retur_penjualan_id_unique` | `onDelete('restrict')`; satu penjualan hanya boleh punya satu header retur |
| user_id | bigint unsigned | no | - | FK -> users.id | `onDelete('restrict')`; pembuat retur |
| kode | char(15) | no | - | UNIQUE | `RTR-YYYYMM-0001` |
| tanggal | date | no | - | index `idx_retur_tanggal` | cast `date`; `penjualan.tanggal <= retur.tanggal <= min(hari ini, penjualan.tanggal + 5 hari)` |
| total_refund | int unsigned | no | - | - | selalu = Σ snapshot `detail_retur.nominal_refund` |
| metode_refund | varchar(255) | no | - | - | wajib; cast enum `MetodePembayaran` (`tunai`/`ewallet`/`bank`) |
| created_at, updated_at | timestamp | yes | null | - | |

### Tabel `detail_retur`

Fungsi: item penjualan yang diretur beserta snapshot nominal refund dan alasan per pakaian.

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| retur_id | bigint unsigned | no | - | FK -> retur.id, index `idx_detail_retur_retur_id` | `onDelete('restrict')` |
| detail_penjualan_id | bigint unsigned | no | - | FK -> detail_penjualan.id, UNIQUE `detail_retur_detail_penjualan_id_unique`, index `idx_detail_retur_detail_penjualan_id` | `onDelete('restrict')`; satu item terjual hanya bisa diretur sekali |
| nominal_refund | int unsigned | no | - | - | **snapshot nominal refund per item = `detail_penjualan.harga_jual` saat retur dicatat**; diisi server, tidak dapat diubah manual |
| alasan | varchar(255) | no | - | - | alasan retur per pakaian |

- **Timestamps**: tidak ada (`$timestamps = false`).
- **Relasi**: `retur_id -> retur.id` (N—1, restrict); `detail_penjualan_id -> detail_penjualan.id` (N—1, restrict, UNIQUE); `DetailPenjualan::detailRetur()` = `hasOne(DetailRetur::class, 'detail_penjualan_id')`.

## Aturan Snapshot Nominal Refund (R7)

- `detail_retur.nominal_refund` adalah **nominal refund per item**, bukan harga jual pakaian saat ini. Di skema aktual, nama kolomnya adalah `nominal_refund`.
- Nilainya **wajib sama dengan snapshot `detail_penjualan.harga_jual`** baris penjualan yang diretur — harga jual yang berlaku saat penjualan dicatat.
- Nilai diisi otomatis di server (`ReturService::createDetails()`). `ReturRequest` tidak menerima input `harga`/`nominal_refund`, dan nilainya **tidak boleh diubah manual** saat create maupun update — hanya berfungsi sebagai snapshot historis. Tidak ada trigger/constraint DB yang mengunci kolom; kepatuhan dijaga oleh request dan service.
- Saat retur diubah, `ReturService::update()` menghapus baris `detail_retur` lama lalu membuat ulang detail dari item terpilih dengan `harga = detail_penjualan.harga_jual`; nominal tidak pernah diambil dari input user.
- `retur.total_refund = Σ detail_retur.nominal_refund`, berlaku untuk semua metode pembayaran (tunai, e-wallet, bank); ongkir tidak ikut direfund. `metode_refund` dipilih manual dan boleh berbeda dari metode pembayaran asli.
- Perubahan `pakaian.harga_jual` di kemudian hari (lihat A2) tidak mengubah snapshot `detail_penjualan.harga_jual` maupun `detail_retur.nominal_refund`; laporan refund memakai `retur.total_refund`, bukan harga jual pakaian saat ini.

## Sumber Aktual

### Migrasi (sudah diterapkan ke DB `toko_preloved`)

- `2026_09_21_000009_create_retur_table.php`: tabel `retur`.
- `2026_09_21_000012_create_detail_retur_table.php`: tabel `detail_retur` (termasuk kolom `harga` dan `alasan`).
- `2026_12_24_000001_alter_retur_table.php`: sempat menjadikan `metode_refund` nullable dan menambah UNIQUE `retur_penjualan_id_unique`.
- `2026_12_30_000001_alter_metode_refund_not_null_on_retur_table.php`: mengembalikan `metode_refund` menjadi NOT NULL.
- `2026_12_24_000002_alter_detail_retur_table.php`: UNIQUE `detail_retur_detail_penjualan_id_unique` pada `detail_penjualan_id`.
- `2026_12_25_000001_add_report_indexes_to_transaksi_tables.php`: index `retur(tanggal)`, `retur(penjualan_id)`, `detail_retur(retur_id)`, `detail_retur(detail_penjualan_id)`.

### Model & Enum

- `app/Models/Retur.php`: relasi `penjualan`, `user`, `detailRetur`, `hasResoldItems()`, `$guarded = []`, casts `tanggal => date`, `metode_refund => MetodePembayaran::class`.
- `app/Models/DetailRetur.php`: relasi `retur`, `detail_penjualan`, `$guarded = []`, atribut `harga` (snapshot nominal refund) dan `alasan`.
- `app/Enums/MetodePembayaran.php`: cases `tunai`, `ewallet`, `bank`; `label()`, `badgeColor()`, `dotColor()`.
- `app/Enums/PakaianStatus.php`: `TERSEDIA`, `TERJUAL`; `badgeColor()`, `dotColor()`.

### Service (terintegrasi guard)

- `app/Services/ReturService.php`: `index`, `show`, `create`, `store` (DB transaction, `lockForUpdate`, validasi kronologi R4/B2, snapshot `harga` dari `detail_penjualan.harga_jual`, `total_refund = Σ detail_retur.nominal_refund`), `edit`, `update` (tolak pindah `penjualan_id`, wajib metode refund enum via `MetodePembayaran::from`, buat ulang detail dengan snapshot `nominal_refund` dari `detail_penjualan.harga_jual`), `destroy` (assertMutable — blokir jika pakaian sudah dijual kembali). Sinkronisasi `pakaian.status` ditangani `DetailReturObserver`.

### Request (validasi)

- `app/Http/Requests/ReturRequest.php`: `penjualan_id` required|exists, `tanggal` required|date, `metode_refund` required|`Rule::enum(MetodePembayaran::class)`, `detail_items` required|array|min:1, `detail_items.*.detail_penjualan_id` required|distinct|integer, `detail_items.*.alasan` required|string|max:255. **Tidak ada input `harga`/`nominal_refund`.**

### Controller (alur lengkap)

- `app/Http/Controllers/ReturController.php`: `index`, `show`, `create`, `store` (service+redirect), `edit`, `update` (catch ValidationException → back with errors), `destroy` (catch ValidationException → back with errors).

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
| Refund per item = snapshot `detail_penjualan.harga_jual`; `detail_retur.nominal_refund` tidak bisa diubah manual | `ReturService::createDetails()` mengisi `harga => $detail->harga_jual`; `ReturRequest` tidak menerima `harga`/`nominal_refund`; `update()` membuat ulang detail dari `detail_penjualan.harga_jual`. | `detail_retur.nominal_refund` hanya berfungsi sebagai snapshot historis; `total_refund = Σ detail_retur.nominal_refund`. |
| `pembayaran_penjualan.tanggal <= retur.tanggal <= min(hari ini, penjualan.tanggal + 5 hari)` (inklusif) | `ReturService::validateKronologi()` mengecek: `tanggal >= penjualan`, `tanggal >= pembayaran` (jika ada), `tanggal <= min(hari ini, penjualan + 5)`. | |
| HPP Laba Rugi: Σ `pakaian.harga_beli` detail_penjualan − Σ detail_retur, berdasarkan `detail_penjualan_id` | `LaporanLabaRugiService::labaRugi()` menghitung HPP penjualan dan HPP retur berbasis `detail_penjualan_id`; refund dari `retur.total_refund` (snapshot `detail_retur.nominal_refund`). | Harga beli memakai nilai saat ini (tidak ada snapshot modal). |
| `metode_refund` NOT NULL; UNIQUE `retur.penjualan_id`; UNIQUE `detail_retur.detail_penjualan_id` | Migrasi 000001 (UNIQUE penjualan_id), 000002 (UNIQUE detail_penjualan_id), dan 2026_12_30 (metode_refund NOT NULL) diterapkan ke DB. | |
| Retur hanya untuk penjualan `sudah bayar` | `ReturService::assertEligiblePenjualan()` memverifikasi `status === SUDAH_BAYAR` dan tidak ada retur lain. | |
| Satu retur per penjualan | Validasi di service: jika ada retur lain (kecuali `ignoreReturId`) → gagal. | |
| Item tidak boleh diretur dua kali | Validasi UNIQUE `detail_retur.detail_penjualan_id` di migrasi + `lockAndValidateDetails` mengecek `existing->retur_id !== $returId`. | |
| A1: Retur tidak boleh diubah/hapus jika item sudah dijual kembali | `ReturService::assertMutable()` memanggil `hasResoldItems()` → throw ValidationException. | |
| A2: Kunci `harga_beli` item berriwayat | `PembelianService::update` memakai `Arr::except($attributes, ['harga_beli'])` dan `UpdateRequest::normalizeRow()` mengembalikan nilai lama untuk pakaian berstatus `!= tersedia`. | Gap: pakaian berriwayat yang kembali `tersedia` (mis. hasil retur) belum terkunci. |
| Observer sinkronisasi status pakaian saat retur dibuat/dihapus | `DetailReturObserver`: `created` → `tersedia` (jika tidak ada detail penjualan lain); `deleted` → `terjual` (jika tidak ada penjualan tersisa). | |
| `metode_refund` wajib dipilih di form create/edit | Validasi `ReturRequest` & `UpdateReturRequest` mewajibkan `metode_refund` enum `MetodePembayaran`; pilihan radio mempertahankan `old()`. | |
| Form create/edit retur penuh | View create menggunakan JS memilih barang dari penjualanOptions; view edit menampilkan item retur saat ini + textarea alasan. | |
| Pembayaran penjualan destroy diblokir jika ada retur terkait | `PembayaranPenjualanController::destroy` cek `retur()->exists()` → throw ValidationException. | |
| Penjualan destroy diblokir jika ada retur terkait | `PenjualanService::destroy` cek `retur()->exists()` → throw ValidationException. | |
| Pakaian destroy diblokir jika sudah punya riwayat penjualan | `PakaianService::destroy` cek `detailPenjualan()->exists()` → throw ValidationException. | |
| Supplier destroy diblokir jika sudah punya pembelian | `SupplierController::destroy` cek `pembelian()->exists()` → throw ValidationException. | |
| Pelanggan destroy diblokir jika sudah punya penjualan | `PelangganController::destroy` cek `penjualan()->exists()` → throw ValidationException. | |

## Gotchas AI

- Jangan hardcode string status/metode; pakailah `PakaianStatus`, `MetodePembayaran`, `PenjualanStatus`.
- Validasi kronologi B2/R4: `pembayaran_penjualan.tanggal <= retur.tanggal <= min(hari ini, penjualan.tanggal + 5 hari)` inklusif. Validasi di `ReturService::validateKronologi()`.
- **Jangan pernah menerima atau menimpa `detail_retur.nominal_refund` dari input user.** Selalu salin dari `detail_penjualan.harga_jual` (snapshot). Nilai tidak boleh diubah manual; saat retur diedit, detail dibuat ulang dari item terpilih dengan snapshot `harga_jual`. Hanya berfungsi sebagai snapshot nominal refund.
- Jangan hitung ulang refund laporan dari `pakaian.harga_jual`; gunakan `retur.total_refund` (jumlah snapshot `detail_retur.nominal_refund`).
- Gunakan `lockForUpdate` di service saat lock detail penjualan & pakaian untuk mencegah race condition retur ganda.
- `CodeGeneratorService::retur()` pakai prefix `RTR` pola `RTR-YYYYMM-0001`.
- `format_rupiah()` untuk output nilai uang; `PakaianStatus::badgeColor()` untuk warna badge status.
- `metode_refund` NOT NULL dan wajib dipilih — gunakan `required` + `Rule::enum(MetodePembayaran::class)`; di service gunakan `MetodePembayaran::from()`.
- Jangan lupa `withErrors` di controller saat `ValidationException` agar pesan muncul di view.
