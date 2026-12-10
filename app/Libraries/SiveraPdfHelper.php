<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;

class SiveraPdfHelper
{
    public static function formatHariTanggalIndo(?string $dateStr): string
    {
        $dateStr = trim((string) $dateStr);
        if ($dateStr === '' || $dateStr === '0000-00-00') {
            return '-';
        }

        $ts = strtotime($dateStr);
        if ($ts === false) {
            return '-';
        }

        $hari = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];
        $bulan = [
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

        $namaHari = $hari[date('l', $ts)] ?? date('l', $ts);
        $tgl = date('j', $ts);
        $bln = $bulan[(int) date('n', $ts)] ?? date('m', $ts);
        $thn = date('Y', $ts);

        return $namaHari . ', ' . $tgl . ' ' . $bln . ' ' . $thn;
    }

    public static function resolveKopBase64(): string
    {
        $kopPath = FCPATH . 'dist/img/Kop_BKK_bandung.png';
        if (!is_file($kopPath)) {
            $kopPath = ROOTPATH . 'public/dist/img/Kop_BKK_bandung.png';
        }
        if (!is_file($kopPath)) {
            return '';
        }

        if (function_exists('generate_base64')) {
            return (string) generate_base64($kopPath);
        }

        $raw = @file_get_contents($kopPath);
        if ($raw === false || $raw === '') {
            return '';
        }
        $ext = pathinfo($kopPath, PATHINFO_EXTENSION) ?: 'png';

        return 'data:image/' . $ext . ';base64,' . base64_encode($raw);
    }

    public static function decodeJsonArray(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function buildLalatViewData(array $row, ?string $fallbackNama = null): array
    {
        $pengendalian = self::decodeJsonArray($row['pengendalian'] ?? null);
        $detailLokasi = self::decodeJsonArray($row['detail_lokasi'] ?? null);

        $tglTarget = !empty($pengendalian['tanggal']) ? (string) $pengendalian['tanggal'] : (string) ($row['tanggal'] ?? '');
        $hariTanggal = self::formatHariTanggalIndo($tglTarget);

        if (!empty($pengendalian['lokasi'])) {
            $lokasi = (string) $pengendalian['lokasi'];
        } elseif (!empty($row['lokasi'])) {
            $lokasi = (string) $row['lokasi'];
        } elseif (!empty($detailLokasi)) {
            $lokParts = array_values(array_filter(array_map(
                static fn ($v): string => trim((string) $v),
                array_column($detailLokasi, 'lokasi')
            ), static fn (string $v): bool => $v !== ''));
            $lokasi = !empty($lokParts) ? implode(', ', $lokParts) : '-';
        } else {
            $lokasi = '-';
        }

        $rataRata = (float) ($row['rata_rata'] ?? 0);
        $statusText = ($rataRata < 2) ? 'MS' : 'TMS';

        $metode = [];
        $insektisida = [];
        if (!empty($pengendalian['spraying'])) {
            $metode[] = 'Spraying';
            if (!empty($pengendalian['spraying_ml'])) {
                $insektisida[] = $pengendalian['spraying_ml'] . ' ml (Spraying)';
            }
        }
        if (!empty($pengendalian['granule'])) {
            $metode[] = 'Granule Distribution';
            if (!empty($pengendalian['granule_gram'])) {
                $insektisida[] = $pengendalian['granule_gram'] . ' gram (Granule)';
            }
        }

        return [
            'hari_tanggal'        => $hariTanggal,
            'wilker'              => (string) (($row['wilker'] ?? '') ?: '-'),
            'lokasi'              => $lokasi,
            'persiapan'           => (string) ($pengendalian['persiapan'] ?? ''),
            'hasil_survei'        => number_format($rataRata, 2) . ' (' . $statusText . ')',
            'metode_pengendalian' => !empty($metode) ? 'Kimia (' . implode(', ', $metode) . ')' : 'Kimia/ Fisika/ Biologi',
            'jumlah_insektisida'  => !empty($insektisida) ? implode(', ', $insektisida) : '-',
            'nama_pegawai'        => (string) (($row['nama_pegawai'] ?? '') ?: ($fallbackNama ?: 'Petugas Pengendalian')),
            'kop'                 => self::resolveKopBase64(),
        ];
    }

    public static function buildJentikViewData(array $row, string $tipe = 'jentik', ?string $fallbackNama = null): array
    {
        $pengendalian = self::decodeJsonArray($row['pengendalian'] ?? null);

        $tglTarget = !empty($pengendalian['tanggal'])
            ? (string) $pengendalian['tanggal']
            : (!empty($row['tanggal_selesai']) ? (string) $row['tanggal_selesai'] : (string) ($row['tanggal_mulai'] ?? ''));

        $jmlRumah = (float) ($row['jml_rumah_diperiksa'] ?? 0);
        $jmlRumahPos = (float) ($row['jml_rumah_positif'] ?? 0);
        $jmlKontainer = (float) ($row['jml_kontainer_diperiksa'] ?? 0);
        $jmlKontainerPos = (float) ($row['jml_kontainer_positif'] ?? 0);

        $hi = ($jmlRumah > 0) ? ($jmlRumahPos / $jmlRumah) * 100 : 0.0;
        $ci = ($jmlKontainer > 0) ? ($jmlKontainerPos / $jmlKontainer) * 100 : 0.0;
        $bi = ($jmlRumah > 0) ? ($jmlKontainerPos / $jmlRumah) * 100 : 0.0;

        $base = [
            'hari_tanggal' => self::formatHariTanggalIndo($tglTarget),
            'wilker'       => (string) (($row['wilker'] ?? '') ?: '-'),
            'hasil_survei' => 'Nilai HI: ' . number_format($hi, 2) . '%, CI: ' . number_format($ci, 2) . '%, BI: ' . number_format($bi, 2) . '%',
            'nama_pegawai' => (string) (($row['nama_pegawai'] ?? '') ?: ($fallbackNama ?: 'Petugas Pengendalian')),
            'persiapan'    => (string) ($pengendalian['persiapan'] ?? ''),
            'kop'          => self::resolveKopBase64(),
        ];

        if ($tipe === 'fogging') {
            $metode = [];
            if (!empty($pengendalian['nyamuk_fogging'])) {
                $metode[] = 'Fogging';
            }
            if (!empty($pengendalian['nyamuk_fisik'])) {
                $metode[] = 'Fisik (Raket nyamuk/Light trap)';
            }

            if (!empty($pengendalian['nyamuk_fogging_ml'])) {
                $ins = $pengendalian['nyamuk_fogging_ml'] . ' ml';
                $detailIns = [];
                if (!empty($pengendalian['nyamuk_fogging_bahan'])) {
                    $detailIns[] = 'Bahan: ' . $pengendalian['nyamuk_fogging_bahan'];
                }
                if (!empty($pengendalian['nyamuk_fogging_merk'])) {
                    $detailIns[] = 'Merk: ' . $pengendalian['nyamuk_fogging_merk'];
                }
                if (!empty($detailIns)) {
                    $ins .= ' (' . implode(', ', $detailIns) . ')';
                }
                $jumlahInsektisida = $ins;
            } else {
                $jumlahInsektisida = '-';
            }

            return array_merge($base, [
                'view'                => 'prl/sivera/pdf/pengendalian_fogging_pdf',
                'filename'            => 'Laporan_Pengendalian_Fogging_' . date('Ymd_His'),
                'lokasi'              => (string) (!empty($pengendalian['nyamuk_lokasi']) ? $pengendalian['nyamuk_lokasi'] : (($row['lokasi'] ?? '') ?: '-')),
                'metode_pengendalian' => !empty($metode) ? 'Kimia (' . implode(', ', $metode) . ')' : 'Kimia/ Fisika/ Biologi',
                'jumlah_insektisida'  => $jumlahInsektisida,
                'penggunaan_solar'    => !empty($pengendalian['nyamuk_fogging_solar']) ? $pengendalian['nyamuk_fogging_solar'] . ' Liter' : '',
                'penggunaan_bensin'   => !empty($pengendalian['nyamuk_fogging_bensin']) ? $pengendalian['nyamuk_fogging_bensin'] . ' Liter' : '',
            ]);
        }

        $metode = [];
        if (!empty($pengendalian['jentik_kimia'])) {
            $metode[] = 'Kimia (Larvasidasi)';
        }
        if (!empty($pengendalian['jentik_fisik'])) {
            $metode[] = 'Fisik (Membuang sumber air)';
        }
        if (!empty($pengendalian['jentik_biologi'])) {
            $metode[] = 'Biologi (BTI / Ikan pemakan jentik)';
        }

        $ins = [];
        if (!empty($pengendalian['jentik_kimia_gram'])) {
            $ins[] = $pengendalian['jentik_kimia_gram'] . ' gram';
        }
        if (!empty($pengendalian['jentik_kimia_sachet'])) {
            $ins[] = $pengendalian['jentik_kimia_sachet'] . ' sachet';
        }

        return array_merge($base, [
            'view'                => 'prl/sivera/pdf/pengendalian_jentik_pdf',
            'filename'            => 'Laporan_Pengendalian_Jentik_' . date('Ymd_His'),
            'lokasi'              => (string) (($row['lokasi'] ?? '') ?: '-'),
            'metode_pengendalian' => !empty($metode) ? implode(', ', $metode) : 'Kimia/ Fisika/ Biologi',
            'jumlah_insektisida'  => !empty($ins) ? implode(' / ', $ins) : '-',
        ]);
    }

    public static function createDompdfOptions(): Options
    {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Helvetica');

        $chrootDirs = array_values(array_filter([
            realpath(ROOTPATH),
            realpath(FCPATH),
            realpath(WRITEPATH),
        ]));
        if (!empty($chrootDirs)) {
            $options->set('chroot', $chrootDirs);
        }

        $cacheDir = WRITEPATH . 'cache';
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            $options->set('tempDir', $cacheDir);
        }

        return $options;
    }

    public static function renderHtmlToPdfBytes(string $html): string
    {
        $dompdf = new Dompdf(self::createDompdfOptions());
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
