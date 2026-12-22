# SampahApp

Sistem Informasi Pengelolaan Sampah Mandiri & Berkelanjutan berbasis **Vanilla PHP 8.3 MVC** + **MySQL 8.0** (tanpa Composer/dependency eksternal). Dirancang untuk **Kelurahan Sukaluyu, Kecamatan Cibeunying Kaler** (data awal RW 04, RT 01–08) dari proyek KKN Tematik Sampah.

## Kebutuhan

- PHP 8.1+ (teruji di PHP 8.3) dengan ekstensi `pdo_mysql`, `zip`, `xml`, `SimpleXML`, `mbstring`
- MySQL 8.0+

## Menjalankan Secara Lokal

1. Salin `.env.example` menjadi `.env` lalu sesuaikan kredensial MySQL lokal Anda.
2. Jalankan migrasi & seed database:
   ```bash
   php database/migrate.php
   ```
3. Jalankan server pengembangan PHP:
   ```bash
   php -S localhost:8000 -t public public/index.php
   ```
4. Buka `http://localhost:8000`.

## Akun Pengurus Awal (Hasil `database/migrate.php`)

| Role | Username | Password Default | Scope |
| :--- | :--- | :--- | :--- |
| `super_admin` | `admin` | `admin123` | Seluruh Kelurahan |
| `admin_rw` | `rw04` | `rw04123` | RW 04 |
| `admin_rt` | `rt01` | `rt01123` | RW 04 / RT 01 |

> Segera ubah password default jika aplikasi dipasang di lingkungan publik.

## Fitur Utama

- **Dashboard Publik Agregat (`/`)**: Menampilkan statistik agregat pemilahan, sebaran sarana organik, kategori usaha/kost, dan jadwal angkut per RW/RT tanpa menampilkan nama KK/alamat pribadi warga.
- **Login & RBAC (`/login`)**: Peran `super_admin`, `admin_kelurahan`, `admin_rw`, dan `admin_rt` dengan session aman & perlindungan CSRF.
- **Data Rumah & Audit Kualitas (`/admin/warga`)**: CRUD `pendataan_warga` dengan satu entri per rumah, rincian KK/jiwa, sarana organik, dan filter audit kualitas. Superadmin dapat menghapus data survei rumah secara permanen untuk satu RW terpilih tanpa menghapus data operasional RW lainnya.
- **Sarana Organik & Komunal (`/admin/sarana`)**: Rekap sarana rumah tangga (Layak / Tidak Layak) dan inventaris sarana komunal tingkat RT.
- **Unit Usaha & Kost (`/admin/usaha`)**: Pencatatan warung, kuliner, konveksi, produksi, dan kost (kapasitas & kamar terisi).
- **Log Timbulan Sampah (`/admin/timbulan`)**: Pencatatan penimbangan/estimasi organik, anorganik, dan residu berkala.
- **Impor Spreadsheet XLSX/CSV (`/admin/import`)**: Pembaca `.xlsx` native (`ZipArchive` + `SimpleXML`) dengan deteksi header otomatis (menangani variasi 19 vs 20 kolom & pergeseran kolom RW 04), preview peringatan validasi, commit transaksional, dan rollback per batch.
- **Laporan Kelurahan / DLH (`/admin/reports`)**: Ekspor CSV (UTF-8 BOM untuk Excel) dan tampilan cetak/PDF.
- **Master Wilayah, Jadwal & Akun (`/admin/wilayah`)**: Kelola kelurahan/RW/RT, jadwal pengangkutan rutin, dan akun pengurus.
