<?php

declare(strict_types=1);

namespace App\Libraries;

class AbsenDashboardHelper
{
    /**
     * Cek apakah sesi saat ini dimiliki oleh Super Admin.
     *
     * @param string|null       $role
     * @param array<int, mixed> $accessMenu
     */
    public static function isSuperAdminSession(?string $role, array $accessMenu): bool
    {
        if (strtolower(trim((string) $role)) === 'admin') {
            return true;
        }

        foreach ($accessMenu as $menu) {
            if (is_string($menu) && strcasecmp(trim($menu), 'Admin') === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Validasi format tanggal YYYY-MM-DD, fallback ke tanggal hari ini jika tidak valid.
     */
    public static function normalizeTanggal(?string $input, ?string $today = null): string
    {
        $fallback = $today !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $today)
            ? $today
            : date('Y-m-d');

        $candidate = trim((string) $input);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $candidate)) {
            return $fallback;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $candidate));
        if (!checkdate($month, $day, $year)) {
            return $fallback;
        }

        return $candidate;
    }

    /**
     * Normalisasi rentang tanggal (tanggal_awal .. tanggal_akhir), swap otomatis jika terbalik.
     *
     * @return array{tanggal_awal: string, tanggal_akhir: string, is_range: bool, total_hari: int}
     */
    public static function normalizeTanggalRange(?string $startInput, ?string $endInput = null, ?string $today = null): array
    {
        $rawStart = trim((string) $startInput);
        $rawEnd = $endInput !== null ? trim($endInput) : '';

        if ($rawEnd === '' && preg_match('/^(\d{4}-\d{2}-\d{2})\s*(?:-|s\/?d)\s*(\d{4}-\d{2}-\d{2})$/i', $rawStart, $m) === 1) {
            $rawStart = $m[1];
            $rawEnd = $m[2];
        }

        $start = self::normalizeTanggal($rawStart, $today);
        $end = $rawEnd !== '' ? self::normalizeTanggal($rawEnd, $start) : $start;

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        $tsStart = strtotime($start) ?: 0;
        $tsEnd = strtotime($end) ?: $tsStart;
        $totalHari = max(1, (int) round(($tsEnd - $tsStart) / 86400) + 1);

        return [
            'tanggal_awal'  => $start,
            'tanggal_akhir' => $end,
            'is_range'      => $start !== $end,
            'total_hari'    => $totalHari,
        ];
    }

    /**
     * Identifikasi akun layanan/kiosk non-pegawai (mis. "Wilker Cirebon" dengan NIP 00000000...).
     *
     * @param array<string, mixed> $pegawai
     */
    public static function isServiceAccountPegawai(array $pegawai): bool
    {
        $cleanNip = preg_replace('/\s+/', '', (string) ($pegawai['nip'] ?? ''));
        if ($cleanNip !== '' && preg_match('/^0{6,}/', $cleanNip) === 1) {
            return true;
        }

        $nama = strtolower(trim((string) ($pegawai['nama'] ?? '')));
        if ($cleanNip === '' && str_starts_with($nama, 'wilker ')) {
            return true;
        }

        return false;
    }

    /**
     * Identifikasi apakah pegawai termasuk pegawai DUK (ASN aktif: PNS / PPPK) dan bukan akun layanan.
     *
     * @param array<string, mixed> $pegawai
     */
    public static function isDukPegawai(array $pegawai): bool
    {
        if (self::isServiceAccountPegawai($pegawai)) {
            return false;
        }

        $statusName = strtoupper(trim((string) ($pegawai['status_pegawai'] ?? '')));
        if (in_array($statusName, ['PNS', 'PPPK'], true)) {
            return true;
        }

        $statusId = (int) ($pegawai['id_status_pegawai'] ?? 0);
        return in_array($statusId, [2, 3], true);
    }

    /**
     * Klasifikasikan status kehadiran seorang pegawai pada tanggal terpilih.
     *
     * @param array<string, mixed>      $employee
     * @param array<string, mixed>|null $absenRow
     * @param array<string, mixed>|null $cutiInfo
     *
     * @return array<string, mixed>
     */
    public static function classifyAttendanceRow(array $employee, ?array $absenRow, ?array $cutiInfo = null): array
    {
        $statusMasukRaw = strtoupper(trim((string) ($absenRow['status_masuk'] ?? '')));
        $jamMasuk = trim((string) ($absenRow['jam_masuk'] ?? ''));
        $jamPulang = trim((string) ($absenRow['jam_pulang'] ?? ''));
        $hasAbsen = ($absenRow !== null && ($jamMasuk !== '' || $statusMasukRaw !== ''));

        $mode = 'BELUM';
        $modeLabel = 'Belum Absen';
        $ketepatan = 'belum_absen';
        $ketepatanLabel = 'Belum Absen';

        if ($hasAbsen) {
            if (in_array($statusMasukRaw, ['WFO', 'WFA', 'DL'], true)) {
                $mode = $statusMasukRaw;
            } else {
                $mode = 'WFO';
            }

            $modeLabel = match ($mode) {
                'WFA' => 'WFA',
                'DL'  => 'Dinas Luar',
                default => 'WFO',
            };

            if ($mode === 'DL') {
                $ketepatan = 'tepat_waktu';
                $ketepatanLabel = 'Dinas Luar';
            } else {
                $statusCheck = self::evaluatePunctuality(
                    $jamMasuk !== '' ? $jamMasuk : null,
                    $jamPulang !== '' ? $jamPulang : null,
                    $absenRow['aturan_jam_masuk'] ?? null,
                    $absenRow['aturan_jam_pulang'] ?? null,
                    $absenRow['toleransi_keterlambatan'] ?? null
                );

                if ($statusCheck['masuk'] === 'kuning') {
                    $ketepatan = 'toleransi';
                    $ketepatanLabel = 'Dalam Toleransi';
                } elseif ($statusCheck['masuk'] === 'merah') {
                    $ketepatan = 'terlambat';
                    $ketepatanLabel = 'Terlambat';
                } else {
                    $ketepatan = 'tepat_waktu';
                    $ketepatanLabel = 'Tepat Waktu';
                }
            }
        } elseif ($cutiInfo !== null) {
            $mode = 'CUTI';
            $jenisCuti = trim((string) ($cutiInfo['jenis_permohonan'] ?? 'Cuti'));
            $modeLabel = $jenisCuti !== '' ? $jenisCuti : 'Cuti';
            $ketepatan = 'cuti';
            $ketepatanLabel = 'Sedang ' . $modeLabel;
        }

        $unitId = (int) ($employee['id_unit_kerja'] ?? 0);
        $unitName = trim((string) ($employee['unit_kerja'] ?? ''));
        if ($unitName === '') {
            $unitName = 'Belum Ditentukan';
        }

        $evalMasuk = $absenRow['eval_masuk'] ?? null;
        $zonaStatus = 'none';
        $zonaLabel = '-';
        if ($hasAbsen && is_array($evalMasuk)) {
            $cellClass = (string) ($evalMasuk['cell_class'] ?? '');
            if ($mode === 'DL') {
                $zonaStatus = 'dl';
                $zonaLabel = 'Dinas Luar';
            } elseif ($cellClass === 'table-success') {
                $zonaStatus = 'dalam_zona';
                $zonaLabel = 'Sesuai Zona';
            } elseif ($cellClass === 'table-warning') {
                $zonaStatus = 'wfa_luar';
                $zonaLabel = 'WFA / Cek Lokasi';
            } elseif ($cellClass === 'table-danger') {
                $zonaStatus = 'luar_zona';
                $zonaLabel = 'Di Luar Zona';
            }
        }

        return [
            'id_absen'         => $absenRow['id_absen'] ?? null,
            'id_data_pegawai'  => (int) ($employee['id_data_pegawai'] ?? 0),
            'nama'             => (string) ($employee['nama'] ?? '-'),
            'nip'              => (string) ($employee['nip'] ?? ''),
            'jabatan'          => (string) ($employee['jabatan'] ?? ''),
            'golongan'         => (string) ($employee['golongan'] ?? ''),
            'tim_kerja'        => (string) ($employee['tim_kerja'] ?? ''),
            'status_pegawai'   => (string) ($employee['status_pegawai'] ?? ''),
            'id_unit_kerja'    => $unitId,
            'unit_kerja'       => $unitName,
            'lokasi_unit'      => (string) ($employee['lokasi_unit'] ?? ''),
            'sudah_absen'      => $hasAbsen,
            'is_cuti'          => !$hasAbsen && $cutiInfo !== null,
            'sudah_pulang'     => $jamPulang !== '',
            'mode'             => $mode,
            'mode_label'       => $modeLabel,
            'ketepatan'        => $ketepatan,
            'ketepatan_label'  => $ketepatanLabel,
            'jam_masuk'        => $jamMasuk,
            'tanggal_absen'    => $jamMasuk !== '' ? substr($jamMasuk, 0, 10) : '',
            'jam_masuk_short'  => $jamMasuk !== '' ? substr($jamMasuk, 11, 5) : '-',
            'jam_pulang'       => $jamPulang,
            'jam_pulang_short' => $jamPulang !== '' ? substr($jamPulang, 11, 5) : '-',
            'alamat_masuk'     => trim((string) ($absenRow['alamat_masuk'] ?? '')),
            'alamat_pulang'    => trim((string) ($absenRow['alamat_pulang'] ?? '')),
            'keterangan'       => trim((string) ($absenRow['keterangan'] ?? '')),
            'status_pulang'    => strtoupper(trim((string) ($absenRow['status_pulang'] ?? ''))),
            'zona_status'      => $zonaStatus,
            'zona_label'       => $zonaLabel,
            'extra_records'    => (int) ($absenRow['extra_records'] ?? 0),
        ];
    }

    /**
     * Agregasi KPI global, rekap per Wilker, dan baris detail pegawai.
     *
     * @param array<int, array<string, mixed>>      $employees
     * @param array<int, array<string, mixed>>      $absenRows
     * @param array<int, array<string, mixed>>      $units
     * @param array<int, array<string, mixed>>      $cutiByPegawai Map id_data_pegawai => cuti row
     *
     * @return array{
     *   summary: array<string, int|float>,
     *   wilkers: array<int, array<string, mixed>>,
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public static function buildWilkerSummaryAndRows(
        array $employees,
        array $absenRows,
        array $units,
        array $cutiByPegawai = [],
        bool $isRange = false
    ): array {
        $absenByPegawai = [];
        $absenRangeByPegawai = [];

        foreach ($absenRows as $aRow) {
            $pid = (int) ($aRow['id_data_pegawai'] ?? 0);
            if ($pid <= 0) {
                continue;
            }

            if ($isRange) {
                $dateKey = substr(trim((string) ($aRow['jam_masuk'] ?? '')), 0, 10);
                if ($dateKey === '') {
                    $dateKey = 'row_' . count($absenRangeByPegawai[$pid] ?? []);
                }
                if (!isset($absenRangeByPegawai[$pid][$dateKey])) {
                    $absenRangeByPegawai[$pid][$dateKey] = $aRow + ['extra_records' => 0];
                } else {
                    $existing = $absenRangeByPegawai[$pid][$dateKey];
                    $existingCount = (int) ($existing['extra_records'] ?? 0);
                    $existingHasPulang = trim((string) ($existing['jam_pulang'] ?? '')) !== '';
                    $newHasPulang = trim((string) ($aRow['jam_pulang'] ?? '')) !== '';
                    if (!$existingHasPulang && $newHasPulang) {
                        $absenRangeByPegawai[$pid][$dateKey] = $aRow + ['extra_records' => $existingCount + 1];
                    } else {
                        $absenRangeByPegawai[$pid][$dateKey]['extra_records'] = $existingCount + 1;
                    }
                }
                continue;
            }

            if (!isset($absenByPegawai[$pid])) {
                $absenByPegawai[$pid] = $aRow + ['extra_records' => 0];
            } else {
                $existing = $absenByPegawai[$pid];
                $existingCount = (int) ($existing['extra_records'] ?? 0);
                // Prioritaskan baris yang sudah memiliki jam_pulang atau jam_masuk lebih awal/terbaru
                $existingHasPulang = trim((string) ($existing['jam_pulang'] ?? '')) !== '';
                $newHasPulang = trim((string) ($aRow['jam_pulang'] ?? '')) !== '';
                if (!$existingHasPulang && $newHasPulang) {
                    $absenByPegawai[$pid] = $aRow + ['extra_records' => $existingCount + 1];
                } else {
                    $absenByPegawai[$pid]['extra_records'] = $existingCount + 1;
                }
            }
        }

        $wilkerBuckets = [];
        foreach ($units as $u) {
            $uid = (int) ($u['id_unit_kerja'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            $wilkerBuckets[$uid] = self::emptyWilkerBucket(
                $uid,
                (string) ($u['unit_kerja'] ?? ('Wilker #' . $uid)),
                (string) ($u['lokasi'] ?? '')
            );
        }

        $rows = [];
        $summary = [
            'total_pegawai'    => 0,
            'pegawai_hadir'    => 0,
            'sudah_absen'      => 0,
            'belum_absen'      => 0,
            'cuti'             => 0,
            'tepat_waktu'      => 0,
            'toleransi'        => 0,
            'terlambat'        => 0,
            'wfo'              => 0,
            'wfa'              => 0,
            'dl'               => 0,
            'sudah_pulang'     => 0,
            'persentase_hadir' => 0.0,
        ];

        foreach ($employees as $emp) {
            if (!self::isDukPegawai($emp)) {
                continue;
            }

            $pid = (int) ($emp['id_data_pegawai'] ?? 0);
            if ($pid <= 0) {
                continue;
            }

            $empUnitId = (int) ($emp['id_unit_kerja'] ?? 0);
            $empUnitName = trim((string) ($emp['unit_kerja'] ?? ''));
            if ($empUnitName === '') {
                $empUnitName = 'Belum Ditentukan';
            }
            if (!isset($wilkerBuckets[$empUnitId])) {
                $wilkerBuckets[$empUnitId] = self::emptyWilkerBucket(
                    $empUnitId,
                    $empUnitName,
                    (string) ($emp['lokasi_unit'] ?? '')
                );
            }

            $summary['total_pegawai']++;
            $wilkerBuckets[$empUnitId]['total_pegawai']++;

            if ($isRange && !empty($absenRangeByPegawai[$pid])) {
                $summary['pegawai_hadir']++;
                $wilkerBuckets[$empUnitId]['pegawai_hadir']++;

                foreach ($absenRangeByPegawai[$pid] as $aRow) {
                    $row = self::classifyAttendanceRow($emp, $aRow, $cutiByPegawai[$pid] ?? null);
                    $rows[] = $row;
                    self::accumulateAttendanceLogCounters($summary, $row);
                    self::accumulateAttendanceLogCounters($wilkerBuckets[$empUnitId], $row);
                }
                continue;
            }

            $singleAbsen = $isRange ? null : ($absenByPegawai[$pid] ?? null);
            $row = self::classifyAttendanceRow(
                $emp,
                $singleAbsen,
                $cutiByPegawai[$pid] ?? null
            );
            $rows[] = $row;

            if (!empty($row['sudah_absen'])) {
                $summary['pegawai_hadir']++;
                $wilkerBuckets[$empUnitId]['pegawai_hadir']++;
            }

            self::accumulateAttendanceLogCounters($summary, $row);
            self::accumulateAttendanceLogCounters($wilkerBuckets[$empUnitId], $row);
        }

        $summary['persentase_hadir'] = $summary['total_pegawai'] > 0
            ? round(($summary['pegawai_hadir'] / $summary['total_pegawai']) * 100, 1)
            : 0.0;

        $wilkers = [];
        foreach ($wilkerBuckets as $bucket) {
            $bucket['persentase_hadir'] = $bucket['total_pegawai'] > 0
                ? round(($bucket['pegawai_hadir'] / $bucket['total_pegawai']) * 100, 1)
                : 0.0;
            $bucket['short_name'] = self::shortenUnitName((string) $bucket['unit_kerja']);
            $wilkers[] = $bucket;
        }

        // Urutkan Induk terlebih dahulu, diikuti unit kerja lainnya secara alfabetis
        usort($wilkers, static function (array $a, array $b): int {
            $aInduk = stripos((string) $a['unit_kerja'], 'Balai Kekarantinaan Kesehatan') !== false ? 0 : 1;
            $bInduk = stripos((string) $b['unit_kerja'], 'Balai Kekarantinaan Kesehatan') !== false ? 0 : 1;
            if ($aInduk !== $bInduk) {
                return $aInduk <=> $bInduk;
            }
            if ((int) $a['id_unit_kerja'] === 0) {
                return 1;
            }
            if ((int) $b['id_unit_kerja'] === 0) {
                return -1;
            }
            return strcasecmp((string) $a['unit_kerja'], (string) $b['unit_kerja']);
        });

        // Urutkan baris pegawai: Sudah Absen terbaru di atas -> Cuti -> Belum Absen (alfabetis)
        usort($rows, static function (array $a, array $b): int {
            $rankA = $a['sudah_absen'] ? 0 : ($a['is_cuti'] ? 1 : 2);
            $rankB = $b['sudah_absen'] ? 0 : ($b['is_cuti'] ? 1 : 2);
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }
            if ($rankA === 0) {
                $cmpJam = strcmp((string) $b['jam_masuk'], (string) $a['jam_masuk']);
                if ($cmpJam !== 0) {
                    return $cmpJam;
                }
            }
            return strcasecmp((string) $a['nama'], (string) $b['nama']);
        });

        return [
            'summary' => $summary,
            'wilkers' => $wilkers,
            'rows'    => $rows,
        ];
    }

    public static function shortenUnitName(string $unitName): string
    {
        $trimmed = trim($unitName);
        if (stripos($trimmed, 'Balai Kekarantinaan Kesehatan') !== false) {
            return 'Kantor Induk Bandung';
        }
        $trimmed = preg_replace('/^Wilayah Kerja\s+/i', 'Wilker ', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/^Bandar Udara Jawa Barat\s+/i', 'Bandara ', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/^Bandar Udara\s+/i', 'Bandara ', $trimmed) ?? $trimmed;
        return $trimmed;
    }

    /**
     * Cek apakah tanggal terpilih berada di rentang tanggal cuti (mendukung format '|' dari cuti_data_cuti maupun multi-tanggal).
     */
    public static function cutiMatchesDate(string $tanggalField, string $targetDate): bool
    {
        $raw = trim($tanggalField);
        if ($raw === '') {
            return false;
        }
        if (str_contains($raw, $targetDate)) {
            return true;
        }
        if (preg_match('/(\d{4}-\d{2}-\d{2})\s*(?:s\/?d|-)\s*(\d{4}-\d{2}-\d{2})/i', $raw, $m) === 1) {
            return $targetDate >= $m[1] && $targetDate <= $m[2];
        }
        return false;
    }

    /**
     * Ekstrak map id_data_pegawai => info cuti aktif untuk tanggal terpilih dari tabel cuti_data_cuti.
     *
     * @param array<int, array<string, mixed>> $cutiRows
     *
     * @return array<int, array{jenis_permohonan: string, alasan_permohonan: string}>
     */
    public static function extractActiveCutiByPegawai(array $cutiRows, string $startDate, ?string $endDate = null): array
    {
        $rangeEnd = ($endDate !== null && $endDate !== '') ? $endDate : $startDate;
        $map = [];
        foreach ($cutiRows as $cRow) {
            $pid = (int) ($cRow['id_data_pegawai'] ?? 0);
            if ($pid <= 0 || isset($map[$pid])) {
                continue;
            }

            $tgl1Parts = explode('|', (string) ($cRow['tanggal_awal'] ?? ''));
            $tgl2Parts = explode('|', (string) ($cRow['tanggal_akhir'] ?? ''));
            $count = count($tgl1Parts);
            for ($i = 0; $i < $count; $i++) {
                $start = str_replace('/', '-', trim($tgl1Parts[$i] ?? ''));
                $end = str_replace('/', '-', trim($tgl2Parts[$i] ?? $start));
                if ($start !== '' && $end !== '' && $start <= $rangeEnd && $end >= $startDate) {
                    $map[$pid] = [
                        'jenis_permohonan'  => trim((string) ($cRow['jenis_cuti'] ?? 'Cuti')),
                        'alasan_permohonan' => trim((string) ($cRow['alasan_cuti'] ?? '')),
                    ];
                    break;
                }
            }
        }

        return $map;
    }

    /**
     * Muat seluruh data dashboard absensi per Wilker untuk tanggal tunggal atau rentang tanggal.
     *
     * @return array{
     *   tanggal: string,
     *   tanggal_awal: string,
     *   tanggal_akhir: string,
     *   is_range: bool,
     *   total_hari: int,
     *   generated_at: string,
     *   summary: array<string, int|float>,
     *   wilkers: array<int, array<string, mixed>>,
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public static function loadDashboardPayload(
        \CodeIgniter\Database\BaseConnection $db,
        ?string $tanggalAwalInput,
        ?string $tanggalAkhirInput = null
    ): array {
        $range = self::normalizeTanggalRange($tanggalAwalInput, $tanggalAkhirInput);
        $tanggalAwal = $range['tanggal_awal'];
        $tanggalAkhir = $range['tanggal_akhir'];
        $isRange = $range['is_range'];
        $startDt = $tanggalAwal . ' 00:00:00';
        $endDt = $tanggalAkhir . ' 23:59:59';

        $units = $db->table('unit_kerja')
            ->select('id_unit_kerja, unit_kerja, lokasi')
            ->where('status_unit_kerja', 'Aktif')
            ->orderBy('unit_kerja', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($units)) {
            $units = $db->table('unit_kerja')
                ->select('id_unit_kerja, unit_kerja, lokasi')
                ->orderBy('unit_kerja', 'ASC')
                ->get()
                ->getResultArray();
        }

        $employees = $db->table('data_pegawai')
            ->select("
                data_pegawai.id_data_pegawai,
                data_pegawai.nama,
                data_pegawai.nip,
                data_pegawai.id_status_pegawai,
                COALESCE(jabatan.jabatan, '') AS jabatan,
                COALESCE(golongan.golongan, '') AS golongan,
                data_pegawai.id_unit_kerja,
                unit_kerja.unit_kerja,
                unit_kerja.lokasi AS lokasi_unit,
                COALESCE(tim_kerja.nama_tim_kerja, '') AS tim_kerja,
                COALESCE(status_pegawai.status_pegawai, '') AS status_pegawai
            ", false)
            ->join('unit_kerja', 'unit_kerja.id_unit_kerja = data_pegawai.id_unit_kerja', 'left')
            ->join('tim_kerja', 'tim_kerja.id_tim_kerja = data_pegawai.id_tim_kerja', 'left')
            ->join('golongan', 'golongan.id_golongan = data_pegawai.id_golongan', 'left')
            ->join('jabatan', 'jabatan.id_jabatan = data_pegawai.id_jabatan', 'left')
            ->join('status_pegawai', 'status_pegawai.id_status_pegawai = data_pegawai.id_status_pegawai', 'left')
            ->where('data_pegawai.status_bekerja', 'Aktif')
            ->whereIn('data_pegawai.id_status_pegawai', [2, 3])
            ->orderBy('data_pegawai.nama', 'ASC')
            ->get()
            ->getResultArray();

        $idRows = $db->query(
            'SELECT id_absen FROM absen WHERE jam_masuk >= ? AND jam_masuk <= ?',
            [$startDt, $endDt]
        )->getResultArray();

        $absenRows = [];
        if (!empty($idRows)) {
            $allIds = array_map(static fn ($r): int => (int) $r['id_absen'], $idRows);
            foreach (array_chunk($allIds, 500) as $idChunk) {
                $placeholders = implode(',', array_fill(0, count($idChunk), '?'));
                $chunkRows = $db->query(
                    "SELECT
                        id_absen,
                        id_data_pegawai,
                        status_masuk,
                        status_pulang,
                        longitude_masuk,
                        latitude_masuk,
                        longitude_pulang,
                        latitude_pulang,
                        alamat_masuk,
                        alamat_pulang,
                        jam_masuk,
                        jam_pulang,
                        validation_masuk,
                        validation_pulang,
                        keterangan,
                        aturan_jam_masuk,
                        aturan_jam_pulang,
                        toleransi_keterlambatan
                     FROM absen
                     WHERE id_absen IN ({$placeholders})
                     ORDER BY jam_masuk ASC, id_absen ASC",
                    $idChunk
                )->getResultArray();
                foreach ($chunkRows as $cr) {
                    $absenRows[] = $cr;
                }
            }
        }

        if (!empty($absenRows)) {
            AbsenZonaEvaluator::enrichRows($absenRows);
        }

        $cutiByPegawai = [];
        try {
            $yearPrefix = substr($tanggalAwal, 0, 4);
            $cutiRows = $db->table('cuti_data_cuti')
                ->select('id_data_pegawai, jenis_cuti, alasan_cuti, tanggal_awal, tanggal_akhir')
                ->like('tanggal_awal', $yearPrefix, 'both')
                ->orderBy('id_cuti_data_cuti', 'DESC')
                ->get()
                ->getResultArray();
            $cutiByPegawai = self::extractActiveCutiByPegawai($cutiRows, $tanggalAwal, $tanggalAkhir);
        } catch (\Throwable $e) {
            $cutiByPegawai = [];
        }

        $aggregated = self::buildWilkerSummaryAndRows($employees, $absenRows, $units, $cutiByPegawai, $isRange);

        return [
            'tanggal'       => $isRange ? ($tanggalAwal . ' s/d ' . $tanggalAkhir) : $tanggalAwal,
            'tanggal_awal'  => $tanggalAwal,
            'tanggal_akhir' => $tanggalAkhir,
            'is_range'      => $isRange,
            'total_hari'    => $range['total_hari'],
            'generated_at'  => date('H:i:s'),
            'summary'       => $aggregated['summary'],
            'wilkers'       => $aggregated['wilkers'],
            'rows'          => $aggregated['rows'],
        ];
    }

    /**
     * @return array{masuk: string, pulang: string}
     */
    private static function evaluatePunctuality(
        ?string $jamMasuk,
        ?string $jamPulang,
        mixed $aturanJamMasuk,
        mixed $aturanJamPulang,
        mixed $toleransiKeterlambatan
    ): array {
        if (!function_exists('statusAbsensi')) {
            $helperPath = dirname(__DIR__) . '/Helpers/tanggal_helper.php';
            if (is_file($helperPath)) {
                require_once $helperPath;
            }
        }

        if (function_exists('statusAbsensi')) {
            $res = statusAbsensi($jamMasuk, $jamPulang, $aturanJamMasuk, $aturanJamPulang, $toleransiKeterlambatan);
            return [
                'masuk'  => (string) ($res['masuk'] ?? 'hijau'),
                'pulang' => (string) ($res['pulang'] ?? 'merah'),
            ];
        }

        if (empty($jamMasuk)) {
            return ['masuk' => 'merah', 'pulang' => 'merah'];
        }
        $jamStr = substr($jamMasuk, 11, 8);
        $aturan = (string) ($aturanJamMasuk ?? '07:30:00');
        return [
            'masuk'  => $jamStr <= $aturan ? 'hijau' : 'merah',
            'pulang' => empty($jamPulang) ? 'merah' : 'hijau',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function emptyWilkerBucket(int $idUnitKerja, string $unitKerja, string $lokasi): array
    {
        return [
            'id_unit_kerja'    => $idUnitKerja,
            'unit_kerja'       => $unitKerja,
            'short_name'       => self::shortenUnitName($unitKerja),
            'lokasi'           => $lokasi,
            'total_pegawai'    => 0,
            'pegawai_hadir'    => 0,
            'sudah_absen'      => 0,
            'belum_absen'      => 0,
            'cuti'             => 0,
            'tepat_waktu'      => 0,
            'toleransi'        => 0,
            'terlambat'        => 0,
            'wfo'              => 0,
            'wfa'              => 0,
            'dl'               => 0,
            'sudah_pulang'     => 0,
            'persentase_hadir' => 0.0,
        ];
    }

    /**
     * Akumulasi log kehadiran / ketidaktersediaan ke bucket tanpa menambah total_pegawai.
     *
     * @param array<string, mixed> $bucket
     * @param array<string, mixed> $row
     */
    private static function accumulateAttendanceLogCounters(array &$bucket, array $row): void
    {
        if (!empty($row['sudah_absen'])) {
            $bucket['sudah_absen']++;
            if ($row['mode'] === 'WFO') {
                $bucket['wfo']++;
            } elseif ($row['mode'] === 'WFA') {
                $bucket['wfa']++;
            } elseif ($row['mode'] === 'DL') {
                $bucket['dl']++;
            }

            if ($row['ketepatan'] === 'tepat_waktu') {
                $bucket['tepat_waktu']++;
            } elseif ($row['ketepatan'] === 'toleransi') {
                $bucket['toleransi']++;
            } elseif ($row['ketepatan'] === 'terlambat') {
                $bucket['terlambat']++;
            }

            if (!empty($row['sudah_pulang'])) {
                $bucket['sudah_pulang']++;
            }
        } else {
            if (!empty($row['is_cuti'])) {
                $bucket['cuti']++;
            } else {
                $bucket['belum_absen']++;
            }
        }
    }
}
