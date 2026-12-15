# DOKUMENTASI TEKNIS SISTEM SiBata

## 1. Identitas Sistem

**Nama Sistem:** SiBata (Sistem Informasi Penjualan Batu Bata Merah)  
**Jenis Sistem:** Aplikasi Informasi Berbasis Web  
**Mata Kuliah:** Sistem Informasi Terapan (MK54)  
**Institusi:** Universitas Merdeka Malang  
**Tahun Pengembangan:** 2026

## 2. Deskripsi Sistem

SiBata merupakan aplikasi berbasis web yang dikembangkan untuk membantu proses pengelolaan penjualan batu bata merah. Sistem ini menyediakan fasilitas pengelolaan produk, kategori, stok, pelanggan, transaksi penjualan, dan informasi laporan.

Sistem dikembangkan menggunakan PHP sebagai bahasa pemrograman backend dan MySQL sebagai sistem manajemen basis data.

## 3. Teknologi yang Digunakan

| Teknologi | Fungsi |
|---|---|
| PHP | Menjalankan proses backend aplikasi |
| MySQL | Menyimpan data sistem |
| HTML | Membentuk struktur halaman |
| CSS | Mengatur tampilan aplikasi |
| JavaScript | Menangani interaksi antarmuka |
| Apache | Menjalankan aplikasi melalui web server |
| PDO | Menghubungkan PHP dengan database |
| cPanel | Mengelola hosting aplikasi |
| GitHub | Mengelola source code proyek |

## 4. Arsitektur Sistem

SiBata menggunakan arsitektur aplikasi web yang melibatkan tiga bagian utama:

1. **Presentation Layer:** Menampilkan halaman aplikasi kepada pengguna melalui browser.
2. **Application Layer:** Memproses permintaan pengguna, validasi, autentikasi, hak akses, dan logika bisnis menggunakan PHP.
3. **Database Layer:** Menyimpan dan mengambil data menggunakan MySQL.

### Alur komunikasi sistem

1. Pengguna mengakses halaman melalui browser.
2. Browser mengirimkan permintaan ke server.
3. PHP menerima dan memproses permintaan.
4. Sistem melakukan validasi dan pemeriksaan hak akses.
5. PHP berinteraksi dengan database MySQL.
6. Database mengembalikan hasil pemrosesan.
7. Server mengirimkan halaman atau hasil proses kepada browser.

## 5. Struktur Direktori

Struktur direktori utama aplikasi:

```text
SiBata/
├── admin/
├── app/
├── config/
├── database/
├── includes/
├── petugas/
├── toko/
├── index.php
├── login.php
├── logout.php
├── .htaccess
└── README.md
```

Keterangan:

- `admin/`: halaman dan proses administrasi.
- `app/`: komponen serta logika aplikasi.
- `config/`: konfigurasi sistem.
- `database/`: file SQL untuk kebutuhan database.
- `includes/`: komponen yang digunakan bersama.
- `petugas/`: halaman operasional petugas.
- `toko/`: halaman katalog dan layanan pelanggan.
- `index.php`: halaman awal aplikasi.
- `login.php`: proses dan halaman login.
- `logout.php`: proses keluar dari sistem.
- `.htaccess`: konfigurasi akses server.

## 6. Perancangan Database

Database SiBata digunakan untuk menyimpan data operasional sistem.

Tabel-tabel utama:

| Tabel | Keterangan |
|---|---|
| pengguna | Data pengguna dan hak akses |
| kategori | Kategori produk |
| produk | Informasi produk dan persediaan |
| pelanggan | Data pelanggan |
| penjualan | Data transaksi penjualan |
| detail_penjualan | Rincian produk dalam transaksi |
| stok_log | Riwayat perubahan stok |
| akun_pelanggan | Informasi akun pelanggan |
| pesanan | Data pemesanan |
| detail_pesanan | Rincian produk dalam pesanan |

Hubungan antartabel diterapkan menggunakan primary key dan foreign key sesuai definisi dalam skema SQL.

## 7. Alur Proses Transaksi

Secara umum, alur transaksi penjualan adalah:

1. Pengguna membuka halaman produk.
2. Pengguna memilih produk yang akan dibeli.
3. Sistem memproses data produk dan jumlah pembelian.
4. Sistem melakukan pemeriksaan ketersediaan stok.
5. Data transaksi dan detail transaksi diproses.
6. Sistem memperbarui stok sesuai ketentuan proses transaksi.
7. Informasi transaksi dapat ditampilkan kembali melalui halaman terkait.

Detail implementasi dan urutan proses harus dicocokkan dengan kode transaksi yang digunakan pada versi aplikasi final.

## 8. Koneksi Database

Aplikasi menggunakan PDO untuk menghubungkan PHP dengan MySQL.

Contoh implementasi koneksi:

```php
$pdo = new PDO(
    "mysql:host=$host;dbname=$db;charset=utf8mb4",
    $user,
    $pass,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);
```

Konfigurasi koneksi disimpan secara terpisah agar informasi database dapat disesuaikan dengan lingkungan lokal maupun hosting.

**Catatan keamanan:** Kredensial database tidak boleh dicantumkan dalam dokumentasi publik.

## 9. Keamanan Sistem

Aspek keamanan yang perlu diterapkan dan diverifikasi meliputi:

- Autentikasi pengguna.
- Pembatasan akses berdasarkan role.
- Validasi input.
- Penggunaan prepared statements untuk query database.
- Pengelolaan session.
- Hashing password.
- Perlindungan informasi konfigurasi database.

## 10. Pengujian Sistem

Pengujian sistem dilakukan untuk memastikan fungsi aplikasi berjalan sesuai kebutuhan.

Skenario pengujian meliputi:

- Pengujian login.
- Pengujian hak akses.
- Pengujian pengelolaan produk.
- Pengujian pengelolaan kategori.
- Pengujian data pelanggan.
- Pengujian transaksi penjualan.
- Pengujian perubahan stok.
- Pengujian halaman laporan.

Hasil pengujian, tangkapan layar, dan temuan bug dicatat dalam dokumen pengujian terpisah.

## 11. Deployment

Aplikasi SiBata ditempatkan pada layanan hosting dengan domain:

https://sibata.sam6j2.my.id

Proses deployment meliputi:

1. Mengunggah source code ke hosting.
2. Menyiapkan database MySQL.
3. Mengimpor struktur database.
4. Menyesuaikan konfigurasi koneksi database.
5. Memastikan konfigurasi direktori aplikasi.
6. Menguji akses aplikasi melalui browser.

## 12. Pengembangan dan Pemeliharaan

Pengembangan selanjutnya dapat mencakup:

- Penyempurnaan keamanan aplikasi.
- Optimalisasi proses transaksi.
- Penyempurnaan laporan penjualan.
- Peningkatan tampilan antarmuka.
- Penambahan fitur sesuai kebutuhan pengguna.

## 13. Repository

Source code aplikasi:

https://github.com/lianiotha14/Sibata

Website aplikasi:

https://sibata.sam6j2.my.id

---

**SiBata - Sistem Informasi Penjualan Batu Bata Merah**  
Proyek Sistem Informasi Terapan (MK54)  
Universitas Merdeka Malang - 2026
