# PROGRESS.md — TRISTANTI PRELOVED

**Status:** Seluruh pertanyaan alur bisnis sudah dijawab. Siap masuk tahap `build`.
**Terakhir diperbarui:** 2026-12-29

---

## 1. Ringkasan Proyek

Sistem pengelolaan toko pakaian preloved **single-owner** (Laravel 12, Blade, Tailwind CSS v4, Vite 7, vanilla JS). Setiap pakaian adalah barang unik tanpa kolom `qty`. Alur utama: beli dari supplier → stok tersedia → jual ke pelanggan → bayar → retur → laporan.

**Pernyataan lingkup:** Tidak ada dark mode, multi-user/role, akun pelanggan publik, katalog, integrasi kurir, payment gateway, foto produk, atau modul biaya operasional. UI, pesan validasi, dan commit berbahasa Indonesia.

---

## 2. Keputusan Final Aturan Bisnis

### 2.1 Modul Retur (R1–R8, A1, A2)

| Aturan | Keputusan |
|---|---|
| **R1 — Riwayat & resell** | `detail_penjualan` lama tetap disimpan sebagai riwayat; penjualan asal tetap `sudah bayar`. Pakaian yang diretur kembali `tersedia` dan boleh dijual ulang di nota baru; penjualan baru tersebut boleh diretur lagi. |
| **R2 — Cakupan retur & larangan ganda** | Satu penjualan hanya boleh **satu header `retur`**. Keunikan dihitung per `detail_penjualan_id` (satu item di satu nota hanya boleh diretur sekali). Pakaian yang dijual ulang di nota lain menciptakan baris `detail_penjualan` baru yang tetap bisa diretur. |
| **R3.1 — Syarat retur** | Hanya `penjualan.status = sudah bayar` yang boleh diretur. |
| **R3.2 / C1.4 — Guard pembayaran saat retur ada** | `pembayaran_penjualan` **wajib diblokir hapus** jika masih ada `retur` terkait. User wajib menghapus retur terlebih dahulu. |
| **R4 (revisi) — Batas waktu & validasi tanggal retur** | `retur.tanggal` wajib: `penjualan.tanggal <= retur.tanggal <= min(hari ini, penjualan.tanggal + 5 hari, inklusif)`. Retur **maksimal 5 hari setelah tanggal penjualan**. Contoh: nota 1 Des → retur paling lambat 6 Des. |
| **R5 (revisi) — `metode_refund` wajib** | Kolom `retur.metode_refund` **NOT NULL**; form create/edit wajib memilih metode refund (`tunai`/`ewallet`/`bank`), validasi `required` + enum `MetodePembayaran`. |
| **R6 — Pemetaan "COD"** | "COD" dipetakan ke `tunai` — tidak perlu nilai enum atau kolom baru. |
| **R7 — Rumus refund & snapshot `detail_retur.nominal_refund`** | `total_refund = Σ detail_retur.nominal_refund` untuk semua metode pembayaran (ewallet, bank, tunai; COD dipetakan ke tunai). `detail_retur.nominal_refund` adalah nominal refund per item (kolom aktual; berperan sebagai `nominal_refund`) dan **wajib sama dengan snapshot `detail_penjualan.harga_jual`** (harga jual yang berlaku saat penjualan). Nilainya disalin otomatis oleh server saat retur dicatat, tidak pernah diterima dari input, **tidak boleh diubah manual** saat create/update, dan hanya berfungsi sebagai snapshot historis. Saat edit retur, nominal tetap dihitung dari `detail_penjualan.harga_jual` item terpilih, bukan dari input. Perubahan `pakaian.harga_jual` di kemudian hari tidak mengubah `detail_penjualan.harga_jual` maupun `detail_retur.nominal_refund`. `metode_refund` dipilih manual dan boleh berbeda dari metode pembayaran asli. Ongkir tidak ikut direfund. |
| **R8 — Finalitas & fitur turunan** | Retur boleh diubah atau dihapus jika salah input; observer sinkronkan `pakaian.status` otomatis. Tersedia halaman Detail Retur (read-only, tanpa cetak). Tambah Retur halaman penuh (`DESIGN.md §6.8`). Dropdown penjualan hanya menampilkan yang `sudah bayar` dan punya item belum diretur. |
| **A1 — Retur setelah resell** | Blokir edit maupun hapus header retur bila **salah satu item** pada `detail_retur` sudah memiliki penjualan lanjutan. Contoh rantai: Penjualan #1 → Retur #1 → Penjualan #2 → Retur #2: Retur #1 terkunci (ada Penjualan #2), Retur #2 masih boleh dihapus selama belum ada Penjualan #3. |
| **A2 — Kunci modal & hapus pakaian berriwayat** | Jika `pakaian` pernah punya riwayat di `detail_penjualan` atau `detail_retur`, maka `harga_beli` **tidak boleh diubah** dan item **tidak boleh dihapus** meskipun status kembali `tersedia`. Atribut non-biaya (nama, kategori, ukuran, harga jual) tetap boleh dikoreksi, tetapi perubahan `pakaian.harga_jual` tidak mengubah snapshot `detail_penjualan.harga_jual` maupun `detail_retur.nominal_refund`. Guard dipasang di `PembelianService::update()` dan `PakaianService::destroy()` dengan pesan validasi jelas. |

### 2.2 Pembayaran, Tanggal & Pembatalan (B1–B3)

| Aturan | Keputusan |
|---|---|
| **B1 — Perubahan pembayaran** | Target transaksi (`penjualan_id`/`pembelian_id`) **selalu tidak boleh dipindahkan** saat edit. Hanya `tanggal` dan `metode_pembayaran` yang boleh dikoreksi. Nominal tetap mengikuti total transaksi. Guard hapus tetap aktif per R3.2/C1.4. |
| **B2 — Kronologi tanggal** | Tegakkan urutan: `pembelian.tanggal <= hari ini`; `MAX(pembelian.tanggal) <= penjualan.tanggal <= hari ini`; `penjualan.tanggal <= pembayaran_penjualan.tanggal <= hari ini`; `pembelian.tanggal <= pembayaran_pembelian.tanggal <= hari ini`. Edit tanggal juga divalidasi arah sebaliknya agar kronologi tidak jebol dari belakang. |
| **B3 — Nota batal** | Tanpa status `dibatalkan` baru. Pembatalan sebelum kirim: hapus nota `belum bayar` (pakaian kembali `tersedia`, ongkir hilang dari laporan). Nota dikirim tapi tak dibayar tetap `belum bayar`. Status `dibatalkan` dicatat di backlog. |

### 2.3 Tanggal Referensi Laporan (L1)

| Jenis metrik | Tanggal acuan |
|---|---|
| Transaksi / omzet / laba / ongkir (Penjualan, Pembelian, Retur, Semua Transaksi, Laba dan Rugi) | `penjualan.tanggal`, `pembelian.tanggal`, `retur.tanggal` |
| Arus kas / pembayaran (Pemasukan, Pengeluaran, Buku Harian kolom kas) | `pembayaran_penjualan.tanggal`, `pembayaran_pembelian.tanggal` |
| Refund | Selalu `retur.tanggal` |

### 2.4 Laba Rugi (L2, D2.4, C1)

| Komponen | Rumus |
|---|---|
| Penjualan lunas | `penjualan.status = sudah bayar` **saat ini** (tanpa ongkir, pakai `subtotal` atau `SUM(detail_penjualan.harga_jual)`. Seluruh `subtotal` tetap dihitung lalu dikurangi refund) |
| Refund | `retur.total_refund` (Σ snapshot `detail_retur.nominal_refund`) pada `retur.tanggal` — periode penjualan tidak berubah retroaktif dan tidak dihitung ulang dari harga jual pakaian saat ini |
| HPP / modal terjual | `Σ pakaian.harga_beli` item yang tidak ada di `detail_retur`, menggunakan nilai saat ini (tidak ada snapshot) |
| Retur tunai/COD | Harga jual item diretur selalu mengurangi omzet pada periode `retur.tanggal` — tidak ada pengecualian refund Rp0 |
| Catatan UI | *"Laba dihitung dari penjualan berstatus sudah bayar terkini berdasarkan tanggal nota; nilai periode lalu dapat berubah bila pelunasan dicatat belakangan. Belum termasuk biaya operasional."* |
| Nota bulan lalu baru dibayar bulan ini | Masuk arus kas bulan pembayaran, tetapi **tidak** mengubah metrik transaksi/omzet/laba bulan berjalan (tetap tercatat di bulan tanggal transaksinya). Laba Rugi memakai status `sudah bayar` saat ini sehingga periode lama ikut terhitung ulang. |

### 2.5 Komponen Arus Kas (L3)

| Komponen | Sumber & Tanggal |
|---|---|
| Uang Masuk | `Σ pembayaran_penjualan.nominal` (`pembayaran_penjualan.tanggal`) |
| Uang Keluar — bayar supplier | `Σ pembayaran_pembelian.nominal` (`pembayaran_pembelian.tanggal`) |
| Uang Keluar — refund | `Σ retur.total_refund` (`retur.tanggal`) |
| Uang Keluar — ongkir kirim | `Σ penjualan.ongkir` (`penjualan.tanggal`) — dihitung untuk **semua penjualan** |
| Pembayaran lalu diretur | Tetap dicatat sebagai uang masuk bruto pada tanggal bayar; refund sebagai uang keluar terpisah pada `retur.tanggal` |

### 2.6 Format Laporan Penjualan & Pembelian (L4)

| Laporan | Kolom | KPI |
|---|---|---|
| **Penjualan** | Kode (tautan), Tanggal, Nama Pelanggan, Status Bayar, Subtotal Barang, Ongkir, Total, Sudah Diterima, Belum Dibayar | Total, Sudah Diterima, Belum Dibayar (dipisah, bukan angka gabungan) |
| **Pembelian** | Kode (tautan), Tanggal, Nama Supplier, Status Bayar, Total, Sudah Dibayar, Belum Dibayar | Total, Sudah Dibayar, Belum Dibayar |

"Sudah diterima/dibayar" dihitung dari pembayaran tercatat per nota; bernilai `0` jika belum ada pembayaran.

### 2.7 Stok Pakaian (L5, D1)

| Metrik | Definisi |
|---|---|
| `Tersedia` | Snapshot `COUNT(status = tersedia)` saat ini, mengabaikan filter tanggal |
| `Terjual` | Snapshot `COUNT(status = terjual)` saat ini, mengabaikan filter tanggal |
| `Total Modal Tersedia` | `Σ pakaian.harga_beli` untuk `status = tersedia` saat ini |
| `Masuk` (periode) | Item `pembelian` berdasarkan `pembelian.tanggal` |
| `Terjual` (periode) | Item `detail_penjualan` berdasarkan `penjualan.tanggal` |
| `Diretur` (periode) | Jumlah baris `detail_retur` berdasarkan `retur.tanggal` (kejadian retur; 1 baju yang diretur 2× dihitung 2×) |

Tidak ada status baru `diretur`; `PakaianStatus` tetap `tersedia` / `terjual`.

### 2.8 Navigasi & Filter (L6)

| Aspek | Keputusan |
|---|---|
| Navigasi | 1 menu induk `Laporan` di sidebar → hub `/laporan` (grid kartu ke sub-halaman). Maksimal 4 sub-menu pintasan opsional di sidebar. |
| Halaman default | Hub `/laporan` saat menu Laporan diklik; sub-halaman langsung saat mengakses submenu. |
| Default tanpa filter | Bulan berjalan (1–akhir bulan kalender); kecuali `Buku Harian` default hari ini. Snapshot stok mengabaikan filter tanggal. |
| Tombol Reset | Mereset seluruh filter lokal di sub-halaman aktif (pencarian, status/tipe, urutan, rentang tanggal ke default). Tidak mereset atau memindahkan jenis/halaman laporan. |

### 2.9 Drill-down KPI (L7)

| Aspek | Keputusan |
|---|---|
| Pola | Panel mengembang di bawah angka KPI |
| Konteks filter | **Wajib** sama dengan KPI yang diklik (tanggal, pencarian, status, referensi metrik). KPI spesifik mengunci subset (mis. `Jumlah Belum Dibayar`). Snapshot mengabaikan filter tanggal. |
| Pagination | Ya, mempertahankan query filter |
| Data kosong | Kartu bernilai `0`/`Rp0` dinonaktifkan klik. Panel mengembang menampilkan: *"Tidak ada transaksi penyusun pada periode dan filter ini."* |

### 2.10 Cetak & Ekspor (L8)

Fitur **Cetak PDF**, **Unduh Excel**, dan **Nota Cetak** **tidak ada** pada rilis ini. Tombol tidak dirender. Tidak ada dependency PDF/spreadsheet, tidak ada CSS cetak, tidak ada `print:hidden` global. Dicatat sebagai **Out of Scope / Backlog**.

### 2.11 Index & Performa (L9)

Migration index baru **disetujui** sebagai bagian rilis. Target ≤3 detik untuk 10.000 pakaian.

### 2.12 Privasi Data Pihak (L10)

Hanya tampilkan identitas operasional minimum: **nama**, **kode transaksi**, dan **status**. Tidak ada nomor telepon, alamat, atau email di laporan/rekap/drill-down. Data kontak pelanggan tidak boleh masuk log, error, URL publik, atau halaman tanpa `auth`.

### 2.13 Dashboard Metrik (D1–D4)

| Metrik | Rumus |
|---|---|
| **Penjualan Bulan Ini** | `SUM(penjualan.total)` semua status, termasuk ongkir, berdasarkan `penjualan.tanggal` |
| **Pemasukan Bulan Ini** | `Σ pembayaran_penjualan.nominal` berdasarkan `pembayaran_penjualan.tanggal` |
| **Pengeluaran Bulan Ini** | `Σ pembayaran_pembelian.nominal` (`pembayaran_pembelian.tanggal`) + `Σ retur.total_refund` (`retur.tanggal`) + `Σ penjualan.ongkir` (`penjualan.tanggal`) |
| **Laba Bulan Ini** | Sama persis dengan service/rumus `Laporan Laba dan Rugi` (L2/D2.4) + label *"Belum termasuk biaya operasional"* |
| **Pakaian Tersedia** | Snapshot `COUNT(status = tersedia)` saat ini |
| **Tagihan Belum Dibayar** | Dipisah: Piutang Penjualan dan Utang Pembelian, dihitung langsung dari status `belum bayar` (bukan selisih omzet/uang masuk) |

**Interaksi kartu (implementasi final):** Pintasan navigasi saja (bukan drill-down di Dashboard).
- Penjualan Bulan Ini → Laporan Penjualan (filter bulan berjalan)
- Pemasukan Bulan Ini → `/pembayaran-penjualan` (filter bulan berjalan)
- Pengeluaran Bulan Ini → Hub `/laporan`
- Laba Bulan Ini → Laporan Laba dan Rugi (filter bulan berjalan)
- Pakaian Tersedia → Laporan Stok Pakaian (`laporan.stok-pakaian`)
- Tagihan Belum Dibayar → Laporan Semua Pihak (`laporan.semua-pihak`); blok Pelanggan/Supplier menautkan tiap nota ke detail (`penjualan.show`/`pembelian.show`) dan "Lihat semua" ke `laporan.semua-pihak?jenis=pelanggan|supplier`

**Blok Tagihan Belum Dibayar:** Dua blok terpisah (`Tagihan Pelanggan` / `Tagihan ke Supplier`). Urut tanggal terlama (`ASC`), maksimal 5 baris, tanpa pagination, tautan *"Lihat semua"* ke halaman terkait. Kolom: Kode Transaksi (tautan detail), Nama, Tanggal, Nominal Tagihan.

### 2.14 Guard Minimum Modul Existing (C1, E6)

| Guard | Lokasi |
|---|---|
| `lockForUpdate` pada proses stok di `PenjualanService` | `PenjualanService::store()` |
| Insert/delete detail tidak melewati pembaruan `pakaian.status` | `PenjualanService`, `PembelianService` (hindari bulk query yang bypass Observer) |
| Blokir edit/hapus transaksi `sudah bayar` lewat URL | `PenjualanController`/`Service`, `PembelianController`/`Service` |
| Blokir hapus `pembayaran_penjualan` jika retur terkait ada | `PembayaranPenjualanController::destroy()` |
| Blokir hapus `pembayaran_pembelian` jika `pembelian.status != belum bayar` | `PembayaranPembelianController::destroy()` |
| Blokir hapus pakaian tersedia yang punya riwayat | `PakaianController::destroy()` |
| Kunci `harga_beli` pakaian berriwayat saat edit pembelian | `PembelianService::update()` |
| Validasi `pakaian.status = tersedia` di request penjualan | `PenjualanRequest` |
| Guard hapus Supplier/Pelanggan dengan pesan jelas | `SupplierController::destroy()`, `PelangganController::destroy()` |

Refactor besar, perubahan UI existing, dan fitur tambahan di luar guard minimum **di luar cakupan**.

### 2.15 Perubahan Komponen Bersama (C2)

- Halaman baru (Retur, Laporan, Dashboard) memakai ulang komponen existing.
- Penyesuaian `DESIGN.md` diterapkan **terbatas pada modul baru** atau via props/varian opsional (default mempertahankan tampilan lama).
- Perbaikan global hanya diizinkan untuk bug visual/token minor yang jelas tidak memicu regresi.
- Penyelarasan besar lintas modul lama dicatat sebagai backlog refactor UI.

### 2.16 CSS Cetak (C3)

Tidak perlu menambahkan `print:hidden` global pada rilis ini (selaras L8). Jika fitur cetak diaktifkan di tahap berikutnya, gunakan CSS cetak `@media print` terisolasi khusus halaman yang memerlukan cetak.

---

## 3. Pemetaan 9 Sub-halaman Laporan

| No | Sub-halaman | Tanggal Acuan | Isi Utama |
|---|---|---|---|
| 1 | **Laporan Penjualan** | `penjualan.tanggal` | KPI: Total, Sudah Diterima, Belum Dibayar. Tabel: kode, tanggal, pelanggan, status, subtotal, ongkir, total, sudah diterima, belum dibayar |
| 2 | **Laporan Pembelian** | `pembelian.tanggal` | KPI: Total, Sudah Dibayar, Belum Dibayar. Tabel: kode, tanggal, supplier, status, total, sudah dibayar, belum dibayar |
| 3 | **Laporan Buku Harian** | Tanggal kas (`pembayaran_*.tanggal`, `retur.tanggal`, `penjualan.tanggal` untuk ongkir) | Buku kas harian: uang masuk (pembayaran penjualan), uang keluar (pembayaran pembelian, refund, ongkir). Tanpa kartu ringkasan kas bersih. |
| 4 | **Laporan Semua Transaksi** | Tanggal masing-masing peristiwa | Jejak audit kronologis: pembelian, penjualan, pembayaran pembelian, pembayaran penjualan, retur. Nominal informatif. Tanpa kartu total kas. |
| 5 | **Laporan Laba dan Rugi** | `penjualan.tanggal` / `retur.tanggal` / `pembelian.tanggal` | Omzet (status sudah bayar, tanpa ongkir) − refund − HPP terjual (harga_beli item tidak diretur). Expand/collapse per baris. Catatan UI wajib. |
| 6 | **Laporan Semua Pihak** | Lintas periode (status saat ini) | Ringkasan tagihan terbuka: pelanggan (`belum bayar`) dan supplier (`belum bayar`). Filter: Semua / Pelanggan / Supplier. |
| 7 | **Laporan Supplier** | Periode tagihan & pembayaran | Rincian per supplier: kolom `Tagihan`, `Pembayaran`, `Sisa`. Tanpa Debit/Kredit/saldo berjalan. |
| 8 | **Laporan Pelanggan** | Periode tagihan & pembayaran | Rincian per pelanggan: kolom `Tagihan`, `Pembayaran`, `Sisa`, plus catatan retur. Tanpa Debit/Kredit/saldo berjalan. |
| 9 | **Laporan Stok Pakaian** | Snapshot + pergerakan periode | Snapshot: Tersedia, Terjual, Total Modal Tersedia. Pergerakan: Masuk, Terjual, Diretur (kejadian `detail_retur`). |

**Catatan:** Tidak ada `Laporan Pihak` (`laporan.pihak`). Rincian per pihak ditangani oleh **Laporan Supplier** dan **Laporan Pelanggan**; ringkasan lintas periode oleh **Laporan Semua Pihak**.

---

## 4. Out of Scope / Backlog

| Item | Alasan |
|---|---|
| Cetak PDF / Unduh Excel / Nota Cetak | L8: fitur dihapus dari cakupan rilis |
| Laporan Kas & Bank | D2: kebutuhan kas sudah tercakup di Buku Harian dan metrik Dashboard |
| Status `dibatalkan` (Penjualan) | B3: memerlukan enum/migrasi baru; dicatat untuk tahap berikutnya |
| Fitur tambahan Dashboard (grafik, aktivitas, alert stok, filter periode) | D3: Dashboard MVP sudah final; tambahan sebagai backlog |
| Nota penjualan cetak/unduh (US-05) | Belum ada view cetak/PDF |
| Login throttle 5x gagal (US-01) | Belum ada `RateLimiter`/throttle di `LoginController` |
| Ekspor Excel (PRD v2.0 roadmap) | Di luar cakupan rilis saat ini |
| Foto pakaian, resi/kurir, multi-user | Non-goal PRD |

---

## 5. Roadmap Fase Pengerjaan

### Phase 1 — Retur & Guard Existing
- Migrasi baru: UNIQUE `retur.penjualan_id`, UNIQUE `detail_retur.detail_penjualan_id`, `retur.metode_refund` NOT NULL (revisi R5)
- Model/relasi `Retur`, `DetailRetur` (cast enum `MetodePembayaran`, relasi tambahan)
- Controller/Service/Request untuk Retur (index, create, store, show, edit, update, destroy)
- View: Daftar Retur, Tambah Retur, Detail Retur (mengikuti `DESIGN.md §6.8`)
- Observer retur: sinkron `pakaian.status` saat retur dibuat/diubah/dihapus
- Guard existing: lockForUpdate, status guard, payment delete guard, pakaian harga_beli guard, master data delete guard
- Validasi tanggal kronologi (B2) di semua request

### Phase 2A — Hub Laporan + Penjualan & Pembelian (selesai)
- Route `laporan.index` (hub `/laporan`) dan `laporan.penjualan`, `laporan.pembelian`
- Service agregasi bersama untuk laporan
- View: Hub grid kartu, Laporan Penjualan, Laporan Pembelian
- Komponen filter toolbar, KPI cards, tabel laporan (backward-compatible)

### Phase 2B — Buku Harian, Semua Transaksi, Laba Rugi (dikerjakan)
- Route `laporan.buku-harian`, `laporan.semua-transaksi`, `laporan.laba-rugi`
- Service modular `LaporanPhase2BService` untuk buku kas, audit transaksi, dan rumus laba rugi yang dapat dipakai ulang Dashboard
- View tiga sub-halaman dengan filter tanggal, reset, pagination, dan rincian laba-rugi expand/collapse
- Hub mengaktifkan lima kartu Phase 2A/2B; tiga kartu Phase 2C tetap `Segera hadir`

### Phase 2C — Semua Pihak, Pihak, Stok Pakaian + Index
- Route `laporan.semua-pihak`, `laporan.supplier`, `laporan.pelanggan`, `laporan.stok-pakaian`
- Service: Semua Pihak, Pihak, Stok Pakaian
- View: 3 sub-halaman
- Migration index laporan (disetujui L9)

### Phase 3 — Dashboard & Verifikasi Akhir (selesai)
- Route `/dashboard` (closure meng-inject `DashboardService::build()`): seluruh agregasi metrik ada di `app/Services/DashboardService.php`
- `DashboardService` memakai ulang service laporan aktual: `LaporanLabaRugiService::labaRugi()` untuk `Laba Bulan Ini` (identik 100% dengan `/laporan/laba-rugi`), rentang bulan kalender berjalan, seluruh nominal di-cast `(int)`, tanpa join tabel detail (bebas double-counting)
- View `pages/dashboard.blade.php` + komponen `components/dashboard/kartu-metrik.blade.php`: 6 kartu pintasan navigasi (tanpa drill-down internal) + 2 blok tagihan (Pelanggan & Supplier, maks 5 baris, urut tanggal terlama, empty state Bahasa Indonesia, hanya kode/nama/tanggal/nominal per L10)
- Pintasan kartu: Penjualan → `laporan.penjualan` (rentang bulan berjalan); Pemasukan → `pembayaran-penjualan.index` (rentang bulan berjalan); Pengeluaran → `laporan.index`; Laba → `laporan.laba-rugi` (rentang bulan berjalan); Pakaian Tersedia → `laporan.stok-pakaian`; Tagihan Belum Dibayar → `laporan.semua-pihak` (blok: `penjualan.show`/`pembelian.show` + "Lihat semua" ke `laporan.semua-pihak?jenis=pelanggan|supplier`)
- Feature test `tests/Feature/DashboardTest.php`: akses auth, konsistensi angka identik lintas modul (Laporan Penjualan, Buku Harian, Laba Rugi, Stok Pakaian, Semua Pihak), privasi L10, batasan MVP (tanpa grafik/filter periode/cetak), tautan valid, dan batas query anti N+1
- Perbaikan ikutan: bug `LaporanArusKasService::bukuHarian()` (baris Uang Masuk memasukkan nominal ke kolom keluar) dan typo nama route `pembayaran-penjualian.*` → `pembayaran-penjualan.*`

### §5.1 Refactor Service Laporan
Berikut catatan struktur baru service laporan setelah refactor modular:

- **LaporanSupport**: helper bersama agar tidak ada duplikasi antar service
  - `rentangDefault(bool $today = false): array` — rentang tanggal default (bulan berjalan/hari ini)
  - `resolveFilter(array $query, bool $today = false, array $extra = []): array` — filter default + tambahan (mis. `jenis` untuk Buku Harian, `status` untuk Nota)
  - `kpi(string $label, int $value): array` — format `['label', 'value', 'active' => $value > 0]`
  - `paginateCollection(Collection $items, int $perPage = 10, string $pageName = 'page', ?array $query = null): LengthAwarePaginator` — pertahankan `request()->url()` dan query filter; seluruh panggilan pagination bernama menggunakan array `['*']`
- **LaporanNotaService** (dari `LaporanService`): penjualan & pembelian
  - Menghapus dependensi mati `CodeGeneratorService` dari constructor
  - Import `LengthAwarePaginator` yang tidak terpakai dibuang
  - Kontrak key return (`filter`, `transactions`, `kpi`, `kpiDrillDown`, `statuses`) tetap dippertahankan
- **LaporanArusKasService** (dari `LaporanPhase2BService`): `bukuHarian` & `semuaTransaksi`
  - Method: `bukuHarian(array $query): array` (`filter`, `entries`) dan `semuaTransaksi(array $query): array` (`filter`, `transactions`)
  - Tie-break sorting deterministik (`tanggal`, `jenis`, `kode`), nama kategori (`Uang Masuk`, `Uang Keluar`, `Pembelian`, `Penjualan`, `Pembayaran Pembelian`, `Pembayaran Penjualan`, `Retur`), serta seluruh aturan `L1` & `L3`
  - Bug fix: filter `$jenis` hanya query tabel kategori/jenis terpilih dan filter `$q` ke query SQL sebelum `concat()`/`sort()`/`paginate()` agar tidak memuat baris tak relevan
  - `where('ongkir', '>', 0)` pada `bukuHarian()` untuk baris `Ongkir Kirim`
  - Cast hasil `sum()` eksplisit ke `(int)` untuk keamanan driver SQLite/MySQL
- **LaporanLabaRugiService** (dari `LaporanPhase2BService`): `labaRugi`
  - Dipisah agar nanti bisa langsung di-inject ulang oleh `DashboardService` pada Phase 3 (`D2.4`)
  - Metode: `labaRugi(array $query): array` (`filter`, `summary`, `details`)
  - Rumus HPP berbasis `detail_penjualan_id` (bukan `pakaian_id`)
  - Cast hasil `sum()` (`omzet`, `refund`, `hppPenjualan`, `hppRetur`) secara eksplisit ke `(int)` aman untuk driver SQLite maupun MySQL
  - Refund dihitung dari `retur.total_refund` (jumlah snapshot `detail_retur.nominal_refund`), bukan dihitung ulang dari `pakaian.harga_jual` saat laporan dibuka
- **LaporanPihakService** (di namespace `App\Services\Laporan`): `semuaPihak`, `supplier`, `pelanggan`
  - Method: `semuaPihak(array $query): array`, `supplier(array $query): array`, `pelanggan(array $query): array` (beserta helper pencarian, catatan pembayaran nota lalu, dan drilldown)
  - **Keluarkan** `stokPakaian()` dari class ini (dipindah ke `LaporanStokService`)
  - Pertahankan persis seluruh key return (`semuaPihak`: `filter`, `jenis`, `q`, `entries`, `kpi`; `supplier`: `filter`, `supplierId`, `q`, `suppliers`, `rows`, `kpi`, `catatan`, `drilldown`; `pelanggan`: `filter`, `pelangganId`, `q`, `pelanggan`, `rows`, `kpi`, `catatan`, `drilldown`)
- **LaporanStokService** (baru): `stokPakaian(array $query): array` (`filter`, `snapshot`, `pergerakan`)
  - Method: `stokPakaian(array $query): array` (`filter`, `snapshot`, `pergerakan`)
- **Bug & Kualitas Wajib Selama Refactor:**
  1. `supplier_id` / `pelanggan_id` kosong (`""`) dari dropdown "Semua" tidak berubah menjadi `0` dan mengosongkan tabel (validasi `$raw = $query['supplier_id'] ?? null) !== null && $raw !== '' && (int) $raw > 0 ? (int) $raw : null`)
  2. N+1 query di loop `supplier()` dan `pelanggan()` diganti query agregasi SQL `GROUP BY` terpisah per metrik (`tagihan`, `pembayaran`, `sisa`, dan khusus pelanggan `retur`), dipetakan via `keyBy(...)` — jangan join ke `detail_penjualan`/`detail_retur` agar tidak terjadi *double-counting*
  3. Filter baris `ongkir = 0` & optimasi query di `LaporanArusKasService`: `where('ongkir', '>', 0)` untuk baris `Ongkir Kirim`; jika tidak ada test yang mewajibkan baris refund `Rp0` muncul di Buku Harian, biarkan tetap mengikuti kontrak saat ini
  4. Dorong filter `$jenis` (hanya query tabel yang sesuai kategori/jenis terpilih) dan filter `$q` ke query SQL sebelum `concat()`/`sort()`/`paginate()` agar tidak memuat baris tak relevan ke memori
  5. Type-safety agregasi `LaporanLabaRugiService`: cast hasil `sum()` untuk `omzet`, `refund`, `hppPenjualan`, dan `hppRetur` secara eksplisit ke `(int)` agar aman untuk driver SQLite maupun MySQL
  6. Konsistensi parameter `paginate()`: seragamkan seluruh panggilan pagination bernama (seperti `kpi_page`) menggunakan array `['*']` — misalnya `paginate(10, ['*'], 'kpi_page')->withQueryString()` (bukan `null` atau string `'*'`)
- **File lama dihapus:** `app/Services/LaporanService.php`, `LaporanPhase2BService.php`, `LaporanPihakService.php` (root); digantikan oleh class baru di namespace `App\Services\Laporan\`.
- *Perubahan ini tidak mengubah aturan bisnis di `PROGRESS.md` atau status fase apa pun.*

---

## 6. Open Questions Bisnis

**0 / selesai seluruhnya.** Semua pertanyaan alur bisnis (A1–D3) sudah dijawab.

---

## 7. Konvensi & Referensi Implementasi

- **Enum:** Gunakan class dari `app/Enums` (`PakaianStatus`, `PenjualanStatus`, `PembelianStatus`, `MetodePembayaran`, `KategoriPakaian`), jangan hardcode string.
- **Format uang:** Gunakan helper `format_rupiah(int)` dari `app/Helpers.php`.
- **Tanggal:** Carbon locale `id` sudah diset di `AppServiceProvider`.
- **Route & middleware:** Semua di balik `auth`; login `GET /` (route `login`).
- **Vite:** Setiap entrypoint JS/CSS baru wajib ditambahkan ke `input` array di `vite.config.js`.
- **Privasi:** Data pelanggan (`nama`, `nomor_telepon`, `alamat`) adalah data pribadi (UU No. 27/2022); tidak boleh dicetak di log/error atau diekspos publik.
- **Transaksi DB:** Selalu bungkus mutasi dalam `DB::transaction()`; kode otomatis dibuat di dalam transaksi.
- **Observer:** `DetailPenjualanObserver` (pakaian status), `PembayaranObserver` (transaksi status). Mass `insert()`/`delete()` bypass event — hindari.
