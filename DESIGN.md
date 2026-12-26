# DESIGN.md — Design Brief Sistem Pengelolaan Toko Pakaian Preloved

Dokumen ini adalah acuan desain antarmuka (*design brief*) sebelum pembangunan dan penyempurnaan tampilan aplikasi web **Sistem Pengelolaan Toko Pakaian Preloved** (`TRISTANTI PRELOVED`). Seluruh keputusan mengacu pada [PRD Sistem Pengelolaan Toko Pakaian Preloved.md](file:///home/ageraone/Documents/Project/Laravel/sistem-pengelolaan-toko-preloved/PRD%20Sistem%20Pengelolaan%20Toko%20Pakaian%20Preloved.md), kondisi tata letak kode yang sudah ada (`resources/css/app.css`, `resources/views/*`), serta preferensi pengguna:

- **Kesan brand:** Hangat, rapi, dan terpercaya dengan palet olive dan `stone` seperti pada kode yang sudah ada.
- **Arah tata letak:** Mempertahankan tata letak yang sudah ada dan merapikan kekurangan/inkonsistensinya.
- **Perangkat utama:** Laptop standar 14 inci dan monitor desktop 24 inci (dijalankan lokal melalui browser komputer toko).
- **Aksesibilitas utama:** Teks cukup besar dan nyaman dibaca lama (16–18 px) dengan kontras tinggi.
- **Mode & kepadatan:** Mode terang saja dengan kepadatan lega agar mudah dibaca dan selaras saat mencetak nota atau laporan.

---

## 1. Tujuan Desain dan Kesan yang Ingin Dibangun

### Tujuan desain
1. **Memindahkan pencatatan manual ke alur kerja yang cepat dan anti-salah:** Owner toko adalah pengguna tunggal yang berpindah dari catatan manual. Setiap formulir dan tabel harus meminimalkan pengetikan ulang, mengunci data otomatis/nominal tetap (`readonly`), dan mencegah penjualan ganda atau perubahan transaksi yang sudah lunas.
2. **Menjamin keterbacaan laporan bagi non-akuntan:** Angka keuangan, ringkasan dashboard, dan status transaksi memakai istilah bahasa Indonesia sehari-hari (bukan istilah akuntansi formal) disertai penjelasan satu kalimat dan rincian transaksi penyusun yang dapat diklik.
3. **Menjaga kenyamanan baca jangka panjang di laptop 14" dan monitor 24":** Memakai ukuran teks lega (16–18 px), jarak antar-elemen yang lapang, dan kontras warna tinggi dalam mode terang saja agar mata tidak cepat lelah serta tampilan layar selaras dengan hasil cetak nota/PDF.
4. **Menyelaraskan komponen yang sudah ada:** Kode saat ini memiliki kualitas visual yang lebih besar dan kontras tinggi di halaman Login dan Sidebar (`18px`, target klik `48px`, border tegas), sedangkan halaman data dan transaksi di dalamnya masih memakai teks dan target lebih kecil (`14px`–`16px`, target `32px`–`36px`, border tipis). Desain baru mempertahankan struktur tata letak existing sekaligus menaikkan standar keterbacaan halaman dalam agar seragam.

### Kesan yang ingin dibangun
- **Hangat & membumi:** Nuansa toko pakaian preloved terkurasi yang ramah dan rapi melalui kombinasi hijau olive tua (`#4A5A2A`) dan skala abu hangat (`stone`).
- **Rapi & terstruktur:** Informasi penting (kode transaksi, status, dan total tagihan) dipisahkan jelas menggunakan kartu putih bertepi halus di atas kanvas netral (`#F0F0F0`).
- **Terpercaya & jelas:** Setiap aksi penting (simpan, lunas, retur, hapus) memberi umpan balik status yang tegas, tidak ambigu, dan tidak mengandalkan warna semata.

---

## 2. Palet Warna (Hex) dan Kapan Tiap Warna Dipakai

Aplikasi **hanya menggunakan Mode Terang (*Light Mode*)**. Nilai hex berikut diturunkan dari token `resources/css/app.css` dan skala warna Tailwind CSS v4 (`stone`, `emerald`, `red`, `blue`, `amber`) yang dipakai di proyek.

### 2.1 Warna Brand dan Aksen

| Peran | Token / Sumber | Hex | Kapan Dipakai |
| --- | --- | --- | --- |
| Brand Utama | `--color-brand` | `#4A5A2A` | Latar tombol aksi utama (`Masuk`, `Tambah ...`, `Simpan`, `Terapkan`), ikon & aksen aktif sidebar, garis fokus input/tombol, aksen border kiri ringkasan tagihan, angka `Total Tagihan` di modal pembayaran, indikator langkah aktif. |
| Brand Hover / Aktif | `--color-brand-hover` | `#3C4923` | State `:hover` tombol utama, latar tombol `Masuk` saat state loading, warna teks menu/submenu sidebar yang sedang aktif. |
| Brand Terang (Dekorasi Gelap) | `--color-brand-light` | `#8A9B5B` | **Hanya** untuk ikon brand dan motif dekoratif di panel gelap halaman Login (`#292524`–`#1C1917`). Jangan dipakai untuk teks atau ikon pada latar putih/terang. |
| Tint Brand 5% (di atas `#FFFFFF`) | `bg-brand/5` | `#F6F7F4` | Latar header tabel (`thead`) dan latar kartu ringkasan harga pada modal detail pakaian. |
| Tint Brand 10% (di atas `#FFFFFF` / `#FAFAF9`) | `bg-brand/10` | `#EDEEEA` / `#E8EAE4` | Latar item/submenu sidebar aktif, hover item menu aksi (`Detail`, `Ubah`), lingkaran ikon *empty state*, inisial pihak di detail, latar rentang tanggal terpilih pada pemilih tanggal, dan latar kartu metode pembayaran terpilih. |
| Tautan / Aksen Sekunder | `--color-link` (`amber-900`) | `#7B3306` | Tautan teks interaktif (tautan reset di *empty state*, breadcrumb interaktif, judul toko di header mobile halaman Login). |
| Tautan Hover | `--color-link-hover` (`amber-950`) | `#461901` | State `:hover` dan `:focus` pada tautan teks `--color-link`. |

### 2.2 Warna Permukaan dan Netral (`stone` & kanvas)

| Peran | Token | Hex | Kapan Dipakai |
| --- | --- | --- | --- |
| Latar Belakang Aplikasi | `--color-background` | `#F0F0F0` | Latar belakang utama area konten (`<body>` di `layouts/app.blade.php`) di luar kartu putih. |
| Permukaan Kartu & Konten | `white` | `#FFFFFF` | Latar kartu tabel, kartu form, modal `<dialog>`, input teks/select aktif, tombol sekunder, header mobile, dan kertas cetak nota/laporan. |
| Permukaan Lembut / Sidebar | `stone-50` | `#FAFAF9` | Latar sidebar navigasi, latar body halaman Login, latar kartu tiket tagihan pembayaran, footer modal dan form, baris tabel saat `:hover` (`#FAFAF9` lembut). |
| Permukaan `Readonly` / Chip | `stone-100` | `#F5F5F4` | Latar field `readonly` (kode otomatis, harga beli di penjualan, nominal pembayaran), badge jumlah barang, chip ukuran (`Lingkar`, `Panjang`), badge metode pembayaran di detail, latar pagination nonaktif. |
| Pembatas Halus | `stone-200` | `#E7E5E4` | Garis pemisah internal kartu, pembatas blok profil sidebar, garis pemisah antar-item rincian (`dl`) di modal/detail. |
| Border Kontainer | `stone-300` | `#D6D3D1` | Border luar kartu, border header/baris tabel, border dialog modal, border garis putus-putus (*dashed*) pada struk/daftar item. |
| Border Kontrol Interaktif *(Perbaikan)* | `stone-500` *(atau `stone-400`)* | `#79716B` *(atau `#A6A09B`)* | Border field input, select, checkbox, dan tombol sekunder agar tepi elemen interaktif jelas terlihat. Saat ini hanya `login.blade.php` yang memakai `#79716B` (`border-2`), sedangkan halaman dalam memakai `#D6D3D1` yang kontrasnya terlalu rendah (1,49:1) di atas putih. |
| Panel Gelap Login | `stone-800` → `stone-900` | `#292524` → `#1C1917` | Gradien latar panel branding sisi kiri khusus halaman Login. |

### 2.3 Warna Teks

| Peran | Token | Hex | Kapan Dipakai |
| --- | --- | --- | --- |
| Teks Utama | `stone-900` | `#1C1917` | Judul halaman (`h1`), judul seksi (`h2`), nama supplier/pelanggan/pakaian, nilai utama, label field penting, isi input aktif, nominal total. |
| Teks Sekunder & Isi Tabel | `stone-700` | `#44403B` | Sel tabel reguler (kode, tanggal, harga, kategori, metode), label menu sidebar, tombol sekunder, dan **nilai input `readonly` di atas `#F5F5F4`** *(perbaikan dari `#79716B` agar tetap kontras tinggi)*. |
| Teks Header Tabel & Submenu | `stone-600` | `#57534D` | Judul kolom tabel (`thead`), teks submenu sidebar nonaktif, label deskripsi pada ringkasan penjualan/pembayaran. |
| Teks Keterangan & Placeholder | `stone-500` | `#79716B` | Teks helper di bawah field, label *caption* pada kartu detail/ringkasan, breadcrumb nonaktif, info jumlah pagination, **placeholder input** *(menggantikan `#A6A09B` agar kontras memenuhi syarat)*. |
| Dekorasi Non-Teks | `stone-400` | `#A6A09B` | Hanya ikon panah pemisah breadcrumb dan ikon dekoratif non-interaktif. Dilarang untuk teks yang wajib dibaca. |

### 2.4 Warna Semantik & Status

> Setiap warna status di bawah **wajib** tampil bersama label teks atau ikon pendukung (tidak pernah warna saja).

| Makna | Latar | Border | Dot / Ikon | Teks | Kapan Dipakai |
| --- | --- | --- | --- | --- | --- |
| **Sukses / `Tersedia` / `Sudah Bayar`** | `#ECFDF5` (`emerald-50`) | `#5EE9B5` (`emerald-300`) / `#A4F4CF` (`emerald-200`) | `#00BC7D` (`emerald-500`) | `#007A55` (`emerald-700`) / `#006045` (`emerald-800`) | Badge status pakaian `Tersedia`, status pembelian/penjualan `Sudah Bayar`, banner sukses (`session('success')`), nominal pembayaran lunas. |
| **Info / `Terjual`** | `#EFF6FF` (`blue-50`) | `#8EC5FF` (`blue-300`) | `#2B7FFF` (`blue-500`) | `#1447E6` (`blue-700`) | Badge status pakaian `Terjual` pada Daftar Pakaian dan modal detail pakaian. |
| **Peringatan / Informasi Kunci** | `#FFFBEB` (`amber-50`) | `#FEE685` (`amber-200`) | `#973C00` (`amber-800`) | `#973C00` (`amber-800`) | Banner peringatan saat ada pakaian sudah terjual pada halaman Edit Pembelian, serta catatan informasi penting non-error (mis. keterangan di laporan Laba Rugi bila memakai kotak sorotan). |
| **Error / Bahaya / `Belum Bayar` / `Hapus`** | `#FEF2F2` (`red-50`) | `#FFA2A2` (`red-300`) / `#FFC9C9` (`red-200`); border input error `#C10007` (`red-700`) | `#FB2C36` (`red-500`) | `#E7000B` (`red-600`) untuk pesan field & menu hapus; `#C10007` (`red-700`) untuk badge `Belum Bayar` & total belum lunas; `#9F0712` (`red-800`) untuk banner alert error | Badge status `Belum Bayar`, aksi `Hapus` di menu titik tiga, tombol hapus baris, banner gagal simpan/hapus, dan pesan validasi error input. |

---

## 3. Tipografi: Font, Ukuran Heading, Body, Caption

### Keluarga Font
- **Font Utama (`--font-sans`):** `'Instrument Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji'` — digunakan pada seluruh antarmuka kerja, label, formulir, tabel, dan laporan. *(Catatan pengisian font lokal ada di Bagian 10 Pertanyaan Terbuka karena aplikasi berjalan offline).*
- **Font Aksen (`font-serif`):** Serif bawaan sistem — digunakan **hanya** untuk identitas nama toko (`TRISTANTI PRELOVED`) di sidebar/header mobile/login serta judul sambutan pada panel Login.
- **Font Kode (`font-mono`):** Monospace bawaan sistem — digunakan untuk menampilkan kode entitas (`SPL`, `PLG`, `BEL`, `PAK`, `JUAL`, `RTR`, kode bayar) pada kartu detail dan ringkasan transaksi.
- **Aturan Angka:** Semua kolom angka, nominal Rupiah (`Rp150.000`), ukuran (`cm`), tanggal tabel, dan metrik laporan menggunakan kelas `tabular-nums` agar angka sejajar secara vertikal.

### Skala Ukuran Teks (Diselaraskan ke 16–18 px sesuai preferensi A4)

*Catatan perapian kode:* Saat ini `login.blade.php` dan `sidebar.blade.php` sudah memakai teks utama `18px` (`text-lg`) dan `16px` (`text-base`), sedangkan halaman CRUD dalam masih memakai default `16px` yang tercampur `14px` (`text-sm`) untuk field/ringkasan dan `12px` (`text-xs`) / `11px` (`text-[11px]`). Standar di bawah menyatukan keterbacaan agar nyaman dibaca lama di laptop 14" maupun monitor 24":

| Peran Tipografi | Ukuran & Kelas | Ketebalan & Line Height | Pemakaian |
| --- | --- | --- | --- |
| **Display Nominal / Struk** | `36px` (`text-4xl`) | `font-semibold` / `font-bold`, `leading-tight` | Nominal besar pada modal Bukti Pembayaran (`.takik`) dan judul hero panel Login (`30px–48px` responsif). |
| **KPI Utama Dashboard & Laporan** | `28px–32px` (`text-3xl`) | `font-bold`, `leading-tight`, `tabular-nums` | Nilai metrik utama pada kartu Dashboard dan ringkasan 4 Laporan. |
| **Heading Halaman (`h1`)** | `24px–28px` (`text-2xl` / `1.75rem`) | `font-semibold`, `leading-snug` | Judul halaman utama di atas area konten (`Daftar Supplier`, `Laporan`, dll.). Pada halaman Login: `36px` (`text-4xl font-serif font-bold`). |
| **Heading Seksi & Judul Modal (`h2`)** | `18px–20px` (`text-lg`–`text-xl`) | `font-semibold`, `leading-snug` | Judul kartu seksi (`Informasi Pembelian`, `Daftar Pakaian`, `Ringkasan Penjualan`), judul modal `<dialog>`, judul blok Dashboard/Laporan. |
| **Body Utama & Kontrol Primer** | **`18px` (`text-lg`)** | `font-normal` / `font-medium`, `leading-relaxed` (`1.5–1.6`) | Menu utama sidebar, input & tombol halaman Login, paragraf pengantar Login, alert status utama. |
| **Body Standar Tabel & Form** *(Perbaikan)* | **`16px` (`text-base`)** | `font-normal` / `font-medium`, `leading-normal` (`1.5`) | Isi sel tabel, header kolom tabel (`font-semibold`), input/select pada seluruh halaman dalam, tombol aksi utama & sekunder, label form, sub-menu sidebar, menu aksi dropdown, teks pesan error/alert, pagination, rincian key-value. *(Menggantikan `text-sm` pada input pembayaran, ringkasan detail, dan form penjualan agar konsisten nyaman dibaca).* |
| **Teks Sekunder & Penjelasan Laporan** | **`14px–16px` (`text-sm`–`text-base`)** | `font-normal` / `font-medium`, `leading-normal` | Penjelasan satu kalimat di bawah angka Laporan (`14px–15px`), breadcrumb, info *"Menampilkan X–Y dari Z data"*, catatan kaki formulir, tanggal/bulan kalender daterange. |
| **Caption, Helper, & Badge Status** | **Minimal `13px–14px`** *(batas mutlak terendah `12px` / `text-xs`)* | `font-medium` / `font-semibold`, `leading-snug` | Teks bantuan di bawah field (`Terisi saat data disimpan.`), chip ukuran (`Lingkar 90 cm`), badge status (`Tersedia`, `Belum Bayar`, dll.), label hari kalender (naik dari `11px` ke `12px–13px`). **Dilarang memakai ukuran di bawah `12px`.** |

---

## 4. Spacing, Grid, dan Radius Sudut

### 4.1 Skala Spacing (Basis 4 px)

| Token | Nilai | Penggunaan Baku |
| --- | --- | --- |
| `gap-1` / `p-1` | `4px` | Celah antar tombol nomor pagination, padding dalam kontainer menu dropdown. |
| `gap-2` / `mb-2` | `8px` | Jarak label ke input (`mb-2`), celah antar tombol berpasangan (`Batal` dan `Simpan`), jarak ikon ke teks dalam tombol. |
| `gap-3` | `12px` | Jarak antar kontrol filter di toolbar (cari, dropdown, tanggal, reset), celah ikon ke teks menu sidebar, gap antar kartu metode pembayaran. |
| `p-4` / `gap-4` | `16px` | Padding toolbar, padding kartu konten, padding sel tabel horizontal (`px-4 py-3.5`), jarak antar kolom input form. |
| `p-5` / `p-6` | `20px–24px` | Padding dalam body modal (`px-6 py-5`), jarak antar seksi kartu pada satu halaman (`mt-6`, `space-y-6`), padding area konten di layar kecil (`p-6`). |
| `p-8` | `32px` | Padding area konten utama di desktop (`lg:p-8`) agar layar lega dan nyaman dipindai. |

### 4.2 Grid, Shell Layout, dan Dukungan 14" & 24"

- **Shell Aplikasi (`layouts/app.blade.php`):**
  - Sidebar kiri tetap (`fixed inset-y-0 left-0 w-72`, lebar **`288px`**) aktif mulai breakpoint **`lg` (`≥ 1024px`)**, dengan area konten utama `lg:pl-72`.
  - Di bawah `1024px`, muncul header mobile sticky dengan tombol `Menu` dan sidebar tampil sebagai drawer geser (`max-w-[85vw]`).
  - **Perapian untuk monitor desktop 24 inci (`1920px+`):** Tambahkan pembatas lebar baca maksimal (mis. kontainer konten dalam `max-w-[1440px]` untuk halaman non-tabel penuh, atau `max-w-6xl` khusus formulir & halaman detail) agar kolom kiri-kanan tidak terentang terlalu jauh di layar sangat lebar.
  - **Perapian untuk laptop 14 inci (`1280px–1440px`):** Dengan sidebar `288px` + padding `64px`, ruang konten efektif adalah **`928px–1088px`**. Oleh karena itu, tabel input multi-baris (`pembelian/create`, `penjualan/create`, dan nantinya form `retur`) perlu menyetel lebar minimum yang tetap muat atau membungkus padding sel ringkas agar tidak selalu memaksa gulir horizontal di layar 14 inci (`min-w-[1080px]` pada Pembelian saat ini sedikit meluap di 1280 px).
- **Pola Grid Halaman:**
  - **Login:** `grid-cols-1 md:grid-cols-[2fr_3fr] lg:grid-cols-2`, kontainer form `max-w-md` (`448px`).
  - **Toolbar Tabel:** Baris fleksibel responsif (`flex-col lg:flex-row lg:items-center lg:justify-between`) dengan kelompok filter di kiri dan tombol aksi utama di kanan.
  - **Form Header Transaksi:** `grid gap-4 sm:grid-cols-3` (Pembelian) dan `grid gap-5 sm:grid-cols-2 lg:grid-cols-4` (Penjualan).
  - **Halaman Detail Transaksi:** `grid items-start gap-5 lg:grid-cols-3` -> kolom utama daftar item/ringkasan `lg:col-span-2`, kolom info pihak/alamat/pembayaran `1fr` di kanan.
  - **Dashboard & Ringkasan Laporan:** `grid-cols-1 sm:grid-cols-2 xl:grid-cols-3` (untuk 6 metrik Dashboard) dan `grid-cols-1 sm:grid-cols-2 xl:grid-cols-4` (untuk ringkasan angka Laporan).

### 4.3 Radius Sudut (`border-radius`)

| Kelas | Ukuran | Dipakai Untuk |
| --- | --- | --- |
| `rounded-md` | `6px` | Item di dalam dropdown menu (`Detail`, `Ubah`, `Hapus`), tombol tutup kecil, chip ukuran pakaian (`Lingkar`, `Panjang`), badge kode monospace. |
| `rounded-lg` | `8px` | Seluruh tombol utama/sekunder, input teks, select, link navigasi sidebar, alert banner, tombol pagination, kotak ikon kecil (`h-9 w-9`). |
| `rounded-xl` | `12px` | Seluruh kartu utama (pembungkus tabel, seksi form, kartu detail pembelian/penjualan, kartu metrik Dashboard/Laporan), modal `<dialog>`, kartu pilihan metode pembayaran, panel pemilih rentang tanggal, kotak ikon barang (`h-14 w-14`), tombol kembali. *(Menyeragamkan kartu Informasi Pembayaran di detail pembelian dan Informasi Pelanggan di detail penjualan yang sebelumnya bercampur `rounded-2xl` dan `rounded-md`).* |
| `rounded-2xl` | `16px` | Khusus modal pembayaran dan kontainer bukti pembayaran bertakik `.takik` agar sudut luar terasa seperti kartu struk. |
| `rounded-full` | `9999px` | Badge status (`Tersedia`, `Terjual`, `Belum Bayar`, `Sudah Bayar`), avatar inisial pengguna/pihak, lingkaran ikon *empty state*, sel tanggal pada kalender. |

---

## 5. Komponen UI Beserta State-nya (Default, Hover, Disabled, Error)

Seluruh komponen berikut murni berasal dari kebutuhan PRD dan implementasi yang ada di kode saat ini.

### 5.1 Navigasi Sidebar & Header Mobile
- **Isi menu (diselaraskan ke PRD):**
  1. `Dashboard` (`US-09`)
  2. `Pakaian` (`US-04`)
  3. `Supplier` (`US-02`)
  4. `Pelanggan` (`US-02`)
  5. Grup `Pembelian`: `Daftar Pembelian` (`US-03`), `Pembayaran` (`US-06`)
  6. Grup `Penjualan`: `Daftar Penjualan` (`US-05`), `Pembayaran` (`US-06`), `Retur` (`US-07`)
  7. `Laporan` (`US-08`)
  *(Catatan: item `Pengaturan` yang ada di `sidebar.blade.php` tidak ada di PRD — lihat Bagian 10).*
- **State item menu:**
  - *Default:* Latar transparan, teks `#44403B` (`stone-700`) / `#57534D` (`stone-600` submenu), ikon `#57534D`.
  - *Hover:* Latar `stone-200/60`, teks `#1C1917`.
  - *Active (`aria-current="page"`):* Latar `#E8EAE4` (`brand/10`), teks `#3C4923` (`brand-hover`), `font-semibold`, ikon `#4A5A2A`, submenu memiliki garis kiri `border-l-2 border-brand`.
  - *Focus:* `focus-visible:ring-4 focus-visible:ring-brand/40`.
  - *Disabled:* Tidak berlaku (seluruh menu aktif untuk owner).

### 5.2 Tombol (`Button`)
Varian yang ada di sistem: **Primer** (aksi utama `Tambah ...`, `Simpan`, `Masuk`, `Terapkan`), **Sekunder** (`Batal`, `Reset`, `Cetak`, `Unduh PDF/Download`, `Keluar`, tombol kembali), **Aksi Baris / Ikon** (titik tiga `⋮`, tutup modal `×`, lihat/sembunyi password), **Tambah Baris** (tombol dashed pada input item), **Destruktif** (opsi `Hapus` di menu aksi atau tombol hapus baris).

| Varian | Default | Hover | Focus | Disabled / Loading | Error |
| --- | --- | --- | --- | --- | --- |
| **Primer** | `bg-brand` (`#4A5A2A`), teks `#FFFFFF`, `min-h-11`/`12` | `bg-brand-hover` (`#3C4923`) | `ring-4 ring-brand/40 ring-offset-2` | `opacity-60`, `cursor-not-allowed` (atau `cursor-wait` + `bg-brand-hover` + spinner + teks `"Memproses..."`/`"Menyimpan..."`) | Tidak berubah menjadi merah; kegagalan submit ditampilkan pada banner error atau field terkait. |
| **Sekunder** | `bg-white`, border `#79716B`/`#D6D3D1`, teks `#44403B` (`stone-700`) | `bg-stone-50` atau `bg-stone-100`, teks `#1C1917` | `ring-4 ring-brand/40` | `bg-stone-50`, border `#E7E5E4`, teks `#79716B`, `cursor-not-allowed` | — |
| **Tambah Baris** | `bg-white`, `border-dashed border-stone-500`, teks `#44403B` | `border-brand bg-brand/5 text-brand` | `ring-4 ring-brand/40` | `opacity-50 cursor-not-allowed` | Jika daftar baris kosong saat submit, pesan error muncul tepat di bawah tombol/tabel (`"Tambahkan minimal satu pakaian."`). |
| **Ikon / Menu Baris** | Transparan, ikon `#57534D`, target minimal `44×44 px` | `bg-stone-100 text-stone-900` (atau `bg-red-50 text-red-600` untuk ikon hapus baris) | `ring-4 ring-brand/40` | `opacity-40 cursor-not-allowed` (mis. tombol hapus saat tersisa 1 baris di form pembelian/penjualan) | — |
| **Menu Hapus (`role="menuitem"`)** | Transparan, teks & ikon `#E7000B` (`red-600`) | `bg-red-50` (`#FEF2F2`) | `bg-red-50 ring-2 ring-red-700` | Disembunyikan/nonaktif pada transaksi `Sudah Bayar` dan pakaian `Terjual`. | Penolakan hapus dari server memunculkan banner alert error di atas tabel. |

### 5.3 Input Teks, Angka, Mata Uang (`Rp`), Tanggal, dan Select
- **Bentuk:** Tinggi minimal `44px–48px` (`min-h-11` di halaman dalam, `h-14` di Login), `rounded-lg`, teks `16px` (`text-base`), label di atas input (`mb-2`, `font-medium`/`font-semibold`), tanda bintang merah `*` pada kolom wajib. Input mata uang (`data-money`) menampilkan awalan `Rp` non-interaktif di sisi kiri dan pemisah ribuan titik otomatis saat mengetik.
- **State:**
  - *Default:* Latar `#FFFFFF`, border `border-stone-500` (`#79716B`, atau seragamkan dari `stone-300`), teks `#1C1917`, placeholder `#79716B`.
  - *Hover:* Border menggelap halus (`border-stone-700`), kursor `text`/`pointer`.
  - *Focus:* `border-brand` (`#4A5A2A`) + ring luar `ring-4 ring-brand/25`.
  - *Disabled / `readonly`:* Latar `#F5F5F4` (`stone-100`), border `#D6D3D1` (`stone-300`), teks `#44403B` (`stone-700`) agar tetap jelas dibaca, `cursor-not-allowed`, disertai teks bantu 1 baris di bawahnya (mis. `"Dibuat otomatis oleh sistem."` atau `"Sesuai total tagihan, tidak bisa diubah."`).
  - *Error (`aria-invalid="true"`):* Border `#C10007` (`red-700`), ring fokus `ring-red-700/25`, dan teks pesan error `#E7000B` (`red-600`) / kotak `#FEF2F2` `#9F0712` tepat di bawah input. Saat user memperbaiki nilai, status error langsung dibersihkan.

### 5.4 Pemilih Rentang Tanggal (`components/daterange.blade.php`)
Dipakai di Pembelian, Pembayaran Pembelian, Penjualan, Pembayaran Penjualan, (serta Retur dan Laporan sesuai PRD).
- *Default:* Tombol pemicu menampilkan ikon kalender + `"Pilih tanggal"`.
- *Hover:* Latar tombol `bg-stone-50`; sel tanggal `hover:bg-stone-100`.
- *Terisi / Aktif:* Label tombol berubah menjadi rentang ringkas (mis. `1 Des 2026 – 13 Des 2026`) berwarna `#1C1917`. Di dalam kalender: tanggal mulai & selesai berlatar `#4A5A2A` teks `#FFFFFF` *(diselaraskan dari `bg-stone-900` di `daterange.js`)*, tanggal di antara rentang berlatar `#EDEEEA` (`brand/10`) teks `#4A5A2A`, hari ini ber-ring `stone-400`.
- *Disabled:* Tidak ada rentang terkunci permanen; tombol `Batal` menutup panel tanpa mengubah nilai.
- *Error:* Jika rentang tanggal tidak valid saat diterapkan (atau tanggal akhir < awal — meskipun JS saat ini otomatis menukar urutan bila tanggal kedua lebih awal), tampilkan pesan singkat di area filter/alert.

### 5.5 Kartu Pilihan Metode Pembayaran (Radio Card 3 Pilihan)
Dipakai di Modal Pembayaran Pembelian, Modal Pembayaran Penjualan, dan Form Retur (ketika `total_refund > Rp0`). Opsi: `Tunai`, `E-Wallet`, `Bank` (sesuai `MetodePembayaran.php`).
- *Default:* 3 kartu sejajar (`grid-cols-1 sm:grid-cols-3`), border `stone-400`/`stone-500`, latar `#FFFFFF`, kotak ikon `bg-stone-100`, label `#44403B`.
- *Hover:* Kotak ikon `bg-brand/10 text-brand`, border `border-brand/60`.
- *Checked:* Border `border-brand`, latar `bg-brand/10`, teks `font-semibold text-brand`, kotak ikon solid `bg-brand text-white`.
- *Focus:* `peer-focus-visible:ring-4 peer-focus-visible:ring-brand/40`.
- *Disabled:* Pada Form Retur ketika total refund `Rp0` (penjualan asal dibayar Tunai/COD), pilihan metode refund dinonaktifkan/dikosongkan dengan keterangan *"Tidak ada dana yang dikembalikan (refund Rp0)."*
- *Error:* Wadah `[data-wrap-for="metode_pembayaran"]` menampilkan border/ring merah dan pesan `"Pilih metode pembayaran."` tepat di bawah grup kartu.

### 5.6 Badge Status
- **Bentuk:** Pill (`rounded-full px-3 py-1`), titik indikator `6–8px` + label teks tegas.
- **Varian:** `Tersedia` (`#ECFDF5` / `#007A55`), `Terjual` (`#EFF6FF` / `#1447E6`), `Sudah Bayar` (`#ECFDF5` / `#007A55`), `Belum Bayar` (`#FEF2F2` / `#C10007`).
- **State:** Hanya informatif (non-interaktif); tidak punya state hover/disabled/error.

### 5.7 Tabel Data, Baris, & Menu Aksi (`role="menu"`)
- *Default:* Kartu pembungkus putih ber-border `#D6D3D1`, header `#F6F7F4` (`brand/5`), garis pembatas antar baris `#D6D3D1`/`#E7E5E4`, padding sel lega `px-4 py-3.5`.
- *Hover:* Baris data mendapat sorotan lembut `bg-stone-50/70`.
- *Focus:* Tombol menu aksi `⋮` menggunakan `focus-visible:ring-4 focus-visible:ring-brand/40`; navigasi panah atas/bawah di dalam popup menu (`dropdown.js`) menyorot item dengan `bg-brand/10`.
- *Disabled / Kondisi Bisnis:* Aksi `Ubah` dan `Hapus` tidak tersedia untuk pembelian/penjualan berstatus `Sudah Bayar`, dan aksi `Hapus` tidak tersedia untuk pakaian berstatus `Terjual`.
- *Error (khusus tabel input multi-baris di Pembelian/Penjualan/Retur):* Sel dengan input tidak valid menampilkan border `#C10007` dan ring fokus merah, sementara pesan kesalahan baris dirangkum di `#items-error` / `#item-error` tepat di bawah tabel serta banner atas.

### 5.8 Modal (`<dialog>` / Dialog Overlay) & Bukti Pembayaran (`.takik`)
- *Default:* Latar backdrop `bg-stone-900/50`, kotak modal `bg-white rounded-xl` (atau `rounded-2xl` untuk pembayaran) dengan batas tinggi `max-h-[90vh]`, header judul + tombol tutup `×`, body scrollable, footer tombol kanan-bawah. Bukti pembayaran memakai kelas `.takik` di `pembayaran.css` untuk membentuk lekukan setengah lingkaran khas struk.
- *Hover / Focus:* Tombol tutup `×` dan tombol footer mengikuti aturan Tombol; tombol `Escape` dan klik backdrop menutup modal.
- *Disabled:* Saat submit berjalan di dalam modal, tombol `Simpan` menjadi `disabled` dengan teks `"Menyimpan..."`.
- *Error:* Validasi inline tampil per field di dalam modal tanpa menutup modal (khusus modal pembayaran sudah memakai AJAX `fetch()`; modal Supplier/Pelanggan/Pakaian perlu menjaga agar modal terbuka kembali atau menampilkan pesan error yang jelas saat gagal validasi server!).

### 5.9 Kartu Ringkasan Angka (KPI / Summary Card — Khusus Dashboard & Laporan PRD)
- **Struktur:** Kartu putih `rounded-xl border border-stone-300 bg-white p-5` berisi: (1) judul metrik, (2) angka utama `tabular-nums`, (3) penjelasan satu kalimat dalam bahasa sehari-hari (wajib di US-08 Laporan).
- **State:**
  - *Default:* Border `#D6D3D1`, latar `#FFFFFF`.
  - *Hover (bila kartu/angka dapat diklik untuk lihat rincian US-08):* Border berubah ke `#4A5A2A`, latar halus `#F6F7F4`, kursor `pointer`, dan petunjuk visual kecil (`"Lihat rincian →"`).
  - *Focus:* `focus-visible:ring-4 focus-visible:ring-brand/40`.
  - *Disabled / Nol:* Tetap menampilkan `Rp0` atau `0` dengan teks jelas (tidak disembunyikan).
  - *Error:* Bila perhitungan gagal dimuat, kartu menampilkan pesan error singkat tanpa angka palsu.

### 5.10 Banner Notifikasi (`role="alert"` / `role="status"`) & Pagination
- **Banner Notifikasi:** Muncul di atas kartu utama (`mt-5 rounded-lg border px-4 py-3`). Tersedia 4 tipe sesuai Bagian 2.4 (Sukses, Peringatan, Error, Info Brand). Tidak memiliki state hover/disabled; teks rata kiri dan jelas.
- **Pagination (`components/pagination.blade.php`):** Menampilkan 10 item per halaman (sesuai service saat ini) dengan ringkasan `"Menampilkan X–Y dari Z data"`. State tombol halaman: Default (`bg-white border-stone-300`), Hover (`bg-stone-50`), Aktif (`aria-current="page"`, `bg-brand text-white`), Disabled (`aria-disabled="true"`, `bg-stone-50 text-stone-500 cursor-not-allowed`).

---

## 6. Layout Tiap Halaman Utama di PRD

Seluruh halaman berikut memetakan tepat 9 User Story (`US-01` s.d. `US-09`) tanpa menambah halaman di luar PRD.

### 6.1 Halaman Masuk (`US-01` — `/`, `pages/login.blade.php`)
- **Struktur:** Split 2 kolom (`50% : 50%` di `lg`, `2fr : 3fr` di `md`, 1 kolom terpusat di mobile).
  - *Panel Kiri (desktop):* Latar gelap `stone-800`–`stone-900` dengan pendar radial olive, nama toko `TRISTANTI PRELOVED`, tajuk besar `Sistem Pengelolaan Toko Preloved`, subjudul singkat, dan ilustrasi rak gantungan baju SVG.
  - *Panel Kanan:* Kontainer `max-w-md` berisi tajuk `Selamat Datang`, subjudul, banner status (bila ada), form `Email` (dengan tombol clear/validasi), `Password` (dengan tombol lihat/sembunyikan kata sandi), checkbox `Ingat saya` (target besar), dan tombol lebar penuh `Masuk`.
- **Perapian dari kondisi saat ini:**
  - Hapus tautan `Lupa password?` bila fitur reset password tidak masuk cakupan PRD US-01.
  - Tambahkan tempat pesan penguncian sementara (banner `role="alert"`) ketika percobaan login gagal mencapai 5 kali berturut-turut.

### 6.2 Halaman Dashboard (`US-09` — `/dashboard`, `pages/dashboard.blade.php`)
*Saat ini di kode baru berupa sapaan dan tombol logout; layout berikut dirancang sesuai US-09 dan komponen existing:*
- **Header:** Judul `Dashboard` + sapaan singkat (`Halo, [Nama Owner]`) + keterangan periode aktif (`Ringkasan Bulan Ini`).
- **Blok 1 — 6 Kartu Ringkasan Bulan Ini (Grid `grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4`):**
  1. `Penjualan Bulan Ini` (total nilai transaksi penjualan bulan berjalan).
  2. `Pemasukan Bulan Ini` (total pembayaran penjualan yang sudah masuk bulan berjalan).
  3. `Pengeluaran Bulan Ini` (total pembayaran pembelian + refund + ongkir yang keluar bulan berjalan).
  4. `Laba Bulan Ini` (sesuai rumus PRD, disertai keterangan singkat `"Belum termasuk biaya operasional"`).
  5. `Pakaian Tersedia` (jumlah pakaian berstatus `Tersedia` saat ini).
  6. `Tagihan Belum Dibayar` (total nilai tagihan pembelian & penjualan yang berstatus `Belum Bayar`).
- **Blok 2 — Tindak Lanjut (`Tagihan Belum Dibayar`):**
  - Kartu tabel ringkas di bawah grid metrik yang menampilkan daftar transaksi `Belum Bayar` (baik pembelian ke supplier maupun penjualan dari pelanggan) beserta tanggal, pihak terkait, total tagihan, dan tautan/aksi cepat menuju detail atau pencatatan pembayaran.

### 6.3 Halaman Supplier & Pelanggan (`US-02` — `/supplier`, `/pelanggan`)
- **Struktur sama (`pages/supplier.blade.php` & `pages/pelanggan.blade.php`):**
  - Header (`Daftar Supplier` / `Daftar Pelanggan`) + Breadcrumb kanan.
  - Banner notifikasi sukses/error.
  - Kartu utama tabel:
    - *Toolbar:* Input cari + tombol `Reset` di kiri; tombol `Tambah Supplier` / `Tambah Pelanggan` di kanan.
    - *Tabel:*
      - Supplier: `No`, `Kode` (`SPL-...`), `Nama`, `Telepon`, `Kota/Kabupaten`, `Aksi (⋮)`.
      - Pelanggan: `No`, `Kode` (`PLG-...`), `Nama`, `Telepon`, `Kota/Kabupaten`, `Alamat`, `Kode Pos`, `Aksi (⋮)`.
    - *Pagination* di bawah tabel.
  - 3 Modal `<dialog>`: `Tambah`, `Ubah` (kode `readonly`), dan `Detail` (avatar inisial + daftar key-value).
- **Perapian dari kondisi saat ini:** Perbaiki `colspan` *empty state* Pelanggan (dari 6 ke 8 kolom); tampilkan pesan alasan error yang jelas ketika menghapus supplier/pelanggan yang sudah memiliki transaksi; pastikan error validasi server terlihat kembali di modal bila gagal simpan.

### 6.4 Halaman Daftar Pakaian (`US-04` — `/pakaian`, `pages/pakaian.blade.php`)
- **Struktur:** Header + Breadcrumb -> Kartu utama:
  - *Toolbar:* Input cari (kode/nama), select `Semua Kategori` (`Atasan`, `Bawahan`, `Terusan`, `Luaran`), select `Semua Status` (`Tersedia`, `Terjual`), tombol `Reset`. Tidak ada tombol `Tambah Pakaian` karena stok pakaian masuk melalui Pembelian (`US-03`).
  - *Tabel:* `No`, `Kode` (`PAK-...`), `Nama`, `Kategori`, `Harga Beli`, `Harga Jual`, `Status` (badge pill), `Aksi (⋮)`.
  - *Menu Aksi:* `Detail`, `Ubah` (hanya nama, kategori, ukuran lingkar/panjang, harga jual; kode dan harga beli `readonly`), dan `Hapus` (khusus status `Tersedia`).
  - 2 Modal `<dialog>`: `Ubah Pakaian` dan `Detail Pakaian` (header badge status + 2 kartu harga beli/jual + daftar spesifikasi + kode pembelian asal).
- **Perapian dari kondisi saat ini:** Perbaiki `colspan` *empty state* (dari 7 ke 8 kolom) dan naikkan ukuran teks badge/detail modal ke minimum yang terbaca nyaman.

### 6.5 Halaman Pembelian (`US-03` — `/pembelian*`)
1. **Daftar Pembelian (`pages/pembelian/index.blade.php`):**
   - Header + Breadcrumb -> Kartu tabel: Toolbar (Cari kode/supplier/status, select Status, DateRange, `Reset`, tombol `Tambah Pembelian` menuju halaman create) -> Tabel (`No`, `Kode` `BEL`, `Supplier`, `Tanggal`, `Total`, `Status`, `Aksi ⋮`) -> Pagination. Aksi `Ubah` & `Hapus` hanya tampil untuk status `Belum Bayar`.
   - *Perapian:* Perbaiki CTA *empty state* agar mengarah ke halaman `pembelian.create` (bukan `data-modal-open="modal-tambah"`), serta tampilkan pesan alasan bila penghapusan ditolak.
2. **Tambah & Edit Pembelian (`create.blade.php`, `edit.blade.php`):**
   - Tombol kembali (`←`) + Judul + Breadcrumb. (Edit: tampilkan banner kuning jika ada pakaian sudah terjual; transaksi `Sudah Bayar` ditolak di server dan tidak bisa dibuka).
   - *Kartu 1 — Informasi Pembelian:* Grid 3 kolom (`Kode Pembelian` readonly, `Tanggal Pembelian`, `Nama Supplier`).
   - *Kartu 2 — Daftar Pakaian:* Header menampilkan tombol `+ Tambah Baris` (putih, border halus, `min-h-11`) di kanan. Tabel input multi-baris (`Nama Pakaian`, `Kategori`, `Lingkar (cm)`, `Panjang (cm)`, `Harga Beli`, `Harga Jual`, `Aksi` hapus baris), mendukung pindah sel dengan `Enter`; pesan `#items-error` tampil di bawah tabel bila validasi gagal.
   - *Ringkasan Biaya (`components/ringkasan-biaya-pembelian.blade.php`):* Kartu putih `rounded-xl` rata kanan (`w-full sm:max-w-sm`) di bawah Daftar Pakaian berisi judul `Ringkasan Biaya`, baris `Subtotal`, garis pemisah, dan baris `Total` dengan nominal besar berwarna `brand` (`text-2xl sm:text-3xl font-bold tabular-nums`). Nilai `#ringkasan-subtotal` dan `#ringkasan-total` mengikuti jumlah `Harga Beli` secara live. Di bawahnya garis pemisah penuh dan tombol `Batal` + `Simpan` rata kanan.
3. **Detail Pembelian (`detail.blade.php`):**
   - Tombol kembali + Judul + Breadcrumb -> Grid 2 kolom desktop (`2fr : 1fr`):
     - *Kolom kiri:* Kartu `Daftar Pakaian` berisi jumlah barang + daftar item bergaya baris (ikon baju, kode `PAK`, nama, chip `Lingkar` & `Panjang`, harga beli).
     - *Kolom kanan:* Kartu `Informasi Supplier`, Kartu `Ringkasan Pembelian` (kotak total ber-border kiri `brand`), dan Kartu `Informasi Pembayaran` (muncul jika status `Sudah Bayar`).

### 6.6 Halaman Pembayaran Pembelian & Penjualan (`US-06` — `/pembayaran-pembelian`, `/pembayaran-penjualan`)
- **Daftar Pembayaran (`pages/pembayaran-pembelian.blade.php`, `pages/pembayaran-penjualan.blade.php`):**
  - Header + Breadcrumb -> Kartu tabel: Toolbar (Cari kode bayar/transaksi, select `Semua Metode`, DateRange, `Reset`, tombol `Tambah Pembayaran`) -> Tabel (`No`, `Kode Pembayaran`, `Kode Pembelian/Penjualan`, `Tanggal`, `Nominal`, `Metode`, `Aksi ⋮`) -> Pagination.
- **Modal Tambah / Ubah Pembayaran (`#modal-pembayaran`):**
  - Select transaksi (`Pembelian` / `Penjualan` belum bayar) -> area preview tiket tagihan (inisial pihak, kode & tanggal transaksi, pemisah bertakik, `Total Tagihan` dalam `#4A5A2A`) atau kotak putus-putus kosong sebelum dipilih -> input `Nominal Bayar` (`readonly`, terisi otomatis senilai total) -> grid 2 kolom (`Kode Pembayaran` readonly + `Tanggal Bayar`) -> 3 kartu radio `Metode Pembayaran` (`Tunai`, `E-Wallet`, `Bank`) -> footer `Batal` & `Simpan`.
- **Modal Detail / Bukti Pembayaran (`#modal-detail-pembayaran`):**
  - Tampilan struk bertakik (`.takik`) dalam kartu putih: Nominal besar di bagian atas + subjudul kode/tanggal, garis putus-putus, daftar rincian (`Kode Pembayaran`, `Tanggal`, `Metode Pembayaran`, `Nama Supplier/Pelanggan`, `Kode Pembelian/Penjualan`), dan footer bukti pembayaran.
- **Perapian:** Samakan nama toko di kaki bukti pembayaran menjadi `TRISTANTI PRELOVED` (saat ini tertulis `TRISTANTI STORE`).

### 6.7 Halaman Penjualan (`US-05` — `/penjualan*`)
1. **Daftar Penjualan (`pages/penjualan/index.blade.php`):**
   - Pola identik Daftar Pembelian: Cari kode/pelanggan, filter Status, DateRange, `Reset`, tombol `Tambah Penjualan`, tabel (`No`, `Kode` `JUAL`, `Pelanggan`, `Tanggal`, `Total`, `Status`, `Aksi ⋮`), Pagination. Aksi `Ubah` & `Hapus` hanya untuk status `Belum Bayar`.
   - *Perapian:* Perbaiki tombol CTA *empty state* agar mengarah ke `penjualan.create`.
2. **Tambah & Edit Penjualan (`create.blade.php`, `edit.blade.php`):**
   - Tombol kembali (`←`, perbaiki dari link `pembelian.index` ke `penjualan.index`) + Judul + Breadcrumb.
   - *Kartu 1 — Informasi Penjualan:* Grid 4 kolom (`Kode Penjualan` readonly, `Tanggal Penjualan`, `Nama Pelanggan`, `Biaya Ongkir` boleh `Rp0`).
   - *Kartu 2 — Daftar Pakaian:* Tabel pilih pakaian berstatus `Tersedia` (dropdown otomatis menyembunyikan item yang sudah dipilih di baris lain), otomatis mengisi kolom `Kategori`, `Lingkar`, `Panjang`, dan `Harga Beli` (`readonly`), sedangkan `Harga Jual` dapat disesuaikan. Footer kartu: `Tambah Baris` di kiri; ringkasan live `Subtotal`, `Ongkir`, `Total` + tombol `Batal` & `Simpan` di kanan.
3. **Detail Penjualan (`detail.blade.php`):**
   - Header atas: kode `JUAL`, badge status, tanggal, pelanggan di kiri; kelompok tombol aksi `print:hidden` di kanan (`Cetak Nota`, `Download`, dan `Edit` khusus status `Belum Bayar`).
   - Grid 2 kolom desktop (`2fr : 1fr`):
     - *Kolom kiri:* Kartu `Daftar Pakaian` + Kartu `Ringkasan Penjualan` (`Subtotal`, `Ongkos Kirim`, `Total` berwarna hijau bila `Sudah Bayar` atau merah bila `Belum Bayar`).
     - *Kolom kanan:* Kartu `Informasi Pelanggan` (avatar inisial, nama, badge telepon) + Kartu `Alamat Pengiriman`.
   - *Perapian:* Perbaiki tombol kembali (mengarah ke `penjualan.index`), aktifkan rute `Download`, dan tambahkan gaya `@media print` yang menyembunyikan sidebar & header mobile saat mencetak nota.

### 6.8 Halaman Retur (`US-07` — Belum ada tampilan, hanya tabel & model)
Mengikuti pola halaman transaksi yang sudah ada:
1. **Daftar Retur:**
   - Header (`Daftar Retur`) + Breadcrumb -> Kartu tabel: Toolbar (Cari kode retur/penjualan/pelanggan, DateRange, `Reset`, tombol `Tambah Retur`) -> Tabel (`No`, `Kode` `RTR`, `Kode Penjualan`, `Pelanggan`, `Tanggal`, `Total Refund`, `Metode Refund` atau `-` bila Rp0, `Aksi`).
2. **Tambah Retur:**
   - Tombol kembali + Judul + Breadcrumb -> 2 Kartu vertikal:
     - *Kartu 1 — Informasi Retur:* `Kode Retur` (`RTR-...` readonly), `Tanggal Retur`, dan pemilih `Penjualan` (hanya penjualan berstatus `Sudah Bayar` yang masih memiliki item belum diretur). Setelah dipilih, tampilkan ringkasan singkat penjualan asal (nama pelanggan, tanggal, dan metode pembayaran penjualan asal agar owner langsung tahu apakah refund akan bernilai harga jual atau Rp0).
     - *Kartu 2 — Pakaian yang Dikembalikan:* Daftar pakaian pada penjualan tersebut dengan checkbox pilih per barang (item yang sudah pernah diretur ditandai nonaktif `"Sudah diretur"`), info harga jual barang, serta input wajib `Alasan Retur` per pakaian yang dicentang.
     - *Footer Ringkasan:* Hitungan otomatis `Total Refund` (`readonly` — otomatis jumlah harga jual barang terpilih jika penjualan dibayar E-Wallet/Bank, atau `Rp0` jika dibayar Tunai/COD), pilihan `Metode Refund` (3 kartu radio: Tunai, E-Wallet, Bank — atau tidak perlu diisi/nonaktif saat refund `Rp0`), tombol `Batal` & `Simpan`.

### 6.9 Halaman Laporan (`US-08` — Belum ada tampilan)
Mengikuti struktur kartu dan kontrol yang sudah ada:
- **Header Halaman:** Judul `Laporan` + Breadcrumb di kiri; tombol `Cetak` dan `Unduh PDF` (`print:hidden`) di kanan atas.
- **Bilah Kontrol Filter & Pemilihan Laporan (`print:hidden`):**
  - 4 pilihan jenis laporan (`Laba Rugi`, `Pemasukan & Pengeluaran`, `Rekap Jual & Beli`, `Stok Pakaian`) + pemilih rentang tanggal (`components/daterange.blade.php`) + tombol `Reset`.
- **Area Isi Laporan (menyesuaikan laporan aktif, ikut tercetak rapi di kertas putih saat Cetak/PDF):**
  1. **Laba Rugi:** Grid kartu angka penyusun (`Penjualan Lunas (Tanpa Ongkir)`, `Refund`, `Modal Pakaian Terjual`, dan kartu sorotan `Laba Rugi Bersih`). Setiap angka memiliki **penjelasan satu kalimat** dan dapat diklik untuk membuka daftar transaksi penyusunnya. Tampilkan catatan peringatan wajib: *"Angka ini belum termasuk biaya operasional toko (seperti kemasan, internet, dan transport)."*
  2. **Pemasukan & Pengeluaran:** Kartu ringkasan `Total Uang Masuk` (pembayaran penjualan), `Total Uang Keluar` (pembayaran pembelian, refund, ongkir kirim), dan `Selisih Arus Uang` — masing-masing dengan penjelasan satu kalimat & aksi klik rincian — diikuti tabel daftar arus uang masuk dan keluar dalam rentang tanggal.
  3. **Rekap Jual & Beli:** Kartu ringkasan jumlah & total nilai transaksi penjualan dan pembelian (termasuk transaksi `Belum Bayar`) dengan penjelasan satu kalimat & klik rincian, diikuti tabel rekap daftar transaksi dalam periode tersebut.
  4. **Stok Pakaian:** 4 kartu ringkasan (`Pakaian Tersedia`, `Pakaian Terjual`, `Pakaian Diretur`, dan `Total Modal Pakaian Tersedia`) dengan penjelasan satu kalimat & aksi klik untuk melihat daftar pakaian terkait.

---

## 7. Empty State, Loading, dan Pesan Error

### 7.1 Empty State
1. **Tabel belum ada data sama sekali:**
   - Tampil di tengah area tabel (`py-16 text-center max-w-sm mx-auto`): lingkaran ikon `48×48 px` (`bg-brand/10 text-brand`), judul singkat (`Belum ada [entitas]`), 1 kalimat ajakan yang relevan dengan alur bisnis, dan 1 tombol CTA primer (mis. `Tambah Supplier`, `Beli Pakaian` pada Daftar Pakaian, `Tambah Penjualan`).
2. **Hasil pencarian atau filter nihil:**
   - Ikon yang sama + judul (`[Entitas] tidak ditemukan`) + pesan menyebut kata kunci/filter aktif (`Tidak ada hasil untuk "[q]". Coba kata kunci atau rentang tanggal lain.`) + tautan reset berwarna `--color-link` (`Tampilkan semua [entitas]`).
3. **Area preview kosong di formulir:**
   - Kotak ber-border putus-putus (`border-dashed border-stone-300 px-4 py-7 text-center`) berisi instruksi singkat sebelum user memilih data (mis. *"Tagihan akan muncul di sini setelah Anda memilih penjualan."*).
4. **Laporan periode kosong:**
   - Kartu angka menampilkan `Rp0` / `0` secara jujur, sedangkan tabel rincian di bawahnya menampilkan *empty state* informatif (`Belum ada transaksi pada rentang tanggal ini.`).

### 7.2 Loading State
- **Submit halaman/form (Login, Tambah/Edit Pembelian & Penjualan, Retur):**
  - Tombol submit segera berstatus `disabled`, `aria-busy="true"`, label berganti menjadi `"Memproses..."` (Login) atau `"Menyimpan..."`, serta dapat disertai spinner yang menghormati `motion-reduce:animate-none`. Mencegah klik ganda.
- **Submit AJAX di modal (Pembayaran):**
  - Tombol `Simpan` menjadi `disabled` dengan teks `"Menyimpan..."` hingga respons selesai; tidak menutup modal bila validasi gagal.
- **Pemuatan Laporan & Ekspor PDF:**
  - Sesuai target PRD (maksimal 3 detik untuk 10.000 pakaian): tombol `Unduh PDF` / filter tanggal menampilkan status proses (`"Menyiapkan PDF..."` / `disabled`) selama proses pembuatan dokumen agar owner tidak menekan berulang kali.

### 7.3 Pesan Error dan Aturan Penulisan Pesan
- **Prinsip penulisan:** Bahasa Indonesia sehari-hari, lugas, menyebutkan alasan serta cara memperbaikinya (tanpa istilah teknis seperti *SQL constraint*, *422*, *500*, atau nama kolom database).
- **Tipe & penempatan:**
  - *Error tingkat halaman / bisnis (`role="alert"` di atas kartu):*
    - Gagal hapus data yang sudah memiliki transaksi (PRD Temuan Sedang): contoh *"Supplier [Nama] tidak dapat dihapus karena sudah memiliki catatan pembelian."* / *"Pelanggan [Nama] tidak dapat dihapus karena sudah memiliki catatan penjualan."*
    - Akses/ubah transaksi yang sudah dibayar (PRD Temuan Tinggi): *"Transaksi yang sudah dibayar tidak dapat diubah atau dihapus. Hapus pembayarannya terlebih dahulu."*
    - Penjualan barang tidak tersedia (PRD Temuan Kritis): *"Pakaian [Kode/Nama] sudah terjual dan tidak dapat dimasukkan ke penjualan."*
    - Penguncian login (PRD US-01): *"Terlalu banyak percobaan masuk yang gagal. Silakan tunggu [X] menit sebelum mencoba lagi."*
  - *Error tingkat field (di bawah input terkait + fokus otomatis ke field invalid pertama):*
    - Kredensial salah: *"Email atau password salah."*
    - Telepon ganda (PRD US-02): *"Nomor telepon sudah dipakai oleh supplier/pelanggan lain."*
    - Validasi kosong/angka/harga: *"Nama wajib diisi."*, *"Harga jual harus lebih besar dari Harga Beli."*, *"Tambahkan minimal satu pakaian."*
    - Kegagalan jaringan/tak terduga di modal: *"Terjadi kesalahan saat menyimpan, silakan coba lagi."*

---

## 8. Aturan Aksesibilitas (Kontras, Ukuran Tap Target)

### 8.1 Kontras Warna (Target WCAG 2.1 Level AA — diprioritaskan tinggi sesuai A4)
1. **Rasio kontras teks minimal `4,5:1`** untuk seluruh teks di bawah 24 px, dan minimal **`3:1`** untuk teks besar (`≥ 24px` reguler atau `≥ 19px` tebal).
2. **Kontras terverifikasi yang dipertahankan:**
   - `#FFFFFF` di atas `#4A5A2A` (`brand`): **7,53:1**
   - `#FFFFFF` di atas `#3C4923` (`brand-hover`): **9,68:1**
   - `#1C1917` (`stone-900`) di atas `#FFFFFF`: **17,49:1**
   - `#44403B` (`stone-700`) di atas `#FFFFFF`: **10,28:1**
   - `#57534D` (`stone-600`) di atas `#FFFFFF`: **7,64:1**
   - `#7B3306` (`amber-900` link) di atas `#FFFFFF`: **9,06:1**
   - Teks status: `#007A55` di `#ECFDF5` (**5,09:1**), `#1447E6` di `#EFF6FF` (**6,28:1**), `#C10007` di `#FEF2F2` (**5,87:1**), `#973C00` di `#FFFBEB` (**6,84:1**).
3. **Aturan perbaikan kontras dari kode existing:**
   - **Larang `stone-400` (`#A6A09B`) untuk teks atau placeholder:** Kontrasnya di atas putih hanya **2,59:1** (gagal AA). Ganti seluruh placeholder dan label sekunder ke minimal `stone-500` (`#79716B`, **4,79:1**) atau `stone-600` (`#57534D`, **7,64:1**).
   - **Naikkan teks input `readonly` di atas `stone-100` (`#F5F5F4`):** `#79716B` di atas `#F5F5F4` hanya **4,39:1** (sedikit di bawah 4,5:1). Wajib memakai minimal `#57534D` (`stone-600`) atau `#44403B` (`stone-700`, **9,43:1**).
   - **Pertegas batas komponen interaktif (WCAG 1.4.11 minimal 3:1):** Border `stone-300` (`#D6D3D1`) di atas putih hanya **1,49:1**. Input, select, checkbox, dan tombol sekunder harus memakai border `stone-500` (`#79716B`, **4,79:1**, seperti di halaman Login) atau minimal `stone-400` untuk kontainer tidak aktif.

### 8.2 Ukuran Target Klik / Tap Target
- **Standar target utama (mengikuti `sidebar.blade.php` & `login.blade.php`):** Tinggi minimal **`48px`** (`min-h-12`) untuk menu navigasi, tombol utama/sekunder halaman, input utama, dan kontrol aksi penting.
- **Batas minimum mutlak elemen interaktif:** **`44 × 44 px`** (`min-h-11 min-w-11`), dengan jarak aman minimal `8px` antar-tombol bersebelahan.
- **Perbaikan ukuran target dari kode existing:**
  - Tombol menu titik tiga tabel (`⋮`): naikkan dari `32×32 px` (`h-8 w-8`) menjadi `44×44 px` (`h-11 w-11`).
  - Tombol hapus baris pada tabel input Pembelian/Penjualan: naikkan dari `36×36 px` (`h-9 w-9`) menjadi `44×44 px` (`h-11 w-11`).
  - Tombol pagination (`Sebelumnya`, nomor halaman, `Berikutnya`): naikkan dari tinggi `36px` (`h-9`) menjadi `44px` (`h-11 min-w-[2.75rem]`).
  - Tombol tutup modal (`×`) dan tombol kembali (`←`): naikkan ke `44×44 px` (`h-11 w-11`).
  - Sel tanggal pada *daterange picker*: naikkan dari `32×32 px` (`h-8 w-8`) menjadi minimal `36×36 px` – `40×40 px` dengan tombol `Batal`/`Terapkan` tinggi minimal `44px`.

### 8.3 Aksesibilitas Non-Visual, Keyboard, dan Cetak
- **Fokus keyboard konsisten:** Semua elemen fokus wajib memakai `focus-visible:ring-4 focus-visible:ring-brand/40` (seragam dengan Login & Sidebar) tanpa `outline-none` yang menghilangkan indikator fokus.
- **Atribut ARIA & navigasi:** Pertahankan skip-link `"Lewati ke konten utama"`, `aria-invalid="true"` + `aria-describedby` untuk error input, `inert` pada konten utama saat sidebar drawer mobile terbuka, tombol `Enter` antar-sel pada form Pembelian, `Escape` untuk menutup semua overlay, dan `motion-reduce:transition-none` / `motion-reduce:animate-none`.
- **Mode Cetak (`@media print`):** Sidebar (`components/sidebar.blade.php`), header mobile, dan seluruh bilah tombol/filter wajib diberi `print:hidden` agar hanya nota penjualan atau laporan yang tercetak bersih di kertas putih.

---

## 9. Yang Boleh dan Tidak Boleh Dilakukan

### Yang Boleh Dilakukan (Do's)
- **Pertahankan struktur & palet existing:** Gunakan basis warna `#4A5A2A`, `stone`, latar `#F0F0F0`, kartu putih `rounded-xl`, dan shell sidebar yang sudah familier bagi pengguna.
- **Seragamkan kenyamanan baca ke standar tertinggi di kode:** Samakan seluruh halaman CRUD dan laporan dengan standar keterbacaan Login/Sidebar (`16px–18px`, target `44–48px`, kontras tinggi).
- **Pakai bahasa Indonesia sehari-hari yang jelas:** Gunakan istilah seperti *"Uang masuk"*, *"Uang keluar"*, *"Modal pakaian tersedia"*, *"Tagihan belum dibayar"*, dan sertakan penjelasan 1 kalimat di laporan.
- **Tampilkan perlindungan aturan bisnis secara visual:** Buat kode otomatis, harga beli di penjualan, dan nominal pembayaran selalu `readonly`; tampilkan alasan jelas jika aksi edit/hapus diblokir oleh status transaksi.
- **Gunakan penanda ganda pada status & error:** Selalu kombinasikan warna, ikon/dot, dan teks label yang jelas.

### Yang Tidak Boleh Dilakukan (Don'ts)
- **Jangan menambah halaman, fitur, atau komponen di luar PRD:** Dilarang membuat katalog publik, toko online, keranjang, akun pelanggan, multi-user/role, integrasi kurir/input resi, payment gateway, dark mode, foto produk, ekspor Excel (v2.0), atau biaya operasional toko.
- **Jangan memakai istilah akuntansi rumit:** Hindari jurnal umum, debit/kredit, buku besar, neraca, atau pajak yang bertentangan dengan Non-goals PRD.
- **Jangan mempertahankan elemen di luar PRD tanpa konfirmasi:** Hindari membiarkan rute kosong (`Pengaturan`, `Lupa password?`) aktif seolah-olah fitur tersedia.
- **Jangan memakai teks kecil atau kontras rendah:** Hindari font `< 12px` (seperti `11px` di kalender) serta teks berwarna `stone-400` di atas putih atau `stone-500` di atas `stone-100`.
- **Jangan membiarkan penamaan inkonsisten atau link putus:** Pastikan tidak ada lagi label `"TRISTANTI STORE"` di struk pembayaran, link kembali ke `pembelian.index` di halaman penjualan, atau tombol empty state yang membuka modal fiktif.

---

## 10. Pertanyaan Terbuka

Poin-poin berikut masih ambigu antara PRD, kode yang sudah ada, dan kebutuhan implementasi halaman baru sehingga perlu diputuskan bersama owner sebelum implementasi UI final:

1. **Pembersihan elemen di luar PRD (`Pengaturan` & `Lupa password?`):**
   Di `sidebar.blade.php` terdapat menu `Pengaturan` (`route('pengaturan.index')`), dan di `login.blade.php` terdapat tautan `Lupa password?` (`Route::has('password.request')`). Keduanya tidak tercantum di PRD (karena aplikasi lokal satu akun owner tanpa integrasi luar). Apakah keduanya dihapus permanen dari tampilan?
2. **Nama resmi toko di seluruh tampilan & bukti cetak:**
   Layout utama dan Login memakai **`TRISTANTI PRELOVED`**, sedangkan footer bukti pembayaran (`pembayaran-pembelian.blade.php` & `pembayaran-penjualan.blade.php`) tertulis **`TRISTANTI STORE`**. Mana nama resmi yang dipakai di semua layar, nota cetak, dan PDF laporan?
3. **Kelengkapan kolom alamat Pelanggan (`US-02`):**
   Tabel data PRD menulis ringkas `"alamat atau kota"`, sedangkan kode saat ini (`pelanggan.blade.php` dan `penjualan/detail.blade.php`) memiliki 6 kolom alamat terpisah (`Provinsi`, `Kota/Kabupaten`, `Kecamatan`, `Kelurahan`, `Alamat`, `Kode Pos`). Apakah keenam kolom tersebut tetap dipertahankan untuk keperluan pengiriman, atau ingin disederhanakan?
4. **Pemuatan font `Instrument Sans` di server toko offline:**
   `resources/css/app.css` mendeklarasikan `'Instrument Sans'`, namun server toko dijalankan lokal tanpa internet (`PRD Bagian 4`) dan aset font belum dibundel di proyek. Apakah font `Instrument Sans` akan dibundel lokal bersama Vite, atau cukup memakai font bawaan sistem (`system-ui` / `sans-serif`)?
5. **Detail rancangan halaman Retur (`US-07` — halaman belum ada):**
   - Apakah form `Tambah Retur` lebih nyaman dibuat sebagai halaman penuh (seperti Tambah Pembelian/Penjualan) atau modal (seperti Tambah Pembayaran)?
   - Apakah data retur yang sudah disimpan bersifat final (hanya bisa dilihat), atau boleh dihapus/diubah bila ada salah ketik alasan/item?
   - Pada penjualan yang dibayar `Tunai` (PRD: refund `Rp0`, metode refund boleh kosong), bagaimana sebaiknya tampilan `Metode Refund` di form dan tabel: disembunyikan / otomatis terisi tanda `-`?
   - Apakah retur memerlukan halaman/modal `Detail Retur` dan tombol cetak bukti retur seperti penjualan?
6. **Detail rancangan halaman Laporan (`US-08` — halaman belum ada):**
   - Apakah 4 jenis laporan (`Laba Rugi`, `Pemasukan & Pengeluaran`, `Rekap Jual & Beli`, `Stok Pakaian`) diletakkan dalam **1 halaman `Laporan` dengan 4 tab**, atau dipisah menjadi 4 sub-menu di sidebar?
   - Ketika owner mengklik angka ringkasan untuk melihat transaksi penyusunnya (*drill-down*), pola mana yang paling disukai: **modal daftar transaksi**, **panel laci samping (*drawer*)**, atau **bagian rincian yang mengembang di bawah angka**?
   - Untuk laporan `Stok Pakaian`, apakah filter rentang tanggal memengaruhi hitungan stok (mis. jumlah masuk/terjual dalam periode itu) atau selalu menampilkan kondisi stok terkini?
7. **Detail interaksi Dashboard (`US-09` — baru sapaan):**
   - Apakah 6 kartu ringkasan bulan ini di Dashboard berfungsi hanya sebagai pintasan ke halaman/laporan terkait, atau juga harus bisa diklik untuk membuka daftar transaksi penyusun seperti di US-08?
   - Pada bagian tindak lanjut `Tagihan Belum Dibayar`, apakah owner lebih suka melihat **1 daftar gabungan** (pembelian + penjualan) atau **2 blok terpisah** (`Tagihan ke Supplier` dan `Tagihan Pelanggan`)?
8. **Ukuran kertas cetak nota & PDF (`US-05` & `US-08`):**
   Untuk fitur `Cetak Nota` dan `Download` pada Detail Penjualan, printer dan ukuran kertas apa yang dipakai di toko (kertas standar A4/A5 atau printer struk termal 58/80 mm)? Dan apakah tampilan file unduhan (`Download`) nota harus identik dengan versi cetak browser (`window.print()`)?
9. **Pola dialog konfirmasi `Hapus` & pemeliharaan state error modal:**
   Apakah konfirmasi hapus tetap memakai dialog bawaan browser (`window.confirm()`) seperti di kode saat ini, atau diganti modal `<dialog>` kustom agar ukuran teks 16–18 px dan tampilannya seragam dengan seluruh aplikasi?
