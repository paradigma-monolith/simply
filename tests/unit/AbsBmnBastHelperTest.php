<?php

declare(strict_types=1);

use App\Libraries\AbsBmnBastHelper;
use PHPUnit\Framework\TestCase;

final class AbsBmnBastHelperTest extends TestCase
{
    public function testParseDataBarangExtractsNormalizedBmnFields(): void
    {
        $raw = serialize([
            'Kode Barang'     => '3030212025',
            'Nama Barang'     => 'Mesin Pompa Air PMK',
            'Merk'            => 'Honda',
            'Tipe'            => 'GX-160',
            'NUP'             => '4',
            'Kode Register'   => 'E12E7085AEC50B14E0531161F20A1E24',
            'Jenis BMN'       => 'MESIN PERALATAN NON TIK',
            'Kondisi'         => 'Baik',
            'Nilai Perolehan' => '12500000',
        ]);

        $parsed = AbsBmnBastHelper::parseDataBarang($raw);

        $this->assertSame('3030212025', $parsed['kode_barang']);
        $this->assertSame('Mesin Pompa Air PMK', $parsed['nama_barang']);
        $this->assertSame('Honda / GX-160', $parsed['merk_tipe']);
        $this->assertSame('4', $parsed['nup']);
        $this->assertSame('E12E7085AEC50B14E0531161F20A1E24', $parsed['no_register']);
        $this->assertSame('MESIN PERALATAN NON TIK', $parsed['jenis_bmn']);
    }

    public function testIsUndistributedDetectsUnassignedOrUnavailableItems(): void
    {
        $this->assertTrue(AbsBmnBastHelper::isUndistributed(['id_unit_kerja' => 0, 'status_tersedia' => 'Tidak Tersedia']));
        $this->assertTrue(AbsBmnBastHelper::isUndistributed(['id_unit_kerja' => 4, 'status_tersedia' => 'Tidak Tersedia']));
        $this->assertTrue(AbsBmnBastHelper::isUndistributed(['id_unit_kerja' => '', 'status_tersedia' => 'Tersedia']));
        $this->assertFalse(AbsBmnBastHelper::isUndistributed(['id_unit_kerja' => 4, 'status_tersedia' => 'Tersedia']));
    }

    public function testFormatNomorBastAndTanggalNarasiFollowOfficialFormat(): void
    {
        $this->assertSame('ABS-BMN/001/12/2026', AbsBmnBastHelper::formatNomorBast(1, 12, 2026));
        $this->assertSame('ABS-BMN/042/03/2026', AbsBmnBastHelper::formatNomorBast(42, 3, 2026));

        $this->assertSame('dua', AbsBmnBastHelper::angkaTerbilang(2));
        $this->assertSame('sebelas', AbsBmnBastHelper::angkaTerbilang(11));
        $this->assertSame('dua puluh satu', AbsBmnBastHelper::angkaTerbilang(21));
        $this->assertSame('dua ribu dua puluh enam', AbsBmnBastHelper::angkaTerbilang(2026));

        $narasi = AbsBmnBastHelper::buildTanggalNarasi('2026-12-02');
        $this->assertSame('Rabu', $narasi['hari']);
        $this->assertSame('dua', $narasi['tanggal']);
        $this->assertSame('Desember', $narasi['bulan']);
        $this->assertSame('dua ribu dua puluh enam', $narasi['tahun']);

        $narasiSatu = AbsBmnBastHelper::buildTanggalNarasi('2026-12-01');
        $this->assertSame('Selasa', $narasiSatu['hari']);
        $this->assertSame('satu', $narasiSatu['tanggal']);
        $this->assertSame('Desember', $narasiSatu['bulan']);
        $this->assertSame('dua ribu dua puluh enam', $narasiSatu['tahun']);
    }

    public function testFormatNoRegisterBastUsesSatkerPrefixAndTahunPerolehan(): void
    {
        $this->assertSame('024.05.0200.415712.000.KD 2017', AbsBmnBastHelper::formatNoRegisterBast('2017', 'E12E7085AEC50B14E0531161F20A1E24'));
        $this->assertSame('024.05.0200.415712.000.KD 2024', AbsBmnBastHelper::formatNoRegisterBast('', '024.05.0200.415712.000.KD 2024'));
        $this->assertSame('024.05.0200.415712.000.KD', AbsBmnBastHelper::formatNoRegisterBast('', 'E12E7085AEC50B14E0531161F20A1E24'));

        $parsed = AbsBmnBastHelper::parseDataBarang(serialize([
            'Kode Barang'       => '3030212025',
            'Nama Barang'       => 'Mesin Pompa Air PMK',
            'Kode Register'     => 'E12E7085AEC50B14E0531161F20A1E24',
            'Tanggal Perolehan' => '7/3/2017',
        ]));
        $this->assertSame('2017', $parsed['tahun_perolehan']);
        $this->assertSame('024.05.0200.415712.000.KD 2017', $parsed['no_register_bast']);
    }

    public function testSanitizeSignatureDataUriAcceptsValidPngAndRejectsInvalid(): void
    {
        $validPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
        $validDataUri = 'data:image/png;base64,' . base64_encode((string) $validPng);

        $this->assertSame($validDataUri, AbsBmnBastHelper::sanitizeSignatureDataUri($validDataUri));
        $this->assertSame('', AbsBmnBastHelper::sanitizeSignatureDataUri(''));
        $this->assertSame('', AbsBmnBastHelper::sanitizeSignatureDataUri('data:image/svg+xml;base64,' . base64_encode('<svg/>')));
        $this->assertSame('', AbsBmnBastHelper::sanitizeSignatureDataUri('data:image/png;base64,' . base64_encode('not-a-png')));
    }

    public function testExtractTahunPerolehanSupportsAllBmnDateFormats(): void
    {
        $this->assertSame('2017', AbsBmnBastHelper::extractTahunPerolehan(['tanggal perolehan' => '7/3/2017']));
        $this->assertSame('2006', AbsBmnBastHelper::extractTahunPerolehan(['tgl perolehan' => '27/12/2006']));
        $this->assertSame('2021', AbsBmnBastHelper::extractTahunPerolehan(['tahun perolehan' => '2021']));
        $this->assertSame('2024', AbsBmnBastHelper::extractTahunPerolehan(['tgl_perolehan' => '2024-05-10']));
        $this->assertSame('2017', AbsBmnBastHelper::extractTahunPerolehan(['tanggal perolehan' => '42919']));
        $this->assertSame('', AbsBmnBastHelper::extractTahunPerolehan(['tanggal perolehan' => '-']));
        $this->assertSame('', AbsBmnBastHelper::extractTahunPerolehan([]));

        $parsed = AbsBmnBastHelper::parseDataBarang(serialize([
            'Nama Barang'   => 'Mesin Blow',
            'Tgl Perolehan' => '27/12/2006',
        ]));
        $this->assertSame('27/12/2006', $parsed['tgl_perolehan']);
        $this->assertSame('2006', $parsed['tahun_perolehan']);
    }

    public function testStikerQrViewRendersTahunPerolehan(): void
    {
        if (!function_exists('base_url')) {
            eval('function base_url(string $uri = ""): string { return "https://example.test" . ($uri ? "/" . ltrim($uri, "/") : ""); }');
        }

        $img = generate_base64(FCPATH . 'dist/img/logo-kesehatan.png');
        $kertas = 'A4';
        $perBaris = 3;
        $getBarang = [
            [
                'kode_qr_code_pusat'    => '024050200415712000KD*3030212025*1',
                'kode_qr_code_internal' => 'INT-001',
                'data_barang'           => serialize([
                    'Nama Barang'       => 'Mesin Pompa air PMK',
                    'Merk'              => 'Hygiena',
                    'Tanggal Perolehan' => '7/3/2017',
                ]),
            ],
            [
                'kode_qr_code_pusat'    => '024050200415712000KD*3030212025*2',
                'kode_qr_code_internal' => 'INT-002',
                'data_barang'           => serialize([
                    'Nama Barang' => 'Printer Dot Matrix',
                    'Merek'       => 'Olyvetti',
                ]),
            ],
        ];

        ob_start();
        include APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'abs' . DIRECTORY_SEPARATOR . 'pdf' . DIRECTORY_SEPARATOR . 'stiker-qr.php';
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('Mesin Pompa air PMK', $html);
        $this->assertStringContainsString('Merek : Hygiena', $html);
        $this->assertStringContainsString('Tahun Perolehan : 2017', $html);
        $this->assertStringContainsString('Tahun Perolehan : -', $html);
        $this->assertStringContainsString('Balai Kekarantinaan Kesehatan Kelas I Bandung', $html);
    }

    public function testApplyQrLocationFilterBuildsExpectedQueries(): void
    {
        $calls = [];
        $fakeBuilder = new class($calls) {
            private array $calls;
            public function __construct(array &$calls) { $this->calls = &$calls; }
            public function where(string $col, $val = null): self { $this->calls[] = ['where', $col, $val]; return $this; }
            public function orWhere(string $col, $val = null): self { $this->calls[] = ['orWhere', $col, $val]; return $this; }
            public function groupStart(): self { $this->calls[] = ['groupStart']; return $this; }
            public function groupEnd(): self { $this->calls[] = ['groupEnd']; return $this; }
        };

        AbsBmnBastHelper::applyQrLocationFilter($fakeBuilder, [
            'unit_kerja' => '13',
            'lantai'     => '',
            'ruang'      => '0',
            'jenis'      => 'all',
        ]);

        $this->assertSame([
            ['where', 'id_unit_kerja', 13],
            ['groupStart'],
            ['where', 'id_abs_ruang IS NULL', null],
            ['orWhere', 'id_abs_ruang', 0],
            ['orWhere', 'id_abs_ruang', ''],
            ['groupEnd'],
        ], $calls);

        ob_start();
        include APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'abs' . DIRECTORY_SEPARATOR . 'pdf' . DIRECTORY_SEPARATOR . 'stiker-qr-empty.php';
        $emptyHtml = (string) ob_get_clean();
        $this->assertStringContainsString('Tidak Ada Data BMN untuk Dicetak', $emptyHtml);
    }
}
