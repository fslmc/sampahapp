-- SampahApp — Skema Database MySQL 8.0
-- Sistem Informasi Pengelolaan Sampah Mandiri & Berkelanjutan
-- Fokus awal: RW 04 (RT 01–08), Kelurahan Sukaluyu, Kecamatan Cibeunying Kaler, Kota Bandung

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS kelurahan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_kelurahan VARCHAR(20) NULL UNIQUE,
    nama_kelurahan VARCHAR(100) NOT NULL,
    nama_kecamatan VARCHAR(100) NOT NULL,
    nama_kota VARCHAR(100) NOT NULL DEFAULT 'Kota Bandung',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rw (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT UNSIGNED NOT NULL,
    nomor_rw TINYINT UNSIGNED NOT NULL,
    nama_kampung VARCHAR(120) NULL,
    nama_ketua VARCHAR(120) NULL,
    no_hp_ketua VARCHAR(25) NULL,
    memiliki_bank_sampah TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rw_kelurahan_nomor (kelurahan_id, nomor_rw),
    CONSTRAINT fk_rw_kelurahan FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rt (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rw_id INT UNSIGNED NOT NULL,
    nomor_rt TINYINT UNSIGNED NOT NULL,
    nama_ketua VARCHAR(120) NULL,
    no_hp_ketua VARCHAR(25) NULL,
    catatan_umum TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rt_rw_nomor (rw_id, nomor_rt),
    CONSTRAINT fk_rt_rw FOREIGN KEY (rw_id) REFERENCES rw(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(120) NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin_kelurahan', 'admin_rw', 'admin_rt') NOT NULL DEFAULT 'admin_rt',
    kelurahan_id INT UNSIGNED NULL,
    rw_id INT UNSIGNED NULL,
    rt_id INT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_kelurahan FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_users_rw FOREIGN KEY (rw_id) REFERENCES rw(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_users_rt FOREIGN KEY (rt_id) REFERENCES rt(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS import_batches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    nama_file VARCHAR(255) NOT NULL,
    rw_id INT UNSIGNED NULL,
    total_baris INT UNSIGNED NOT NULL DEFAULT 0,
    baris_berhasil INT UNSIGNED NOT NULL DEFAULT 0,
    baris_peringatan INT UNSIGNED NOT NULL DEFAULT 0,
    baris_gagal INT UNSIGNED NOT NULL DEFAULT 0,
    ringkasan_error JSON NULL,
    status ENUM('processing', 'completed', 'failed', 'rolled_back') NOT NULL DEFAULT 'processing',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_import_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_import_rw FOREIGN KEY (rw_id) REFERENCES rw(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rumah_bangunan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rt_id INT UNSIGNED NOT NULL,
    kode_bangunan VARCHAR(30) NULL,
    alamat_jalan VARCHAR(150) NOT NULL,
    nomor_rumah VARCHAR(30) NULL,
    gang_blok VARCHAR(50) NULL,
    status_kepemilikan ENUM('milik', 'kontrakan', 'kost', 'fasum', 'kosong', 'tidak_diketahui') NOT NULL DEFAULT 'tidak_diketahui',
    latitude DECIMAL(10, 7) NULL,
    longitude DECIMAL(10, 7) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_rumah_rt_nomor (rt_id, nomor_rumah),
    CONSTRAINT fk_rumah_rt FOREIGN KEY (rt_id) REFERENCES rt(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pendataan_warga (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rt_id INT UNSIGNED NOT NULL,
    rumah_id BIGINT UNSIGNED NULL,
    import_batch_id INT UNSIGNED NULL,
    no_urut_sumber INT NULL,
    no_kk VARCHAR(20) NULL UNIQUE,
    nama_kepala_keluarga VARCHAR(150) NOT NULL,
    jml_kk_tercatat SMALLINT UNSIGNED NULL,
    jml_jiwa_tercatat SMALLINT UNSIGNED NULL,
    jml_jiwa_tinggal SMALLINT UNSIGNED NULL,
    alamat_raw VARCHAR(255) NULL,
    status_rumah ENUM('milik', 'kontrakan', 'kost', 'tidak_diketahui') NOT NULL DEFAULT 'tidak_diketahui',
    status_kependudukan ENUM('aktif', 'pindah', 'meninggal', 'bukan_warga', 'tidak_dikenal') NOT NULL DEFAULT 'aktif',
    is_duplikat TINYINT(1) NOT NULL DEFAULT 0,
    duplicate_of_id BIGINT UNSIGNED NULL,
    status_pemilahan ENUM('belum_memilah', 'sudah_memilah', 'mengolah', 'tidak_diketahui') NOT NULL DEFAULT 'tidak_diketahui',
    is_mengolah TINYINT(1) NOT NULL DEFAULT 0,
    buang_beda_rw TINYINT(1) NOT NULL DEFAULT 0,
    terima_kang_empos ENUM('ya', 'tidak', 'tidak_diketahui') NOT NULL DEFAULT 'tidak_diketahui',
    jenis_pengolahan_lain VARCHAR(150) NULL,
    pengelolaan_non_organik ENUM('sedekah', 'bank_sampah', 'ya', 'tidak', 'tidak_diketahui') NOT NULL DEFAULT 'tidak_diketahui',
    keterangan_lanjutan TEXT NULL,
    is_terverifikasi TINYINT(1) NOT NULL DEFAULT 0,
    verified_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    INDEX idx_pw_rt_aktif (rt_id, status_kependudukan, is_duplikat, deleted_at),
    INDEX idx_pw_rt_pemilahan (rt_id, status_pemilahan),
    INDEX idx_pw_nama (nama_kepala_keluarga),
    INDEX idx_pw_batch (import_batch_id),
    CONSTRAINT fk_pw_rt FOREIGN KEY (rt_id) REFERENCES rt(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pw_rumah FOREIGN KEY (rumah_id) REFERENCES rumah_bangunan(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_pw_batch FOREIGN KEY (import_batch_id) REFERENCES import_batches(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_pw_dup FOREIGN KEY (duplicate_of_id) REFERENCES pendataan_warga(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kk_rumah (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rumah_id BIGINT UNSIGNED NOT NULL,
    pendataan_id BIGINT UNSIGNED NOT NULL,
    is_utama TINYINT(1) NOT NULL DEFAULT 1,
    tgl_mulai DATE NULL,
    tgl_selesai DATE NULL,
    UNIQUE KEY uq_kk_rumah (rumah_id, pendataan_id),
    CONSTRAINT fk_kr_rumah FOREIGN KEY (rumah_id) REFERENCES rumah_bangunan(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_kr_pendataan FOREIGN KEY (pendataan_id) REFERENCES pendataan_warga(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jenis_sarana (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(30) NOT NULL UNIQUE,
    nama_sarana VARCHAR(100) NOT NULL,
    satuan VARCHAR(30) NOT NULL DEFAULT 'unit',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sarana_warga (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pendataan_id BIGINT UNSIGNED NOT NULL,
    jenis_sarana_id INT UNSIGNED NOT NULL,
    jumlah_layak SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    jumlah_tidak_layak SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    catatan VARCHAR(255) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_sarana_warga (pendataan_id, jenis_sarana_id),
    CONSTRAINT fk_sw_pendataan FOREIGN KEY (pendataan_id) REFERENCES pendataan_warga(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sw_jenis FOREIGN KEY (jenis_sarana_id) REFERENCES jenis_sarana(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sarana_komunal_rt (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rt_id INT UNSIGNED NOT NULL,
    jenis_sarana_id INT UNSIGNED NOT NULL,
    jumlah_layak SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    jumlah_tidak_layak SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    lokasi_simpan VARCHAR(150) NULL,
    catatan TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_sarana_komunal_rt (rt_id, jenis_sarana_id),
    CONSTRAINT fk_skr_rt FOREIGN KEY (rt_id) REFERENCES rt(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_skr_jenis FOREIGN KEY (jenis_sarana_id) REFERENCES jenis_sarana(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usaha (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rt_id INT UNSIGNED NOT NULL,
    pendataan_id BIGINT UNSIGNED NULL,
    rumah_id BIGINT UNSIGNED NULL,
    nama_usaha VARCHAR(150) NULL,
    kategori_usaha ENUM('warung', 'kuliner', 'kost', 'konveksi', 'produksi', 'toko_atk', 'jasa', 'lainnya') NOT NULL DEFAULT 'lainnya',
    detail_usaha VARCHAR(150) NULL,
    jumlah_kamar SMALLINT UNSIGNED NULL,
    jumlah_kamar_terisi SMALLINT UNSIGNED NULL,
    lokasi_usaha ENUM('dalam_rt', 'luar_wilayah') NOT NULL DEFAULT 'dalam_rt',
    pemilik_tinggal_rw TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_usaha_rt_kategori (rt_id, kategori_usaha),
    CONSTRAINT fk_usaha_rt FOREIGN KEY (rt_id) REFERENCES rt(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_usaha_pendataan FOREIGN KEY (pendataan_id) REFERENCES pendataan_warga(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_usaha_rumah FOREIGN KEY (rumah_id) REFERENCES rumah_bangunan(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jadwal_angkut (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rw_id INT UNSIGNED NOT NULL,
    hari ENUM('senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu') NOT NULL,
    jam_mulai TIME NULL,
    jenis_sampah ENUM('tercampur', 'organik', 'anorganik', 'residu') NOT NULL DEFAULT 'tercampur',
    keterangan VARCHAR(150) NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jadwal_rw FOREIGN KEY (rw_id) REFERENCES rw(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS log_timbulan_sampah (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rw_id INT UNSIGNED NOT NULL,
    rt_id INT UNSIGNED NULL,
    rumah_id BIGINT UNSIGNED NULL,
    tanggal DATE NOT NULL,
    berat_organik_kg DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    berat_anorganik_kg DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    berat_residu_kg DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    sumber_data ENUM('estimasi', 'penimbangan') NOT NULL DEFAULT 'estimasi',
    dicatat_oleh INT UNSIGNED NULL,
    catatan VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_timbulan_rw_tgl (rw_id, tanggal),
    CONSTRAINT fk_timbulan_rw FOREIGN KEY (rw_id) REFERENCES rw(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_timbulan_rt FOREIGN KEY (rt_id) REFERENCES rt(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_timbulan_rumah FOREIGN KEY (rumah_id) REFERENCES rumah_bangunan(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_timbulan_user FOREIGN KEY (dicatat_oleh) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    aksi VARCHAR(40) NOT NULL,
    tabel_target VARCHAR(60) NOT NULL,
    record_id BIGINT UNSIGNED NULL,
    data_lama JSON NULL,
    data_baru JSON NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_target (tabel_target, record_id),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Views Rekapitulasi (ONLY_FULL_GROUP_BY compatible)
CREATE OR REPLACE VIEW v_rekap_rt AS
SELECT
    rt.id AS rt_id,
    rt.rw_id,
    rw.kelurahan_id,
    k.nama_kelurahan,
    k.nama_kecamatan,
    rw.nomor_rw,
    rw.nama_kampung,
    rt.nomor_rt,
    rt.nama_ketua AS ketua_rt,
    COUNT(CASE WHEN pw.deleted_at IS NULL THEN 1 END) AS total_baris,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 THEN 1 END) AS total_aktif,
    COALESCE(SUM(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 THEN COALESCE(pw.jml_kk_tercatat, 0) ELSE 0 END), 0) AS total_kk_tercatat,
    COALESCE(SUM(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 THEN COALESCE(pw.jml_jiwa_tercatat, 0) ELSE 0 END), 0) AS total_jiwa,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND pw.status_pemilahan IN ('sudah_memilah', 'mengolah') THEN 1 END) AS jumlah_memilah,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND (pw.status_pemilahan = 'mengolah' OR pw.is_mengolah = 1) THEN 1 END) AS jumlah_mengolah,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND pw.status_pemilahan = 'belum_memilah' THEN 1 END) AS jumlah_belum_memilah,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND pw.status_pemilahan = 'tidak_diketahui' THEN 1 END) AS jumlah_pemilahan_kosong,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND pw.terima_kang_empos = 'ya' THEN 1 END) AS jumlah_terima_kang_empos,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND pw.pengelolaan_non_organik = 'sedekah' THEN 1 END) AS jumlah_sedekah,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND pw.pengelolaan_non_organik = 'bank_sampah' THEN 1 END) AS jumlah_bank_sampah,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND pw.buang_beda_rw = 1 THEN 1 END) AS jumlah_buang_beda_rw,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan IN ('pindah', 'meninggal', 'bukan_warga', 'tidak_dikenal') THEN 1 END) AS jumlah_non_aktif,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.is_duplikat = 1 THEN 1 END) AS jumlah_duplikat,
    COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND (pw.jml_kk_tercatat IS NULL OR pw.status_pemilahan = 'tidak_diketahui' OR pw.alamat_raw IS NULL OR pw.alamat_raw = '') THEN 1 END) AS jumlah_perlu_verifikasi,
    COALESCE(ROUND(
        100.0 * COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND pw.status_pemilahan IN ('sudah_memilah', 'mengolah') THEN 1 END)
        / NULLIF(COUNT(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 AND pw.status_pemilahan <> 'tidak_diketahui' THEN 1 END), 0),
        1
    ), 0.0) AS persen_pemilahan_terdata
FROM rt
INNER JOIN rw ON rw.id = rt.rw_id
INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
LEFT JOIN pendataan_warga pw ON pw.rt_id = rt.id
GROUP BY
    rt.id, rt.rw_id, rw.kelurahan_id, k.nama_kelurahan, k.nama_kecamatan,
    rw.nomor_rw, rw.nama_kampung, rt.nomor_rt, rt.nama_ketua;

CREATE OR REPLACE VIEW v_rekap_rw AS
SELECT
    rw.id AS rw_id,
    rw.kelurahan_id,
    k.nama_kelurahan,
    k.nama_kecamatan,
    rw.nomor_rw,
    rw.nama_kampung,
    rw.memiliki_bank_sampah,
    COUNT(DISTINCT rt.id) AS jumlah_rt,
    COALESCE(SUM(r.total_baris), 0) AS total_baris,
    COALESCE(SUM(r.total_aktif), 0) AS total_aktif,
    COALESCE(SUM(r.total_kk_tercatat), 0) AS total_kk_tercatat,
    COALESCE(SUM(r.total_jiwa), 0) AS total_jiwa,
    COALESCE(SUM(r.jumlah_memilah), 0) AS jumlah_memilah,
    COALESCE(SUM(r.jumlah_mengolah), 0) AS jumlah_mengolah,
    COALESCE(SUM(r.jumlah_belum_memilah), 0) AS jumlah_belum_memilah,
    COALESCE(SUM(r.jumlah_pemilahan_kosong), 0) AS jumlah_pemilahan_kosong,
    COALESCE(SUM(r.jumlah_terima_kang_empos), 0) AS jumlah_terima_kang_empos,
    COALESCE(SUM(r.jumlah_sedekah), 0) AS jumlah_sedekah,
    COALESCE(SUM(r.jumlah_bank_sampah), 0) AS jumlah_bank_sampah,
    COALESCE(SUM(r.jumlah_buang_beda_rw), 0) AS jumlah_buang_beda_rw,
    COALESCE(SUM(r.jumlah_non_aktif), 0) AS jumlah_non_aktif,
    COALESCE(SUM(r.jumlah_duplikat), 0) AS jumlah_duplikat,
    COALESCE(SUM(r.jumlah_perlu_verifikasi), 0) AS jumlah_perlu_verifikasi,
    COALESCE(ROUND(
        100.0 * SUM(r.jumlah_memilah) / NULLIF(SUM(r.jumlah_memilah + r.jumlah_belum_memilah), 0),
        1
    ), 0.0) AS persen_pemilahan_terdata
FROM rw
INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
LEFT JOIN rt ON rt.rw_id = rw.id
LEFT JOIN v_rekap_rt r ON r.rt_id = rt.id
GROUP BY
    rw.id, rw.kelurahan_id, k.nama_kelurahan, k.nama_kecamatan,
    rw.nomor_rw, rw.nama_kampung, rw.memiliki_bank_sampah;
