<?php

namespace App\Libraries;

class AbsBmnBastHelper
{
    public const HARI_MAP = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public const BULAN_MAP = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Unserialize data_barang dari abs_lokasi secara aman dan normalkan field penting BMN.
     *
     * @return array<string, string>
     */
    public static function parseDataBarang(?string $raw): array
    {
        $arr = [];
        if ($raw !== null && $raw !== '') {
            $unserialized = @unserialize($raw);
            if (is_array($unserialized)) {
                $arr = $unserialized;
            }
        }

        $getFirst = static function (array $source, array $keys): string {
            foreach ($keys as $key) {
                if (isset($source[$key])) {
                    $val = trim((string) $source[$key]);
                    if ($val !== '' && $val !== '-') {
                        return $val;
                    }
                }
            }
            return '';
        };

        $kodeBarang = $getFirst($arr, ['Kode Barang', 'kode_barang']);
        $namaBarang = $getFirst($arr, ['Nama Barang', 'nama_barang']);
        if ($namaBarang === '' && !empty($arr)) {
            $firstVal = trim((string) reset($arr));
            if ($firstVal !== '') {
                $namaBarang = $firstVal;
            }
        }
        $merk = $getFirst($arr, ['Merk', 'Merek', 'merk', 'merek']);
        $tipe = $getFirst($arr, ['Tipe', 'Type', 'tipe', 'type']);
        $merkTipe = trim(implode(' / ', array_values(array_filter([$merk, $tipe], static fn (string $v): bool => $v !== ''))));
        $nup = $getFirst($arr, ['NUP', 'nup']);
        $noRegister = $getFirst($arr, ['Kode Register', 'No Register', 'No. Register', 'Nomor Register', 'Register']);
        $jenisBmn = $getFirst($arr, ['Jenis BMN', 'jenis_bmn']);
        $kondisi = $getFirst($arr, ['Kondisi', 'kondisi']);
        $tglPerolehan = $getFirst($arr, ['Tanggal Perolehan', 'Tgl Perolehan', 'tgl_perolehan', 'tanggal_perolehan', 'Tahun Perolehan', 'tahun_perolehan']);
        $nilaiPerolehan = $getFirst($arr, ['Nilai Perolehan', 'nilai_perolehan']);

        $normalized = [];
        foreach ($arr as $k => $v) {
            $nk = strtolower(trim((string) $k));
            if ($nk !== '' && !array_key_exists($nk, $normalized)) {
                $normalized[$nk] = trim((string) $v);
            }
        }
        $tahunPerolehan = self::extractTahunPerolehan($normalized);

        return [
            'kode_barang'     => $kodeBarang,
            'nama_barang'     => $namaBarang,
            'merk'            => $merk,
            'tipe'            => $tipe,
            'merk_tipe'       => $merkTipe,
            'nup'             => $nup,
            'no_register'     => $noRegister,
            'jenis_bmn'       => $jenisBmn,
            'kondisi'         => $kondisi,
            'tgl_perolehan'   => $tglPerolehan,
            'tahun_perolehan' => $tahunPerolehan,
            'nilai_perolehan' => $nilaiPerolehan,
        ];
    }

    /**
     * Ekstrak 4-digit tahun perolehan dari array data_barang dengan kunci huruf kecil ternormalisasi.
     */
    public static function extractTahunPerolehan(array $normalized): string
    {
        $candidateKeys = [
            'tahun perolehan',
            'tahun_perolehan',
            'thn perolehan',
            'thn_perolehan',
            'tanggal perolehan',
            'tgl perolehan',
            'tgl_perolehan',
            'tanggal_perolehan',
        ];

        foreach ($candidateKeys as $key) {
            if (!isset($normalized[$key])) {
                continue;
            }
            $val = trim((string) $normalized[$key]);
            if ($val === '' || $val === '-') {
                continue;
            }
            if (preg_match('/\b((?:19|20)\d{2})\b/', $val, $m) === 1) {
                return $m[1];
            }
            if (is_numeric($val)) {
                $num = (float) $val;
                if ($num >= 20000 && $num <= 80000) {
                    $year = gmdate('Y', (int) round(($num - 25569) * 86400));
                    if ((int) $year >= 1900 && (int) $year <= 2099) {
                        return $year;
                    }
                }
            }
        }

        return '';
    }

    /**
     * Tentukan apakah baris abs_lokasi tergolong BMN belum terdistribusi.
     */
    public static function isUndistributed(array $row): bool
    {
        $idUnitKerja = (int) ($row['id_unit_kerja'] ?? 0);
        $statusTersedia = trim((string) ($row['status_tersedia'] ?? ''));

        return $idUnitKerja <= 0 || strcasecmp($statusTersedia, 'Tersedia') !== 0;
    }

    /**
     * Format nomor surat BAST standar ABS-BMN/{nomor_urut}/{bulan}/{tahun}.
     */
    public static function formatNomorBast(int $nomorUrut, int $bulan, int $tahun): string
    {
        $urutSafe = max(1, $nomorUrut);
        $bulanSafe = max(1, min(12, $bulan));
        $tahunSafe = max(2000, $tahun);

        return sprintf('ABS-BMN/%03d/%02d/%04d', $urutSafe, $bulanSafe, $tahunSafe);
    }

    /**
     * Pecah tanggal YYYY-MM-DD menjadi bagian narasi BAST Bahasa Indonesia.
     *
     * @return array{hari: string, tanggal: string, bulan: string, tahun: string}
     */
    public static function buildTanggalNarasi(string $ymd): array
    {
        $ts = strtotime($ymd);
        if ($ts === false) {
            $ts = time();
        }

        $w = (int) date('w', $ts);
        $m = (int) date('n', $ts);

        return [
            'hari'    => self::HARI_MAP[$w] ?? 'Senin',
            'tanggal' => date('d', $ts),
            'bulan'   => self::BULAN_MAP[$m] ?? 'Januari',
            'tahun'   => date('Y', $ts),
        ];
    }

    /**
     * Terapkan filter lokasi & kategori ekspor QR pada model atau query builder abs_lokasi.
     * Nilai '' / 'all' mengabaikan filter kolom; nilai '0' menyaring item belum terlokasi (NULL / 0 / '').
     *
     * @param object $target Model atau Query Builder CodeIgniter
     */
    public static function applyQrLocationFilter(object $target, array $filters): void
    {
        $map = [
            'unit_kerja' => 'id_unit_kerja',
            'lantai'     => 'id_abs_lantai',
            'ruang'      => 'id_abs_ruang',
            'jenis'      => 'id_abs_jenis',
        ];

        foreach ($map as $inputKey => $column) {
            $raw = trim((string) ($filters[$inputKey] ?? ''));
            if ($raw === '' || strtolower($raw) === 'all') {
                continue;
            }
            if ($raw === '0') {
                $target->groupStart()
                    ->where($column . ' IS NULL')
                    ->orWhere($column, 0)
                    ->orWhere($column, '')
                ->groupEnd();
                continue;
            }
            $target->where($column, (int) $raw);
        }
    }
}
