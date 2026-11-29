<?php

namespace App\Libraries;

use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Helper untuk kontrol akses, pemfilteran rentang tanggal, ekspansi jadwal berulang bulanan,
 * dan pembentukan file Excel (.xlsx) rekap agenda semua pegawai.
 */
class AgendaExportHelper
{
    public const SUPER_ADMIN_NIP = '199404082022031001';
    public const SUPER_ADMIN_NAME = 'Mohamad Dahlan Fazhry';

    /**
     * Mengecek apakah pengguna berhak mengekspor Excel agenda semua pegawai.
     * Diizinkan untuk Super Admin khusus (Mohamad Dahlan Fazhry / NIP 199404082022031001)
     * atau role Admin / Super Admin.
     */
    public static function canExportAllAgenda(?string $username, ?string $role = null): bool
    {
        $digits = preg_replace('/\D+/', '', (string) $username);
        if ($digits === self::SUPER_ADMIN_NIP) {
            return true;
        }

        $normalizedRole = strtolower(trim((string) $role));
        return in_array($normalizedRole, ['admin', 'super admin', 'superadmin'], true);
    }

    /**
     * Memvalidasi input tanggal filter format YYYY-MM-DD dan menukar urutan jika terbalik.
     *
     * @return array{start: string, end: string}
     */
    public static function resolveDateFilter(?string $startRaw, ?string $endRaw): array
    {
        $start = self::sanitizeYmd((string) $startRaw);
        $end = self::sanitizeYmd((string) $endRaw);

        if ($start !== '' && $end !== '' && $end < $start) {
            [$start, $end] = [$end, $start];
        }

        return [
            'start' => $start,
            'end'   => $end,
        ];
    }

    /**
     * Membersihkan HTML deskripsi Summernote menjadi teks polos yang rapi untuk Excel.
     */
    public static function cleanDescription(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '-';
        }

        $withBreaks = preg_replace('/<\s*(?:br\s*\/?|\/p|\/li|\/div)\s*>/i', "\n", $raw);
        $decoded = html_entity_decode(strip_tags((string) $withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array_values(array_filter(
            array_map(static fn (string $line): string => trim((string) preg_replace('/[ \t]+/', ' ', $line)), preg_split('/\R+/', $decoded) ?: []),
            static fn (string $line): bool => $line !== ''
        ));

        if ($lines === []) {
            return '-';
        }

        return implode("\n", $lines);
    }

    /**
     * Mengekspansi sebuah record agenda_user menjadi kemunculan tanggal yang beririsan
     * dengan rentang filter `[$filterStart, $filterEnd]`.
     *
     * @param array<string, mixed> $agenda
     * @return array<int, array{start_ts: int, end_ts: int, is_monthly: bool, day_of_month: int, batas: string}>
     */
    public static function expandAgendaForRange(array $agenda, string $filterStart, string $filterEnd): array
    {
        $startRaw = trim((string) ($agenda['waktu_pelaksana_awal'] ?? ''));
        $endRaw = trim((string) ($agenda['waktu_pelaksana_akhir'] ?? ''));
        if ($startRaw === '') {
            return [];
        }

        $baseStartTs = strtotime($startRaw);
        if ($baseStartTs === false) {
            return [];
        }
        $baseEndTs = $endRaw !== '' ? strtotime($endRaw) : $baseStartTs;
        if ($baseEndTs === false || $baseEndTs < $baseStartTs) {
            $baseEndTs = $baseStartTs;
        }

        $isMonthly = !empty($agenda['ulangi_bulanan']) && (int) $agenda['ulangi_bulanan'] === 1;
        $baseDay = (int) date('j', $baseStartTs);
        $batasDate = self::sanitizeYmd((string) ($agenda['batas_ulangi_bulanan'] ?? ''));

        if (!$isMonthly) {
            $startDate = date('Y-m-d', $baseStartTs);
            $endDate = date('Y-m-d', $baseEndTs);

            if ($filterStart !== '' && $endDate < $filterStart) {
                return [];
            }
            if ($filterEnd !== '' && $startDate > $filterEnd) {
                return [];
            }

            return [[
                'start_ts'     => $baseStartTs,
                'end_ts'       => $baseEndTs,
                'is_monthly'   => false,
                'day_of_month' => $baseDay,
                'batas'        => '',
            ]];
        }

        if ($filterStart === '' && $filterEnd === '') {
            return [[
                'start_ts'     => $baseStartTs,
                'end_ts'       => $baseEndTs,
                'is_monthly'   => true,
                'day_of_month' => $baseDay,
                'batas'        => $batasDate,
            ]];
        }

        $baseStartDateTs = strtotime(date('Y-m-d', $baseStartTs));
        $baseEndDateTs = strtotime(date('Y-m-d', $baseEndTs));
        $durationDays = ($baseStartDateTs !== false && $baseEndDateTs !== false)
            ? max(0, (int) round(($baseEndDateTs - $baseStartDateTs) / 86400))
            : 0;

        $startTime = date('H:i:s', $baseStartTs);
        $endTime = date('H:i:s', $baseEndTs);

        $baseYm = ((int) date('Y', $baseStartTs)) * 12 + ((int) date('n', $baseStartTs) - 1);

        if ($filterStart !== '' && preg_match('/^(\d{4})-(\d{2})-\d{2}$/', $filterStart, $sm)) {
            $startYm = ((int) $sm[1]) * 12 + ((int) $sm[2] - 1);
            $fromYm = max($baseYm, $startYm - 1);
        } else {
            $fromYm = $baseYm;
        }

        if ($filterEnd !== '' && preg_match('/^(\d{4})-(\d{2})-\d{2}$/', $filterEnd, $em)) {
            $toYm = ((int) $em[1]) * 12 + ((int) $em[2] - 1);
        } else {
            $toYm = $fromYm + 12;
        }

        if ($batasDate !== '' && preg_match('/^(\d{4})-(\d{2})-\d{2}$/', $batasDate, $bm)) {
            $batasYm = ((int) $bm[1]) * 12 + ((int) $bm[2] - 1);
            $toYm = min($toYm, $batasYm);
        }

        if ($toYm < $fromYm) {
            return [];
        }

        $occurrences = [];
        for ($idx = $fromYm; $idx <= $toYm; $idx++) {
            $year = intdiv($idx, 12);
            $month = ($idx % 12) + 1;
            $daysInMonth = (int) date('t', mktime(0, 0, 0, $month, 1, $year));
            $occDay = min($baseDay, $daysInMonth);
            $occStartDate = sprintf('%04d-%02d-%02d', $year, $month, $occDay);

            if ($batasDate !== '' && $occStartDate > $batasDate) {
                break;
            }

            $occEndDate = $durationDays > 0
                ? date('Y-m-d', strtotime($occStartDate . ' +' . $durationDays . ' days'))
                : $occStartDate;

            if ($filterStart !== '' && $occEndDate < $filterStart) {
                continue;
            }
            if ($filterEnd !== '' && $occStartDate > $filterEnd) {
                continue;
            }

            $occStartTs = strtotime($occStartDate . ' ' . $startTime);
            $occEndTs = strtotime($occEndDate . ' ' . $endTime);
            if ($occStartTs === false || $occEndTs === false) {
                continue;
            }

            $occurrences[] = [
                'start_ts'     => $occStartTs,
                'end_ts'       => $occEndTs,
                'is_monthly'   => true,
                'day_of_month' => $baseDay,
                'batas'        => $batasDate,
            ];
        }

        return $occurrences;
    }

    /**
     * Membangun dataset Sheet 1 (`rekap`) dan Sheet 2 (`detail` per pegawai).
     *
     * @param array<int, array<string, mixed>> $agendas
     * @param array<int, array{nama: string, username: string}> $userMap
     * @return array{rekap: array<int, array<string, mixed>>, detail: array<int, array<string, mixed>>}
     */
    public static function buildExportRows(array $agendas, array $userMap, string $filterStart, string $filterEnd): array
    {
        $rekap = [];
        $detail = [];

        foreach ($agendas as $agenda) {
            $occurrences = self::expandAgendaForRange($agenda, $filterStart, $filterEnd);
            if ($occurrences === []) {
                continue;
            }

            $rawPeruntukan = (string) ($agenda['peruntukan'] ?? '');
            $parsedIds = $rawPeruntukan !== ''
                ? @unserialize($rawPeruntukan, ['allowed_classes' => false])
                : [];
            $recipientIds = [];
            if (is_array($parsedIds)) {
                foreach ($parsedIds as $rawId) {
                    $uid = (int) $rawId;
                    if ($uid > 0 && !in_array($uid, $recipientIds, true)) {
                        $recipientIds[] = $uid;
                    }
                }
            }

            $recipientList = [];
            $recipientNames = [];
            foreach ($recipientIds as $uid) {
                $userInfo = $userMap[$uid] ?? null;
                $nama = $userInfo ? trim((string) ($userInfo['nama'] ?? '')) : ('User #' . $uid);
                $nip = $userInfo ? trim((string) ($userInfo['username'] ?? '')) : '-';
                if ($nama === '') {
                    $nama = 'User #' . $uid;
                }
                $recipientList[] = ['nama' => $nama, 'nip' => $nip !== '' ? $nip : '-'];
                $recipientNames[] = $nama;
            }

            $creatorId = (int) ($agenda['created_by'] ?? 0);
            $creatorName = ($creatorId > 0 && isset($userMap[$creatorId]['nama']))
                ? trim((string) $userMap[$creatorId]['nama'])
                : '-';

            $topik = trim((string) ($agenda['topik'] ?? ''));
            $deskripsi = self::cleanDescription((string) ($agenda['deskripsi'] ?? ''));

            foreach ($occurrences as $occ) {
                $tglMulai = date('Y-m-d', $occ['start_ts']);
                $jamMulai = date('H:i', $occ['start_ts']);
                $tglSelesai = date('Y-m-d', $occ['end_ts']);
                $jamSelesai = date('H:i', $occ['end_ts']);

                $sifat = $occ['is_monthly']
                    ? ('Rutin Bulanan (Tgl ' . $occ['day_of_month'] . ($occ['batas'] !== '' ? ', s.d. ' . $occ['batas'] : '') . ')')
                    : 'Sekali Jalan';

                $rekap[] = [
                    '_start_ts'      => $occ['start_ts'],
                    'tgl_mulai'      => $tglMulai,
                    'jam_mulai'      => $jamMulai,
                    'tgl_selesai'    => $tglSelesai,
                    'jam_selesai'    => $jamSelesai,
                    'topik'          => $topik,
                    'deskripsi'      => $deskripsi,
                    'sifat_jadwal'   => $sifat,
                    'jumlah_pegawai' => count($recipientList),
                    'daftar_pegawai' => $recipientNames !== [] ? implode(', ', $recipientNames) : '-',
                    'pembuat'        => $creatorName !== '' ? $creatorName : '-',
                ];

                foreach ($recipientList as $rec) {
                    $detail[] = [
                        '_start_ts'    => $occ['start_ts'],
                        'nama_pegawai' => $rec['nama'],
                        'nip'          => $rec['nip'],
                        'tgl_mulai'    => $tglMulai,
                        'jam_mulai'    => $jamMulai,
                        'tgl_selesai'  => $tglSelesai,
                        'jam_selesai'  => $jamSelesai,
                        'topik'        => $topik,
                        'deskripsi'    => $deskripsi,
                        'sifat_jadwal' => $sifat,
                        'pembuat'      => $creatorName !== '' ? $creatorName : '-',
                    ];
                }
            }
        }

        usort($rekap, static function (array $a, array $b): int {
            $cmp = $a['_start_ts'] <=> $b['_start_ts'];
            return $cmp !== 0 ? $cmp : strcasecmp($a['topik'], $b['topik']);
        });

        usort($detail, static function (array $a, array $b): int {
            $cmp = strcasecmp($a['nama_pegawai'], $b['nama_pegawai']);
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmpDate = $a['_start_ts'] <=> $b['_start_ts'];
            return $cmpDate !== 0 ? $cmpDate : strcasecmp($a['topik'], $b['topik']);
        });

        return [
            'rekap'  => $rekap,
            'detail' => $detail,
        ];
    }

    /**
     * Menghasilkan binary file Excel (.xlsx) 2 sheet: Rekap Agenda & Detail Per Pegawai.
     *
     * @param array<int, array<string, mixed>> $rekapRows
     * @param array<int, array<string, mixed>> $detailRows
     * @param array{start?: string, end?: string, exporter?: string, printed_at?: string} $meta
     */
    public static function buildSpreadsheetBinary(array $rekapRows, array $detailRows, array $meta = []): string
    {
        $start = trim((string) ($meta['start'] ?? ''));
        $end = trim((string) ($meta['end'] ?? ''));
        if ($start !== '' && $end !== '') {
            $rangeLabel = $start . ' s.d. ' . $end;
        } elseif ($start !== '') {
            $rangeLabel = 'Mulai ' . $start;
        } elseif ($end !== '') {
            $rangeLabel = 'Sampai ' . $end;
        } else {
            $rangeLabel = 'Semua Tanggal';
        }

        $exporter = trim((string) ($meta['exporter'] ?? self::SUPER_ADMIN_NAME));
        $printedAt = trim((string) ($meta['printed_at'] ?? date('Y-m-d H:i:s')));

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Rekap Agenda
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Agenda');

        $sheet->setCellValue('A1', 'REKAP AGENDA KEGIATAN SEMUA PEGAWAI');
        $sheet->mergeCells('A1:K1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0F172A');

        $summaryText = sprintf(
            'Periode: %s | Total Jadwal: %d | Total Rincian Pegawai: %d | Diekspor oleh: %s | Dicetak: %s',
            $rangeLabel,
            count($rekapRows),
            count($detailRows),
            $exporter,
            $printedAt
        );
        $sheet->setCellValue('A2', $summaryText);
        $sheet->mergeCells('A2:K2');
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('475569');

        $rekapHeaders = [
            'No',
            'Tanggal Mulai',
            'Jam Mulai',
            'Tanggal Selesai',
            'Jam Selesai',
            'Topik Agenda',
            'Deskripsi',
            'Sifat Jadwal',
            'Jumlah Pegawai',
            'Daftar Pegawai',
            'Pembuat Agenda',
        ];
        foreach ($rekapHeaders as $idx => $title) {
            $sheet->setCellValue(chr(65 + $idx) . '4', $title);
        }
        $sheet->getStyle('A4:K4')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);
        $sheet->freezePane('A5');
        $sheet->setAutoFilter('A4:K4');

        $rNum = 5;
        $no = 1;
        foreach ($rekapRows as $item) {
            $sheet->setCellValue('A' . $rNum, $no++);
            $sheet->setCellValueExplicit('B' . $rNum, (string) ($item['tgl_mulai'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C' . $rNum, (string) ($item['jam_mulai'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $rNum, (string) ($item['tgl_selesai'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E' . $rNum, (string) ($item['jam_selesai'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue('F' . $rNum, (string) ($item['topik'] ?? ''));
            $sheet->setCellValue('G' . $rNum, (string) ($item['deskripsi'] ?? '-'));
            $sheet->setCellValue('H' . $rNum, (string) ($item['sifat_jadwal'] ?? ''));
            $sheet->setCellValue('I' . $rNum, (int) ($item['jumlah_pegawai'] ?? 0));
            $sheet->setCellValue('J' . $rNum, (string) ($item['daftar_pegawai'] ?? '-'));
            $sheet->setCellValue('K' . $rNum, (string) ($item['pembuat'] ?? '-'));

            $sheet->getStyle("A{$rNum}:E{$rNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I{$rNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$rNum}:K{$rNum}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$rNum}:K{$rNum}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            $rNum++;
        }

        if ($rNum === 5) {
            $sheet->setCellValue('A5', 'Tidak ada data agenda untuk rentang tanggal terpilih.');
            $sheet->mergeCells('A5:K5');
            $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A4:K5')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        } else {
            $lastRow = $rNum - 1;
            $sheet->getStyle("A4:K{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        foreach (['A' => 6, 'B' => 14, 'C' => 11, 'D' => 14, 'E' => 11, 'F' => 32, 'G' => 42, 'H' => 26, 'I' => 14, 'J' => 42, 'K' => 24] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        // Sheet 2: Detail Per Pegawai
        $pSheet = $spreadsheet->createSheet();
        $pSheet->setTitle('Detail Per Pegawai');

        $pSheet->setCellValue('A1', 'RINCIAN AGENDA PER PEGAWAI');
        $pSheet->mergeCells('A1:K1');
        $pSheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0F172A');

        $pSheet->setCellValue('A2', $summaryText);
        $pSheet->mergeCells('A2:K2');
        $pSheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('475569');

        $detailHeaders = [
            'No',
            'Nama Pegawai',
            'NIP / Username',
            'Tanggal Mulai',
            'Jam Mulai',
            'Tanggal Selesai',
            'Jam Selesai',
            'Topik Agenda',
            'Deskripsi',
            'Sifat Jadwal',
            'Pembuat Agenda',
        ];
        foreach ($detailHeaders as $idx => $title) {
            $pSheet->setCellValue(chr(65 + $idx) . '4', $title);
        }
        $pSheet->getStyle('A4:K4')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $pSheet->getRowDimension(4)->setRowHeight(24);
        $pSheet->freezePane('A5');
        $pSheet->setAutoFilter('A4:K4');

        $pr = 5;
        $pNo = 1;
        foreach ($detailRows as $d) {
            $pSheet->setCellValue('A' . $pr, $pNo++);
            $pSheet->setCellValue('B' . $pr, (string) ($d['nama_pegawai'] ?? ''));
            $pSheet->setCellValueExplicit('C' . $pr, (string) ($d['nip'] ?? '-'), DataType::TYPE_STRING);
            $pSheet->setCellValueExplicit('D' . $pr, (string) ($d['tgl_mulai'] ?? ''), DataType::TYPE_STRING);
            $pSheet->setCellValueExplicit('E' . $pr, (string) ($d['jam_mulai'] ?? ''), DataType::TYPE_STRING);
            $pSheet->setCellValueExplicit('F' . $pr, (string) ($d['tgl_selesai'] ?? ''), DataType::TYPE_STRING);
            $pSheet->setCellValueExplicit('G' . $pr, (string) ($d['jam_selesai'] ?? ''), DataType::TYPE_STRING);
            $pSheet->setCellValue('H' . $pr, (string) ($d['topik'] ?? ''));
            $pSheet->setCellValue('I' . $pr, (string) ($d['deskripsi'] ?? '-'));
            $pSheet->setCellValue('J' . $pr, (string) ($d['sifat_jadwal'] ?? ''));
            $pSheet->setCellValue('K' . $pr, (string) ($d['pembuat'] ?? '-'));

            $pSheet->getStyle("A{$pr}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $pSheet->getStyle("C{$pr}:G{$pr}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $pSheet->getStyle("H{$pr}:K{$pr}")->getAlignment()->setWrapText(true);
            $pSheet->getStyle("A{$pr}:K{$pr}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            $pr++;
        }

        if ($pr === 5) {
            $pSheet->setCellValue('A5', 'Tidak ada rincian agenda pegawai untuk rentang tanggal terpilih.');
            $pSheet->mergeCells('A5:K5');
            $pSheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $pSheet->getStyle('A4:K5')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        } else {
            $pLast = $pr - 1;
            $pSheet->getStyle("A4:K{$pLast}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        foreach (['A' => 6, 'B' => 28, 'C' => 22, 'D' => 14, 'E' => 11, 'F' => 14, 'G' => 11, 'H' => 32, 'I' => 42, 'J' => 26, 'K' => 24] as $col => $w) {
            $pSheet->getColumnDimension($col)->setWidth($w);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return (string) ob_get_clean();
    }

    private static function sanitizeYmd(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || strpos($trimmed, '0000-00-00') === 0) {
            return '';
        }

        $dateOnly = substr($trimmed, 0, 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOnly) !== 1) {
            return '';
        }

        $parts = explode('-', $dateOnly);
        if (!checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
            return '';
        }

        return $dateOnly;
    }
}
