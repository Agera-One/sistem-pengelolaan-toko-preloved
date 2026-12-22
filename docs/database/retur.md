# Domain Retur

Pencatatan pengembalian pakaian terjual dan refund. **Saat ini hanya skema & model**; belum ada controller, service, request, observer, route, maupun view. Target fitur ada di `PRD.md` US-07.

## Sumber Aktual
- `database/migrations/2026_09_21_000009_create_retur_table.php`
- `database/migrations/2026_09_21_000012_create_detail_retur_table.php`
- `app/Models/Retur.php`, `app/Models/DetailRetur.php`, `app/Models/Penjualan.php`
- `app/Enums/MetodePembayaran.php`
- `app/Services/CodeGeneratorService.php` (method `retur()`, prefix `RTR`)
- `PRD.md` bagian Aturan bisnis utama, US-07, Data, Keamanan

## Tabel `retur`

Fungsi: header transaksi retur/refund untuk satu penjualan.

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| penjualan_id | bigint unsigned | no | - | FK -> penjualan.id | `onDelete('restrict')` |
| user_id | bigint unsigned | no | - | FK -> users.id | `onDelete('restrict')` |
| kode | char(15) | no | - | UNIQUE | `RTR-YYYYMM-0001` (generator tersedia) |
| tanggal | date | no | - | - | cast `date` |
| total_refund | int unsigned | no | - | - | boleh 0 |
| metode_refund | varchar(255) | **no** | - | - | cast enum `MetodePembayaran` (non-null) |
| created_at, updated_at | timestamp | yes | null | - | |

- **Relasi**: `penjualan_id -> penjualan.id` (N—1, restrict; `belongsTo penjualan`); `user_id -> users.id` (N—1, restrict; `belongsTo user`); `retur.id` 1—N `detail_retur.retur_id` (`hasMany detailRetur`). Dari `Penjualan`: `hasMany retur` via `penjualan_id`.
- **Constraints & Indexes**: UNIQUE `kode`. Tidak ada index `penjualan_id`/`tanggal` — `[BELUM ADA DI SKEMA]`.
- **Enum `MetodePembayaran`**: `tunai`, `ewallet`, `bank`.
- **Kode otomatis**: `CodeGeneratorService::retur()` prefix `RTR` (tersedia, belum dipakai karena belum ada service). Pola `PREFIX-YYYYMM-0001`, batas 9.999/bulan tidak divalidasi.
- **Aturan bisnis aktual**: `[TIDAK TERDEFINISI]` di kode — belum ada logika apa pun. Yang ada hanya cast enum, `$guarded = []`, dan trait `Searchable`/`Filterable` **tidak** dipakai.

## Tabel `detail_retur`

Fungsi: baris pakaian terjual yang diretur beserta alasan.

| Kolom | Tipe & Panjang | Nullable | Default | Key/Index | Cast Model & Keterangan |
|---|---|---|---|---|---|
| id | bigint unsigned | no | auto | PK | |
| retur_id | bigint unsigned | no | - | FK -> retur.id | `onDelete('restrict')` |
| detail_penjualan_id | bigint unsigned | no | - | FK -> detail_penjualan.id | `onDelete('restrict')`; **tidak ada UNIQUE** |
| harga | int unsigned | no | - | - | nilai harga item yang diretur |
| alasan | varchar(255) | no | - | - | alasan per pakaian |

- **Timestamps**: tidak ada (`$timestamps = false`).
- **Relasi**: `retur_id -> retur.id` (N—1, restrict; `belongsTo retur`); `detail_penjualan_id -> detail_penjualan.id` (N—1, restrict; `belongsTo detailPenjualan`).
- **Constraints & Indexes**: **tidak ada UNIQUE** pada `detail_penjualan_id` — aturan "satu barang terjual hanya bisa diretur sekali" (PRD US-07) belum dijaga DB; usulan `[BELUM ADA DI SKEMA]`: UNIQUE `detail_retur(detail_penjualan_id)` (atau validasi aplikasi + transaksi).

## Kontrak Implementasi vs PRD (US-07)

| Kebutuhan PRD US-07 | Aktual di Kode | Gap / Catatan |
|---|---|---|
| Pilih penjualan lalu pilih pakaian + alasan per pakaian | Tabel `retur` + `detail_retur.alasan` ada; model ada | Controller, service, FormRequest, view, route **belum ada**; sidebar `retur.*` fallback `#` |
| Retur hanya untuk penjualan sudah dibayar, apa pun metodenya | `[TIDAK TERDEFINISI]` | Perlu validasi `penjualan.status = sudah bayar` saat implementasi |
| Satu barang terjual hanya diretur sekali | `[TIDAK TERDEFINISI]` | Belum ada UNIQUE `detail_retur.detail_penjualan_id` maupun validasi |
| E-wallet/bank: refund = `harga_jual` item yang diretur, tanpa ongkir, otomatis | Kolom `detail_retur.harga`, `retur.total_refund` tersedia | Rumus belum diimplementasikan (service belum ada) |
| Tunai/COD: refund Rp0 | `MetodePembayaran` hanya `tunai`,`ewallet`,`bank` (tidak ada `cod`) | `[TIDAK TERDEFINISI]` pemetaan "COD" ke enum; perlu keputusan owner |
| `metode_refund` boleh kosong jika refund Rp0 (PRD bagian Data) | Kolom `retur.metode_refund` **NOT NULL**; cast enum non-nullable | **Gap skema**: perlu migration baru, kolom nullable / cast nullable, bila aturan ini dipakai |
| Pakaian diretur kembali `tersedia` | Status pakaian diatur `DetailPenjualanObserver`; belum ada observer/handler retur | Tidak ada mekanisme yang mengubah `pakaian.status` saat retur (dan bila pakaian sudah kembali tersedia lalu terjual lagi, status berdasar `pakaian.status` tidak bisa membedakan "pernah diretur") |
| Kode `RTR` otomatis | `CodeGeneratorService::retur()` prefix `RTR` ada | Belum dipanggil di service mana pun; perlu dibuat di dalam `DB::transaction()` |
| `user_id` pencatat | FK tersedia | Diisi dari `auth()->id()` saat implementasi |
| `total_refund` = jumlah `detail_retur.harga`? | `[TIDAK TERDEFINISI]` | Perlu spec: total_refund dihitung Σ harga item retur untuk ewallet/bank, 0 untuk tunai |

## Ambiguitas `[TIDAK TERDEFINISI]` (butuh keputusan owner)
- Apakah retur selalu penuh per penjualan atau parsial per item (skema mendukung parsial).
- Pemetaan metode "COD" pada PRD ke enum `MetodePembayaran` (`tunai`/`ewallet`/`bank`).
- Nilai `metode_refund` saat refund Rp0: `NULL` (sesuai PRD Data) atau nilai enum.
- Apakah `pakaian` yang diretur otomatis `tersedia` dan boleh langsung dijual ulang; bagaimana menandai status "diretur" untuk laporan Stok (PRD US-08 meminta jumlah diretur).
- Tanggal referensi laporan retur: `retur.tanggal` atau `penjualan.tanggal`.

## Gotchas AI
- Jangan mengarang aturan bisnis retur di luar PRD US-07; ikuti keputusan owner di atas.
- Jangan hardcode string status/metode; gunakan `PakaianStatus`, `PenjualanStatus`, `MetodePembayaran`.
- Saat implementasi: bungkus create retur + update status pakaian dalam `DB::transaction()`, panggil `CodeGeneratorService::retur()`, dan pertimbangkan `lockForUpdate` pada `detail_penjualan` untuk mencegah retur ganda.
