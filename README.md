# Sistem Taat Parkir Kampus

Sistem informasi manajemen parkir kampus berbasis web dengan fitur pelaporan pelanggaran, validasi petugas, dan sistem sanksi otomatis.

## Deskripsi

Sistem Taat Parkir adalah aplikasi web yang dirancang untuk mengelola pelanggaran parkir di lingkungan kampus. Sistem ini memiliki 3 role pengguna dengan fungsi yang berbeda:

- **Admin**: Mengelola data mahasiswa, satpam, dan sistem sanksi
- **Satpam**: Memvalidasi atau menolak laporan pelanggaran
- **Mahasiswa**: Melaporkan pelanggaran dan melihat status parkir

## Fitur Utama

### Admin Dashboard

- Manajemen data mahasiswa (Create, Read, Update, Delete)
- Manajemen akun satpam
- Statistik dashboard real-time
- Grafik pelanggaran per program studi
- Sistem unban pengguna
- Filter data prodi khusus Teknik

### Satpam Dashboard

- Validasi laporan pelanggaran dengan foto bukti
- Penolakan laporan yang tidak valid
- Statistik laporan (Pending, Valid, Ditolak)
- View detail laporan dengan multiple foto

### Mahasiswa Dashboard

- Pelaporan pelanggaran dengan upload 1-3 foto
- Deskripsi pelanggaran
- Edit laporan yang masih berstatus Pending
- Batalkan laporan Pending
- Tracking status laporan (Pending, Valid, Ditolak)
- Notifikasi sanksi parkir

## Sistem Sanksi

Sistem sanksi bertingkat otomatis:

1. Pelanggaran pertama: Ban parkir 3 hari
2. Pelanggaran kedua: Ban parkir 5 hari
3. Pelanggaran ketiga: Ban parkir permanen

## Teknologi

- **Backend**: PHP 8.2+
- **Database**: MySQL 8.0+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Framework CSS**: Tailwind CSS 3.x (CDN)
- **Icons**: Font Awesome 6.4.0
- **Server**: Apache 2.4+

## Persyaratan Sistem

- PHP versi 8.2 atau lebih tinggi
- MySQL versi 8.0 atau lebih tinggi
- Apache Web Server
- Web Browser modern (Chrome, Firefox, Edge, Safari)
- Extension PHP: mysqli, gd, json

## Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/RiskiJayaPutra/Sistem-taat-parkir-Native.git
cd Sistem-taat-parkir-Native
```

### 2. Konfigurasi Database

Buat database baru di MySQL:

```sql
CREATE DATABASE sistem_parkir_bdl;
```

Import file database:

```bash
mysql -u root -p sistem_parkir_bdl < database.sql
```

Atau gunakan phpMyAdmin untuk import file `database.sql`

### 3. Konfigurasi Aplikasi

Edit file `config/database.php` sesuai dengan konfigurasi MySQL Anda:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sistem_parkir_bdl');
```

### 4. Jalankan Aplikasi

Jika menggunakan Laragon:

1. Start Apache dan MySQL
2. Akses: `http://localhost/Sistem_parkir_bdl`

Jika menggunakan XAMPP:

1. Pindahkan folder ke `htdocs`
2. Start Apache dan MySQL
3. Akses: `http://localhost/Sistem_parkir_bdl`

## Akun Default

| Role      | Username   | Password                       |
| --------- | ---------- | ------------------------------ |
| Admin     | admin      | admin123                       |
| Admin     | sititi     | 123456                         |
| Satpam    | satpam1    | satpam123                      |
| Mahasiswa | 2315061065 | (gunakan NIM sebagai password) |

## Struktur Folder

```
Sistem_parkir_bdl/
├── admin/              Dashboard dan fitur admin
│   ├── dashboard.php
│   ├── mahasiswa.php
│   ├── mahasiswa-form.php
│   ├── satpam.php
│   └── satpam-form.php
├── satpam/             Dashboard satpam
│   └── dashboard.php
├── mahasiswa/          Dashboard mahasiswa
│   ├── dashboard.php
│   ├── lapor.php
│   └── lapor-edit.php
├── assets/             File statis (CSS, JS, Images)
│   ├── css/
│   ├── js/
│   └── images/
├── config/             Konfigurasi sistem
│   ├── database.php
│   ├── session.php
│   └── path.php
├── includes/           Komponen reusable
│   ├── header.php
│   ├── footer.php
│   └── functions.php
├── uploads/            Foto bukti pelanggaran
├── database.sql        Schema dan seed data
├── index.php           Halaman utama
├── login.php           Halaman login
├── logout.php          Proses logout
└── gerbang.php         Simulasi gerbang parkir
```

## Cara Penggunaan

### Login

1. Akses halaman login
2. Masukkan username dan password sesuai role
3. Sistem akan redirect ke dashboard sesuai role

### Admin

1. Kelola data mahasiswa di menu Data Mahasiswa
2. Kelola akun satpam di menu Data Satpam
3. Lihat statistik dan grafik di Dashboard
4. Unban pengguna yang sudah selesai masa sanksi

### Satpam

1. Lihat laporan Pending di Dashboard
2. Review foto bukti dan detail pelanggaran
3. Klik "Validasi" untuk approve atau "Tolak" untuk reject
4. Sistem otomatis menerapkan sanksi jika divalidasi

### Mahasiswa

1. Klik "Lapor Pelanggaran" untuk membuat laporan baru
2. Input plat nomor, deskripsi, dan upload 1-3 foto
3. Edit laporan yang masih Pending jika ada kesalahan
4. Batalkan laporan Pending jika tidak jadi melaporkan
5. Pantau status laporan di Dashboard

## Keamanan

- Password di-hash menggunakan bcrypt
- Prepared statements untuk mencegah SQL Injection
- Session management untuk autentikasi
- Role-based access control (RBAC)
- XSS protection dengan htmlspecialchars()
- File upload validation

## Database Schema

### Tabel Users

Menyimpan data semua pengguna (Admin, Satpam, Mahasiswa)

### Tabel Mahasiswa

Menyimpan data lengkap mahasiswa termasuk NIM, jurusan, prodi

### Tabel Kendaraan

Menyimpan data kendaraan mahasiswa (plat nomor, merk, warna)

### Tabel Laporan Pelanggaran

Menyimpan laporan pelanggaran dengan foto bukti (JSON array)

### Tabel Status Parkir

Menyimpan status ban parkir mahasiswa dengan masa aktif

### Tabel Jurusan & Prodi

Menyimpan data jurusan dan program studi

## Troubleshooting

### Error: Connection failed

- Pastikan MySQL service sudah berjalan
- Cek konfigurasi di `config/database.php`
- Pastikan database sudah dibuat dan diimport

### Upload foto gagal

- Cek permission folder `uploads/` (harus writable)
- Cek php.ini untuk `upload_max_filesize` dan `post_max_size`
- Pastikan format file adalah image (jpg, png, gif)

### Login gagal

- Pastikan username dan password benar
- Cek apakah data users sudah ada di database
- Clear browser cache dan cookies

## Kontribusi

Kontribusi sangat diterima. Silakan buat Pull Request dengan perubahan yang jelas.

1. Fork repository
2. Buat branch fitur (`git checkout -b fitur-baru`)
3. Commit perubahan (`git commit -m 'Menambah fitur baru'`)
4. Push ke branch (`git push origin fitur-baru`)
5. Buat Pull Request

## Lisensi

Project ini dilisensikan di bawah MIT License - lihat file [LICENSE](LICENSE) untuk detail.

## Kontak

Riski Jaya Putra - [@RiskiJayaPutra](https://github.com/RiskiJayaPutra)

Project Link: [https://github.com/RiskiJayaPutra/Sistem-taat-parkir-Native](https://github.com/RiskiJayaPutra/Sistem-taat-parkir-Native)

## Acknowledgments

- Tailwind CSS untuk framework CSS
- Font Awesome untuk icon library
- MySQL untuk database management
- PHP community untuk dokumentasi dan support
