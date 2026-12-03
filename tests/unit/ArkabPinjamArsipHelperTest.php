<?php

declare(strict_types=1);

use App\Libraries\ArkabPinjamArsipHelper;
use PHPUnit\Framework\TestCase;

final class ArkabPinjamArsipHelperTest extends TestCase
{
    public function testFormatNomorRegistrasiUsesExpectedPattern(): void
    {
        $this->assertSame('REG-ARS/001/BKK-BDG/XII/2026', ArkabPinjamArsipHelper::formatNomorRegistrasi(1, 12, 2026));
        $this->assertSame('REG-ARS/025/BKK-BDG/I/2026', ArkabPinjamArsipHelper::formatNomorRegistrasi(25, 1, 2026));
    }

    public function testNormalizeJenisArsipFiltersAllowedOptionsAndDeduplicates(): void
    {
        $input = [
            'Arsip Konvensional / Tekstual (Kertas)',
            'Arsip Konvensional / Tekstual (Kertas)',
            'Tidak Valid',
            'Arsip Elektronik / Digital / Media Baru',
        ];
        $this->assertSame([
            'Arsip Konvensional / Tekstual (Kertas)',
            'Arsip Elektronik / Digital / Media Baru',
        ], ArkabPinjamArsipHelper::normalizeJenisArsip($input));

        $jsonInput = json_encode(['Arsip Foto / Rekaman Suara / Video']);
        $this->assertSame(['Arsip Foto / Rekaman Suara / Video'], ArkabPinjamArsipHelper::normalizeJenisArsip($jsonInput));
    }

    public function testNormalizeItemsRemovesBlankRowsAndFillsMissingTitle(): void
    {
        $items = [
            ['kode_arsip' => '', 'judul_arsip' => '', 'tahun_kurun' => '', 'jumlah' => '', 'keterangan_kondisi' => ''],
            ['kode_arsip' => 'ARS-01', 'judul_arsip' => 'SK Pengangkatan', 'tahun_kurun' => '2025', 'jumlah' => '1 Berkas', 'keterangan_kondisi' => 'Baik'],
            ['kode_arsip' => 'ARS-02', 'judul_arsip' => '', 'tahun_kurun' => '2024', 'jumlah' => '2 Map', 'keterangan_kondisi' => ''],
        ];

        $normalized = ArkabPinjamArsipHelper::normalizeItems($items);
        $this->assertCount(2, $normalized);
        $this->assertSame('SK Pengangkatan', $normalized[0]['judul_arsip']);
        $this->assertSame('ARS-02', $normalized[1]['judul_arsip']);
    }

    public function testResolveStatusFromRecordHandlesLifecycleTransitions(): void
    {
        $this->assertSame(
            ArkabPinjamArsipHelper::STATUS_DIAJUKAN,
            ArkabPinjamArsipHelper::resolveStatusFromRecord(['peminjam_ttd' => 'data:image/png;base64,abc'])
        );

        $this->assertSame(
            ArkabPinjamArsipHelper::STATUS_DIPINJAM,
            ArkabPinjamArsipHelper::resolveStatusFromRecord(['petugas_ttd' => 'data:image/png;base64,abc'])
        );

        $this->assertSame(
            ArkabPinjamArsipHelper::STATUS_DIKEMBALIKAN,
            ArkabPinjamArsipHelper::resolveStatusFromRecord([
                'petugas_ttd'     => 'data:image/png;base64,abc',
                'tanggal_kembali' => '2026-12-10',
                'kondisi_kembali' => 'Lengkap & Baik',
            ])
        );
    }

    public function testSanitizeSignatureDataUriValidatesPngPayload(): void
    {
        $valid = 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDRvalid-sig");
        $this->assertSame($valid, ArkabPinjamArsipHelper::sanitizeSignatureDataUri($valid));
        $this->assertSame('', ArkabPinjamArsipHelper::sanitizeSignatureDataUri('data:image/jpeg;base64,abc'));
        $this->assertSame('', ArkabPinjamArsipHelper::sanitizeSignatureDataUri('invalid-payload'));
    }

    public function testPdfViewRendersFormulirPeminjamanArsip(): void
    {
        if (!function_exists('mediumdate_indo')) {
            require_once APPPATH . 'Helpers' . DIRECTORY_SEPARATOR . 'tanggal_helper.php';
        }

        $record = [
            'nomor_registrasi'  => 'REG-ARS/001/BKK-BDG/XII/2026',
            'tanggal_pengajuan' => '2026-12-03',
            'batas_waktu_hari'  => 7,
            'nama_peminjam'     => 'Petugas Uji',
            'nip_peminjam'      => '199404082022031001',
            'jabatan_pangkat'   => 'Pranata Komputer',
            'unit_kerja'        => 'Sub Adum',
            'tujuan_peminjaman' => 'Kedinasan',
            'uraian_keperluan'  => 'Audit Kearsipan',
            'pimpinan_nama'     => 'Kepala Unit',
            'petugas_nama'      => 'Arsiparis',
        ];
        $jenisArr = ['Arsip Konvensional / Tekstual (Kertas)'];
        $items = [
            [
                'kode_arsip'         => 'ARS-01',
                'judul_arsip'        => 'Arsip Naskah Dinas 2026',
                'tahun_kurun'        => '2026',
                'jumlah'             => '1 Berkas',
                'keterangan_kondisi' => 'Baik',
            ],
        ];
        $kop = generate_base64(FCPATH . 'dist/img/Kop_BKK_bandung.png');

        ob_start();
        include APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'arkab' . DIRECTORY_SEPARATOR . 'pinjam_arsip' . DIRECTORY_SEPARATOR . 'pdf.php';
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('FORMULIR PEMINJAMAN ARSIP', $html);
        $this->assertStringContainsString('${nomor_naskah}', $html);
        $this->assertStringContainsString('class="meta-tbl"', $html);
        $this->assertStringContainsString('Arsip Naskah Dinas 2026', $html);
        $this->assertStringContainsString('D. PERNYATAAN TANGGUNG JAWAB', $html);
        $this->assertStringContainsString('E. CATATAN PENGEMBALIAN ARSIP', $html);

        $setting = ['pdf_nomor_mode' => 'registrasi', 'pernyataan_tanggung_jawab' => 'Pernyataan khusus kearsipan.'];
        ob_start();
        include APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'arkab' . DIRECTORY_SEPARATOR . 'pinjam_arsip' . DIRECTORY_SEPARATOR . 'pdf.php';
        $htmlReg = (string) ob_get_clean();

        $this->assertStringContainsString('REG-ARS/001/BKK-BDG/XII/2026', $htmlReg);
        $this->assertStringContainsString('Pernyataan khusus kearsipan.', $htmlReg);
    }

    public function testSettingNormalizationAndCustomNomorFormat(): void
    {
        $cfg = ArkabPinjamArsipHelper::normalizeSettingRow([
            'prefix_nomor'             => 'pa / arsip',
            'kode_satker'              => 'bkk bdg',
            'default_batas_waktu_hari' => 50,
            'max_batas_waktu_hari'     => 14,
            'pengelola_user_ids'       => json_encode([5, 5, '9', 0, -2]),
            'enforce_role_restriction' => 1,
        ]);

        $this->assertSame('PA-ARSIP', $cfg['prefix_nomor']);
        $this->assertSame('BKK-BDG', $cfg['kode_satker']);
        $this->assertSame(14, $cfg['max_batas_waktu_hari']);
        $this->assertSame(14, $cfg['default_batas_waktu_hari']);
        $this->assertSame([5, 9], $cfg['pengelola_ids']);
        $this->assertTrue($cfg['enforce_role_restriction']);

        $this->assertSame(
            'PA-ARSIP/007/BKK-BDG/XII/2026',
            ArkabPinjamArsipHelper::formatNomorRegistrasi(7, 12, 2026, $cfg['prefix_nomor'], $cfg['kode_satker'])
        );
    }

    public function testDueDateOverdueAndRolePermissions(): void
    {
        $activeRow = [
            'tanggal_pengajuan' => '2026-12-01',
            'batas_waktu_hari'  => 7,
            'status_peminjaman' => 'Dipinjam',
        ];
        $this->assertSame('2026-12-08', ArkabPinjamArsipHelper::computeDueDateYmd($activeRow));
        $this->assertFalse(ArkabPinjamArsipHelper::isOverdueRecord($activeRow, '2026-12-08'));
        $this->assertTrue(ArkabPinjamArsipHelper::isOverdueRecord($activeRow, '2026-12-09'));

        $returnedRow = array_merge($activeRow, ['status_peminjaman' => 'Dikembalikan']);
        $this->assertFalse(ArkabPinjamArsipHelper::isOverdueRecord($returnedRow, '2026-12-20'));

        $cfg = ArkabPinjamArsipHelper::normalizeSettingRow([
            'pengelola_user_ids'       => [10],
            'pimpinan_pegawai_ids'     => [100],
            'petugas_pegawai_ids'      => [200],
            'enforce_role_restriction' => 1,
        ]);

        $this->assertTrue(ArkabPinjamArsipHelper::canUserManage(0, 'Admin', $cfg));
        $this->assertTrue(ArkabPinjamArsipHelper::canUserManage(10, 'Pegawai', $cfg));
        $this->assertFalse(ArkabPinjamArsipHelper::canUserManage(99, 'Pegawai', $cfg));

        $this->assertTrue(ArkabPinjamArsipHelper::canUserSignRole('peminjam', 99, 555, 'Pegawai', $cfg));
        $this->assertTrue(ArkabPinjamArsipHelper::canUserSignRole('pimpinan', 99, 100, 'Pegawai', $cfg));
        $this->assertFalse(ArkabPinjamArsipHelper::canUserSignRole('pimpinan', 99, 555, 'Pegawai', $cfg));
        $this->assertTrue(ArkabPinjamArsipHelper::canUserSignRole('kembali_petugas', 99, 200, 'Pegawai', $cfg));
        $this->assertFalse(ArkabPinjamArsipHelper::canUserSignRole('kembali_petugas', 99, 555, 'Pegawai', $cfg));
    }
}
