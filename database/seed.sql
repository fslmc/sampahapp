-- SampahApp — Seed Awal (Idempotent)
-- Wilayah: Kelurahan Sukaluyu, Kecamatan Cibeunying Kaler, Kota Bandung (RW 04, RT 01–08)

INSERT INTO kelurahan (kode_kelurahan, nama_kelurahan, nama_kecamatan, nama_kota)
VALUES ('3273201001', 'Sukaluyu', 'Cibeunying Kaler', 'Kota Bandung')
ON DUPLICATE KEY UPDATE nama_kelurahan = VALUES(nama_kelurahan);

SET @kelurahan_id = (SELECT id FROM kelurahan WHERE nama_kelurahan = 'Sukaluyu' LIMIT 1);

INSERT INTO rw (kelurahan_id, nomor_rw, nama_kampung, memiliki_bank_sampah)
VALUES (@kelurahan_id, 4, 'Cibeunying Landeuh', 0)
ON DUPLICATE KEY UPDATE nama_kampung = VALUES(nama_kampung);

SET @rw4_id = (SELECT id FROM rw WHERE kelurahan_id = @kelurahan_id AND nomor_rw = 4 LIMIT 1);

INSERT INTO rt (rw_id, nomor_rt, catatan_umum) VALUES
    (@rw4_id, 1, 'Wilayah Cibeunying Landeuh RW 04 RT 01'),
    (@rw4_id, 2, 'Wilayah Cibeunying Landeuh RW 04 RT 02'),
    (@rw4_id, 3, 'Wilayah Cibeunying Landeuh RW 04 RT 03'),
    (@rw4_id, 4, 'Wilayah Cibeunying Landeuh RW 04 RT 04'),
    (@rw4_id, 5, 'Wilayah Cibeunying Landeuh RW 04 RT 05'),
    (@rw4_id, 6, 'Wilayah Cibeunying Landeuh RW 04 RT 06'),
    (@rw4_id, 7, 'Wilayah Cibeunying Landeuh RW 04 RT 07'),
    (@rw4_id, 8, 'Wilayah Cibeunying Landeuh RW 04 RT 08')
ON DUPLICATE KEY UPDATE catatan_umum = VALUES(catatan_umum);

INSERT INTO jenis_sarana (kode, nama_sarana, satuan) VALUES
    ('drum_komposter', 'Drum Komposter', 'unit'),
    ('loseda', 'Loseda', 'unit'),
    ('kompos_pit', 'Kompos Pit / Lubang Kompos', 'lubang'),
    ('kang_empos', 'Ember Kang Empos', 'ember'),
    ('biopori', 'Lubang Biopori', 'lubang')
ON DUPLICATE KEY UPDATE nama_sarana = VALUES(nama_sarana);

-- Catatan sarana komunal awal yang tertera di XLSX RT 05 & RT 07
INSERT INTO sarana_komunal_rt (rt_id, jenis_sarana_id, jumlah_layak, jumlah_tidak_layak, lokasi_simpan, catatan)
SELECT rt.id, js.id, 5, 0, 'Ketua RT 05', 'Sesuai catatan XLSX RT 05 baris 81: disimpan di Ketua RT dan dipakai bersama.'
FROM rt
JOIN jenis_sarana js ON js.kode = 'kang_empos'
WHERE rt.rw_id = @rw4_id AND rt.nomor_rt = 5
ON DUPLICATE KEY UPDATE catatan = VALUES(catatan);

INSERT INTO sarana_komunal_rt (rt_id, jenis_sarana_id, jumlah_layak, jumlah_tidak_layak, lokasi_simpan, catatan)
SELECT rt.id, js.id, 2, 0, 'Komunal RT 07', 'Sesuai catatan XLSX RT 07 baris 82: bersama (2).'
FROM rt
JOIN jenis_sarana js ON js.kode = 'drum_komposter'
WHERE rt.rw_id = @rw4_id AND rt.nomor_rt = 7
ON DUPLICATE KEY UPDATE catatan = VALUES(catatan);

INSERT INTO sarana_komunal_rt (rt_id, jenis_sarana_id, jumlah_layak, jumlah_tidak_layak, lokasi_simpan, catatan)
SELECT rt.id, js.id, 6, 0, 'Komunal RT 07', 'Sesuai catatan XLSX RT 07 baris 82: bersama (6).'
FROM rt
JOIN jenis_sarana js ON js.kode = 'loseda'
WHERE rt.rw_id = @rw4_id AND rt.nomor_rt = 7
ON DUPLICATE KEY UPDATE catatan = VALUES(catatan);

-- Jadwal pengangkutan rutin RW 04 (Senin & Kamis sesuai laporan KKN)
INSERT INTO jadwal_angkut (rw_id, hari, jam_mulai, jenis_sampah, keterangan, aktif)
SELECT @rw4_id, 'senin', '07:00:00', 'tercampur', 'Pengangkutan rutin Senin RW 04', 1
WHERE NOT EXISTS (SELECT 1 FROM jadwal_angkut WHERE rw_id = @rw4_id AND hari = 'senin');

INSERT INTO jadwal_angkut (rw_id, hari, jam_mulai, jenis_sampah, keterangan, aktif)
SELECT @rw4_id, 'kamis', '07:00:00', 'tercampur', 'Pengangkutan rutin Kamis RW 04', 1
WHERE NOT EXISTS (SELECT 1 FROM jadwal_angkut WHERE rw_id = @rw4_id AND hari = 'kamis');
