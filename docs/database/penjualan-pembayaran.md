# Domain Penjualan & Pembayaran

Siklus penjualan pakaian ke pelanggan: header penjualan, item terjual (snapshot harga), dan pelunasan pembayaran penjualan.

## Sumber Aktual
- `database/migrations/2026_09_21_000008_create_penjualan_table.php`
- `database/migrations/2026_09_21_000011_create_detail_penjualan_table.php`
- `database/migrations/2026_09_21_000010_create_pembayaran_penjualan_table.php`
- `app/Models/Penjualan.php`, `DetailPenjualan.php`, `PembayaranPenjualan.php`
- `app/Enums/PenjualanStatus.php`, `MetodePembayaran.php`, `PakaianStatus.php`
- `app/Services/PenjualanService.php`, `PembayaranPenjualanService.php`, `CodeGeneratorService.php`
- `app/Http/Requests/PenjualanRequest.php`, `PembayaranPenjualanRequest.php`
- `app/Http/Controllers/PenjualanController.php`, `PembayaranPenjualanController.php`
- `app/Observers/DetailPenjualanObserver.php`, `PembayaranObserver.php`

## Tabel `penjualan`

Fungsi: header transaksi penjualan ke pelanggan.

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| user_id | bigint unsigned | no | - | FK -> users.id | petugas, `onDelete('restrict')` |
| pelanggan_id | bigint unsigned | no | - | FK -> pelanggan.id | `onDelete('restrict')` |
| kode | char(15) | no | - | UNIQUE | `JUA-YYYYMM-0001` |
| tanggal | date | no | - | - | cast `date` |
| subtotal | int unsigned | yes | null | - | Σ `detail_penjualan.harga_jual` |
| ongkir | int unsigned | no | (diisi form, default 0 dari request) | - | 0 diperbolehkan |
| total | int unsigned | yes | null | - | `subtotal + ongkir` |
| status | varchar(255) | no | `'belum bayar'` | - | cast enum `PenjualanStatus` |
| created_at, updated_at | timestamp | yes | null | - | |

- **Relasi**: `user_id -> users.id` (N—1, restrict); `pelanggan_id -> pelanggan.id` (N—1, restrict); `penjualan.id` 1—1 `pembayaran_penjualan.penjualan_id`; `penjualan.id` 1—N `detail_penjualan.penjualan_id` (`hasMany detailPenjualan`); `penjualan.id` 0..1 `retur.penjualan_id` (UNIQUE; model `hasMany retur`); `belongsToMany Pakaian` via `detail_penjualan` pivot `harga_jual`; `Penjualan::detailRetur()` sudah dihapus (tidak valid).
- **Constraints & Indexes**: UNIQUE `kode`. Index `idx_penjualan_tanggal`, `idx_penjualan_status`, `idx_penjualan_pelanggan_id`, `idx_penjualan_tanggal_status` ada di `2026_12_25_000001_add_report_indexes_to_transaksi_tables.php`; `user_id` belum terindeks.
- **Enum `PenjualanStatus`**: `belum bayar`, `sudah bayar`.
- **State transition**: `belum bayar` -> `sudah bayar` saat `pembayaran_penjualan` dibuat/diubah; kembali `belum bayar` saat pembayaran dihapus (`PembayaranObserver`).
- **Kode otomatis**: `CodeGeneratorService::penjualan()` prefix `JUA`, dipanggil di dalam `DB::transaction()` pada `PenjualanService::store`.
- **Aturan bisnis (aktual)**: `subtotal = Σ items.harga_jual`; `ongkir` dari input (`prepareForValidation` mengubah kosong/null jadi 0), validasi `min:0`; `total = subtotal + ongkir`; semuanya dihitung server-side. Update menghapus seluruh detail (per model, memicu observer -> pakaian lama `tersedia`) lalu membuat ulang detail dari input (`pakaian` baru `terjual`). Destroy menghapus detail (memulihkan pakaian) lalu penjualan. `create` menampilkan pakaian `tersedia`; `edit` menampilkan pakaian `tersedia` + pakaian milik penjualan ini.
- **Target PRD / Gap**: (1) `[TARGET PRD US-05]` server menolak pakaian yang sudah terjual — `PenjualanRequest` belum memvalidasi status/`Rule::exists` berstatus `tersedia`; `PenjualanService::store()` sudah `lockForUpdate` pakaian `tersedia` tetapi belum memverifikasi jumlah baris terkunci → **risiko double-sale masih ada**. (2) `[TARGET PRD]` transaksi sudah bayar terkunci dari edit/hapus sampai pembayaran dihapus — **belum ada guard** di controller/service. (3) `[TARGET PRD US-05]` nota bisa dicetak/diunduh — **belum ada** view cetak/PDF (`resources/views/pages/penjualan/` tidak memuat cetak/print). (4) `[TARGET PRD]` ongkir ditagih sama dengan dibayar ke kurir — hanya satu kolom `ongkir`, tidak ada integrasi kurir (non-goal).
- **Gotchas AI**: `$guarded = []`; `Searchable` (`kode`, relasi `pelanggan.nama`), `Filterable` (`status`), `HasDateRange` (`tanggal`). `store`/`update` memakai `forceCreate`/`forceFill`.

## Tabel `detail_penjualan`

Fungsi: baris item pakaian yang terjual pada satu penjualan (sekaligus pivot dengan snapshot harga).

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| penjualan_id | bigint unsigned | no | - | FK -> penjualan.id | `onDelete('cascade')` |
| pakaian_id | bigint unsigned | no | - | FK -> pakaian.id | `onDelete('restrict')`; **tidak ada UNIQUE** `(penjualan_id, pakaian_id)` |
| harga_jual | int unsigned | no | - | - | snapshot harga saat transaksi; menjadi sumber snapshot `detail_retur.nominal_refund` saat item diretur |

- **Timestamps**: tidak ada (`$timestamps = false`).
- **Relasi**: `penjualan_id -> penjualan.id` (N—1, cascade); `pakaian_id -> pakaian.id` (N—1, restrict); 0..1 `detail_retur.detail_penjualan_id` (restrict, UNIQUE; `DetailPenjualan::detailRetur()` = `hasOne`).
- **Constraints & Indexes**: tanpa composite unique — keunikan pakaian per penjualan hanya dijaga validasi `items.*.pakaian_id: distinct` di request. Index `idx_detail_penjualan_penjualan_id` dan `idx_detail_penjualan_pakaian_id` ada di `2026_12_25_000001_add_report_indexes_to_transaksi_tables.php`.
- **Aturan bisnis**: dibuat/dihapus **per model** di `PenjualanService` (`detailPenjualan()->create()` dan `->get()->each->delete()`) agar `DetailPenjualanObserver` selalu terpicu; jangan kembali ke `insert()`/query-builder `delete()`. `harga_jual` adalah snapshot harga saat penjualan; perubahan `pakaian.harga_jual` tidak mengubahnya (transaksi sudah dibayar seharusnya terkunci, lihat gap). Saat retur dicatat, `detail_retur.nominal_refund` menyalin nilai `harga_jual` ini sebagai snapshot nominal refund dan tidak boleh diubah manual (lihat `retur.md`). Satu barang terjual hanya bisa diretur sekali — dijaga UNIQUE `detail_retur.detail_penjualan_id` (`2026_12_24_000002_alter_detail_retur_table.php`) + validasi `ReturService`.
- **Gotchas AI**: `$guarded = []`; tidak ada cast. Menghapus detail memicu pemulihan `pakaian.status = tersedia`; jika mengubah `pakaian_id` pada baris yang sama, observer mengembalikan pakaian lama lalu menandai baru `terjual`. FK cascade DB hanya efektif jika foreign keys aktif; alur aplikasi menghapus detail manual sebelum header.

## Tabel `pembayaran_penjualan`

Fungsi: pelunasan penuh satu transaksi penjualan (maksimal satu pembayaran per penjualan).

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| penjualan_id | bigint unsigned | no | - | FK -> penjualan.id, **UNIQUE** | `onDelete('restrict')`; kardinalitas 1—1 |
| kode | char(15) | no | - | UNIQUE | `MSK-YYYYMM-0001` |
| tanggal | date | no | - | - | cast `date` |
| nominal | int unsigned | no | - | - | selalu = `penjualan.total` |
| metode_pembayaran | varchar(255) | no | - | - | cast enum `MetodePembayaran` |
| created_at, updated_at | timestamp | yes | null | - | |

- **Relasi**: `penjualan_id -> penjualan.id` (N—1 unik/1—1, restrict; `belongsTo penjualan`).
- **Constraints & Indexes**: UNIQUE `penjualan_id`, UNIQUE `kode`. Index `idx_pembayaran_penjualan_tanggal` dan `idx_pembayaran_penjualan_penjualan_id` ada; `metode_pembayaran` belum terindeks.
- **Enum `MetodePembayaran`**: `tunai`, `ewallet`, `bank`; validasi `in:tunai,ewallet,bank` (pesan Indonesia sudah sesuai).
- **Kode otomatis**: `CodeGeneratorService::pembayaranPenjualan()` prefix `MSK`; dipanggil di `PembayaranPenjualanService::store` **di luar `DB::transaction()`** — `[GAP PRD]` kode harus dibuat dalam transaksi DB.
- **Aturan bisnis (aktual)**: `nominal` diisi server-side `penjualan.total` (input diabaikan); FormRequest menolak `penjualan_id` duplikat (`Rule::unique` ignore saat update); hanya penjualan `belum bayar` yang ditawarkan di form. Hapus pembayaran -> observer mengembalikan status penjualan `belum bayar`.
- **Target PRD / Gap**: sesuai PRD "lunas sekali bayar, tanpa cicilan, nominal terkunci, metode 3 enum". DB lokal lama perlu `ALTER TABLE pembayaran_penjualan ADD UNIQUE (penjualan_id)` setelah cek duplikat.
- **Gotchas AI**: `filterable` param `metode` -> `metode_pembayaran`; `searchableRelations` `penjualan.kode`; `HasPayload` (`PembayaranPenjualanResource`, relasi `penjualan.pelanggan`). Update pembayaran mengganti `penjualan_id`; observer menangani pelepasan status transaksi lama.

## Status Implementasi vs PRD (domain)

| Item | Status |
|---|---|
| US-05 simpan penjualan mengubah pakaian -> terjual; hapus/keluarkan item -> tersedia | Ada (via observer per model) |
| US-05 server menolak pakaian sudah terjual | **Belum lengkap** — request hanya `exists` + `distinct`; `store()` sudah lock pakaian `tersedia` tetapi belum cek jumlah baris terkunci |
| US-05 ongkir Rp0 diperbolehkan | Ada (`prepareForValidation` default 0) |
| US-05 nota cetak/unduh | **Belum ada** |
| US-06 nominal otomatis & terkunci, metode 3 enum, 1 pembayaran | Ada (UNIQUE + validasi) |
| US-06 simpan/hapus pembayaran ubah status | Ada (observer) |
| Transaksi sudah bayar terkunci | **Belum ada guard** |
| Kode dibuat dalam transaksi DB | Penjualan ya; pembayaran belum |
