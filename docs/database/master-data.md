# Domain Master Data & Akun Owner

Akun owner tunggal (`users`) serta data induk pihak eksternal (`supplier`, `pelanggan`).

## Sumber Aktual
- `database/migrations/0001_01_01_000000_create_users_table.php`, `0001_01_01_000001_create_cache_table.php`, `0001_01_01_000002_create_jobs_table.php`
- `database/migrations/2026_09_21_000003_create_supplier_table.php`, `2026_09_21_000004_create_pelanggan_table.php`
- `app/Models/User.php`, `app/Models/Supplier.php`, `app/Models/Pelanggan.php`
- `app/Http/Requests/SupplierRequest.php`, `app/Http/Requests/PelangganRequest.php`
- `app/Http/Controllers/SupplierController.php`, `app/Http/Controllers/PelangganController.php`, `app/Http/Controllers/LoginController.php`
- `app/Services/SupplierService.php`, `app/Services/PelangganService.php`, `app/Services/CodeGeneratorService.php`

## Tabel `users`

Fungsi: akun login owner (satu pengguna; tidak ada role).

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| name | varchar(255) | no | - | - | accessor `inisial` (derived) |
| email | varchar(255) | no | - | UNIQUE | login pakai email |
| email_verified_at | timestamp | yes | null | - | cast `datetime` |
| password | varchar(255) | no | - | - | cast `hashed`; `$hidden` |
| remember_token | varchar(100) | yes | null | - | `$hidden` |
| created_at, updated_at | timestamp | yes | null | - | timestamps aktif (default) |

- **Relasi**: `users.id` 1—N `pembelian.user_id`, `penjualan.user_id`, `retur.user_id` (FK restrict; `hasMany` di `User`).
- **Aturan bisnis**: `$fillable = ['name','email','password']`; login `GET /` (`LoginController`), route lain middleware `auth`. `[TARGET PRD US-01]`: kunci login sementara setelah 5 kali gagal — **belum ada** di `LoginController` (tidak ada `RateLimiter`/throttle). Semua halaman selain login sudah di balik middleware `auth`.
- **Gotchas AI**: jangan menambah multi-user/role (non-goal PRD). Kredensial awal berasal dari seeder; jangan jalankan seeder contoh di server toko (PRD).

## Tabel `supplier`

Fungsi: data pemasok pakaian preloved.

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| kode | char(15) | no | - | UNIQUE | `SPL-YYYYMM-0001`, dibuat server |
| nama | varchar(255) | no | - | - | |
| nomor_telepon | varchar(15) | no | - | UNIQUE | validasi `max:15` |
| kabupaten_kota | varchar(255) | no | - | - | |
| created_at, updated_at | timestamp | yes | null | - | |

- **Relasi**: `supplier.id` 1—N `pembelian.supplier_id` (restrict; `Pembelian::supplier()`/`Supplier::pembelian()`).
- **Constraints & Indexes**: UNIQUE `kode`, UNIQUE `nomor_telepon`. Tidak ada index `nama`/`kabupaten_kota` (pencarian via `LIKE`).
- **Kode otomatis**: `CodeGeneratorService::supplier()` prefix `SPL`; dibuat di luar transaksi DB (hanya 1 insert, risiko bentrok rendah).
- **Aturan bisnis**: `nomor_telepon` unik (validasi `SupplierRequest` + DB); `kode` readonly. CRUD modal di index. Data yang sudah punya transaksi tidak bisa dihapus: `SupplierController::destroy()` memeriksa `pembelian()->exists()` dan melempar `ValidationException` dengan pesan jelas sebelum `$supplier->delete()`.
- **Gotchas AI**: `$guarded = []`; `Searchable` (`kode,nama,nomor_telepon,kabupaten_kota`); accessor `inisial`; tidak ada cast enum. Jangan hardcode kode prefix di luar service.

## Tabel `pelanggan`

Fungsi: data pembeli pakaian (mengandung PII).

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| kode | char(15) | no | - | UNIQUE | `PLG-YYYYMM-0001`, dibuat server |
| nama | varchar(255) | no | - | - | PII |
| nomor_telepon | varchar(15) | no | - | UNIQUE | PII; validasi `max:15` |
| alamat | text | no | - | - | PII |
| created_at, updated_at | timestamp | yes | null | - | |

- **Relasi**: `pelanggan.id` 1—N `penjualan.pelanggan_id` (restrict; `Penjualan::pelanggan()`/`Pelanggan::penjualan()`).
- **Constraints & Indexes**: UNIQUE `kode`, UNIQUE `nomor_telepon`. Tidak ada index `nama`.
- **Kode otomatis**: `CodeGeneratorService::pelanggan()` prefix `PLG`.
- **Aturan bisnis**: `nomor_telepon` unik; CRUD modal. Data yang sudah punya transaksi tidak bisa dihapus: `PelangganController::destroy()` memeriksa `penjualan()->exists()` dan melempar `ValidationException` dengan pesan jelas sebelum `$pelanggan->delete()`.
- **Privasi (PRD / UU No. 27/2022)**: `nama`, `nomor_telepon`, `alamat` adalah data pribadi. Jangan tampilkan di log/debug/error, jangan ekspor bebas, jangan buka aplikasi ke internet; lindungi akses di balik `auth`.
- **Gotchas AI**: `$guarded = []`; `Searchable` (`kode,nama,nomor_telepon,alamat`); accessor `inisial`; tidak ada cast enum.

## Tabel Sistem Framework (ringkas, di luar domain bisnis)

| Tabel | Fungsi | Catatan |
|---|---|---|
| `password_reset_tokens` | token reset password bawaan Laravel | PK string `email`; tidak dipakai alur kustom |
| `sessions` | session store (jika driver database) | PK string `id`; `user_id` nullable index **tanpa FK** |
| `cache` / `cache_locks` | cache & lock bawaan Laravel | PK string `key` |
| `jobs` / `job_batches` / `failed_jobs` | queue & batch bawaan Laravel | tidak ada job domain di kode |

## Status Implementasi vs PRD (domain)

| Item PRD | Status di kode |
|---|---|
| US-01 login & proteksi halaman | Ada; kunci setelah 5 gagal **belum ada** |
| US-02 CRUD + cari supplier/pelanggan | Ada |
| Kode SPL/PLG otomatis | Ada |
| Nomor telepon unik | Ada (validasi + UNIQUE) |
| Larangan hapus data bertransaksi dengan pesan jelas | Ada (`SupplierController::destroy` / `PelangganController::destroy` → `ValidationException`) |
| Privasi data pelanggan | Wajib dijaga (belum ada fitur masking/audit) |
