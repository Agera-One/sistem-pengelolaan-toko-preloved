# Panduan Query Laporan (US-08) & Dashboard (US-09)

Panduan pemetaan rumus PRD ke tabel/kolom aktual. **Status fitur**: laporan (Phase 2A–2C) dan dashboard (Phase 3) sudah diimplementasikan; keputusan aturan bisnis final ada di `PROGRESS.md §2`.

## Catatan Umum Query
- DB default `sqlite` (dev lokal bisa MySQL); kolom `tanggal` bertipe `date` (disimpan `Y-m-d`). Filter rentang: `tanggal >= :mulai AND tanggal <= :selesai` (inklusif) — hindari fungsi bulan spesifik DB; hitung batas bulan di PHP (`Carbon::startOfMonth/endOfMonth`) untuk dashboard.
- Status enum tersimpan sebagai string: `penjualan.status`/`pembelian.status` = `'belum bayar'` | `'sudah bayar'`; `pakaian.status` = `'tersedia'` | `'terjual'`; `pembayaran_*.metode_pembayaran` = `'tunai'` | `'ewallet'` | `'bank'`. Gunakan nilai enum (`->value`), jangan hardcode.
- **Tanggal referensi (L1)**: transaksi/omzet/laba/ongkir memakai `penjualan.tanggal`, `pembelian.tanggal`, `retur.tanggal`; arus kas/pembayaran memakai `pembayaran_penjualan.tanggal`/`pembayaran_pembelian.tanggal`; refund selalu `retur.tanggal`. Status lunas adalah kondisi `status = 'sudah bayar'` saat ini.
- **Snapshot refund**: `retur.total_refund = Σ detail_retur.nominal_refund`, dan `detail_retur.nominal_refund` disalin dari `detail_penjualan.harga_jual` (harga jual saat penjualan) ketika retur dicatat — diisi server, tidak dapat diubah manual. Jangan menghitung ulang refund dari `pakaian.harga_jual` saat ini; perubahan harga jual pakaian setelahnya tidak memengaruhi snapshot.
- **Pencegahan double-counting**: jangan `SUM(penjualan.total)` setelah JOIN `detail_penjualan`/`detail_retur` (baris header terduplikasi). Agregasi per tabel terpisah atau subquery `EXISTS`/`NOT EXISTS`. `penjualan.total` **sudah termasuk ongkir**; `penjualan.subtotal` = Σ `detail_penjualan.harga_jual` tanpa ongkir.

## US-08 — Empat Laporan

### 1. Laba rugi (`[TARGET PRD]`)
Rumus PRD: **Penjualan lunas (tanpa ongkir) − refund − modal pakaian yang tetap terjual**. Catatan wajib UI: "belum termasuk biaya operasional" (non-goal: biaya operasional).

| Komponen | Sumber aktual | Pseudocode |
|---|---|---|
| Penjualan lunas tanpa ongkir | `penjualan.subtotal` (atau Σ `detail_penjualan.harga_jual`) untuk `status='sudah bayar'`, filter `penjualan.tanggal` | `SUM(subtotal)` tanpa menambah `ongkir` |
| Refund | `retur.total_refund` (jumlah snapshot `detail_retur.nominal_refund` = `detail_penjualan.harga_jual`), filter `retur.tanggal` | `SUM(total_refund)` — jangan hitung ulang dari `pakaian.harga_jual` |
| Modal pakaian tetap terjual | `detail_penjualan.harga_jual` join `pakaian.harga_beli`; kecualikan baris yang ada di `detail_retur` (`pakaian.harga_beli` memakai nilai saat ini, tanpa snapshot modal) | `SUM(p.harga_beli)` dari `detail_penjualan d JOIN penjualan j ON j.id=d.penjualan_id JOIN pakaian p ON p.id=d.pakaian_id WHERE j.status='sudah bayar' AND NOT EXISTS (SELECT 1 FROM detail_retur r WHERE r.detail_penjualan_id=d.id)` |

```sql
-- pola per komponen (hitung terpisah lalu kurangi di aplikasi)
SELECT COALESCE(SUM(subtotal),0) AS penjualan_lunas
FROM penjualan
WHERE status = 'sudah bayar' AND tanggal BETWEEN ? AND ?;
```
- Refund dipotong pada periode `retur.tanggal`, bukan `penjualan.tanggal`. Penjualan yang diretur sebagian tetap memakai `penjualan.subtotal` penuh lalu dikurangi refund (`retur.total_refund`, snapshot `detail_retur.nominal_refund`).
- Retur tunai/COD: harga jual item yang diretur selalu mengurangi omzet pada periode `retur.tanggal` — tidak ada pengecualian refund Rp0. Modal barang yang diretur **tidak** dihitung di laba rugi (dikecualikan via `detail_retur`).

### 2. Pemasukan & pengeluaran (`[TARGET PRD]`)
Rumus PRD: **Masuk = pembayaran penjualan. Keluar = pembayaran pembelian, refund, ongkir kirim**.

| Komponen | Sumber aktual | Pseudocode |
|---|---|---|
| Masuk | `pembayaran_penjualan.nominal` (`= penjualan.total`), filter `pembayaran_penjualan.tanggal` | `SUM(nominal)` |
| Keluar — bayar supplier | `pembayaran_pembelian.nominal` (`= pembelian.total`), filter `pembayaran_pembelian.tanggal` | `SUM(nominal)` |
| Keluar — refund | `retur.total_refund` (Σ snapshot `detail_retur.nominal_refund`), filter `retur.tanggal` | `SUM(total_refund)` |
| Keluar — ongkir kirim | `penjualan.ongkir`, filter `penjualan.tanggal` | `SUM(ongkir)` untuk **semua penjualan** (termasuk belum bayar; ongkir hanya dihitung bila > 0 di Buku Harian) |

- Jangan menghitung ongkir dari `penjualan.total` (sudah termasuk) — ambil kolom `ongkir` saja agar tidak dobel.
- Ongkir tidak punya kolom/tanggal pembayaran terpisah ke kurir; nilainya sama dengan `penjualan.ongkir` pada `penjualan.tanggal` (PRD: "ongkir yang ditagih sama dengan yang dibayar ke kurir").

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
| Diretur (periode) | Jumlah baris `detail_retur` join `retur`, filter `retur.tanggal` | `SELECT COUNT(*) FROM detail_retur r JOIN retur t ON t.id=r.retur_id WHERE t.tanggal BETWEEN ? AND ?` |

- `Tersedia`, `Terjual`, dan `Total Modal Tersedia` adalah snapshot saat ini dan mengabaikan filter tanggal. Pergerakan periode: `Masuk` dari `pembelian.tanggal`, `Terjual` dari `penjualan.tanggal`, `Diretur` dari jumlah baris `detail_retur` pada `retur.tanggal` (kejadian retur; 1 baju yang diretur 2× dihitung 2×).
- Tidak ada status `diretur`; `pakaian.status` tetap `tersedia`/`terjual`. Pakaian yang diretur lalu dijual ulang dapat terhitung di metrik "Terjual" (penjualan baru) dan "Diretur" (kejadian retur) sesuai periodenya.

## US-09 — Metrik Dashboard

| Metrik | Rumus final (`DashboardService::build()`) |
|---|---|
| Penjualan bulan ini | `SUM(penjualan.total)` semua status (termasuk ongkir) dengan `penjualan.tanggal` di rentang bulan berjalan |
| Pemasukan bulan ini | `SUM(pembayaran_penjualan.nominal)` dengan `pembayaran_penjualan.tanggal` di bulan berjalan |
| Pengeluaran bulan ini | `SUM(pembayaran_pembelian.nominal)` (by `tanggal`) + `SUM(retur.total_refund)` (by `retur.tanggal`) + `SUM(penjualan.ongkir)` (by `penjualan.tanggal`) di bulan berjalan |
| Laba bulan ini | Sama persis dengan `LaporanLabaRugiService::labaRugi()` pada rentang bulan berjalan (refund dari snapshot `retur.total_refund`) |
| Pakaian tersedia | `COUNT(*)` `pakaian` `status='tersedia'` (snapshot, bukan per bulan) |
| Tagihan belum dibayar | `SUM(total)` `penjualan` `status='belum bayar'` + `SUM(total)` `pembelian` `status='belum bayar'` — ditampilkan terpisah piutang (jual) vs utang (beli) |

- **Konsistensi**: gunakan definisi tanggal yang sama dengan halaman laporan agar angka dashboard = laporan. Tandai di UI bila metrik memakai tanggal transaksi vs tanggal bayar.
- Di Dashboard, kartu ringkasan berfungsi sebagai pintasan navigasi ke halaman laporan/daftar terkait (bukan panel drill-down); drill-down KPI internal laporan mengikuti aturan L7 di `PROGRESS.md`.

## Kebutuhan Indeks & Performa (target ≤3 detik, 10.000 pakaian)

| Tabel | Index | Status | Alasan |
|---|---|---|---|
| `pakaian` | `(status)` | Sudah ada (`idx_pakaian_status`) | hitung stok, filter daftar pakaian, pilihan penjualan |
| `pakaian` | `(kategori)` | `[BELUM ADA DI SKEMA]` | filter kategori |
| `penjualan` | `(tanggal)` | Sudah ada (`idx_penjualan_tanggal`) | filter laporan per rentang |
| `penjualan` | `(status)` | Sudah ada (`idx_penjualan_status`) | laba rugi, tagihan belum bayar |
| `penjualan` | `(tanggal, status)` | Sudah ada (`idx_penjualan_tanggal_status`) | kombinasi laporan/dashboard |
| `pembelian` | `(tanggal)`, `(status)`, `(tanggal, status)` | Sudah ada (`idx_pembelian_*`) | rekap beli, tagihan belum bayar |
| `pembayaran_penjualan` | `(tanggal)`, `(penjualan_id)` | Sudah ada (`idx_pembayaran_penjualan_*`) | arus kas masuk |
| `pembayaran_pembelian` | `(tanggal)`, `(pembelian_id)` | Sudah ada (`idx_pembayaran_pembelian_*`) | arus kas keluar |
| `retur` | `(tanggal)`, `(penjualan_id)` | Sudah ada (`idx_retur_*`) | laporan refund/retur |
| `detail_penjualan` | `(penjualan_id)`, `(pakaian_id)` | Sudah ada (`idx_detail_penjualan_*`) | join modal & detail |
| `detail_retur` | `(retur_id)`, `(detail_penjualan_id)` | Sudah ada (`idx_detail_retur_*`) | join refund & pengecualian modal |
| `pakaian` | `(pembelian_id)` | Sudah ada (`idx_pakaian_pembelian_id`) | relasi pembelian |
| `penjualan` | `(pelanggan_id)`, `(user_id)` | `pelanggan_id` sudah ada; `user_id` `[BELUM ADA DI SKEMA]` | relasi & laporan |
| `pembelian` | `(supplier_id)`, `(user_id)` | `supplier_id` sudah ada; `user_id` `[BELUM ADA DI SKEMA]` | relasi |
| semua tabel bisnis | UNIQUE `kode` | Sudah ada | lookup kode |
| `pembayaran_pembelian` | UNIQUE `(pembelian_id)` | Sudah ada | 1—1 pembayaran |
| `pembayaran_penjualan` | UNIQUE `(penjualan_id)` | Sudah ada | 1—1 pembayaran |
| `supplier`/`pelanggan` | UNIQUE `nomor_telepon` | Sudah ada | larangan telepon ganda |

- Query laporan sebaiknya agregasi per tabel (hindari N+1 dan JOIN berlapis); gunakan `withSum`/`selectRaw` di service khusus laporan; halaman daftar tetap `paginate(10)` dengan eager loading relasi (`pelanggan`, `supplier`, `user`).
- Bila indeks ditambahkan, buat migration baru (jangan edit migration lama yang sudah dijalankan di DB toko).
- Pertimbangkan `EXISTS` (bukan `LEFT JOIN detail_retur` langsung) untuk mengecualikan item retur agar tidak menggandakan baris.
