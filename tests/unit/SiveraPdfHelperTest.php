<?php

declare(strict_types=1);

use App\Libraries\SiveraPdfHelper;
use PHPUnit\Framework\TestCase;

final class SiveraPdfHelperTest extends TestCase
{
    public function testFormatHariTanggalIndoFormatsDatesAndGuardsInvalid(): void
    {
        $this->assertSame('-', SiveraPdfHelper::formatHariTanggalIndo(''));
        $this->assertSame('-', SiveraPdfHelper::formatHariTanggalIndo('0000-00-00'));
        $this->assertSame('Kamis, 10 Desember 2026', SiveraPdfHelper::formatHariTanggalIndo('2026-12-10'));
    }

    public function testBuildLalatViewDataRendersValidPdfBytes(): void
    {
        $row = [
            'id_lalat'      => 57,
            'tanggal'       => '2026-11-09',
            'wilker'        => 'Bandung',
            'lokasi'        => 'TPS Belakang Terminal',
            'rata_rata'     => 2.35,
            'nama_pegawai'  => 'Petugas Lalat',
            'pengendalian'  => json_encode([
                'tanggal'     => '2026-11-10',
                'lokasi'      => 'TPS 1',
                'persiapan'   => 'APD & Spray Can',
                'spraying'    => 1,
                'spraying_ml' => 25,
            ]),
            'detail_lokasi' => null,
        ];

        $data = SiveraPdfHelper::buildLalatViewData($row);
        $this->assertSame('Selasa, 10 November 2026', $data['hari_tanggal']);
        $this->assertSame('2.35 (TMS)', $data['hasil_survei']);
        $this->assertSame('Kimia (Spraying)', $data['metode_pengendalian']);
        $this->assertSame('25 ml (Spraying)', $data['jumlah_insektisida']);

        $html = $this->renderView(APPPATH . 'Views/prl/sivera/pdf/pengendalian_lalat_pdf.php', $data);
        $pdfBytes = SiveraPdfHelper::renderHtmlToPdfBytes($html);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertGreaterThan(1000, strlen($pdfBytes));
    }

    public function testBuildJentikAndFoggingViewDataRenderValidPdfBytes(): void
    {
        $row = [
            'id_jentik'               => 1,
            'tanggal_mulai'           => '2026-01-22',
            'tanggal_selesai'         => '2026-01-22',
            'wilker'                  => 'Pelabuhan Cirebon',
            'lokasi'                  => 'Daerah Operasional',
            'jml_rumah_diperiksa'     => 44,
            'jml_rumah_positif'       => 4,
            'jml_kontainer_diperiksa' => 145,
            'jml_kontainer_positif'   => 8,
            'nama_pegawai'            => 'Petugas Jentik',
            'pengendalian'            => json_encode([
                'jentik_kimia'        => 1,
                'jentik_kimia_gram'   => 100,
                'jentik_kimia_sachet' => 2,
                'nyamuk_fogging'      => 1,
                'nyamuk_fogging_ml'   => 50,
                'nyamuk_lokasi'       => 'Area Dermaga',
            ]),
        ];

        $jentikData = SiveraPdfHelper::buildJentikViewData($row, 'jentik');
        $this->assertSame('prl/sivera/pdf/pengendalian_jentik_pdf', $jentikData['view']);
        $this->assertSame('100 gram / 2 sachet', $jentikData['jumlah_insektisida']);
        $jentikPdf = SiveraPdfHelper::renderHtmlToPdfBytes(
            $this->renderView(APPPATH . 'Views/' . $jentikData['view'] . '.php', $jentikData)
        );
        $this->assertStringStartsWith('%PDF-', $jentikPdf);

        $foggingData = SiveraPdfHelper::buildJentikViewData($row, 'fogging');
        $this->assertSame('prl/sivera/pdf/pengendalian_fogging_pdf', $foggingData['view']);
        $this->assertSame('Area Dermaga', $foggingData['lokasi']);
        $this->assertSame('50 ml', $foggingData['jumlah_insektisida']);
        $foggingPdf = SiveraPdfHelper::renderHtmlToPdfBytes(
            $this->renderView(APPPATH . 'Views/' . $foggingData['view'] . '.php', $foggingData)
        );
        $this->assertStringStartsWith('%PDF-', $foggingPdf);
    }

    private function renderView(string $path, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        include $path;

        return (string) ob_get_clean();
    }
}
