<?php

declare(strict_types=1);

use App\Libraries\SinadiTracingTbSchema;
use PHPUnit\Framework\TestCase;

final class SinadiTracingTbSchemaTest extends TestCase
{
    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->tempFiles = [];
    }

    private function createTempFile(string $bytes): string
    {
        $path = __DIR__ . DIRECTORY_SEPARATOR . '.tmp_tb_test_' . uniqid('', true) . '.bin';
        $written = file_put_contents($path, $bytes);
        $this->assertNotFalse($written);
        $this->tempFiles[] = $path;
        return $path;
    }

    public function testValidateDokumenFileAcceptsPdfWordExcelPngAndJpeg(): void
    {
        $pdf = $this->createTempFile("%PDF-1.7\n1 0 obj\n");
        $png = $this->createTempFile("\x89PNG\r\n\x1a\n\x00\x00\x00\x0dIHDR");
        $jpg = $this->createTempFile("\xFF\xD8\xFF\xE0\x00\x10JFIF");
        $zip = $this->createTempFile("PK\x03\x04dummy-ooxml-content");
        $ole = $this->createTempFile("\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1legacy-office");
        $xlsHtml = $this->createTempFile("<html><table><tr><td>1</td></tr></table></html>");

        $this->assertNull(SinadiTracingTbSchema::validateDokumenFile($pdf, 'pdf'));
        $this->assertNull(SinadiTracingTbSchema::validateDokumenFile($png, 'png'));
        $this->assertNull(SinadiTracingTbSchema::validateDokumenFile($jpg, 'jpg'));
        $this->assertNull(SinadiTracingTbSchema::validateDokumenFile($jpg, 'jpeg'));
        $this->assertNull(SinadiTracingTbSchema::validateDokumenFile($zip, 'docx'));
        $this->assertNull(SinadiTracingTbSchema::validateDokumenFile($zip, 'xlsx'));
        $this->assertNull(SinadiTracingTbSchema::validateDokumenFile($ole, 'doc'));
        $this->assertNull(SinadiTracingTbSchema::validateDokumenFile($ole, 'xls'));
        $this->assertNull(SinadiTracingTbSchema::validateDokumenFile($xlsHtml, 'xls'));
    }

    public function testValidateDokumenFileRejectsInvalidSignaturesAndExtensions(): void
    {
        $fake = $this->createTempFile('MZexecutable-payload');

        $this->assertNotNull(SinadiTracingTbSchema::validateDokumenFile($fake, 'exe'));
        $this->assertNotNull(SinadiTracingTbSchema::validateDokumenFile($fake, 'pdf'));
        $this->assertNotNull(SinadiTracingTbSchema::validateDokumenFile($fake, 'png'));
        $this->assertNotNull(SinadiTracingTbSchema::validateDokumenFile($fake, 'jpg'));
        $this->assertNotNull(SinadiTracingTbSchema::validateDokumenFile($fake, 'docx'));
        $this->assertNotNull(SinadiTracingTbSchema::validateDokumenFile($fake, 'xlsx'));
        $this->assertNotNull(SinadiTracingTbSchema::validateDokumenFile($fake, 'doc'));
        $this->assertNotNull(SinadiTracingTbSchema::validateDokumenFile($fake, 'xls'));
    }

    public function testResolveDokumenMimeTypeMapsOfficeAndImagesCleanly(): void
    {
        $this->assertSame('application/pdf', SinadiTracingTbSchema::resolveDokumenMimeType('pdf', 'application/octet-stream'));
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            SinadiTracingTbSchema::resolveDokumenMimeType('docx', 'application/zip')
        );
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            SinadiTracingTbSchema::resolveDokumenMimeType('xlsx', 'application/zip')
        );
        $this->assertSame('image/png', SinadiTracingTbSchema::resolveDokumenMimeType('png', 'image/png'));
        $this->assertSame('image/jpeg', SinadiTracingTbSchema::resolveDokumenMimeType('jpeg', 'image/jpeg'));
    }

    public function testDividerItemIsExcludedFromUploadableDokumenMap(): void
    {
        $accounts = SinadiTracingTbSchema::getAccounts();
        $dividerFound = false;
        foreach ($accounts['524111']['dokumen'] as $doc) {
            if (($doc['kode'] ?? '') === '524111_dilengkapi_per_lokus') {
                $dividerFound = !empty($doc['is_divider']);
                break;
            }
        }
        $this->assertTrue($dividerFound);

        $map = SinadiTracingTbSchema::getDokumenMap();
        $this->assertArrayNotHasKey('524111_dilengkapi_per_lokus', $map);
        $this->assertCount(35, $map);
    }

    public function testResolveStatusFromVerifikasiReturnsDraftPerbaikanWhenNotComplete(): void
    {
        $this->assertSame(
            SinadiTracingTbSchema::STATUS_DRAFT_PERBAIKAN,
            SinadiTracingTbSchema::resolveStatusFromVerifikasi('PERBAIKAN')
        );
        $this->assertSame('Draft (Perbaikan)', SinadiTracingTbSchema::resolveStatusFromVerifikasi('perbaikan'));
        $this->assertSame(
            SinadiTracingTbSchema::STATUS_ACC_BKK,
            SinadiTracingTbSchema::resolveStatusFromVerifikasi('ACC')
        );
    }

    public function testNormalizeAndEditabilityHandleDraftPerbaikanAndLegacyStatus(): void
    {
        $this->assertSame('Draft (Perbaikan)', SinadiTracingTbSchema::normalizeStatusPengajuan('Perbaikan BKK'));
        $this->assertSame('Draft (Perbaikan)', SinadiTracingTbSchema::normalizeStatusPengajuan('Draft', 'PERBAIKAN'));
        $this->assertSame('Draft', SinadiTracingTbSchema::normalizeStatusPengajuan('Draft', null));

        $this->assertTrue(SinadiTracingTbSchema::isEditableStatus('Draft'));
        $this->assertTrue(SinadiTracingTbSchema::isEditableStatus('Draft (Perbaikan)'));
        $this->assertTrue(SinadiTracingTbSchema::isEditableStatus('Perbaikan BKK'));
        $this->assertFalse(SinadiTracingTbSchema::isEditableStatus('Diajukan'));
        $this->assertFalse(SinadiTracingTbSchema::isEditableStatus('ACC BKK'));

        $this->assertTrue(SinadiTracingTbSchema::isPerbaikanStatus('Draft (Perbaikan)'));
        $this->assertTrue(SinadiTracingTbSchema::isPerbaikanStatus('Perbaikan BKK'));
        $this->assertFalse(SinadiTracingTbSchema::isPerbaikanStatus('Draft'));
    }

    public function testRequiredDokumenMapAndValidationForSubmitVsDraft(): void
    {
        $requiredMap = SinadiTracingTbSchema::getRequiredDokumenMap();
        $this->assertCount(26, $requiredMap);
        $this->assertArrayNotHasKey('522151_kuitansi_radiografer', $requiredMap);
        $this->assertArrayNotHasKey('521211_suket_umkm', $requiredMap);
        $this->assertArrayNotHasKey('521211_bukti_transfer_pic', $requiredMap);

        // Missing fields + missing docs
        $missing = SinadiTracingTbSchema::findMissingRequiredItems(
            ['lokus' => 'Desa Mundu', 'instansi' => '', 'tanggal_kegiatan' => '', 'nama_pengaju_ttd' => ''],
            []
        );
        $this->assertTrue($missing['has_missing']);
        $this->assertSame(
            ['Balai / Besar / Loka Kekarantinaan Kesehatan', 'Tanggal Kegiatan', 'Nama Pengaju', 'Tanda Tangan Pengaju'],
            $missing['missing_fields']
        );
        $this->assertCount(26, $missing['missing_docs']);
        $msg = SinadiTracingTbSchema::formatMissingItemsMessage($missing);
        $this->assertStringContainsString('Simpan Draft', $msg);

        // Pending codes satisfy requirement before upload loop finishes
        $allRequiredCodes = array_keys($requiredMap);
        $completeWithPending = SinadiTracingTbSchema::findMissingRequiredItems(
            [
                'lokus'            => 'Desa Mundu',
                'instansi'         => SinadiTracingTbSchema::DEFAULT_INSTANSI,
                'tanggal_kegiatan' => '2026-12-03',
                'nama_pengaju_ttd' => 'Petugas Uji',
                'ttd_pengaju'      => 'data:image/png;base64,abc',
            ],
            [],
            false,
            $allRequiredCodes
        );
        $this->assertFalse($completeWithPending['has_missing']);

        // Uploaded documents satisfy requirement without pending codes
        $uploadedMap = [];
        foreach ($allRequiredCodes as $kode) {
            $uploadedMap[$kode] = ['nama_file' => $kode . '.pdf'];
        }
        $completeUploaded = SinadiTracingTbSchema::findMissingRequiredItems(
            [
                'lokus'            => 'Desa Mundu',
                'instansi'         => SinadiTracingTbSchema::DEFAULT_INSTANSI,
                'tanggal_kegiatan' => '2026-12-03',
                'nama_pengaju_ttd' => 'Petugas Uji',
            ],
            $uploadedMap,
            true
        );
        $this->assertFalse($completeUploaded['has_missing']);
    }
}
