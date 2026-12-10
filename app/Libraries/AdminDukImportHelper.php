<?php

namespace App\Libraries;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class AdminDukImportHelper
{
    /**
     * Pemetaan nama lokasi penempatan DUK -> kata kunci pencarian unit_kerja di DB.
     */
    private const LOKASI_ALIASES = [
        'induk bkk bandung'     => ['balai kekarantinaan kesehatan kelas i bandung', 'bandung'],
        'wilker husen'          => ['husein sastranegara', 'husen'],
        'wilker husein'         => ['husein sastranegara', 'husen'],
        'wilker kertajati'      => ['kertajati'],
        'wilker cirebon'        => ['cirebon'],
        'wilker indramayu'      => ['indramayu'],
        'wilker patimban'       => ['patimban'],
        'wilker pelabuhanratu'  => ['palabuhanratu', 'pelabuhanratu'],
        'wilker palabuhanratu'  => ['palabuhanratu', 'pelabuhanratu'],
    ];

    /**
     * Pemetaan nama Tim Kerja DUK -> [kata kunci nama_tim_kerja, nama substansi default].
     */
    private const TIM_SUBSTANSI_RULES = [
        'surveilans dan penindakan'      => ['timker_likes' => ['surveilans'], 'substansi' => 'PKSE', 'strict_substansi' => true],
        'alat angkut dan barang'         => ['timker_likes' => ['alat angkut'], 'substansi' => 'PKSE', 'strict_substansi' => false],
        'kesehatan lingkungan'           => ['timker_likes' => ['kesehatan lingkungan'], 'substansi' => 'PRL', 'strict_substansi' => true],
        'faktor risiko kesehatan orang'  => ['timker_likes' => ['kesehatan orang'], 'substansi' => 'UKLW', 'strict_substansi' => true],
        'layanan publik'                 => ['timker_likes' => ['layanan publik'], 'substansi' => 'ADUM', 'strict_substansi' => false],
        'dukungan manajemen'             => ['timker_likes' => ['dukungan manajemen', 'sub adum'], 'substansi' => 'ADUM', 'strict_substansi' => true],
        'kepala bkk'                     => ['timker_likes' => ['default'], 'substansi' => 'Kepala Kantor', 'strict_substansi' => true],
    ];

    public static function cleanNip(?string $raw): string
    {
        return (string) preg_replace('/\D+/', '', (string) $raw);
    }

    public static function extractNamaFromB(?string $rawB): array
    {
        $text = str_replace("\r\n", "\n", trim((string) $rawB));
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), static fn (string $l): bool => $l !== ''));
        $nama = $lines[0] ?? '';
        $nama = (string) preg_replace('/\s+/u', ' ', trim($nama));
        $ttl = $lines[1] ?? '';

        return [
            'nama' => $nama,
            'ttl'  => $ttl,
        ];
    }

    public static function parseDateFlexible($raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_numeric($raw) && (float) $raw > 1000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $raw)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        $str = trim((string) $raw);
        if ($str === '' || $str === '-' || $str === '00-00-0000' || $str === '0000-00-00') {
            return null;
        }

        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $str, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $str, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
            return null;
        }

        $ts = strtotime($str);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    public static function normalizePhone(?string $raw): string
    {
        $clean = trim((string) $raw);
        $clean = ltrim($clean, "'");
        $clean = (string) preg_replace('/[^0-9+]+/', '', $clean);
        if ($clean === '') {
            return '';
        }
        if (str_starts_with($clean, '8') && strlen($clean) >= 9) {
            $clean = '0' . $clean;
        }
        return $clean;
    }

    public static function selectEffectiveEmail(?string $pribadi, ?string $kemenkes): string
    {
        foreach ([$pribadi, $kemenkes] as $candidate) {
            $val = trim((string) $candidate);
            if ($val !== '' && filter_var($val, FILTER_VALIDATE_EMAIL)) {
                return strtolower($val);
            }
        }
        return '';
    }

    public static function inferStatusPegawaiFromGolongan(string $golongan): string
    {
        $g = strtoupper(trim($golongan));
        if ($g === '') {
            return 'PNS';
        }
        if (str_contains($g, '/')) {
            return 'PNS';
        }
        return 'PPPK';
    }

    /**
     * Parse spreadsheet DUK (format standar BKK/Kemenkes baris 8+ dengan header 6-7, maupun template ekspor SIMPLY).
     *
     * @return list<array<string, string|null>>
     */
    public static function parseDukSpreadsheet(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        $headerRowIdx = null;
        foreach ($rows as $idx => $row) {
            $colB = strtolower(trim((string) ($row['B'] ?? '')));
            $colE = strtolower(trim((string) ($row['E'] ?? '')));
            $colA = strtolower(trim((string) ($row['A'] ?? '')));
            if ((str_contains($colB, 'nama') && str_contains($colE, 'nip')) || ($colA === 'no' && str_contains($colB, 'nama'))) {
                $headerRowIdx = (int) $idx;
                break;
            }
        }

        $startIdx = 8;
        if ($headerRowIdx !== null) {
            $nextSubB = strtolower(trim((string) ($rows[$headerRowIdx + 1]['F'] ?? '')));
            $startIdx = ($nextSubB === 'golongan') ? ($headerRowIdx + 2) : ($headerRowIdx + 1);
        }

        $parsed = [];
        foreach ($rows as $idx => $r) {
            if ((int) $idx < $startIdx) {
                continue;
            }
            $nip = self::cleanNip((string) ($r['E'] ?? ''));
            $namaInfo = self::extractNamaFromB((string) ($r['B'] ?? ''));
            $nama = $namaInfo['nama'];
            if ($nip === '' && $nama === '') {
                continue;
            }
            if ($nip === '' || strlen($nip) < 8) {
                continue;
            }

            $golongan = trim((string) ($r['F'] ?? ''));
            $jabatan = trim((string) preg_replace('/\s+/u', ' ', (string) ($r['H'] ?? '')));
            $timKerja = trim((string) preg_replace('/\s+/u', ' ', (string) ($r['C'] ?? '')));
            $lokasi = trim((string) preg_replace('/\s+/u', ' ', (string) ($r['D'] ?? '')));
            $tmtCpns = self::parseDateFlexible($r['N'] ?? null);
            $noTelp = self::normalizePhone((string) ($r['W'] ?? ''));
            $emailPribadi = trim((string) ($r['X'] ?? ''));
            $emailKemenkes = trim((string) ($r['Y'] ?? ''));

            $parsed[] = [
                'excel_row'      => (int) $idx,
                'nip'            => $nip,
                'nama'           => $nama,
                'ttl'            => $namaInfo['ttl'],
                'tim_kerja'      => $timKerja,
                'lokasi'         => $lokasi,
                'golongan'       => $golongan,
                'jabatan'        => $jabatan,
                'tmt_cpns'       => $tmtCpns,
                'no_telp'        => $noTelp,
                'email_pribadi'  => $emailPribadi,
                'email_kemenkes' => $emailKemenkes,
                'email'          => self::selectEffectiveEmail($emailPribadi, $emailKemenkes),
                'status_pegawai' => self::inferStatusPegawaiFromGolongan($golongan),
            ];
        }

        return $parsed;
    }

    public static function resolveUnitKerjaId(string $lokasiText, array $unitKerjaRows): ?int
    {
        $needle = strtolower(trim($lokasiText));
        if ($needle === '') {
            return null;
        }

        // Exact match on unit_kerja name
        foreach ($unitKerjaRows as $u) {
            if (strtolower(trim((string) ($u['unit_kerja'] ?? ''))) === $needle) {
                return (int) $u['id_unit_kerja'];
            }
        }

        if (isset(self::LOKASI_ALIASES[$needle])) {
            foreach (self::LOKASI_ALIASES[$needle] as $kw) {
                foreach ($unitKerjaRows as $u) {
                    $name = strtolower((string) ($u['unit_kerja'] ?? ''));
                    if (str_contains($name, $kw)) {
                        return (int) $u['id_unit_kerja'];
                    }
                }
            }
        }

        $stripped = trim(str_ireplace(['wilker ', 'induk '], '', $needle));
        foreach ($unitKerjaRows as $u) {
            $name = strtolower((string) ($u['unit_kerja'] ?? ''));
            $lok = strtolower((string) ($u['lokasi'] ?? ''));
            if ($stripped !== '' && (str_contains($name, $stripped) || str_contains($lok, $stripped))) {
                return (int) $u['id_unit_kerja'];
            }
        }

        return null;
    }

    public static function resolveTimKerjaAndSubstansi(
        string $timKerjaText,
        array $timKerjaRows,
        array $substansiRows,
        ?int $existingTimKerjaId = null,
        ?int $existingSubstansiId = null
    ): array {
        $needle = strtolower(trim($timKerjaText));
        $idTim = null;
        $targetSubstansiName = null;
        $strictSubstansi = false;

        if ($needle !== '') {
            foreach ($timKerjaRows as $t) {
                if (strtolower(trim((string) ($t['nama_tim_kerja'] ?? ''))) === $needle) {
                    $idTim = (int) $t['id_tim_kerja'];
                    break;
                }
            }

            foreach (self::TIM_SUBSTANSI_RULES as $kw => $rule) {
                if (str_contains($needle, $kw)) {
                    $targetSubstansiName = $rule['substansi'];
                    $strictSubstansi = (bool) $rule['strict_substansi'];
                    if ($idTim === null) {
                        foreach ($rule['timker_likes'] as $like) {
                            foreach ($timKerjaRows as $t) {
                                $tn = strtolower((string) ($t['nama_tim_kerja'] ?? ''));
                                if (str_contains($tn, $like)) {
                                    $idTim = (int) $t['id_tim_kerja'];
                                    break 2;
                                }
                            }
                        }
                    }
                    break;
                }
            }
        }

        $idSubstansi = null;
        if ($targetSubstansiName !== null) {
            foreach ($substansiRows as $s) {
                if (strtolower(trim((string) ($s['nama_substansi'] ?? ''))) === strtolower($targetSubstansiName)) {
                    $idSubstansi = (int) $s['id_substansi'];
                    break;
                }
            }
        }

        // Jaga hak akses substansi pegawai jika mereka masih di tim yang sama atau tim fleksibel
        // (kecuali substansinya masih default/1 atau berpindah tim spesifik)
        if ($existingSubstansiId !== null && $existingSubstansiId > 1) {
            if (!$strictSubstansi || ($existingTimKerjaId !== null && $idTim === $existingTimKerjaId)) {
                $idSubstansi = $existingSubstansiId;
            }
        }

        return [
            'id_tim_kerja' => $idTim,
            'id_substansi' => $idSubstansi,
        ];
    }

    public static function findLookupIdByName(string $name, array $rows, string $idKey, string $nameKey): ?int
    {
        $clean = strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
        if ($clean === '') {
            return null;
        }
        foreach ($rows as $r) {
            $cand = strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) ($r[$nameKey] ?? ''))));
            if ($cand === $clean) {
                return (int) $r[$idKey];
            }
        }
        return null;
    }

    /**
     * Hitung rencana perubahan untuk satu baris pegawai DUK terhadap data existing DB.
     */
    public static function buildSyncPlanForRow(array $dukRow, ?array $existingRow, array $masters): array
    {
        $unitMap = $masters['unit_kerja_by_id'] ?? [];
        $timMap = $masters['tim_kerja_by_id'] ?? [];
        $subMap = $masters['substansi_by_id'] ?? [];
        $golMap = $masters['golongan_by_id'] ?? [];
        $jabMap = $masters['jabatan_by_id'] ?? [];
        $spMap = $masters['status_pegawai_by_id'] ?? [];

        $existingTimId = $existingRow ? (int) ($existingRow['id_tim_kerja'] ?? 0) : null;
        $existingSubId = $existingRow ? (int) ($existingRow['id_substansi'] ?? 0) : null;

        $targetUnitId = self::resolveUnitKerjaId((string) ($dukRow['lokasi'] ?? ''), $masters['unit_kerja'] ?? []);
        $timSub = self::resolveTimKerjaAndSubstansi(
            (string) ($dukRow['tim_kerja'] ?? ''),
            $masters['tim_kerja'] ?? [],
            $masters['substansi'] ?? [],
            $existingTimId,
            $existingSubId
        );
        $targetTimId = $timSub['id_tim_kerja'];
        $targetSubId = $timSub['id_substansi'];
        $targetGolId = self::findLookupIdByName((string) ($dukRow['golongan'] ?? ''), $masters['golongan'] ?? [], 'id_golongan', 'golongan');
        $targetJabId = self::findLookupIdByName((string) ($dukRow['jabatan'] ?? ''), $masters['jabatan'] ?? [], 'id_jabatan', 'jabatan');
        $targetSpId = self::findLookupIdByName((string) ($dukRow['status_pegawai'] ?? ''), $masters['status_pegawai'] ?? [], 'id_status_pegawai', 'status_pegawai');

        if ($existingRow === null) {
            return [
                'action'          => 'create',
                'nip'             => $dukRow['nip'],
                'nama'            => $dukRow['nama'],
                'id_data_pegawai' => null,
                'id_user'         => null,
                'target'          => [
                    'nama'              => $dukRow['nama'],
                    'nip'               => $dukRow['nip'],
                    'id_unit_kerja'     => $targetUnitId ?? 13,
                    'id_tim_kerja'      => $targetTimId ?? 12,
                    'id_substansi'      => $targetSubId ?? 1,
                    'id_golongan'       => $targetGolId,
                    'golongan_text'     => (string) ($dukRow['golongan'] ?? ''),
                    'id_jabatan'        => $targetJabId,
                    'jabatan_text'      => (string) ($dukRow['jabatan'] ?? ''),
                    'id_status_pegawai' => $targetSpId ?? 2,
                    'tgl_awal_masa'     => $dukRow['tmt_cpns'],
                    'email'             => $dukRow['email'],
                    'no_telp'           => $dukRow['no_telp'],
                    'status_bekerja'    => 'Aktif',
                ],
                'changes' => [
                    ['field' => 'Pegawai Baru', 'old' => '-', 'new' => $dukRow['nama'] . ' (' . ($dukRow['golongan'] ?? '-') . ')'],
                ],
            ];
        }

        $changes = [];
        $oldNama = trim((string) ($existingRow['nama'] ?? ''));
        if ($dukRow['nama'] !== '' && $oldNama !== $dukRow['nama']) {
            $changes[] = ['field' => 'Nama', 'old' => $oldNama, 'new' => $dukRow['nama']];
        }

        if ($targetUnitId !== null && (int) ($existingRow['id_unit_kerja'] ?? 0) !== $targetUnitId) {
            $oldUnit = $unitMap[(int) ($existingRow['id_unit_kerja'] ?? 0)]['unit_kerja'] ?? (string) ($existingRow['id_unit_kerja'] ?? '-');
            $newUnit = $unitMap[$targetUnitId]['unit_kerja'] ?? (string) $targetUnitId;
            $changes[] = ['field' => 'Unit Kerja', 'old' => $oldUnit, 'new' => $newUnit];
        }

        if ($targetTimId !== null && (int) ($existingRow['id_tim_kerja'] ?? 0) !== $targetTimId) {
            $oldTim = $timMap[(int) ($existingRow['id_tim_kerja'] ?? 0)]['nama_tim_kerja'] ?? (string) ($existingRow['id_tim_kerja'] ?? '-');
            $newTim = $timMap[$targetTimId]['nama_tim_kerja'] ?? (string) $targetTimId;
            $changes[] = ['field' => 'Tim Kerja', 'old' => $oldTim, 'new' => $newTim];
        }

        if ($targetSubId !== null && (int) ($existingRow['id_substansi'] ?? 0) !== $targetSubId) {
            $oldSub = $subMap[(int) ($existingRow['id_substansi'] ?? 0)]['nama_substansi'] ?? (string) ($existingRow['id_substansi'] ?? '-');
            $newSub = $subMap[$targetSubId]['nama_substansi'] ?? (string) $targetSubId;
            $changes[] = ['field' => 'Substansi', 'old' => $oldSub, 'new' => $newSub];
        }

        if (($dukRow['golongan'] ?? '') !== '') {
            $oldGolName = trim((string) ($golMap[(int) ($existingRow['id_golongan'] ?? 0)]['golongan'] ?? ''));
            if (strtolower($oldGolName) !== strtolower((string) $dukRow['golongan'])) {
                $changes[] = ['field' => 'Golongan', 'old' => $oldGolName ?: '-', 'new' => (string) $dukRow['golongan']];
            }
        }

        if (($dukRow['jabatan'] ?? '') !== '') {
            $oldJabName = trim((string) ($jabMap[(int) ($existingRow['id_jabatan'] ?? 0)]['jabatan'] ?? ''));
            if (strtolower(preg_replace('/\s+/u', ' ', $oldJabName)) !== strtolower((string) $dukRow['jabatan'])) {
                $changes[] = ['field' => 'Jabatan', 'old' => $oldJabName ?: '-', 'new' => (string) $dukRow['jabatan']];
            }
        }

        if ($targetSpId !== null && (int) ($existingRow['id_status_pegawai'] ?? 0) !== $targetSpId) {
            $oldSp = $spMap[(int) ($existingRow['id_status_pegawai'] ?? 0)]['status_pegawai'] ?? '-';
            $newSp = $spMap[$targetSpId]['status_pegawai'] ?? (string) $dukRow['status_pegawai'];
            $changes[] = ['field' => 'Status Pegawai', 'old' => $oldSp, 'new' => $newSp];
        }

        if (!empty($dukRow['tmt_cpns']) && (string) ($existingRow['tgl_awal_masa'] ?? '') !== $dukRow['tmt_cpns']) {
            $changes[] = ['field' => 'TMT CPNS', 'old' => (string) ($existingRow['tgl_awal_masa'] ?? '-'), 'new' => $dukRow['tmt_cpns']];
        }

        if (($dukRow['email'] ?? '') !== '' && strtolower(trim((string) ($existingRow['email'] ?? ''))) !== $dukRow['email']) {
            $changes[] = ['field' => 'Email', 'old' => (string) ($existingRow['email'] ?? '-'), 'new' => $dukRow['email']];
        }

        if (($dukRow['no_telp'] ?? '') !== '' && trim((string) ($existingRow['u_no_telp'] ?? '')) !== $dukRow['no_telp']) {
            $changes[] = ['field' => 'No. Telp', 'old' => (string) ($existingRow['u_no_telp'] ?? '-'), 'new' => $dukRow['no_telp']];
        }

        if ((string) ($existingRow['status_bekerja'] ?? '') !== 'Aktif') {
            $changes[] = ['field' => 'Status Bekerja', 'old' => (string) ($existingRow['status_bekerja'] ?? '-'), 'new' => 'Aktif'];
        }

        return [
            'action'          => !empty($changes) ? 'update' : 'unchanged',
            'nip'             => $dukRow['nip'],
            'nama'            => $dukRow['nama'] !== '' ? $dukRow['nama'] : $oldNama,
            'id_data_pegawai' => (int) $existingRow['id_data_pegawai'],
            'id_user'         => !empty($existingRow['id_user']) ? (int) $existingRow['id_user'] : null,
            'target'          => [
                'nama'              => $dukRow['nama'],
                'nip'               => $dukRow['nip'],
                'id_unit_kerja'     => $targetUnitId,
                'id_tim_kerja'      => $targetTimId,
                'id_substansi'      => $targetSubId,
                'id_golongan'       => $targetGolId,
                'golongan_text'     => (string) ($dukRow['golongan'] ?? ''),
                'id_jabatan'        => $targetJabId,
                'jabatan_text'      => (string) ($dukRow['jabatan'] ?? ''),
                'id_status_pegawai' => $targetSpId,
                'tgl_awal_masa'     => $dukRow['tmt_cpns'],
                'email'             => $dukRow['email'],
                'no_telp'           => $dukRow['no_telp'],
                'status_bekerja'    => 'Aktif',
            ],
            'changes' => $changes,
        ];
    }
}
