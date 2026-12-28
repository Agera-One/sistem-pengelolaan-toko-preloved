# Dokumentasi Skema Database — TRISTANTI PRELOVED

Sistem pengelolaan toko pakaian preloved **single-owner** (Laravel 12, PHP 8.4+, Blade, Tailwind CSS 4, Vite 7). Setiap pakaian adalah barang unik dengan kode sendiri; alur utama: beli dari supplier → stok tersedia → jual ke pelanggan → bayar → retur → laporan. Skema bersumber dari `database/migrations/`, model/enum/observer/service/request aktual; aturan bisnis final dari `PROGRESS.md` dan target bisnis dari `PRD.md`. DB default konfigurasi `sqlite` (`config/database.php`; PRD mengusulkan SQLite di komputer toko), sedangkan `.env` dev lokal dapat memakai MySQL — jangan baca `.env`.

**Pemeriksaan terakhir:** 2026-12-29 — penyelarasan aturan snapshot `detail_retur.nominal_refund` serta status implementasi retur/laporan dengan kode aktual.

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
- **Snapshot harga**: `detail_penjualan.harga_jual` menyimpan harga saat penjualan; `detail_retur.nominal_refund` adalah nominal refund per item (konsep `nominal_refund`) yang **wajib sama dengan snapshot `detail_penjualan.harga_jual`**, diisi server, tidak boleh diubah manual, dan hanya berfungsi sebagai snapshot. `retur.total_refund = Σ detail_retur.nominal_refund`. Perubahan `pakaian.harga_jual` setelahnya tidak mengubah kedua snapshot tersebut.
- **Observer** (`AppServiceProvider::boot()`): `DetailPenjualanObserver` (sinkron `pakaian.status`), `DetailReturObserver` (sinkron `pakaian.status` saat retur dibuat/dihapus), `PembayaranObserver` (sinkron `pembelian.status`/`penjualan.status`). Mass `insert()`/query-builder `delete()` membypass observer.
- **Search/Filter**: trait `Searchable` (`q`), `Filterable` (param sesuai `$filterable`), `HasDateRange` (`tanggal_mulai`/`tanggal_selesai`); paginate 10.

## Indeks Tabel Bisnis

| Tabel | Domain | Fungsi | PK | Status Kode vs PRD | File Detail |
|---|---|---|---|---|---|
| users | master-data | Akun owner (single-user) login | id | Sebagian — throttle 5 gagal belum ada (US-01) | `master-data.md` |
| supplier | master-data | Data pemasok pakaian | id | Sesuai — guard hapus jika punya pembelian ada (US-02) | `master-data.md` |
| pelanggan | master-data | Data pembeli (PII) | id | Sesuai — guard hapus jika punya penjualan ada (US-02) | `master-data.md` |
| pembelian | inventori-pembelian | Header pembelian dari supplier | id | Sebagian — lock transaksi sudah bayar belum ada | `inventori-pembelian.md` |
| pakaian | inventori-pembelian | Unit stok pakaian unik | id | Sebagian — guard hapus riwayat penjualan ada; validasi stok tersedia di `PenjualanRequest` belum ada | `inventori-pembelian.md` |
| pembayaran_pembelian | inventori-pembelian | Pelunasan penuh 1 pembelian | id | Sesuai (UNIQUE FK, nominal terkunci, enum 3 metode) | `inventori-pembelian.md` |
| penjualan | penjualan-pembayaran | Header penjualan ke pelanggan | id | Sebagian — lock sudah bayar & nota cetak belum ada | `penjualan-pembayaran.md` |
| detail_penjualan | penjualan-pembayaran | Item pakaian terjual + snapshot harga | id | Sebagian — tanpa UNIQUE `(penjualan_id,pakaian_id)` | `penjualan-pembayaran.md` |
| pembayaran_penjualan | penjualan-pembayaran | Pelunasan penuh 1 penjualan | id | Sesuai (UNIQUE FK, nominal terkunci, enum 3 metode) | `penjualan-pembayaran.md` |
| retur | retur | Header retur/refund penjualan | id | Sudah ada — `metode_refund` nullable, UNIQUE `penjualan_id` | `retur.md` |
| detail_retur | retur | Item terjual yang diretur + snapshot nominal refund (`harga`) + alasan | id | Sudah ada — UNIQUE `detail_penjualan_id`; `harga` tidak dapat diubah manual | `retur.md` |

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
    penjualan ||--o| retur : "penjualan_id UNIQUE"
    retur ||--o{ detail_retur : "retur_id"
    detail_penjualan ||--o| detail_retur : "detail_penjualan_id UNIQUE"
```

## Rekap Discrepancies & Gap Aktual vs PRD

### Masih Aktif / Kritis
- `PenjualanRequest` belum memvalidasi `pakaian.status = tersedia`; `PenjualanService::store()` sudah `lockForUpdate` pakaian berstatus `tersedia` tetapi belum memverifikasi jumlah baris terkunci → **risiko pakaian terjual dua kali masih ada** (PRD temuan Kritis + risiko).
- Transaksi `sudah bayar` masih bisa di-edit/update/hapus lewat URL: tidak ada guard di `PembelianController`/`PembelianService` maupun `PenjualanController`/`PenjualanService` (PRD temuan Tinggi: harus ditolak sampai pembayaran dihapus).

### Tinggi / Sedang
- Guard hapus master dengan pesan jelas sudah ada di `SupplierController::destroy`, `PelangganController::destroy`, dan `PakaianService::destroy` (pakaian dengan riwayat penjualan/retur tidak bisa dihapus).
- Login belum dikunci setelah 5 kali gagal (US-01; `LoginController` tanpa `RateLimiter`/throttle).
- Laporan US-08 dan metrik Dashboard US-09 sudah diimplementasikan (Phase 2–3); lihat `panduan-query-laporan.md`.
- Nota penjualan cetak/unduh (US-05) belum ada.
- Kode otomatis: `CodeGeneratorService` dipanggil di luar `DB::transaction()` pada `PembayaranPembelianService::store` & `PembayaranPenjualanService::store`; batas 9.999/bulan belum divalidasi.
- Indeks performa utama sudah ditambahkan lewat `2026_12_25_000001_add_report_indexes_to_transaksi_tables.php` (tanggal/status transaksi, pembayaran, retur, detail penjualan/retur, status pakaian); beberapa index pelengkap (mis. `pakaian(kategori)`) belum ada. Lihat `panduan-query-laporan.md`.

### Minor
- `detail_penjualan` tanpa UNIQUE `(penjualan_id, pakaian_id)` — keunikan hanya validasi `distinct`.
- `sessions.user_id` tanpa FK ke `users`.
- DB lokal yang dibuat sebelum UNIQUE ditambahkan ke migration perlu `ALTER TABLE pembayaran_pembelian ADD UNIQUE (pembelian_id)` dan `ALTER TABLE pembayaran_penjualan ADD UNIQUE (penjualan_id)` setelah cek duplikat.
- `PembelianService::store` memakai `Pakaian::insert()` massal (bypass event; aman saat ini karena tidak ada observer pakaian).
- Keputusan final aturan bisnis ada di `PROGRESS.md`: "COD" dipetakan ke `tunai` (R6), tanggal referensi laporan (L1), dan metrik stok "Diretur" = jumlah baris `detail_retur` per `retur.tanggal` (L5). Lihat `panduan-query-laporan.md` & `retur.md`.

### Sudah Terverifikasi Sesuai / Sudah Diperbaiki
- `PenjualanService` membuat/menghapus `detail_penjualan` per model → `DetailPenjualanObserver` sinkron `pakaian.status`; observer memakai `PakaianStatus::value`.
- Relasi retur: `Penjualan::retur()` = `hasMany(Retur::class,'penjualan_id')`; `detailRetur()` yang tidak valid sudah dihapus. Modul retur (US-07) lengkap: controller/service/request/observer/route/view, UNIQUE `retur.penjualan_id` & `detail_retur.detail_penjualan_id`, `metode_refund` nullable.
- Snapshot `detail_retur.nominal_refund`: diisi `ReturService::createDetails()` dari `detail_penjualan.harga_jual`, tidak diterima dari input `ReturRequest`, dan dibuat ulang dari `harga_jual` saat update — hanya berfungsi sebagai snapshot nominal refund.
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
