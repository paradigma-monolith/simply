<?php

namespace App\Libraries;

class ArkabPinjamArsipHelper
{
    public const STATUS_DIAJUKAN = 'Diajukan';
    public const STATUS_DIPINJAM = 'Dipinjam';
    public const STATUS_DIKEMBALIKAN = 'Dikembalikan';

    public const TUJUAN_OPTIONS = [
        'Kedinasan',
        'Penelitian',
        'Layanan Publik',
        'Lainnya',
    ];

    public const JENIS_ARSIP_OPTIONS = [
        'Arsip Konvensional / Tekstual (Kertas)',
        'Arsip Kartografik / Kearsitekturan (Peta/Gambar)',
        'Arsip Foto / Rekaman Suara / Video',
        'Arsip Elektronik / Digital / Media Baru',
    ];

    public const KONDISI_KEMBALI_OPTIONS = [
        'Lengkap & Baik',
        'Rusak/Kurang',
    ];

    public const ROMAN_BULAN = [
        1  => 'I',
        2  => 'II',
        3  => 'III',
        4  => 'IV',
        5  => 'V',
        6  => 'VI',
        7  => 'VII',
        8  => 'VIII',
        9  => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /**
     * Format nomor registrasi otomatis formulir peminjaman arsip:
     * REG-ARS/001/BKK-BDG/XII/2026
     */
    public static function formatNomorRegistrasi(int $urut, int $bulan, int $tahun): string
    {
        $urutFormatted = str_pad((string) max(1, $urut), 3, '0', STR_PAD_LEFT);
        $roman = self::ROMAN_BULAN[$bulan] ?? str_pad((string) $bulan, 2, '0', STR_PAD_LEFT);

        return sprintf('REG-ARS/%s/BKK-BDG/%s/%04d', $urutFormatted, $roman, $tahun);
    }

    /**
     * Normalisasi pilihan Jenis / Bentuk Arsip dari form atau JSON database.
     *
     * @param mixed $raw
     * @return list<string>
     */
    public static function normalizeJenisArsip($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : ($raw !== '' ? [$raw] : []);
        }
        if (!is_array($raw)) {
            return [];
        }

        $allowed = array_flip(self::JENIS_ARSIP_OPTIONS);
        $clean = [];
        foreach ($raw as $val) {
            $v = trim((string) $val);
            if ($v !== '' && isset($allowed[$v]) && !in_array($v, $clean, true)) {
                $clean[] = $v;
            }
        }

        return $clean;
    }

    /**
     * Normalisasi baris rincian arsip yang dipinjam dan buang baris kosong.
     *
     * @return list<array<string, string>>
     */
    public static function normalizeItems(array $itemsInput): array
    {
        $clean = [];
        foreach ($itemsInput as $row) {
            if (!is_array($row)) {
                continue;
            }
            $kode = trim((string) ($row['kode_arsip'] ?? ''));
            $judul = trim((string) ($row['judul_arsip'] ?? ''));
            $tahun = trim((string) ($row['tahun_kurun'] ?? ''));
            $jumlah = trim((string) ($row['jumlah'] ?? ''));
            $ket = trim((string) ($row['keterangan_kondisi'] ?? ''));

            if ($kode === '' && $judul === '' && $tahun === '' && $jumlah === '' && $ket === '') {
                continue;
            }

            $clean[] = [
                'kode_arsip'         => $kode,
                'judul_arsip'        => $judul !== '' ? $judul : ($kode !== '' ? $kode : '-'),
                'tahun_kurun'        => $tahun,
                'jumlah'             => $jumlah,
                'keterangan_kondisi' => $ket,
            ];
        }

        return $clean;
    }

    /**
     * Validasi & sanitasi PNG data URI tanda tangan cursor (reuse helper BAST BMN).
     */
    public static function sanitizeSignatureDataUri(?string $raw): string
    {
        return AbsBmnBastHelper::sanitizeSignatureDataUri($raw);
    }

    /**
     * Tentukan status peminjaman arsip berdasarkan data pengesahan dan pengembalian.
     */
    public static function resolveStatusFromRecord(array $row): string
    {
        $hasKembali = !empty($row['tanggal_kembali'])
            || trim((string) ($row['kondisi_kembali'] ?? '')) !== ''
            || (!empty($row['kembali_peminjam_ttd']) && !empty($row['kembali_petugas_ttd']));
        if ($hasKembali) {
            return self::STATUS_DIKEMBALIKAN;
        }

        $hasDipinjam = !empty($row['tanggal_pinjam'])
            || !empty($row['pimpinan_ttd'])
            || !empty($row['petugas_ttd']);
        if ($hasDipinjam) {
            return self::STATUS_DIPINJAM;
        }

        return self::STATUS_DIAJUKAN;
    }
}
