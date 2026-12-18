# PetCare: POS, Klinik, Grooming & Pet Hotel Management System

Sistem informasi manajemen terpadu untuk pet shop, klinik dokter hewan, salon grooming, dan pet hotel (*boarding*), lengkap dengan website publik dan Portal Mandiri Pelanggan (*mobile-first*). Dibangun dengan **Native PHP (OOP Model + Page Controller)**, MySQL/MariaDB (PDO), transaksi ACID, serta kontrol akses berbasis peran (RBAC).

---

## Teknologi & Lingkungan Pengembangan

| Komponen | Spesifikasi | Keterangan |
| :--- | :--- | :--- |
| **Bahasa** | PHP >= 8.0, JavaScript (ES6+), HTML5, CSS3 | Backend native tanpa overhead framework |
| **Database** | MySQL 8.x / MariaDB (InnoDB, `utf8mb4`), PDO | Prepared statements dan transaksi ACID |
| **Arsitektur** | OOP Model + Page Controller | Query di `models/`, tampilan dan alur di root serta `portal/` |
| **Antarmuka** | CSS3 Custom Properties, Responsive Grid/Flexbox | Tema dinamis via `assets/css/dynamic.php` |
| **Tipografi & Ikon** | Jost, Plus Jakarta Sans, JetBrains Mono, Bootstrap Icons, SVG inline | Konsisten antara halaman publik, POS, dan portal |
| **Cetak Struk** | `assets/css/print.css` | Dukungan kertas thermal kasir 58mm dan 80mm |
| **Deployment** | Apache (Laragon/XAMPP), Docker, Railway | Installer otomatis `install.php` dan deteksi `BASE_URL` dinamis |

---

## Fitur Utama

### 1. Website Publik & Informasi Layanan
- **Landing Page (`index.php`):** Ringkasan layanan PetCare, bagian *Keunggulan PetCare*, deretan merek partner, *Berita Terbaru*, serta pencarian instan publik (`<dialog>`).
- **Halaman Layanan Terpisah:**
  - `layanan_kami.php`: showcase 5 tab (*Salon & Spa Bulu*, *Kamar Inap Hotel*, *Dokter & Vaksinasi*, *Kustomisasi Profil Anabul*, dan *Pantau Live Tracker*).
  - `layanan.php`: daftar pilihan layanan favorit dengan harga langsung dari database.
  - `tentang.php`: profil PetCare dan bagian *Alasan Memilih Kami*.
- **Berita & Edukasi (`berita.php`, `berita_detail.php`, `config/news_data.php`):** Daftar artikel perawatan anabul dengan filter kategori, urutan, pencarian `?q=`, pagination, dan halaman detail per slug.

### 2. Kasir Point of Sale (POS) Hibrida
- **Transaksi Gabungan (`penjualan.php`):** Barang fisik (`retail`, `repack`) dan jasa (`jasa`, `kandang`) dalam satu faktur.
- **Potong Stok Otomatis:** Pembaruan stok gudang saat transaksi tersimpan.
- **Cetak Struk Thermal (`struk.php`):** Format 58mm/80mm lengkap nomor antrean pengambilan.

### 3. Klinik Dokter Hewan & Rekam Medis (`perawatan_dokter.php`)
- Antrean pasien dokter, pencatatan keluhan, diagnosa, tindakan terapi, resep obat, berat badan, suhu tubuh, dan biaya pemeriksaan.
- Tampilan foto avatar anabul sesuai spesies/ras dan peringatan alergi nyata.
- Integrasi status penyelesaian pemeriksaan ke kasir (`id_penjualan`).

### 4. Antrean Grooming & Keselamatan Anabul (`antrean_grooming.php`)
- Kanban 5 tahap: `Antre` -> `Mandi` -> `Pengeringan` -> `Siap Ambil` -> `Selesai`.
- Peringatan alergi dan catatan kebiasaan tampil kontras untuk mencegah kesalahan penanganan.

### 5. Pet Hotel (*Boarding*) & Denda Overstay (`booking_inap.php`, `kandang.php`)
- Manajemen unit kamar (`Small`, `Medium`, `Large`, `VIP`) dan status ketersediaan real-time.
- Pilihan pakan mandiri atau disediakan klinik (+Rp 20.000/hari).
- Perhitungan durasi, DP, serta denda overstay per jam otomatis saat check-out (`Inap::calculateBill()`).

### 6. Konversi Repack Pakan & Stok (`repack.php`, `stok.php`)
- Pemecahan stok pakan karung besar menjadi kemasan eceran (contoh: 500g, 1kg).
- Perhitungan otomatis selisih susut gram (*shrinkage*) dan pencatatan audit pada tabel `log_repack`.
- Monitoring stok menipis dan koreksi opname fisik gudang.

### 7. Pengadaan, Vendor, Pelanggan & Laporan
- **Master Pelanggan & Anabul (`customer.php`):** Pencarian pelanggan/anabul (`GET ?q=`), edit data hewan, dan avatar otomatis per spesies/ras.
- **Vendor & Pembelian (`vendor.php`, `pembelian.php`):** Manajemen pemasok (termasuk `alamat` & `email`), barang masuk, serta laporan (`laporan_pembelian.php`, `laporan_penjualan.php`).
- **Pengguna & Pengaturan (`users.php`, `pengaturan.php`):** Kelola akun staf (`admin`, `kasir`) dan konfigurasi toko/tema.

### 8. Portal Mandiri Pelanggan (`portal/`)
- **Beranda & Shell (`index.php`, `layout_shell.php`):** Navigasi bawah *mobile-first*, ikon lonceng notifikasi, dan menu akun.
- **Manajemen & Detail Anabul (`my_pets.php`, `pet_detail.php`):** Tambah/edit profil anabul, catatan alergi, jadwal aktif, dan riwayat vaksin/medis dengan proteksi kepemilikan akun (`id_customer`).
- **Booking Layanan (`booking.php`, `booking_berhasil.php`):** Pemesanan online Pet Hotel, Grooming, dan Konsultasi Dokter dengan redirect PRG ke halaman konfirmasi kode booking (`BK-HTL/GRM/DOK`).
- **Pembayaran (`pembayaran.php`):** Ringkasan tagihan riil dari database dan pilihan metode (`QRIS`, `Virtual Account`, `Bayar di Klinik`, `QRIS Kedaluwarsa`, serta status `Lunas`). **Catatan:** QRIS dan Virtual Account saat ini berupa **pratinjau demo UI** (belum terhubung payment gateway); pembayaran resmi diproses di kasir klinik.
- **Live Tracker (`track.php`):** Pantau progres grooming secara langsung.
- **Notifikasi (`notifikasi.php`):** Aktivitas layanan *Terbaru* dan *Sebelumnya* dengan tombol *Tandai Dibaca* (CSRF-protected).
- **Profil & Akun (`profil.php`):** Statistik anabul/jadwal/riwayat, edit data kontak pelanggan (`Customer::update()`), dan info klinik.
- **Riwayat & Struk (`riwayat.php`):** Tab riwayat booking (dengan tautan bayar/detail) dan arsip struk lunas.

---

## Struktur Database (`petcare_db`)

Skema `database/petcare_schema.sql` terdiri dari 16 tabel InnoDB:

1. `users`: Akun staf internal (`admin`, `kasir`).
2. `customer`: Profil pemilik anabul dan akun login portal.
3. `hewan_peliharaan`: Profil anabul, spesies, ras, berat badan, alergi, dan kebiasaan.
4. `kandang`: Master kamar pet hotel (`Small`, `Medium`, `Large`, `VIP`), tarif per malam, dan status ketersediaan.
5. `kategori_barang`: Klasifikasi produk dan layanan.
6. `barang`: Katalog item (`retail`, `repack`, `jasa`, `kandang`), harga beli/jual, stok, dan berat gram.
7. `penjualan`: Header transaksi kasir POS.
8. `detail_penjualan`: Rincian item penjualan.
9. `reservasi_inap`: Booking dan check-in/out pet hotel, DP, opsi pakan, denda overstay.
10. `antrean_grooming`: Antrean salon 5 tahap dan catatan kondisi.
11. `log_repack`: Log audit konversi karung ke eceran dan susut gram.
12. `vendor`: Data pemasok (`alamat` dan `email` didukung).
13. `pembelian`: Header pengadaan stok masuk.
14. `detail_pembelian`: Rincian barang masuk dan harga modal.
15. `pengaturan`: Konfigurasi key-value toko, tarif overstay, dan token warna UI.
16. `pemeriksaan_dokter`: Rekam medis, diagnosa, terapi, resep obat, biaya, dan tautan faktur `id_penjualan`.

---

## Struktur Direktori Proyek

```text
petcareV2/
├── assets/
│   ├── css/                  # landing.css, style.css, portal.css, print.css, dynamic.php
│   ├── js/                   # Script kasir POS dan live tracker
│   └── images/               # Foto layanan, berita, ikon 3D, avatar anabul, logo brand
├── config/
│   ├── config.php            # Konstanta, guard auth, CSRF, helper & autoloader
│   ├── database.php          # Koneksi PDO (env / Railway URL / lokal)
│   └── news_data.php         # Sumber data artikel berita perawatan hewan
├── database/
│   ├── petcare_schema.sql    # Skema utama 16 tabel & seed data
│   └── railway_schema.sql    # Skema penyesuaian cloud Railway
├── models/                   # 14 model OOP (Barang, Customer, Grooming, Hewan, Inap,
│                             # Kandang, KategoriBarang, Pembelian, PemeriksaanDokter,
│                             # Pengaturan, Penjualan, Repack, User, Vendor)
├── portal/
│   ├── index.php             # Beranda portal pelanggan
│   ├── layout_shell.php      # Header, bottom nav, dan sheet akun bersama
│   ├── my_pets.php           # Daftar & tambah/edit anabul
│   ├── pet_detail.php        # Detail anabul, jadwal aktif, dan rekam medis
│   ├── booking.php           # Form booking Hotel, Grooming, dan Dokter
│   ├── booking_berhasil.php  # Halaman konfirmasi booking (PRG)
│   ├── pembayaran.php        # Checkout & state QRIS/VA (demo), Bayar di Klinik, Lunas
│   ├── track.php             # Pelacak status grooming live
│   ├── notifikasi.php        # Notifikasi aktivitas layanan
│   ├── profil.php            # Ringkasan akun & edit data kontak
│   └── riwayat.php           # Riwayat booking & arsip struk lunas
├── index.php                 # Landing page publik
├── layanan.php               # Halaman pilihan layanan favorit
├── layanan_kami.php          # Halaman showcase 5 tab layanan
├── berita.php                # Indeks artikel berita & filter
├── berita_detail.php         # Detail artikel berita per slug
├── tentang.php               # Halaman Tentang Kami
├── dashboard.php             # Dasbor analitik staf
├── penjualan.php             # Kasir POS hibrida
├── perawatan_dokter.php      # Rekam medis & antrean dokter hewan
├── antrean_grooming.php      # Kanban pengerjaan salon grooming
├── booking_inap.php          # Front-desk pet hotel & check-out
├── customer.php              # Master pelanggan & anabul (+ pencarian)
├── repack.php                # Konversi pakan karung ke eceran
├── stok.php                  # Monitoring & opname stok
├── barang.php                # Master produk & layanan
├── kandang.php               # Master kamar pet hotel
├── kategori.php              # Master kategori produk
├── pembelian.php             # Pengadaan stok masuk
├── vendor.php                # Master pemasok
├── laporan_penjualan.php     # Laporan omzet penjualan
├── laporan_pembelian.php     # Laporan pengadaan
├── users.php                 # Manajemen akun staf
├── pengaturan.php            # Pengaturan sistem & tema
├── struk.php                 # Cetak nota thermal & tiket pengambilan
├── api_global_search.php     # Endpoint pencarian global dashboard staf
├── login.php / logout.php    # Autentikasi terpadu (staf & pelanggan)
├── unauthorized.php          # Halaman akses ditolak (RBAC)
└── install.php               # Skrip instalasi database otomatis
```

---

## Panduan Instalasi Lokal

### Persyaratan
- Apache (Laragon / XAMPP) atau Docker
- PHP >= 8.0 dengan ekstensi `pdo_mysql`
- MySQL 5.7+ / 8.x atau MariaDB 10.3+

### Langkah
1. Letakkan proyek di root web server lokal (contoh: `C:/laragon/www/petcareV2`).
2. Jalankan Apache dan MySQL.
3. Buka installer otomatis di browser:
   ```text
   http://localhost:8081/petcareV2/install.php
   ```
   *(Sesuaikan port/nama folder dengan konfigurasi web server lokal Anda.)*
4. Akses halaman aplikasi:
   - **Website Publik:** `http://localhost:8081/petcareV2/`
   - **Login Staf & Pelanggan:** `http://localhost:8081/petcareV2/login.php`
   - **Portal Pelanggan:** `http://localhost:8081/petcareV2/portal/index.php`

---

## Akun Demo Pengujian

### Staf Toko Internal (`login.php`)
| Role | Username | Password | Akses |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `password` | Akses penuh master data, laporan, pengaturan, repack, dan user |
| **Kasir** | `kasir1` | `password` | Transaksi POS, grooming, pet hotel, dan pelanggan |

### Pelanggan Mandiri (`login.php` -> Portal)
| Nama | Telepon | Password | Anabul Demo |
| :--- | :--- | :--- | :--- |
| **Ahmad Fauzi** | `081234567890` | `password` | Milo (Kucing Persia), Bobby (Anjing Poodle) |
| **Jessica Tan** | `085678901234` | `password` | Cleo (Kucing British Shorthair) |
