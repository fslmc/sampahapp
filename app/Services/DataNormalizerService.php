<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Membersihkan & menormalisasi baris hasil pembacaan XLSX RW 04 (RT 01–08).
 * Menangani variasi header (19 vs 20 kolom, pergeseran RT 04, typo SEKAH, salah label RT 07),
 * anomali status warga, nilai angka kotor, duplikat, usaha/kost, dan catatan komunal.
 */
final class DataNormalizerService
{
    /**
     * @param array<string, list<array<int, string>>> $sheets
     * @return array{
     *   records: list<array<string, mixed>>,
     *   notes: list<array{sheet: string, text: string}>,
     *   summary: array{total: int, valid: int, warnings: int, skipped: int}
     * }
     */
    public function normalizeSheets(array $sheets, int $fallbackRtNomor = 0): array
    {
        $records = [];
        $notes = [];
        $warnings = 0;
        $skipped = 0;

        foreach ($sheets as $sheetName => $rows) {
            $rtNomor = $this->extractRtNomor($sheetName, $rows, $fallbackRtNomor);
            $colMap = $this->detectColumns($rows);
            $dataStart = $colMap['data_start'];

            for ($i = $dataStart, $total = count($rows); $i < $total; $i++) {
                $row = $rows[$i];
                $rawNo = trim($row[$colMap['no']] ?? '');
                $rawNama = trim($row[$colMap['nama']] ?? '');
                $rawKk = trim($row[$colMap['jml_kk']] ?? '');
                $rawJiwa = trim($row[$colMap['jml_jiwa']] ?? '');
                $rawAlamat = trim($row[$colMap['alamat']] ?? '');
                $rawStatusRumah = trim($row[$colMap['status_rumah']] ?? '');
                $rawKetLanjutan = $colMap['ket_lanjutan'] !== null ? trim($row[$colMap['ket_lanjutan']] ?? '') : '';
                $rawKost = $colMap['kost'] !== null ? trim($row[$colMap['kost']] ?? '') : '';
                $rawPemilahan = trim($row[$colMap['pemilahan']] ?? '');
                $rawPengolahanLain = $colMap['pengolahan_lain'] !== null ? trim($row[$colMap['pengolahan_lain']] ?? '') : '';

                // Lewati baris benar-benar kosong
                if ($rawNama === '' && $rawAlamat === '' && $rawJiwa === '') {
                    $rowJoined = trim(implode(' ', array_filter($row, static fn (string $v): bool => $v !== '')));
                    if ($rowJoined !== '' && preg_match('/bersama|kang empos|disimpan|tidak ada pengelolaan/i', $rowJoined)) {
                        $notes[] = ['sheet' => $sheetName, 'text' => $rowJoined];
                    }
                    continue;
                }

                // Abaikan baris rekap/formula atau catatan komunal di bagian bawah sheet
                $joinedLower = strtolower(implode(' ', $row));
                if (
                    $rawNama === '' ||
                    $rawNo === '' && preg_match('/pemilah|bersama|kang empos|tidak ada pengelolaan/i', $joinedLower)
                ) {
                    if (preg_match('/bersama|kang empos|disimpan|pemilah/i', $joinedLower)) {
                        $notes[] = ['sheet' => $sheetName, 'text' => trim(implode(' | ', array_filter($row)))];
                    }
                    $skipped++;
                    continue;
                }

                $rowWarnings = [];

                // Bersihkan angka JML KK dan JML JIWA (mis. "1`" -> 1)
                [$jmlKk, $kkWarn] = $this->parseNullableInt($rawKk, 'JML KK');
                if ($kkWarn !== null) {
                    $rowWarnings[] = $kkWarn;
                }
                [$jmlJiwa, $jiwaWarn] = $this->parseNullableInt($rawJiwa, 'JML JIWA');
                if ($jiwaWarn !== null) {
                    $rowWarnings[] = $jiwaWarn;
                }

                // Deteksi nama tidak lazim (hanya angka, mis. "5" di RT 03)
                if (preg_match('/^\d+$/', $rawNama)) {
                    $rowWarnings[] = "Nama KK berupa angka ('{$rawNama}'), perlu verifikasi.";
                }

                // Status kependudukan & duplikat
                $namaLower = strtolower($rawNama);
                $ketLower = strtolower($rawKetLanjutan);
                $alamatLower = strtolower($rawAlamat);

                $statusKependudukan = 'aktif';
                $isDuplikat = 0;

                if (str_contains($namaLower, 'meninggal') || $alamatLower === 'meninggal') {
                    $statusKependudukan = 'meninggal';
                    $rowWarnings[] = 'Ditandai meninggal.';
                } elseif (str_contains($namaLower, 'pindah') || str_contains($ketLower, 'sudah keluar')) {
                    $statusKependudukan = 'pindah';
                    $rowWarnings[] = 'Ditandai pindah / keluar.';
                } elseif (str_contains($namaLower, 'bukan') || str_contains($ketLower, 'bukan warga')) {
                    $statusKependudukan = 'bukan_warga';
                    $rowWarnings[] = 'Ditandai bukan warga RT setempat.';
                } elseif (str_contains($ketLower, 'tidak ikenal') || str_contains($ketLower, 'tidak dikenal')) {
                    $statusKependudukan = 'tidak_dikenal';
                    $rowWarnings[] = 'Status warga tidak dikenal.';
                }

                if (preg_match('/double|dable|duplikat/i', $rawNama)) {
                    $isDuplikat = 1;
                    $rowWarnings[] = 'Ditandai duplikat dari spreadsheet.';
                }

                if (str_contains($namaLower, 'bercerai')) {
                    $rowWarnings[] = 'Catatan: bercerai.';
                }

                // Status rumah
                $statusRumah = $this->normalizeStatusRumah($rawStatusRumah);
                if ($statusRumah === 'tidak_diketahui' && $statusKependudukan === 'aktif') {
                    $rowWarnings[] = 'Status rumah kosong.';
                }

                // Status pemilahan & mengolah
                [$statusPemilahan, $isMengolah] = $this->normalizePemilahan($rawPemilahan);
                if ($statusPemilahan === 'tidak_diketahui' && $statusKependudukan === 'aktif') {
                    $rowWarnings[] = 'Status pemilahan kosong.';
                }
                if ($jmlKk === null && $statusKependudukan === 'aktif') {
                    $rowWarnings[] = 'JML KK kosong.';
                }
                if ($rawAlamat === '' || $alamatLower === 'meninggal') {
                    $rowWarnings[] = 'Alamat kosong / tidak valid.';
                }

                // Buang beda RW
                $buangBedaRw = (str_contains($ketLower, 'beda rw') || str_contains($rawKost, 'beda rw')) ? 1 : 0;

                // Sarana organik (Layak / Tidak Layak)
                $drumLayak = $this->parseCount($row[$colMap['drum_layak']] ?? '');
                $drumTidak = $this->parseCount($row[$colMap['drum_tidak']] ?? '');
                $losedaLayak = $this->parseCount($row[$colMap['loseda_layak']] ?? '');
                $losedaTidak = $this->parseCount($row[$colMap['loseda_tidak']] ?? '');
                $pitLayak = $this->parseCount($row[$colMap['pit_layak']] ?? '');
                $pitTidak = $this->parseCount($row[$colMap['pit_tidak']] ?? '');

                // Penerimaan Kang Empos
                $emposYa = $this->isChecked($row[$colMap['empos_ya']] ?? '');
                $emposTidak = $this->isChecked($row[$colMap['empos_tidak']] ?? '');
                $terimaEmpos = $emposYa ? 'ya' : ($emposTidak ? 'tidak' : 'tidak_diketahui');

                // Pengelolaan non-organik (Sedekah / Bank Sampah / Ya / Tidak)
                $nonOrg1 = trim($row[$colMap['nonorg_1']] ?? '');
                $nonOrg2 = trim($row[$colMap['nonorg_2']] ?? '');
                $pengelolaanNonOrg = $this->normalizeNonOrganik(
                    $colMap['nonorg_mode'],
                    $nonOrg1,
                    $nonOrg2
                );

                // Pengolahan lainnya (bisa berupa centang √ tanpa teks)
                $jenisPengolahanLain = $rawPengolahanLain;
                if ($jenisPengolahanLain === '√' || $jenisPengolahanLain === '✓') {
                    $jenisPengolahanLain = 'Pengolahan lain (tercentang)';
                }

                // Deteksi usaha / kost
                $usaha = $this->extractUsaha($rawNama, $rawStatusRumah, $rawKetLanjutan, $rawKost);

                if ($rowWarnings !== []) {
                    $warnings++;
                }

                $records[] = [
                    'sheet' => $sheetName,
                    'nomor_rt' => $rtNomor,
                    'no_urut_sumber' => preg_match('/^\d+$/', $rawNo) ? (int) $rawNo : null,
                    'nama_kepala_keluarga' => $this->cleanNama($rawNama),
                    'nama_asli' => $rawNama,
                    'jml_kk_tercatat' => $jmlKk,
                    'jml_jiwa_tercatat' => $jmlJiwa,
                    'alamat_raw' => $rawAlamat !== '' ? $rawAlamat : null,
                    'status_rumah' => $statusRumah,
                    'status_kependudukan' => $statusKependudukan,
                    'is_duplikat' => $isDuplikat,
                    'status_pemilahan' => $statusPemilahan,
                    'is_mengolah' => $isMengolah,
                    'buang_beda_rw' => $buangBedaRw,
                    'terima_kang_empos' => $terimaEmpos,
                    'jenis_pengolahan_lain' => $jenisPengolahanLain !== '' ? $jenisPengolahanLain : null,
                    'pengelolaan_non_organik' => $pengelolaanNonOrg,
                    'keterangan_lanjutan' => $rawKetLanjutan !== '' ? $rawKetLanjutan : null,
                    'sarana' => [
                        'drum_komposter' => ['layak' => $drumLayak, 'tidak_layak' => $drumTidak],
                        'loseda' => ['layak' => $losedaLayak, 'tidak_layak' => $losedaTidak],
                        'kompos_pit' => ['layak' => $pitLayak, 'tidak_layak' => $pitTidak],
                    ],
                    'usaha' => $usaha,
                    'warnings' => $rowWarnings,
                ];
            }
        }

        return [
            'records' => $records,
            'notes' => $notes,
            'summary' => [
                'total' => count($records),
                'valid' => count($records) - $warnings,
                'warnings' => $warnings,
                'skipped' => $skipped,
            ],
        ];
    }

    /**
     * @param list<array<int, string>> $rows
     */
    private function extractRtNomor(string $sheetName, array $rows, int $fallback): int
    {
        if (preg_match('/rt\s*0*(\d+)/i', $sheetName, $m)) {
            return (int) $m[1];
        }
        for ($i = 0; $i < min(5, count($rows)); $i++) {
            $line = implode(' ', $rows[$i] ?? []);
            if (preg_match('/data\s*rt\s*[:\-]?\s*0*(\d+)/i', $line, $m)) {
                return (int) $m[1];
            }
        }
        return $fallback > 0 ? $fallback : 1;
    }

    /**
     * Deteksi otomatis posisi kolom untuk menangani inkonsistensi RT 01–08.
     *
     * @param list<array<int, string>> $rows
     * @return array<string, int|string|null>
     */
    private function detectColumns(array $rows): array
    {
        $map = [
            'data_start' => 6,
            'no' => 0,
            'nama' => 1,
            'jml_kk' => 2,
            'jml_jiwa' => 3,
            'alamat' => 4,
            'status_rumah' => 5,
            'ket_lanjutan' => null,
            'kost' => 6,
            'pemilahan' => 7,
            'drum_layak' => 8,
            'drum_tidak' => 9,
            'loseda_layak' => 10,
            'loseda_tidak' => 11,
            'pit_layak' => 12,
            'pit_tidak' => 13,
            'empos_ya' => 14,
            'empos_tidak' => 15,
            'pengolahan_lain' => 16,
            'nonorg_1' => 17,
            'nonorg_2' => 18,
            'nonorg_mode' => 'sedekah_bank',
        ];

        $headerRows = array_slice($rows, 0, 8);
        foreach ($headerRows as $rIdx => $row) {
            $rowStr = strtoupper(implode(' ', $row));
            if (str_contains($rowStr, 'NAMA LENGKAP KEPALA KELUARGA')) {
                $map['data_start'] = $rIdx + 3;
                foreach ($row as $cIdx => $val) {
                    $u = strtoupper($val);
                    if (str_contains($u, 'NO') && $cIdx <= 1) {
                        $map['no'] = $cIdx;
                    } elseif (str_contains($u, 'NAMA LENGKAP')) {
                        $map['nama'] = $cIdx;
                    } elseif (str_contains($u, 'JML KK')) {
                        $map['jml_kk'] = $cIdx;
                    } elseif (str_contains($u, 'JML JIWA')) {
                        $map['jml_jiwa'] = $cIdx;
                    } elseif (str_contains($u, 'ALAMAT')) {
                        $map['alamat'] = $cIdx;
                    } elseif (str_contains($u, 'STATUS RUMAH')) {
                        $map['status_rumah'] = $cIdx;
                    } elseif (str_contains($u, 'KETERANGAN LANJUT') || str_contains($u, 'KETERANGAN LAIN')) {
                        $map['ket_lanjutan'] = $cIdx;
                    } elseif (str_contains($u, 'KHUSUS KOST') && $cIdx < 10) {
                        $map['kost'] = $cIdx;
                    } elseif (str_contains($u, 'STATUS PEMILAHAN')) {
                        $map['pemilahan'] = $cIdx;
                    }
                }
            }

            if (str_contains($rowStr, 'DRUM KOMPOSTER') || str_contains($rowStr, 'KETERANGAN LANJUT') || str_contains($rowStr, 'KETERANGAN LAIN')) {
                foreach ($row as $cIdx => $val) {
                    $u = strtoupper($val);
                    if (str_contains($u, 'KETERANGAN LANJUT') || str_contains($u, 'KETERANGAN LAIN')) {
                        $map['ket_lanjutan'] = $cIdx;
                    } elseif (str_contains($u, 'STATUS RUMAH')) {
                        $map['status_rumah'] = $cIdx;
                    } elseif (str_contains($u, 'DRUM KOMPOSTER')) {
                        $map['drum_layak'] = $cIdx;
                        $map['drum_tidak'] = $cIdx + 1;
                    } elseif (str_contains($u, 'LOSEDA')) {
                        $map['loseda_layak'] = $cIdx;
                        $map['loseda_tidak'] = $cIdx + 1;
                    } elseif (str_contains($u, 'KOMPOS PIT')) {
                        $map['pit_layak'] = $cIdx;
                        $map['pit_tidak'] = $cIdx + 1;
                    } elseif (str_contains($u, 'KANG EMPOS')) {
                        $map['empos_ya'] = $cIdx;
                        $map['empos_tidak'] = $cIdx + 1;
                        $map['pengolahan_lain'] = $cIdx + 2;
                    }
                }
            }

            if (str_contains($rowStr, 'SEDEKAH') || str_contains($rowStr, 'SEKAH') || str_contains($rowStr, 'BANK SAMPAH')) {
                $map['nonorg_mode'] = 'sedekah_bank';
                foreach ($row as $cIdx => $val) {
                    $u = strtoupper($val);
                    if (str_contains($u, 'SEDEKAH') || str_contains($u, 'SEKAH')) {
                        $map['nonorg_1'] = $cIdx;
                    } elseif (str_contains($u, 'BANK SAMPAH')) {
                        $map['nonorg_2'] = $cIdx;
                    }
                }
            } elseif (str_contains($rowStr, 'LAYAK') && str_contains($rowStr, 'YA')) {
                $lastYa = null;
                foreach ($row as $cIdx => $val) {
                    if (strtolower(trim($val)) === 'ya') {
                        $lastYa = $cIdx;
                    }
                }
                if ($lastYa !== null && $lastYa > ($map['empos_ya'] ?? 14)) {
                    $map['nonorg_mode'] = 'ya_tidak';
                    $map['nonorg_1'] = $lastYa;
                    $map['nonorg_2'] = $lastYa + 1;
                }
            }
        }

        return $map;
    }

    /**
     * @return array{0: int|null, 1: string|null}
     */
    private function parseNullableInt(string $raw, string $label): array
    {
        if ($raw === '' || $raw === '-') {
            return [null, null];
        }
        $cleaned = preg_replace('/[^\d]/', '', $raw) ?? '';
        if ($cleaned === '') {
            return [null, "{$label} tidak valid ('{$raw}')."];
        }
        $warn = ($cleaned !== $raw) ? "{$label} dibersihkan dari '{$raw}' menjadi '{$cleaned}'." : null;
        return [(int) $cleaned, $warn];
    }

    private function parseCount(string $raw): int
    {
        $raw = trim($raw);
        if ($raw === '') {
            return 0;
        }
        if ($this->isChecked($raw)) {
            return 1;
        }
        $digits = preg_replace('/[^\d]/', '', $raw) ?? '';
        return $digits !== '' ? (int) $digits : 0;
    }

    private function isChecked(string $raw): bool
    {
        $v = trim($raw);
        return $v === '√' || $v === '✓' || $v === '✔' || strtolower($v) === 'ya' || $v === '1';
    }

    private function cleanNama(string $raw): string
    {
        $clean = preg_replace('/\s*\*\s*(meninggal|pindah\s*kk|pindah|bercerai|dable|rumah\s*saudara)?/i', '', $raw) ?? $raw;
        $clean = preg_replace('/\s*\((double|duplikat|bukan)\)/i', '', $clean) ?? $clean;
        $clean = trim($clean, " \t\n\r\0\x0B*");
        return $clean !== '' ? $clean : $raw;
    }

    private function normalizeStatusRumah(string $raw): string
    {
        $u = strtolower(trim($raw));
        if (str_contains($u, 'milik')) {
            return 'milik';
        }
        if (str_contains($u, 'kontrak')) {
            return 'kontrakan';
        }
        if (str_contains($u, 'kost') || str_contains($u, 'kos')) {
            return 'kost';
        }
        return 'tidak_diketahui';
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function normalizePemilahan(string $raw): array
    {
        $u = strtolower(trim($raw));
        if ($u === '') {
            return ['tidak_diketahui', 0];
        }
        if (str_contains($u, 'mengolah')) {
            return ['mengolah', 1];
        }
        if (str_contains($u, 'sudah')) {
            return ['sudah_memilah', 0];
        }
        if (str_contains($u, 'belum')) {
            return ['belum_memilah', 0];
        }
        return ['tidak_diketahui', 0];
    }

    private function normalizeNonOrganik(string $mode, string $col1, string $col2): string
    {
        $c1 = $this->isChecked($col1);
        $c2 = $this->isChecked($col2);

        if ($mode === 'sedekah_bank') {
            if ($c2) {
                return 'bank_sampah';
            }
            if ($c1) {
                return 'sedekah';
            }
            return 'tidak_diketahui';
        }

        if ($c1) {
            return 'ya';
        }
        if ($c2) {
            return 'tidak';
        }
        return 'tidak_diketahui';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractUsaha(string $rawNama, string $rawStatusRumah, string $rawKet, string $rawKost): ?array
    {
        $ketLower = strtolower($rawKet);
        $namaLower = strtolower($rawNama);

        $jumlahKamar = null;
        $jumlahIsi = null;
        if ($rawKost !== '' && preg_match('/(\d+)/', $rawKost, $m)) {
            $jumlahKamar = (int) $m[1];
            if (preg_match('/isi\s*(\d+)/i', $rawKost, $m2)) {
                $jumlahIsi = (int) $m2[1];
            }
        }

        $isKost = ($jumlahKamar !== null) || str_contains($ketLower, 'kos') || str_contains($namaLower, 'kosan') || str_contains($namaLower, 'pondok');
        if ($isKost) {
            return [
                'nama_usaha' => str_contains($namaLower, 'kosan') || str_contains($namaLower, 'pondok') ? $rawNama : null,
                'kategori_usaha' => 'kost',
                'detail_usaha' => $rawKost !== '' ? $rawKost : ($rawKet !== '' ? $rawKet : 'Kosan'),
                'jumlah_kamar' => $jumlahKamar,
                'jumlah_kamar_terisi' => $jumlahIsi,
                'lokasi_usaha' => str_contains($ketLower, 'diluar') ? 'luar_wilayah' : 'dalam_rt',
            ];
        }

        if ($rawKet === '' || str_contains($ketLower, 'beda rw') || str_contains($ketLower, 'bukan warga') || str_contains($ketLower, 'tidak ikenal')) {
            return null;
        }

        $kategori = 'lainnya';
        if (str_contains($ketLower, 'warung') && (str_contains($ketLower, 'nasi') || str_contains($ketLower, 'goreng') || str_contains($ketLower, 'masak'))) {
            $kategori = 'kuliner';
        } elseif (str_contains($ketLower, 'nasgor') || str_contains($ketLower, 'gorengan')) {
            $kategori = 'kuliner';
        } elseif (str_contains($ketLower, 'warung')) {
            $kategori = 'warung';
        } elseif (str_contains($ketLower, 'konveksi') || str_contains($ketLower, 'penjait') || str_contains($ketLower, 'penjahit')) {
            $kategori = 'konveksi';
        } elseif (str_contains($ketLower, 'produksi') || str_contains($ketLower, 'tempe')) {
            $kategori = 'produksi';
        } elseif (str_contains($ketLower, 'atk')) {
            $kategori = 'toko_atk';
        }

        return [
            'nama_usaha' => null,
            'kategori_usaha' => $kategori,
            'detail_usaha' => $rawKet,
            'jumlah_kamar' => null,
            'jumlah_kamar_terisi' => null,
            'lokasi_usaha' => (str_contains($ketLower, 'diluar') || str_contains($ketLower, 'dijalan')) ? 'luar_wilayah' : 'dalam_rt',
        ];
    }
}
