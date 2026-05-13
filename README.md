# Nusantara Bangga

Website pendaftaran lomba HUT Republik Indonesia ke-81 berbasis PHP native.

![PHP](https://img.shields.io/badge/PHP-8.0.3-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0.3-4479A1?style=flat&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/TailwindCSS-CDN-38B2AC?style=flat&logo=tailwind-css&logoColor=white)

## Tentang Project

Nusantara Bangga adalah website untuk pendaftaran lomba 17 Agustus.  
Project ini dibuat menggunakan PHP native tanpa framework.

Fitur yang tersedia:

- Landing page
- Countdown HUT RI
- Form pendaftaran multi-step
- Dashboard admin
- CRUD peserta dan lomba
- Validasi form
- Responsive layout
- Login admin menggunakan session

## Struktur Folder

```txt
nusantara-bangga/
├── admin/
│   ├── admin.php
│   └── login.php
├── includes/
│   └── koneksi.php
├── DESAIN.png
├── daftar.php
├── index.php
├── nusantara_bangga.sql
└── README.md
```

## Persyaratan

- PHP 8+
- MySQL / MariaDB
- Browser modern

Tidak membutuhkan Composer atau Node.js.

## Cara Menjalankan

### 1. Extract Project

Extract project ke folder yang diinginkan.

Contoh:

```txt
C:/project/nusantara-bangga
```

### 2. Import Database

Import file `nusantara_bangga.sql` ke database MySQL.

Via terminal:

```bash
mysql -u root -p < nusantara_bangga.sql
```

Atau bisa menggunakan phpMyAdmin.

### 3. Konfigurasi Database

Edit file `includes/koneksi.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nusantara_bangga');
```

Sesuaikan dengan konfigurasi lokal masing-masing.

### 4. Jalankan Server

```bash
php -S localhost:8000
```

Lalu buka di browser:

```txt
http://localhost:8000
```

## Admin

| Halaman   | URL                                     |
| --------- | --------------------------------------- |
| Login     | `http://localhost:8000/admin/login.php` |
| Dashboard | `http://localhost:8000/admin/admin.php` |

### Default Login

```txt
Username : admin
Password : admin123
```

## Teknologi

- PHP Native
- MySQL
- Tailwind CSS

## Catatan

Project menggunakan path berbasis root, jadi lebih aman dijalankan menggunakan built-in server PHP.

Jika dijalankan langsung dari subfolder XAMPP kadang beberapa path include bisa error.
