# SiBata
### Sistem Informasi Penjualan Batu Bata Merah

SiBata merupakan aplikasi berbasis web yang dikembangkan untuk membantu proses pengelolaan penjualan batu bata merah secara terkomputerisasi. Sistem ini dirancang untuk mempermudah pengelolaan produk, kategori, stok barang, pelanggan, transaksi penjualan, serta pemantauan laporan penjualan.

Aplikasi ini dikembangkan sebagai proyek mata kuliah **Sistem Informasi Terapan (MK54)**, Fakultas Teknologi Informasi, Universitas Merdeka Malang.

---

## 1. Informasi Proyek

| Informasi | Keterangan |
|---|---|
| Nama Aplikasi | SiBata |
| Kepanjangan | Sistem Informasi Penjualan Batu Bata Merah |
| Jenis Aplikasi | Sistem Informasi Berbasis Web |
| Mata Kuliah | Sistem Informasi Terapan (MK54) |
| Bahasa Pemrograman | PHP |
| Database | MySQL |
| Antarmuka | HTML, CSS, JavaScript |
| Web Server | Apache |
| Hosting | Shared Hosting / cPanel |
| Repository | GitHub |
| Status | Pengembangan dan pengujian akhir |

## 2. Latar Belakang

Proses penjualan dan pengelolaan persediaan barang membutuhkan pencatatan yang terstruktur agar informasi produk, stok, pelanggan, dan transaksi dapat dikelola dengan baik.

Pengelolaan secara manual berpotensi menimbulkan kesalahan pencatatan, kesulitan dalam memantau persediaan, serta keterlambatan dalam memperoleh informasi penjualan.

Oleh karena itu, SiBata dikembangkan sebagai solusi berbasis web untuk membantu proses pengelolaan penjualan batu bata merah melalui satu sistem terintegrasi.

## 3. Tujuan Pengembangan

- Membantu pengelolaan data produk dan kategori.
- Mempermudah pemantauan persediaan atau stok barang.
- Mengelola data pelanggan.
- Mempermudah pencatatan transaksi penjualan.
- Menyediakan informasi dan laporan penjualan.
- Mengurangi risiko kesalahan pencatatan manual.
- Menyediakan sistem yang dapat diakses melalui browser.

## 4. Fitur Sistem

Fitur yang disediakan dalam aplikasi SiBata meliputi:

### A. Modul Admin
- Login dan autentikasi pengguna.
- Pengelolaan data produk.
- Pengelolaan kategori produk.
- Pengelolaan data pelanggan.
- Pengelolaan data pengguna.
- Pengelolaan dan pemantauan transaksi.
- Pengelolaan persediaan barang.
- Pemantauan laporan penjualan.

### B. Modul Petugas
- Login sesuai hak akses.
- Mengakses fungsi operasional penjualan sesuai kewenangan.
- Mengelola transaksi sesuai hak akses.
- Melihat informasi produk dan stok.

### C. Modul Pelanggan
- Registrasi akun pelanggan.
- Login pelanggan.
- Melihat katalog produk.
- Memilih produk.
- Mengelola keranjang belanja.
- Melakukan pemesanan melalui sistem.

**Catatan:** Ketersediaan setiap fitur dan batas hak akses harus disesuaikan dengan implementasi terakhir pada source code.

## 5. Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| PHP | Pemrosesan backend dan logika aplikasi |
| MySQL | Penyimpanan data sistem |
| HTML | Struktur halaman web |
| CSS | Pengaturan tampilan antarmuka |
| JavaScript | Interaksi pada halaman web |
| Apache | Web server |
| PDO | Koneksi dan interaksi PHP dengan database |
| cPanel | Pengelolaan hosting |
| GitHub | Penyimpanan dan pengelolaan source code |

## 6. Arsitektur Sistem

SiBata menggunakan arsitektur aplikasi web dengan pola interaksi antara pengguna, antarmuka, backend PHP, dan database MySQL.

Alur umum sistem:

1. Pengguna mengakses aplikasi melalui browser.
2. Pengguna melakukan login atau membuka halaman katalog.
3. Sistem memproses permintaan melalui file PHP.
4. Backend melakukan validasi data dan hak akses.
5. Backend berinteraksi dengan database MySQL menggunakan PDO.
6. Database mengembalikan hasil pemrosesan.
7. Sistem menampilkan hasil kepada pengguna melalui antarmuka web.

## 7. Struktur Direktori

Struktur utama source code SiBata:

```text
SiBata/
│
├── admin/
│   └── Modul dan halaman administrasi
│
├── app/
│   └── Logika dan proses aplikasi
│
├── config/
│   └── Konfigurasi aplikasi
│
├── database/
│   └── File SQL database
│
├── includes/
│   └── Komponen yang digunakan bersama
│
├── petugas/
│   └── Modul operasional petugas
│
├── toko/
│   └── Modul katalog dan pelanggan
│
├── index.php
├── login.php
├── logout.php
├── .htaccess
└── README.md
```

Keterangan: struktur di atas merupakan gambaran direktori utama. Isi dan nama file dapat berbeda mengikuti versi source code terakhir.

## 8. Persyaratan Sistem

Untuk menjalankan aplikasi secara lokal, diperlukan:

- PHP 8.x atau versi yang kompatibel dengan source code.
- MySQL atau MariaDB.
- Apache Web Server.
- XAMPP, Laragon, atau lingkungan server sejenis.
- Browser modern seperti Google Chrome atau Mozilla Firefox.

Versi PHP dan ekstensi yang dibutuhkan perlu disesuaikan dengan konfigurasi hosting dan source code aktual.

## 9. Instalasi dan Konfigurasi

### A. Clone Repository

```bash
git clone https://github.com/lianiotha14/Sibata.git
```

Masuk ke direktori proyek:

```bash
cd Sibata
```

### B. Persiapan Database

1. Jalankan Apache dan MySQL.
2. Buka phpMyAdmin.
3. Buat database dengan nama `db_sibata`.
4. Pilih database tersebut.
5. Import file SQL utama yang tersedia di direktori `database/`.
6. Pastikan tabel berhasil dibuat.

Gunakan file SQL utama yang sudah diverifikasi sebagai skema final. Hindari mengimpor file skema tambahan yang menduplikasi tabel.

### C. Konfigurasi Database

Sesuaikan konfigurasi koneksi database dengan lingkungan masing-masing.

Contoh konfigurasi:

```php
<?php
$host = 'localhost';
$db   = 'db_sibata';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$pdo = new PDO(
    "mysql:host=$host;dbname=$db;charset=$charset",
    $user,
    $pass,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);
```

Simpan konfigurasi lokal pada file yang digunakan aplikasi, misalnya `config/database.php`.

**Penting:** jangan mengunggah file konfigurasi database yang berisi username, password, atau kredensial hosting ke repository publik. Gunakan file contoh konfigurasi tanpa kredensial asli.

### D. Menjalankan Aplikasi

1. Letakkan folder proyek di direktori web server lokal.
2. Pastikan konfigurasi database sudah benar.
3. Jalankan Apache dan MySQL.
4. Buka browser.
5. Akses alamat lokal sesuai lokasi folder aplikasi.

Contoh:

```text
http://localhost/SiBata/
```

## 10. Database

Database SiBata digunakan untuk menyimpan informasi yang berkaitan dengan proses penjualan dan pengelolaan barang.

Tabel utama yang terdapat dalam rancangan database:

| Nama Tabel | Fungsi |
|---|---|
| pengguna | Menyimpan data pengguna sistem |
| kategori | Menyimpan kategori produk |
| pelanggan | Menyimpan data pelanggan |
| produk | Menyimpan informasi produk dan stok |
| penjualan | Menyimpan data transaksi penjualan |
| detail_penjualan | Menyimpan rincian produk dalam transaksi |
| stok_log | Mencatat perubahan stok |
| akun_pelanggan | Menyimpan akun pelanggan |
| pesanan | Menyimpan data pesanan pelanggan |
| detail_pesanan | Menyimpan rincian produk pesanan |

Hubungan antartabel mengikuti rancangan database dan foreign key yang diterapkan pada file SQL final.

## 11. Pengujian Sistem

Pengujian dilakukan untuk memastikan fungsi sistem berjalan sesuai kebutuhan.

Beberapa skenario pengujian yang perlu dilakukan:

| No. | Skenario | Hasil yang Diharapkan |
|---|---|---|
| 1 | Login pengguna | Sistem memvalidasi akun dan hak akses |
| 2 | Menambahkan produk | Data produk tersimpan |
| 3 | Mengubah produk | Perubahan data tersimpan |
| 4 | Menghapus produk | Data terhapus sesuai ketentuan |
| 5 | Melihat katalog | Produk ditampilkan |
| 6 | Menambahkan produk ke keranjang | Produk masuk ke keranjang |
| 7 | Melakukan pemesanan | Data pesanan tersimpan |
| 8 | Memproses transaksi | Transaksi tercatat |
| 9 | Memperbarui stok | Jumlah stok berubah sesuai transaksi |
| 10 | Membuka laporan | Informasi laporan ditampilkan |

Hasil aktual setiap pengujian, status berhasil/gagal, tanggal pengujian, dan bukti tangkapan layar dicatat dalam dokumen pengujian terpisah.

## 12. Keamanan Sistem

Beberapa aspek keamanan yang perlu diperhatikan dalam pengembangan SiBata:

- Autentikasi pengguna melalui proses login.
- Pembatasan akses berdasarkan hak akses pengguna.
- Penggunaan PDO dan prepared statements untuk interaksi database.
- Validasi input pengguna.
- Pengelolaan sesi pengguna.
- Penyimpanan password menggunakan mekanisme hashing.
- Pemisahan konfigurasi database dari source code publik.

## 13. Batasan Sistem

Batasan aplikasi disesuaikan dengan fitur yang telah berhasil diimplementasikan dan diuji. Pengembangan lanjutan dapat mencakup peningkatan keamanan, penyempurnaan antarmuka, pengembangan laporan, serta penambahan fitur operasional sesuai kebutuhan pengguna.

## 14. Akses Aplikasi

**Website:** https://sibata.sam6j2.my.id

**Repository GitHub:** https://github.com/lianiotha14/Sibata

Aplikasi dapat diakses melalui browser selama layanan hosting dan domain aktif.

## 15. Dokumentasi Proyek

Dokumentasi pendukung proyek disiapkan dalam paket serah-terima, meliputi:

- Laporan akhir proyek.
- Dokumentasi teknis sistem.
- Panduan penggunaan aplikasi.
- ERD (Entity Relationship Diagram).
- File SQL database.
- Dokumentasi pengujian.
- Rekaman demonstrasi aplikasi.

Dokumen dan bukti yang belum tersedia akan dilengkapi pada paket serah-terima final.

## 16. Tim Pengembang

Proyek ini dikerjakan secara berkelompok sebagai bagian dari mata kuliah Sistem Informasi Terapan (MK54), Fakultas Teknologi Informasi, Universitas Merdeka Malang.

Nama anggota dan NIM dicantumkan sesuai data resmi kelompok pada laporan akhir.

## 17. Penggunaan AI

Dalam proses pengembangan proyek, AI dapat digunakan sebagai alat bantu untuk mendukung proses pemrograman, analisis kesalahan, penyusunan dokumentasi, dan pemecahan masalah teknis.

Penggunaan AI harus dicatat secara transparan sesuai ketentuan dosen, termasuk bagian yang dibantu, prompt yang digunakan, serta proses verifikasi dan perbaikan hasilnya.

## 18. Lisensi

Repository ini dibuat untuk keperluan akademik dan pengembangan proyek mata kuliah Sistem Informasi Terapan (MK54), Universitas Merdeka Malang.

---

**SiBata | Sistem Informasi Penjualan Batu Bata Merah**  
Fakultas Teknologi Informasi  
Universitas Merdeka Malang  
2026

## 👥 Tim Pengembang

| No. | Nama Akun GitHub | Peran |
|---|---|---|
| 1 | [lianiotha14](https://github.com/lianiotha14) | Project Owner |
| 2 | [yastinkue97](https://github.com/yastinkue97) | Contributor |
| 3 | [elisabetnio](https://github.com/elisabetnio) | Contributor |

Seluruh anggota berkontribusi dalam pengembangan dan dokumentasi sistem SiBata.
