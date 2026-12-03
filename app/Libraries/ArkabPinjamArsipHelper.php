<?php

namespace App\Libraries;

class ArkabPinjamArsipHelper
{
    public const STATUS_DIAJUKAN = 'Diajukan';
    public const STATUS_DIPINJAM = 'Dipinjam';
    public const STATUS_DIKEMBALIKAN = 'Dikembalikan';

    public const DEFAULT_PREFIX_NOMOR = 'REG-ARS';
    public const DEFAULT_KODE_SATKER = 'BKK-BDG';
    public const DEFAULT_BATAS_WAKTU_HARI = 7;
    public const DEFAULT_MAX_BATAS_WAKTU_HARI = 30;
    public const PDF_NOMOR_MODE_SRIKANDI = 'srikandi';
    public const PDF_NOMOR_MODE_REGISTRASI = 'registrasi';
    public const DEFAULT_PERNYATAAN_TANGGUNG_JAWAB = 'Saya menyatakan bertanggung jawab penuh atas keutuhan, kerahasiaan, keamanan fisik maupun informasi arsip yang dipinjam, tidak mengalihmediakan/menggandakan tanpa izin, serta bersedia mengembalikan tepat waktu sesuai ketentuan kearsipan yang berlaku.';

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
    public static function formatNomorRegistrasi(
        int $urut,
        int $bulan,
        int $tahun,
        string $prefix = self::DEFAULT_PREFIX_NOMOR,
        string $kodeSatker = self::DEFAULT_KODE_SATKER
    ): string {
        $urutFormatted = str_pad((string) max(1, $urut), 3, '0', STR_PAD_LEFT);
        $roman = self::ROMAN_BULAN[$bulan] ?? str_pad((string) $bulan, 2, '0', STR_PAD_LEFT);
        $cleanPrefix = self::sanitizeCodeSegment($prefix, self::DEFAULT_PREFIX_NOMOR);
        $cleanSatker = self::sanitizeCodeSegment($kodeSatker, self::DEFAULT_KODE_SATKER);

        return sprintf('%s/%s/%s/%s/%04d', $cleanPrefix, $urutFormatted, $cleanSatker, $roman, $tahun);
    }

    public static function sanitizeCodeSegment(string $raw, string $fallback): string
    {
        $clean = strtoupper(trim($raw));
        $clean = (string) preg_replace('/[^A-Z0-9_-]+/', '-', $clean);
        $clean = trim($clean, '-');

        return $clean !== '' ? $clean : $fallback;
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

    /**
     * @param mixed $raw
     * @return list<int>
     */
    public static function decodeIdList($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : (trim($raw) !== '' ? explode(',', $raw) : []);
        }
        if (!is_array($raw)) {
            return [];
        }

        $seen = [];
        $clean = [];
        foreach ($raw as $val) {
            $id = (int) $val;
            if ($id > 0 && !isset($seen[$id])) {
                $seen[$id] = true;
                $clean[] = $id;
            }
        }

        return $clean;
    }

    /**
     * Normalisasi baris pengaturan manajemen Pinjam Arsip.
     */
    public static function normalizeSettingRow(?array $row): array
    {
        $row = is_array($row) ? $row : [];

        $maxHari = (int) ($row['max_batas_waktu_hari'] ?? self::DEFAULT_MAX_BATAS_WAKTU_HARI);
        $maxHari = max(1, min(365, $maxHari));

        $defaultHari = (int) ($row['default_batas_waktu_hari'] ?? self::DEFAULT_BATAS_WAKTU_HARI);
        $defaultHari = max(1, min($maxHari, $defaultHari));

        $pdfMode = trim((string) ($row['pdf_nomor_mode'] ?? self::PDF_NOMOR_MODE_SRIKANDI));
        if (!in_array($pdfMode, [self::PDF_NOMOR_MODE_SRIKANDI, self::PDF_NOMOR_MODE_REGISTRASI], true)) {
            $pdfMode = self::PDF_NOMOR_MODE_SRIKANDI;
        }

        $pernyataan = trim((string) ($row['pernyataan_tanggung_jawab'] ?? ''));
        if ($pernyataan === '') {
            $pernyataan = self::DEFAULT_PERNYATAAN_TANGGUNG_JAWAB;
        }

        return [
            'id_setting'                  => (int) ($row['id_setting'] ?? 1),
            'prefix_nomor'                => self::sanitizeCodeSegment((string) ($row['prefix_nomor'] ?? ''), self::DEFAULT_PREFIX_NOMOR),
            'kode_satker'                 => self::sanitizeCodeSegment((string) ($row['kode_satker'] ?? ''), self::DEFAULT_KODE_SATKER),
            'default_batas_waktu_hari'    => $defaultHari,
            'max_batas_waktu_hari'        => $maxHari,
            'default_id_pegawai_pimpinan' => !empty($row['default_id_pegawai_pimpinan']) ? (int) $row['default_id_pegawai_pimpinan'] : 0,
            'default_id_pegawai_petugas'  => !empty($row['default_id_pegawai_petugas']) ? (int) $row['default_id_pegawai_petugas'] : 0,
            'pengelola_ids'               => self::decodeIdList($row['pengelola_user_ids'] ?? ($row['pengelola_ids'] ?? [])),
            'pimpinan_ids'                => self::decodeIdList($row['pimpinan_pegawai_ids'] ?? ($row['pimpinan_ids'] ?? [])),
            'petugas_ids'                 => self::decodeIdList($row['petugas_pegawai_ids'] ?? ($row['petugas_ids'] ?? [])),
            'enforce_role_restriction'    => !empty($row['enforce_role_restriction']),
            'pdf_nomor_mode'              => $pdfMode,
            'pernyataan_tanggung_jawab'   => $pernyataan,
        ];
    }

    /**
     * Hitung tanggal jatuh tempo pengembalian (YYYY-MM-DD) dari tanggal_pinjam / tanggal_pengajuan + batas_waktu_hari.
     */
    public static function computeDueDateYmd(array $row): ?string
    {
        $baseDate = trim((string) ($row['tanggal_pinjam'] ?? ''));
        if ($baseDate === '') {
            $baseDate = trim((string) ($row['tanggal_pengajuan'] ?? ''));
        }
        $ts = strtotime($baseDate);
        if ($ts === false) {
            return null;
        }
        $hari = max(1, (int) ($row['batas_waktu_hari'] ?? self::DEFAULT_BATAS_WAKTU_HARI));

        return date('Y-m-d', strtotime('+' . $hari . ' days', $ts));
    }

    /**
     * Cek apakah peminjaman melewati batas waktu pengembalian.
     */
    public static function isOverdueRecord(array $row, ?string $todayYmd = null): bool
    {
        $status = (string) ($row['status_peminjaman'] ?? self::resolveStatusFromRecord($row));
        if ($status === self::STATUS_DIKEMBALIKAN) {
            return false;
        }
        $due = self::computeDueDateYmd($row);
        if ($due === null) {
            return false;
        }
        $today = $todayYmd ?? date('Y-m-d');

        return $due < $today;
    }

    public static function canUserManage(int $userId, string $sessionRole, array $setting): bool
    {
        if (strtolower(trim($sessionRole)) === 'admin') {
            return true;
        }
        $pengelolaIds = $setting['pengelola_ids'] ?? [];

        return $userId > 0 && in_array($userId, $pengelolaIds, true);
    }

    public static function canUserSignRole(
        string $signRole,
        int $userId,
        int $pegawaiId,
        string $sessionRole,
        array $setting
    ): bool {
        if (self::canUserManage($userId, $sessionRole, $setting)) {
            return true;
        }
        if (empty($setting['enforce_role_restriction'])) {
            return true;
        }
        if ($signRole === 'peminjam' || $signRole === 'kembali_peminjam') {
            return true;
        }
        if ($signRole === 'pimpinan') {
            $allowed = $setting['pimpinan_ids'] ?? [];
            return empty($allowed) || ($pegawaiId > 0 && in_array($pegawaiId, $allowed, true));
        }
        if ($signRole === 'petugas' || $signRole === 'kembali_petugas') {
            $allowed = $setting['petugas_ids'] ?? [];
            return empty($allowed) || ($pegawaiId > 0 && in_array($pegawaiId, $allowed, true));
        }

        return false;
    }
}
