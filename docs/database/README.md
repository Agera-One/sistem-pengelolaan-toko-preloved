# Dokumentasi Skema Database — TRISTANTI PRELOVED

Sistem pengelolaan toko pakaian preloved **single-owner** (Laravel 12, PHP 8.4+, Blade, Tailwind CSS 4, Vite 7). Setiap pakaian adalah barang unik dengan kode sendiri; alur utama: beli dari supplier → stok tersedia → jual ke pelanggan → bayar → (target) retur → laporan. Skema bersumber dari `database/migrations/`, model/enum/observer/service/request aktual; target bisnis dari `PRD.md`. DB default konfigurasi `sqlite` (`config/database.php`; PRD mengusulkan SQLite di komputer toko), sedangkan `.env` dev lokal dapat memakai MySQL — jangan baca `.env`.

**Pemeriksaan terakhir:** 2026-12-22 — verifikasi langsung file kode + `PRD.md` (read-only, tanpa query DB).

## Konvensi Global Skema

- **PK**: tabel bisnis `bigint unsigned auto_increment` (`$table->id()`); tabel framework memakai PK string (`email`, `id`, `key`).
- **Uang**: `unsignedInteger` (Rupiah bulat, tanpa desimal). **Tanggal**: `date` (tanpa waktu); cast `date` pada model terkait.
- **Timestamps**: `created_at`/`updated_at` di semua tabel bisnis **kecuali** `detail_penjualan` dan `detail_retur` (`$timestamps = false`). `users` timestamps aktif.
- **Soft delete**: tidak dipakai; semua hapus permanen. Tidak ada kolom `deleted_at`.
- **Penamaan**: tabel singular snake_case Indonesia; model singular PascalCase dengan `$table` eksplisit; `$guarded = []` (kecuali `User` memakai `$fillable`).
- **FK**: `foreignId()->constrained()`; semua `ON DELETE RESTRICT` kecuali `detail_penjualan.penjualan_id` = `CASCADE`. Tidak ada `ON UPDATE` kustom. FK tidak otomatis terindeks di SQLite.
- **Kode otomatis**: `char(15)` UNIQUE, format `PREFIX-YYYYMM-0001` via `CodeGeneratorService` (prefix: `SPL` supplier, `PLG` pelanggan, `BEL` pembelian, `PAK` pakaian, `KLR` pembayaran pembelian, `JUA` penjualan, `MSK` pembayaran penjualan, `RTR` retur). Readonly, dibuat server-side. Batas 9.999/bulan belum divalidasi (4 digit `%04d`).
- **Transaksi DB**: `PembelianService::store/update`, `PenjualanService::store/update/destroy` memakai `DB::transaction()`. Service pembayaran belum membungkus pembuatan kode + insert dalam transaksi.
- **Enum**: `app/Enums` — `PakaianStatus` (`tersedia`,`terjual`), `KategoriPakaian` (`atasan`,`bawahan`,`terusan`,`luaran`), `PembelianStatus` & `PenjualanStatus` (`belum bayar`,`sudah bayar`), `MetodePembayaran` (`tunai`,`ewallet`,`bank`). Backing value string; jangan hardcode.
- **Observer** (`AppServiceProvider::boot()`): `DetailPenjualanObserver` (sinkron `pakaian.status`), `PembayaranObserver` (sinkron `pembelian.status`/`penjualan.status`). Mass `insert()`/query-builder `delete()` membypass observer.
- **Search/Filter**: trait `Searchable` (`q`), `Filterable` (param sesuai `$filterable`), `HasDateRange` (`tanggal_mulai`/`tanggal_selesai`); paginate 10.

## Indeks Tabel Bisnis

| Tabel | Domain | Fungsi | PK | Status Kode vs PRD | File Detail |
|---|---|---|---|---|---|
| users | master-data | Akun owner (single-user) login | id | Sebagian — throttle 5 gagal belum ada (US-01) | `master-data.md` |
| supplier | master-data | Data pemasok pakaian | id | Sesuai — guard hapus jika punya pembelian ada (US-02) | `master-data.md` |
| pelanggan | master-data | Data pembeli (PII) | id | Sesuai — guard hapus jika punya penjualan ada (US-02) | `master-data.md` |
| pembelian | inventori-pembelian | Header pembelian dari supplier | id | Sesuai — lock transaksi sudah bayar & kunci `harga_beli` riwayat (A2) ada | `inventori-pembelian.md` |
| pakaian | inventori-pembelian | Unit stok pakaian unik | id | Sesuai — guard hapus riwayat penjualan & validasi stok tersedia di `PenjualanRequest` ada | `inventori-pembelian.md` |
| pembayaran_pembelian | inventori-pembelian | Pelunasan penuh 1 pembelian | id | Sesuai (UNIQUE FK, nominal terkunci, enum 3 metode) | `inventori-pembelian.md` |
| penjualan | penjualan-pembayaran | Header penjualan ke pelanggan | id | Sebagian — lock sudah bayar ada; nota cetak/unduh belum ada | `penjualan-pembayaran.md` |
| detail_penjualan | penjualan-pembayaran | Item pakaian terjual + snapshot harga | id | Sebagian — tanpa UNIQUE `(penjualan_id,pakaian_id)` | `penjualan-pembayaran.md` |
| pembayaran_penjualan | penjualan-pembayaran | Pelunasan penuh 1 penjualan | id | Sesuai (UNIQUE FK, nominal terkunci, enum 3 metode) | `penjualan-pembayaran.md` |
| retur | retur | Header retur/refund penjualan | id | Belum dibangun (hanya skema/model/generator RTR) | `retur.md` |
| detail_retur | retur | Item terjual yang diretur + alasan | id | Belum dibangun; `metode_refund` NOT NULL vs PRD, tanpa UNIQUE item | `retur.md` |

## Tabel Framework Laravel (ringkas)

| Tabel | Fungsi | Catatan |
|---|---|---|
| `password_reset_tokens` | token reset password | PK string `email` |
| `sessions` | session store | PK string `id`; `user_id` index tanpa FK |
| `cache` / `cache_locks` | cache & lock | PK string `key` |
| `jobs` / `job_batches` / `failed_jobs` | queue/batch | tidak ada job domain |

## ERD Aktual (kardinalitas DB)

```mermaid
erDiagram
    users ||--o{ pembelian : "user_id"
    users ||--o{ penjualan : "user_id"
    users ||--o{ retur : "user_id"
    supplier ||--o{ pembelian : "supplier_id"
    pelanggan ||--o{ penjualan : "pelanggan_id"
    pembelian ||--o{ pakaian : "pembelian_id"
    pembelian ||--o| pembayaran_pembelian : "pembelian_id UNIQUE"
    penjualan ||--o{ detail_penjualan : "penjualan_id CASCADE"
    pakaian ||--o{ detail_penjualan : "pakaian_id"
    penjualan ||--o| pembayaran_penjualan : "penjualan_id UNIQUE"
    penjualan ||--o{ retur : "penjualan_id"
    retur ||--o{ detail_retur : "retur_id"
    detail_penjualan ||--o{ detail_retur : "detail_penjualan_id (tanpa UNIQUE)"
```

## Rekap Discrepancies & Gap Aktual vs PRD

### Masih Aktif / Kritis
- Tidak ada gap kritis yang tersisa dari temuan PRD; validasi stok tersedia, guard transaksi `sudah bayar`, dan kunci riwayat A2 sudah terpasang (lihat daftar terverifikasi di bawah).

### Tinggi / Sedang
- Guard hapus master dengan pesan jelas belum ada: `SupplierController::destroy`, `PelangganController::destroy`, `PakaianController::destroy` langsung delete (FK restrict melempar error DB; `pakaian` terjual pun bisa dihapus — melanggar US-04).
- Modul retur (US-07) belum dibangun: tidak ada controller/service/request/observer/route/view; `retur.metode_refund` NOT NULL padahal PRD: boleh kosong jika refund Rp0; tidak ada UNIQUE `detail_retur(detail_penjualan_id)` (larangan retur ganda); "COD" tidak ada di enum `MetodePembayaran`.
- Login belum dikunci setelah 5 kali gagal (US-01; `LoginController` tanpa `RateLimiter`/throttle).
- Laporan US-08 dan metrik Dashboard US-09 belum ada (`/dashboard` hanya sapaan + logout; route `laporan.*` belum ada).
- Nota penjualan cetak/unduh (US-05) belum ada.
- Kode otomatis: `CodeGeneratorService` dipanggil di luar `DB::transaction()` pada `PembayaranPembelianService::store` & `PembayaranPenjualanService::store`; batas 9.999/bulan belum divalidasi.
- Indeks performa belum ada (`[BELUM ADA DI SKEMA]`): `penjualan(tanggal,status)`, `pembelian(tanggal,status)`, `pembayaran_*.tanggal`, `retur(tanggal)`, `pakaian(status,kategori)`, kolom FK (`detail_penjualan`, `detail_retur`, dll). Lihat `panduan-query-laporan.md`.

### Minor
- `detail_penjualan` tanpa UNIQUE `(penjualan_id, pakaian_id)` — keunikan hanya validasi `distinct`.
- `sessions.user_id` tanpa FK ke `users`.
- DB lokal yang dibuat sebelum UNIQUE ditambahkan ke migration perlu `ALTER TABLE pembayaran_pembelian ADD UNIQUE (pembelian_id)` dan `ALTER TABLE pembayaran_penjualan ADD UNIQUE (penjualan_id)` setelah cek duplikat.
- `PembelianService::store` memakai `Pakaian::insert()` massal (bypass event; aman saat ini karena tidak ada observer pakaian).
- `[TIDAK TERDEFINISI]` di kode/PRD: pemetaan "COD" ke enum metode pembayaran; tanggal referensi laporan (tanggal transaksi vs tanggal bayar); definisi metrik stok "diretur" bila pakaian diretur lalu terjual ulang. Lihat `panduan-query-laporan.md` & `retur.md`.

### Sudah Terverifikasi Sesuai / Sudah Diperbaiki
- `PenjualanRequest` memvalidasi `pakaian.status = tersedia` (kecuali item milik penjualan yang sedang diedit) dan `PenjualanService::store()/update()` memverifikasi jumlah baris pakaian terkunci sebelum menyimpan detail.
- Transaksi `sudah bayar` ditolak untuk edit/update/hapus di server (controller + service) pada pembelian dan penjualan; pesan meminta pembayaran dihapus lebih dulu.
- A2: `PembelianService::update()` & `Pembelian\UpdateRequest` mengunci `harga_beli` dan menolak penghapusan pakaian yang punya riwayat `detail_penjualan` meskipun status kembali `tersedia`; `PakaianService::destroy()` tetap menolak pakaian berriwayat.
- `PenjualanService` membuat/menghapus `detail_penjualan` per model → `DetailPenjualanObserver` sinkron `pakaian.status`; observer memakai `PakaianStatus::value`.
- Relasi retur: `Penjualan::retur()` = `hasMany(Retur::class,'penjualan_id')`; `detailRetur()` yang tidak valid sudah dihapus.
- UNIQUE FK `pembayaran_pembelian.pembelian_id` & `pembayaran_penjualan.penjualan_id` ada di migration create + validasi `Rule::unique` di FormRequest.
- `Pembelian\UpdateRequest::lockedPakaian()` memakai `PakaianStatus::TERSEDIA->value`.
- `PakaianRequest` memvalidasi `kategori` dengan `Rule::enum(KategoriPakaian::class)`; pesan metode pembayaran sudah "tunai, e-wallet, atau bank".
- `PembelianController`: import `KategoriBarang` dihapus; `destroy()` guard pakaian/pembayaran dengan flash `error`.
- Migration `detail_penjualan` `down()` sudah men-drop `detail_penjualan`; urutan file migration sudah rapi (`000011` detail_penjualan, `000012` detail_retur).
- `User::$timestamps = false` sudah dihapus (timestamps aktif).
- `CodeGeneratorService::retur()` prefix `RTR` tersedia.
- Sudah sesuai PRD: pembayaran selalu lunas, nominal server-side = total, satu pembayaran per transaksi, enum metode 3 nilai, ongkir Rp0 diperbolehkan, total = subtotal + ongkir, kode BEL/PAK/JUA/KLR/MSK/SPL/PLG otomatis.

## Daftar File & Kapan AI Harus Membaca

| File | Isi | Baca saat... |
|---|---|---|
| `README.md` | Entry point: konvensi, indeks tabel, ERD, rekap gap | Awal setiap sesi yang menyentuh DB/model/migration |
| `master-data.md` | `users`, `supplier`, `pelanggan`, tabel sistem, privasi PII | Mengubah auth, supplier, pelanggan, atau data pribadi |
| `inventori-pembelian.md` | `pembelian`, `pakaian`, `pembayaran_pembelian`, enum & observer | Mengubah stok, pembelian, pembayaran pembelian, kode `BEL`/`PAK`/`KLR` |
| `penjualan-pembayaran.md` | `penjualan`, `detail_penjualan`, `pembayaran_penjualan` | Mengubah penjualan, item terjual, pembayaran penjualan, kode `JUA`/`MSK` |
| `retur.md` | `retur`, `detail_retur`, kontrak & gap US-07 | Menyentuh/mengimplementasikan retur atau refund |
| `panduan-query-laporan.md` | Rumus US-08/US-09, anti double-count, daftar indeks | Membangun laporan, dashboard, atau optimasi query |

## Privasi & Keamanan Data (PRD)
- Data `pelanggan` (`nama`, `nomor_telepon`, `alamat`) = data pribadi (UU No. 27/2022); jangan dicetak di log/error, jangan diekspos ke publik; akses hanya di balik `auth`.
- Tidak ada multi-user/role, katalog publik, payment gateway, atau integrasi kurir (non-goal PRD).
