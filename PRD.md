# PRD Sistem Pengelolaan Toko Pakaian Preloved

&#32;Dec 13, 2026 · @Agera

## 1. Ringkasan eksekutif

Sistem ini adalah website untuk satu owner toko pakaian preloved, supaya semua pencatatan pindah dari cara manual dan laporan keuangannya bisa dipahami.

**Pernyataan masalah.** Data pakaian, supplier, pelanggan, pembelian, penjualan, retur, dan keuangan belum tercatat rapi dan terstruktur. Akibatnya owner sulit mengetahui stok, tagihan, dan untung-rugi toko.

**Solusi.** Satu website yang mencatat setiap pakaian sebagai barang unik, sejak dibeli dari supplier sampai terjual atau diretur. Laporan keuangan disusun otomatis dari transaksi tersebut.

**Kriteria keberhasilan** (angka target adalah usulan):

| KPI | Target | Cara mengukur |
| --- | --- | --- |
| Pencatatan tidak lagi manual | 100% pembelian, penjualan, pembayaran, dan retur ada di sistem sejak bulan kedua | Cocokkan dengan uang masuk/keluar dan paket terkirim |
| Laporan akurat | Selisih Rp0 terhadap hitungan manual pada data uji | Uji 30 transaksi, termasuk retur |
| Stok konsisten | 0 pakaian terjual dua kali | Cek pakaian yang muncul di lebih dari satu penjualan aktif |
| Laporan dipahami owner | Owner menjawab 4 pertanyaan (laba, arus uang, tagihan, stok) dalam 2 menit tanpa bantuan | Uji langsung bersama owner |
| Waktu muat laporan | Maksimal 3 detik untuk 10.000 pakaian | Uji dengan data tiruan |

## 2. Pengalaman pengguna dan fungsionalitas

**Persona.** Owner toko adalah satu-satunya pengguna. Ia membeli dari supplier, menjual ke pelanggan, mengurus ongkir dan retur, lalu membaca laporan. Ia bukan akuntan, sehingga laporan memakai bahasa sehari-hari.

&#91;embedded content: alur bisnis · beli, jual, bayar, retur, laporan\]

### Aturan bisnis utama

- Setiap pakaian adalah barang unik dengan satu kode, tanpa jumlah stok.
- Status pakaian: tersedia, lalu terjual. Pakaian yang diretur kembali tersedia dan bisa dijual lagi.
- Pembayaran pembelian dan penjualan selalu lunas sekali bayar, senilai total. Tidak ada cicilan.
- Total penjualan = jumlah harga jual + ongkir. Owner menalangi ongkir, lalu pelanggan membayar setelah barang tiba. Ongkir yang ditagih sama dengan yang dibayar ke kurir.
- Refund retur memakai snapshot harga jual yang tercatat pada detail penjualan (`detail_penjualan.harga_jual`), bukan harga jual pakaian saat ini; perubahan `pakaian.harga_jual` di kemudian hari tidak mengubah snapshot tersebut. Nominal refund per pakaian (`detail_retur.nominal_refund`) diisi server dari snapshot itu dan tidak bisa diubah manual.
- Transaksi yang sudah dibayar tidak bisa diubah. Untuk memperbaikinya, pembayaran dihapus lebih dulu.

### User stories dan kriteria penerimaan

**US-01 Masuk.** Sebagai owner, saya ingin masuk dengan email dan password agar data toko tidak dibuka orang lain.

- Semua halaman selain login menolak pengunjung yang belum masuk.
- Login dikunci sementara setelah 5 kali gagal.

**US-02 Supplier dan pelanggan.** Sebagai owner, saya ingin menyimpan data supplier dan pelanggan agar tidak mengetik ulang.

- Tambah, lihat, ubah, hapus, dan cari. Kode SPL dan PLG dibuat otomatis.
- Nomor telepon tidak boleh ganda.
- Data yang sudah punya transaksi tidak bisa dihapus, dengan pesan alasan yang jelas.

**US-03 Pembelian.** Sebagai owner, saya ingin mencatat pakaian yang dipesan dari supplier agar modal setiap pakaian diketahui.

- Satu pembelian berisi satu atau lebih pakaian: nama, kategori, lingkar, panjang, harga beli, harga jual.
- Kode pembelian (BEL) dan kode pakaian (PAK) dibuat otomatis. Total = jumlah harga beli.
- Status awal belum bayar.

**US-04 Daftar pakaian.** Sebagai owner, saya ingin melihat stok agar tahu apa yang bisa dijual.

- Cari berdasarkan kode atau nama; saring berdasarkan kategori dan status.
- Hanya pakaian tersedia yang bisa dihapus.

**US-05 Penjualan.** Sebagai owner, saya ingin mencatat penjualan agar stok dan tagihan pelanggan terbarui.

- Hanya pakaian tersedia yang bisa dipilih, dan server menolak pakaian yang sudah terjual.
- Simpan penjualan mengubah status pakaian menjadi terjual. Menghapus atau mengeluarkan barang mengembalikannya.
- Ongkir boleh Rp0. Nota bisa dicetak dan diunduh.

**US-06 Pembayaran.** Sebagai owner, saya ingin mencatat pembayaran pembelian dan penjualan agar tahu mana yang belum lunas.

- Nominal terisi otomatis dari total dan tidak bisa diubah.
- Metode: tunai, e-wallet, atau bank.
- Simpan mengubah status menjadi sudah bayar; hapus mengembalikannya ke belum bayar.
- Satu transaksi hanya punya satu pembayaran.

**US-07 Retur.** Sebagai owner, saya ingin mencatat pengembalian pakaian agar stok dan uang refund tercatat benar.

- Pilih penjualan, lalu pilih pakaian yang dikembalikan beserta alasan per pakaian.
- Retur hanya bisa dicatat untuk penjualan yang sudah dibayar, apa pun metodenya, dan satu barang terjual hanya bisa diretur sekali.
- Refund per pakaian = snapshot harga jual saat penjualan (`detail_penjualan.harga_jual`), disimpan di `detail_retur.nominal_refund` sebagai nominal refund item. Nilainya terisi otomatis di server, tidak bisa diubah manual, dan hanya berfungsi sebagai snapshot; perubahan `pakaian.harga_jual` di kemudian hari tidak mengubahnya, dan ongkir tidak ikut direfund.
- Total refund = jumlah nominal refund seluruh pakaian yang diretur (Σ `detail_retur.nominal_refund`), berlaku untuk semua metode pembayaran. Metode refund dipilih manual dan boleh berbeda dari metode pembayaran asli; COD diperlakukan sebagai tunai.
- Pakaian yang diretur kembali berstatus tersedia. Kode RTR dibuat otomatis.

**US-08 Laporan.** Sebagai owner, saya ingin laporan yang mudah dibaca agar paham kondisi uang toko.

- Semua laporan bisa disaring per rentang tanggal, dicetak, dan diunduh sebagai PDF.
- Setiap angka ringkasan bisa diklik untuk melihat transaksi penyusunnya.
- Setiap angka punya penjelasan satu kalimat.

| Laporan | Isi dan rumus |
| --- | --- |
| Laba rugi | Penjualan lunas (tanpa ongkir) − refund − modal pakaian yang tetap terjual |
| Pemasukan dan pengeluaran | Masuk: pembayaran penjualan. Keluar: pembayaran pembelian, refund, ongkir kirim |
| Rekap jual dan beli | Daftar dan total transaksi per periode, termasuk yang belum dibayar |
| Stok pakaian | Jumlah tersedia, terjual, diretur, dan total modal pakaian tersedia |

Refund pada laporan laba rugi memakai `retur.total_refund`, yaitu jumlah snapshot `detail_retur.nominal_refund`, sehingga tidak berubah mengikuti harga jual pakaian saat ini.

**US-09 Dashboard.** Sebagai owner, saya ingin ringkasan saat masuk agar langsung tahu yang perlu ditindaklanjuti.

- Menampilkan penjualan, pemasukan, pengeluaran, laba bulan ini, pakaian tersedia, dan tagihan belum dibayar.

### Non-goals

- Toko online, katalog publik, keranjang, atau akun pelanggan.
- Payment gateway dan integrasi kurir.
- Pencatatan resi dan pengiriman terpisah; hanya ongkir di penjualan.
- Banyak pengguna atau hak akses, dan multi-cabang.
- Cicilan, kredit, dan akuntansi lengkap (jurnal, neraca, pajak).
- Pencatatan biaya operasional (kemasan, internet, transport).

## 3. Persyaratan sistem AI

Tidak berlaku. Semua angka dan laporan dihitung dengan rumus biasa dari data transaksi, tanpa fitur AI.

## 4. Spesifikasi teknis

Sistem melanjutkan kode yang sudah ada: aplikasi web Laravel 12 dengan tampilan Blade, Tailwind CSS 4, JavaScript, dan Vite 7.

### Arsitektur dan titik integrasi

- **Alur data:** browser → rute dan validasi → controller → service → model Eloquent → database.
- **Database:** SQLite di komputer toko (usulan; sudah menjadi contoh konfigurasi).
- **Autentikasi:** sesi Laravel dengan satu akun owner.
- **Integrasi luar:** tidak ada API pihak ketiga.
- **Server:** dijalankan di komputer toko saja, dibuka lewat browser di komputer itu, tanpa hosting. Butuh PHP 8.4.1 atau lebih baru.

### Data

| Data | Isi pokok | Perlu ditambah |
| --- | --- | --- |
| supplier, pelanggan | Kode, nama, telepon, alamat atau kota |  |
| pembelian, pembayaran\_pembelian | Tanggal, total atau nominal, status, metode |  |
| pakaian | Kode, nama, kategori, ukuran, harga beli dan jual, status |  |
| penjualan, detail\_penjualan, pembayaran\_penjualan | Pakaian terjual, subtotal, ongkir, total, metode | — |
| retur, detail\_retur | Tanggal, total dan metode refund, alasan per pakaian; snapshot nominal refund per pakaian (`detail_retur.nominal_refund` = `detail_penjualan.harga_jual`) | Metode refund boleh kosong; nominal refund tidak bisa diubah manual |

### Keamanan dan privasi

- Data pelanggan (nama, telepon, alamat) termasuk data pribadi. Perhatikan UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.
- Jangan buka aplikasi ke internet. Matikan APP\_DEBUG dan batasi percobaan login.
- Ganti password akun awal dari seeder. Jangan jalankan seeder data contoh di server toko.
- Cadangkan database setiap hari ke flashdisk atau cloud, dan uji pemulihannya tiap bulan.

### Kondisi kode saat ini

Diperbarui 29 Desember 2026 berdasarkan kode aktual.

| Modul | Kondisi |
| --- | --- |
| Login, supplier, pelanggan, pakaian | Sudah ada; kunci login setelah 5 kali gagal belum ada |
| Pembelian dan pembayarannya | Sudah ada; guard agar transaksi sudah bayar terkunci belum ada, dan `harga_beli` pakaian berriwayat yang kembali `tersedia` (mis. hasil retur) belum terkunci |
| Penjualan dan pembayarannya | Sudah ada; belum ada validasi server pakaian tersedia, guard transaksi sudah bayar, dan nota cetak/unduh |
| Retur | Sudah ada lengkap (US-07): snapshot `detail_retur.nominal_refund`, total refund, metode refund boleh kosong, guard hapus/ubah |
| Dashboard | Sudah ada (US-09) |
| Laporan | Sudah ada (US-08): laba rugi, pemasukan dan pengeluaran, rekap jual dan beli, stok pakaian |

### Temuan yang perlu diperbaiki

Temuan awal berasal dari pembacaan kode; status diperbarui 29 Desember 2026.

| Prioritas | Temuan | Perbaikan | Status |
| --- | --- | --- | --- |
| Kritis | Status pakaian tidak berubah saat terjual. `insert` dan `delete` massal pada detail penjualan tidak memicu observer. | Simpan dan hapus lewat model, atau ubah status di PenjualanService | Sudah diperbaiki (`PenjualanService` per model + `DetailPenjualanObserver`) |
| Kritis | Server tidak memeriksa apakah pakaian yang dijual masih tersedia. | Tambahkan aturan status pada PenjualanRequest | Belum — request belum memvalidasi status; service sudah `lockForUpdate` tetapi belum cek jumlah baris terkunci |
| Tinggi | Validasi pembayaran penjualan hanya menerima tunai dan transfer, padahal formulir menawarkan tunai, e-wallet, bank. | Samakan dengan tunai, ewallet, bank | Sudah diperbaiki (`in:tunai,ewallet,bank`) |
| Tinggi | Transaksi sudah bayar masih bisa diubah lewat URL. | Tolak di server | Belum ada guard di controller/service |
| Tinggi | Ubah pembelian membandingkan status `Tersedia`, padahal tersimpan `tersedia`. Di SQLite semua harga beli jadi terkunci. | Pakai PakaianStatus::TERSEDIA | Sudah diperbaiki (`PakaianStatus::TERSEDIA`); sisa gap A2: item kembali `tersedia` belum terkunci |
| Sedang | Menghapus pembelian gagal karena masih punya pakaian. Supplier atau pelanggan bertransaksi juga gagal tanpa pesan. | Tentukan aturan hapus dan tampilkan pesan | Sudah diperbaiki (flash `error` di `PembelianController`; `ValidationException` di `SupplierController`/`PelangganController`) |
| Sedang | Relasi retur pada model Penjualan memakai kolom yang tidak ada di detail\_retur. | Hubungkan lewat detail\_penjualan | Sudah diperbaiki (`retur()` via `penjualan_id`, `detailRetur()` via `detail_penjualan_id`) |

## 5. Risiko dan peta jalan

Versi pertama harus membuat pencatatan benar lebih dulu, karena laporan hanya sebaik datanya. Tidak ada tenggat, jadi tiap tahap selesai saat syaratnya terpenuhi.

1. **MVP: pencatatan lengkap.** Perbaiki temuan di bagian 4 dan selesaikan retur (US-01 sampai US-07). Syarat lanjut: uji beli, jual, bayar, retur berjalan tanpa selisih stok.
2. **v1.1: laporan.** Empat laporan dan dashboard (US-08, US-09). Syarat lanjut: angka cocok dengan hitungan manual dan owner memahaminya.
3. **v2.0: pengembangan.** Ekspor Excel, foto pakaian, dan pencatatan resi bila dibutuhkan.

| Risiko | Dampak | Penanganan |
| --- | --- | --- |
| Pakaian terjual dua kali | Pelanggan kecewa, stok dan laba salah | Validasi status dan kunci baris saat menyimpan |
| Laba terlihat lebih besar dari kenyataan | Keputusan keliru karena biaya seperti kemasan tidak tercatat | Beri keterangan "belum termasuk biaya operasional" di laporan laba rugi |
| Data hilang | Riwayat toko tidak bisa dipulihkan | Cadangan harian dan uji pemulihan |
| Owner kesulitan memakai | Kembali mencatat manual | Uji tiap tahap bersama owner, pakai istilah sehari-hari |
| Laporan melambat saat data banyak | Halaman lama dimuat | Indeks pada tanggal dan status, uji 10.000 pakaian |
| Kode otomatis bentrok atau habis | Transaksi gagal disimpan | Buat kode di dalam transaksi database; batas 9.999 per bulan |
