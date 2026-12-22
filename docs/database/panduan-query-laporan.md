# Panduan Query Laporan (US-08) & Dashboard (US-09)

Panduan pemetaan rumus PRD ke tabel/kolom aktual. **Status fitur**: laporan & dashboard **belum ada** di kode — `routes/web.php` hanya `/dashboard` yang menampilkan sapaan + tombol logout (`resources/views/pages/dashboard.blade.php`); route `laporan.*` belum ada, menu sidebar fallback `#`. Dokumen ini untuk implementasi berikutnya.

## Catatan Umum Query
- DB default `sqlite` (dev lokal bisa MySQL); kolom `tanggal` bertipe `date` (disimpan `Y-m-d`). Filter rentang: `tanggal >= :mulai AND tanggal <= :selesai` (inklusif) — hindari fungsi bulan spesifik DB; hitung batas bulan di PHP (`Carbon::startOfMonth/endOfMonth`) untuk dashboard.
- Status enum tersimpan sebagai string: `penjualan.status`/`pembelian.status` = `'belum bayar'` | `'sudah bayar'`; `pakaian.status` = `'tersedia'` | `'terjual'`; `pembayaran_*.metode_pembayaran` = `'tunai'` | `'ewallet'` | `'bank'`. Gunakan nilai enum (`->value`), jangan hardcode.
- **Kapan "lunas" diukur?** `status` adalah kondisi saat ini, sedangkan `pembayaran_*.tanggal` adalah tanggal bayar. `[TIDAK TERDEFINISI]` tanggal referensi laporan: memakai `penjualan.tanggal`/`pembelian.tanggal` (tanggal transaksi) atau `pembayaran_*.tanggal` (tanggal kas). Ini memengaruhi periode saat transaksi lintas bulan. Rekomendasi: tetapkan satu kebijakan sebelum coding.
- **Pencegahan double-counting**: jangan `SUM(penjualan.total)` setelah JOIN `detail_penjualan`/`detail_retur` (baris header terduplikasi). Agregasi per tabel terpisah atau subquery `EXISTS`/`NOT EXISTS`. `penjualan.total` **sudah termasuk ongkir**; `penjualan.subtotal` = Σ `detail_penjualan.harga_jual` tanpa ongkir.

## US-08 — Empat Laporan

### 1. Laba rugi (`[TARGET PRD]`)
Rumus PRD: **Penjualan lunas (tanpa ongkir) − refund − modal pakaian yang tetap terjual**. Catatan wajib UI: "belum termasuk biaya operasional" (non-goal: biaya operasional).

| Komponen | Sumber aktual | Pseudocode |
|---|---|---|
| Penjualan lunas tanpa ongkir | `penjualan.subtotal` (atau Σ `detail_penjualan.harga_jual`) untuk `status='sudah bayar'`, filter `penjualan.tanggal` | `SUM(subtotal)` tanpa menambah `ongkir` |
| Refund | `retur.total_refund`, filter `retur.tanggal` | `SUM(total_refund)` (tabel kosong sampai modul retur ada) |
| Modal pakaian tetap terjual | `detail_penjualan.harga_jual` join `pakaian.harga_beli`; kecualikan baris yang ada di `detail_retur` | `SUM(p.harga_beli)` dari `detail_penjualan d JOIN penjualan j ON j.id=d.penjualan_id JOIN pakaian p ON p.id=d.pakaian_id WHERE j.status='sudah bayar' AND NOT EXISTS (SELECT 1 FROM detail_retur r WHERE r.detail_penjualan_id=d.id)` |

```sql
-- pola per komponen (hitung terpisah lalu kurangi di aplikasi)
SELECT COALESCE(SUM(subtotal),0) AS penjualan_lunas
FROM penjualan
WHERE status = 'sudah bayar' AND tanggal BETWEEN ? AND ?;
```
- `[TIDAK TERDEFINISI]`: apakah refund dipotong pada periode `retur.tanggal` atau `penjualan.tanggal`; apakah penjualan yang diretur sebagian tetap memakai `penjualan.subtotal` penuh lalu dikurangi refund (= harga jual item retur) — secara rumus ekuivalen untuk e-wallet/bank.
- Omset penjualan tunai/COD yang diretur: refund Rp0, tetapi barang kembali tersedia; modal barang yang diretur **tidak** dihitung di laba rugi (dikecualikan via `detail_retur`).

### 2. Pemasukan & pengeluaran (`[TARGET PRD]`)
Rumus PRD: **Masuk = pembayaran penjualan. Keluar = pembayaran pembelian, refund, ongkir kirim**.

| Komponen | Sumber aktual | Pseudocode |
|---|---|---|
| Masuk | `pembayaran_penjualan.nominal` (`= penjualan.total`), filter `pembayaran_penjualan.tanggal` | `SUM(nominal)` |
| Keluar — bayar supplier | `pembayaran_pembelian.nominal` (`= pembelian.total`), filter `pembayaran_pembelian.tanggal` | `SUM(nominal)` |
| Keluar — refund | `retur.total_refund`, filter `retur.tanggal` | `SUM(total_refund)` (hanya > 0) |
| Keluar — ongkir kirim | `penjualan.ongkir`, filter `penjualan.tanggal` | `SUM(ongkir)` — `[TIDAK TERDEFINISI]` apakah ongkir dihitung untuk semua penjualan (termasuk belum bayar) atau hanya `sudah bayar`/yang sudah dikirim; owner menalangi ongkir sehingga kas keluar saat barang dikirim |

- Jangan menghitung ongkir dari `penjualan.total` (sudah termasuk) — ambil kolom `ongkir` saja agar tidak dobel.
- `[TIDAK TERDEFINISI]`: ongkir tidak punya kolom/tanggal pembayaran terpisah ke kurir; diasumsikan sama dengan `penjualan.ongkir` pada `penjualan.tanggal` (PRD: "ongkir yang ditagih sama dengan yang dibayar ke kurir").

### 3. Rekap jual & beli (`[TARGET PRD]`)
Rumus: daftar + total transaksi per periode, **termasuk yang belum dibayar**.

| Laporan | Sumber | Kolom ringkas |
|---|---|---|
| Rekap jual | `penjualan` filter `tanggal`, opsional join `pelanggan.nama` | `kode`, `tanggal`, pelanggan, `subtotal`, `ongkir`, `total`, `status` |
| Rekap beli | `pembelian` filter `tanggal`, opsional join `supplier.nama` | `kode`, `tanggal`, supplier, `total`, `status` |

- Total jual = `SUM(penjualan.total)`; total beli = `SUM(pembelian.total)` — **jangan** join ke detail saat menjumlahkan header.
- Sertakan status `belum bayar` di daftar; pisahkan subtotal lunas vs belum bayar bila perlu.

### 4. Stok pakaian (`[TARGET PRD]`)
Rumus: **jumlah tersedia, terjual, diretur, dan total modal pakaian tersedia**.

| Metrik | Sumber aktual | Query |
|---|---|---|
| Tersedia | `pakaian.status='tersedia'` | `SELECT COUNT(*) FROM pakaian WHERE status='tersedia'` |
| Terjual | `pakaian.status='terjual'` | `SELECT COUNT(*) FROM pakaian WHERE status='terjual'` |
| Total modal tersedia | `pakaian.harga_beli` untuk `status='tersedia'` | `SELECT COALESCE(SUM(harga_beli),0) FROM pakaian WHERE status='tersedia'` |
| Diretur | `detail_retur` join `detail_penjualan.pakaian_id` | `SELECT COUNT(DISTINCT d.pakaian_id) FROM detail_retur r JOIN detail_penjualan d ON d.id=r.detail_penjualan_id` |

- **Ambiguitas "diretur"** `[TIDAK TERDEFINISI]`: `pakaian.status` hanya `tersedia`/`terjual`. PRD menyatakan pakaian diretur kembali `tersedia` dan bisa dijual lagi, sehingga status tidak menyimpan "pernah diretur". Hitungan `DISTINCT pakaian_id` dari `detail_retur` bersifat historis (pakaian yang pernah diretur lalu terjual lagi akan terhitung di **kedua** metrik terjual dan diretur). Perlu keputusan owner: metrik "diretur" = jumlah event `detail_retur` pada periode, atau status khusus (butuh enum/kolom baru).
- Stok tanpa filter tanggal = snapshot saat ini; laporan stok per periode historis tidak bisa direkonstruksi persis dari skema saat ini karena tidak ada audit log perubahan status (hanya `updated_at`). `[TIDAK TERDEFINISI]` bila PRD menghendaki stok per tanggal.

## US-09 — Metrik Dashboard (`[TARGET PRD]`)

| Metrik | Rumus usulan dari skema aktual |
|---|---|
| Penjualan bulan ini | `COUNT(*)` (dan/atau `SUM(total)`) `penjualan` dengan `tanggal` di rentang bulan berjalan |
| Pemasukan bulan ini | `SUM(pembayaran_penjualan.nominal)` dengan `pembayaran_penjualan.tanggal` di bulan berjalan |
| Pengeluaran bulan ini | `SUM(pembayaran_pembelian.nominal)` (by `tanggal`) + `SUM(retur.total_refund)` (by `retur.tanggal`) + `SUM(penjualan.ongkir)` (by `penjualan.tanggal`) di bulan berjalan |
| Laba bulan ini | Komponen laba rugi pada rentang bulan berjalan (penjualan lunas tanpa ongkir − refund − modal tetap terjual) |
| Pakaian tersedia | `COUNT(*)` `pakaian` `status='tersedia'` (snapshot, bukan per bulan) |
| Tagihan belum dibayar | `COUNT`/`SUM(total)` `penjualan` `status='belum bayar'` + `COUNT`/`SUM(total)` `pembelian` `status='belum bayar'` — tampilkan terpisah piutang (jual) vs utang (beli) |

- **Konsistensi**: gunakan definisi tanggal yang sama dengan halaman laporan agar angka dashboard = laporan. Tandai di UI bila metrik memakai tanggal transaksi vs tanggal bayar.
- Setiap angka ringkasan wajib bisa di-drill-down ke daftar transaksi penyusun (PRD US-08): simpan filter rentang + status yang sama saat membuka halaman detail; siapkan endpoint/query daftar dengan filter identik.

## Kebutuhan Indeks & Performa (target ≤3 detik, 10.000 pakaian)

| Tabel | Index | Status | Alasan |
|---|---|---|---|
| `pakaian` | `(status)` | `[BELUM ADA DI SKEMA]` | hitung stok, filter daftar pakaian, pilihan penjualan |
| `pakaian` | `(kategori)` | `[BELUM ADA DI SKEMA]` | filter kategori |
| `penjualan` | `(tanggal)` | `[BELUM ADA DI SKEMA]` | filter laporan per rentang |
| `penjualan` | `(status)` | `[BELUM ADA DI SKEMA]` | laba rugi, tagihan belum bayar |
| `penjualan` | `(status, tanggal)` | `[BELUM ADA DI SKEMA]` | kombinasi laporan/dashboard |
| `pembelian` | `(tanggal)`, `(status)` | `[BELUM ADA DI SKEMA]` | rekap beli, tagihan belum bayar |
| `pembayaran_penjualan` | `(tanggal)` | `[BELUM ADA DI SKEMA]` | arus kas masuk |
| `pembayaran_pembelian` | `(tanggal)` | `[BELUM ADA DI SKEMA]` | arus kas keluar |
| `retur` | `(tanggal)`, `(penjualan_id)` | `[BELUM ADA DI SKEMA]` | laporan refund/retur |
| `detail_penjualan` | `(penjualan_id)`, `(pakaian_id)` | `[BELUM ADA DI SKEMA]` (FK tidak otomatis terindeks di SQLite) | join modal & detail |
| `detail_retur` | `(retur_id)`, `(detail_penjualan_id)` | `[BELUM ADA DI SKEMA]` | join refund & pengecualian modal |
| `pakaian` | `(pembelian_id)` | `[BELUM ADA DI SKEMA]` | relasi pembelian |
| `penjualan` | `(pelanggan_id)`, `(user_id)` | `[BELUM ADA DI SKEMA]` | relasi & laporan |
| `pembelian` | `(supplier_id)`, `(user_id)` | `[BELUM ADA DI SKEMA]` | relasi |
| semua tabel bisnis | UNIQUE `kode` | Sudah ada | lookup kode |
| `pembayaran_pembelian` | UNIQUE `(pembelian_id)` | Sudah ada | 1—1 pembayaran |
| `pembayaran_penjualan` | UNIQUE `(penjualan_id)` | Sudah ada | 1—1 pembayaran |
| `supplier`/`pelanggan` | UNIQUE `nomor_telepon` | Sudah ada | larangan telepon ganda |

- Query laporan sebaiknya agregasi per tabel (hindari N+1 dan JOIN berlapis); gunakan `withSum`/`selectRaw` di service khusus laporan; halaman daftar tetap `paginate(10)` dengan eager loading relasi (`pelanggan`, `supplier`, `user`).
- Bila indeks ditambahkan, buat migration baru (jangan edit migration lama yang sudah dijalankan di DB toko).
- Pertimbangkan `EXISTS` (bukan `LEFT JOIN detail_retur` langsung) untuk mengecualikan item retur agar tidak menggandakan baris.
