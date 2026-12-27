# Domain Inventori & Pembelian

Siklus pengadaan: transaksi pembelian dari supplier, unit stok pakaian unik, dan pelunasan pembayaran pembelian.

## Sumber Aktual
- `database/migrations/2026_09_21_000005_create_pembelian_table.php`
- `database/migrations/2026_09_21_000006_create_pembayaran_pembelian_table.php`
- `database/migrations/2026_09_21_000007_create_pakaian_table.php`
- `app/Models/Pembelian.php`, `PembayaranPembelian.php`, `Pakaian.php`
- `app/Enums/PembelianStatus.php`, `MetodePembayaran.php`, `PakaianStatus.php`, `KategoriPakaian.php`
- `app/Services/PembelianService.php`, `PembayaranPembelianService.php`, `PakaianService.php`, `CodeGeneratorService.php`
- `app/Http/Requests/Pembelian/{PembelianRequest,StoreRequest,UpdateRequest}.php`, `PembayaranPembelianRequest.php`, `PakaianRequest.php`
- `app/Http/Controllers/PembelianController.php`, `PembayaranPembelianController.php`, `PakaianController.php`
- `app/Observers/PembayaranObserver.php`

## Tabel `pembelian`

Fungsi: header transaksi pembelian pakaian dari supplier.

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| supplier_id | bigint unsigned | no | - | FK -> supplier.id | `onDelete('restrict')` |
| user_id | bigint unsigned | no | - | FK -> users.id | petugas input, restrict |
| kode | char(15) | no | - | UNIQUE | `BEL-YYYYMM-0001` |
| tanggal | date | no | - | - | cast `date` |
| total | int unsigned | no | - | - | Σ `pakaian.harga_beli` |
| status | varchar(255) | no | `'belum bayar'` | - | cast enum `PembelianStatus` |
| created_at, updated_at | timestamp | yes | null | - | |

- **Relasi**: `supplier_id -> supplier.id` (N—1, restrict); `user_id -> users.id` (N—1, restrict); `pembelian.id` 1—1 `pembayaran_pembelian.pembelian_id` (`hasOne`); `pembelian.id` 1—N `pakaian.pembelian_id` (`hasMany`).
- **Constraints & Indexes**: UNIQUE `kode`. Tidak ada index `tanggal`, `status`, `supplier_id` (FK tidak otomatis terindeks di SQLite) — `[BELUM ADA DI SKEMA]`; PRD meminta indeks pada tanggal & status.
- **Enum `PembelianStatus`**: `belum bayar`, `sudah bayar` (`label()`, `badgeColor()`, `dotColor()`).
- **State transition**: `belum bayar` (default saat create) -> `sudah bayar` saat `pembayaran_pembelian` dibuat/diubah punya target; kembali `belum bayar` saat pembayaran dihapus (`PembayaranObserver`). Jangan set manual.
- **Kode otomatis**: `CodeGeneratorService::pembelian()` prefix `BEL`, dipanggil di dalam `DB::transaction()` pada `PembelianService::store`.
- **Aturan bisnis (aktual)**: `total` server-side = Σ `harga_beli` item saat store; update menghitung ulang `sum('harga_beli')`. Item terkunci = `status != tersedia` **atau** punya riwayat `detail_penjualan` (termasuk pakaian hasil retur yang kembali `tersedia`); item terkunci hanya boleh ubah atribut non-`harga_beli` dan tidak dapat dihapus/dibuang dari form. Item `tersedia` tanpa riwayat yang dibuang dari form dihapus permanen. Item baru ditambahkan sebagai `pakaian` `tersedia` dengan kode `PAK` batch. `edit`/`update`/`destroy` transaksi `sudah bayar` ditolak di server (`ValidationException` + redirect error) sampai pembayaran dihapus. `destroy` juga ditolak bila masih ada pakaian/pembayaran.
- **Target PRD / Gap**: (1) `[TARGET PRD]` batas kode 9.999/bulan — generator tidak memvalidasi overflow (4 digit `%04d` akan jadi 5 digit). (2) `[TARGET PRD]` kode dibuat di dalam transaksi — sudah ya untuk pembelian/pakaian; lihat pembayaran.
- **Gotchas AI**: `$guarded = []`; `Searchable` (`kode`, relasi `supplier.nama`), `Filterable` (`status`), `HasDateRange` (`tanggal`). `PembelianService::store` memakai `Pakaian::insert()` massal (bypass event Eloquent — aman saat ini karena tidak ada observer pakaian, tapi jangan andalkan event).

## Tabel `pembayaran_pembelian`

Fungsi: pelunasan penuh satu transaksi pembelian (maksimal satu pembayaran per pembelian).

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| pembelian_id | bigint unsigned | no | - | FK -> pembelian.id, **UNIQUE** | `onDelete('restrict')`; kardinalitas 1—1 |
| kode | char(15) | no | - | UNIQUE | `KLR-YYYYMM-0001` |
| tanggal | date | no | - | - | cast `date` |
| nominal | int unsigned | no | - | - | selalu = `pembelian.total` |
| metode_pembayaran | varchar(255) | no | - | - | cast enum `MetodePembayaran` |
| created_at, updated_at | timestamp | yes | null | - | |

- **Relasi**: `pembelian_id -> pembelian.id` (N—1 unik/1—1, restrict; `belongsTo pembelian`).
- **Constraints & Indexes**: UNIQUE `pembelian_id`, UNIQUE `kode`. Tidak ada index `tanggal`/`metode_pembayaran` — `[BELUM ADA DI SKEMA]`.
- **Enum `MetodePembayaran`**: `tunai`, `ewallet`, `bank` (label: Tunai, E-Wallet, Bank). Validasi request `in:tunai,ewallet,bank`.
- **Kode otomatis**: `CodeGeneratorService::pembayaranPembelian()` prefix `KLR`; dipanggil di `PembayaranPembelianService::store` **di luar `DB::transaction()`** — `[GAP PRD]` (risiko race kode; UNIQUE sebagai pengaman akhir).
- **Aturan bisnis (aktual)**: pembayaran selalu lunas — `nominal` diisi server-side dari `pembelian.total` (input nominal tidak diterima); FormRequest menolak `pembelian_id` duplikat (`Rule::unique` dengan `ignore` saat update). Form hanya menawarkan pembelian `belum bayar`. Hapus pembayaran -> observer mengembalikan status `belum bayar`.
- **Target PRD / Gap**: sesuai PRD "lunas sekali bayar, tanpa cicilan, nominal terkunci" (sudah). Database lokal lama yang belum menerapkan UNIQUE perlu `ALTER TABLE pembayaran_pembelian ADD UNIQUE (pembelian_id)` setelah cek duplikat.
- **Gotchas AI**: `filterable` param `metode` -> kolom `metode_pembayaran`; `searchableRelations` `pembelian.kode`; `HasPayload` untuk respons JSON (`PembayaranPembelianResource`, relasi `pembelian.supplier`). Observer `PembayaranObserver` menulis status + `updated_at` lewat query builder.

## Tabel `pakaian`

Fungsi: unit stok pakaian preloved unik (tanpa kolom qty) sejak dibeli sampai terjual/diretur.

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| pembelian_id | bigint unsigned | no | - | FK -> pembelian.id | `onDelete('restrict')` |
| kode | char(15) | no | - | UNIQUE | `PAK-YYYYMM-0001` (batch) |
| nama | varchar(255) | no | - | - | |
| lingkar | int unsigned | no | - | - | |
| panjang | int unsigned | no | - | - | |
| kategori | varchar(255) | no | - | - | cast enum `KategoriPakaian` |
| harga_beli | int unsigned | no | - | - | modal |
| harga_jual | int unsigned | no | - | - | harga jual default |
| status | varchar(255) | no | `'tersedia'` | - | cast enum `PakaianStatus` |
| created_at, updated_at | timestamp | yes | null | - | |

- **Relasi**: `pembelian_id -> pembelian.id` (N—1, restrict); `pakaian.id` 1—N `detail_penjualan.pakaian_id` (restrict); `belongsToMany Penjualan` via `detail_penjualan` pivot `harga_jual`.
- **Constraints & Indexes**: UNIQUE `kode`. Tidak ada index `status`, `kategori`, `pembelian_id`, `nama` — `[BELUM ADA DI SKEMA]`; PRD target 10.000 pakaian butuh index `status` & `kategori` (dan `nama` bila pencarian LIKE prefix).
- **Enum `KategoriPakaian`**: `atasan`, `bawahan`, `terusan`, `luaran`.
- **Enum `PakaianStatus`**: `tersedia`, `terjual`.
- **State transition**: `tersedia` -> `terjual` saat `DetailPenjualan` dibuat / `pakaian_id` diubah (`DetailPenjualanObserver`); `terjual` -> `tersedia` saat `DetailPenjualan` dihapus. `[TARGET PRD US-07]`: `terjual` -> `tersedia` saat retur — belum ada modul retur. Jangan update status manual.
- **Kode otomatis**: `CodeGeneratorService::pakaian($count)` prefix `PAK`; dipanggil di dalam `DB::transaction()` (`PembelianService::store/update`).
- **Aturan bisnis (aktual)**: pakaian hanya dibuat lewat Pembelian (tidak ada route create/store pakaian); `update` pakaian lewat form index (`PakaianRequest`: `nama`, `lingkar`, `panjang`, `kategori` enum, `harga_jual > harga_beli`). Perubahan `harga_jual` di sini tidak mengubah snapshot `detail_penjualan.harga_jual`/`detail_retur.harga`. `destroy` lewat `PakaianService::destroy()` diblokir dengan pesan validasi bila pakaian sudah punya riwayat `detail_penjualan` (termasuk pakaian hasil retur yang kembali `tersedia`).
- **Target PRD / Gap**: `[TARGET PRD US-05]` server menolak pakaian yang sudah terjual saat simpan penjualan — sudah ada di `PenjualanRequest` (status `tersedia`) dan `PenjualanService::store()/update()` (verifikasi jumlah/status baris pakaian terkunci).
- **Gotchas AI**: `$guarded = []`; `Searchable` (`kode,nama`); `Filterable` (`kategori,status`). Cast enum membuat `$pakaian->status` object enum — bandingkan dengan `PakaianStatus::TERSEDIA` atau `->value`. `lingkar`/`panjang` unsigned int tetapi validasi form `numeric`.

## Status Implementasi vs PRD (domain)

| Item | Status |
|---|---|
| US-03 pembelian + kode BEL/PAK + total = Σ harga beli + status awal belum bayar | Ada |
| US-03 kategori enum | Ada (`Rule::enum`) |
| US-04 cari/filter pakaian | Ada |
| US-04 hapus hanya pakaian tersedia | Ada via `PakaianService::destroy()` (blokir riwayat penjualan). A2: kunci `harga_beli` dan larangan hapus item di `PembelianService::update()`/`UpdateRequest` juga berlaku untuk pakaian berriwayat yang kembali `tersedia` (mis. hasil retur) |
| US-06 nominal terkunci, metode 3 enum, 1 pembayaran/transaksi | Ada (UNIQUE + validasi) |
| Transaksi sudah bayar terkunci dari edit/hapus | Ada — guard di `PembelianService` (edit/update/destroy) + `PembelianController` dan `PenjualanService` (edit/update/destroy) + `PenjualanController` |
| Kode dibuat dalam transaksi DB | Pembelian/pakaian ya; pembayaran belum |
