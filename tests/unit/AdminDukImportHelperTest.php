<?php

declare(strict_types=1);

use App\Libraries\AdminDukImportHelper;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

final class AdminDukImportHelperTest extends TestCase
{
    public function testFieldNormalizersAndDateParsing(): void
    {
        $this->assertSame('197107301993032001', AdminDukImportHelper::cleanNip("'197107301993032001 "));

        $nama = AdminDukImportHelper::extractNamaFromB("YANI DWIYULI SETIANI, SKM, MKM\nJayapura - 30 Juli 1971");
        $this->assertSame('YANI DWIYULI SETIANI, SKM, MKM', $nama['nama']);
        $this->assertSame('Jayapura - 30 Juli 1971', $nama['ttl']);

        $this->assertSame('1993-03-01', AdminDukImportHelper::parseDateFlexible('01-03-1993'));
        $this->assertNull(AdminDukImportHelper::parseDateFlexible('00-00-0000'));
        $this->assertSame('08156420782', AdminDukImportHelper::normalizePhone('8156420782'));
        $this->assertSame('yanidwiyuli71@gmail.com', AdminDukImportHelper::selectEffectiveEmail('yanidwiyuli71@gmail.com', 'kkpbandung@gmail.com'));
        $this->assertSame('latif.fitroh@kemkes.go.id', AdminDukImportHelper::selectEffectiveEmail('', 'latif.fitroh@kemkes.go.id'));
        $this->assertSame('PNS', AdminDukImportHelper::inferStatusPegawaiFromGolongan('III/d'));
        $this->assertSame('PPPK', AdminDukImportHelper::inferStatusPegawaiFromGolongan('IX'));
        $this->assertSame('PPPK', AdminDukImportHelper::inferStatusPegawaiFromGolongan('PW'));
    }

    public function testLookupResolversAndDiffPlan(): void
    {
        $masters = [
            'unit_kerja' => [
                ['id_unit_kerja' => 3, 'unit_kerja' => 'Bandar Udara Husein Sastranegara', 'lokasi' => 'Bandung'],
                ['id_unit_kerja' => 4, 'unit_kerja' => 'Wilayah Kerja Cirebon', 'lokasi' => 'Cirebon'],
                ['id_unit_kerja' => 5, 'unit_kerja' => 'Wilayah Kerja Indramayu', 'lokasi' => 'Indramayu'],
                ['id_unit_kerja' => 8, 'unit_kerja' => 'Bandar Udara Jawa Barat Kertajati', 'lokasi' => 'Kertajati'],
                ['id_unit_kerja' => 9, 'unit_kerja' => 'Wilayah Kerja Palabuhanratu', 'lokasi' => 'Sukabumi'],
                ['id_unit_kerja' => 13, 'unit_kerja' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung', 'lokasi' => 'Bandung'],
            ],
            'tim_kerja' => [
                ['id_tim_kerja' => 1, 'nama_tim_kerja' => 'Tim Kerja Surveilans dan Penindakan Pelanggaran Kekarantinaan Kesehatan'],
                ['id_tim_kerja' => 3, 'nama_tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan'],
                ['id_tim_kerja' => 11, 'nama_tim_kerja' => 'Tim Kerja Dukungan Manajemen'],
            ],
            'substansi' => [
                ['id_substansi' => 1, 'nama_substansi' => 'default'],
                ['id_substansi' => 2, 'nama_substansi' => 'PKSE'],
                ['id_substansi' => 3, 'nama_substansi' => 'PRL'],
                ['id_substansi' => 5, 'nama_substansi' => 'ADUM'],
            ],
            'golongan' => [
                ['id_golongan' => 3, 'golongan' => 'IV/c'],
                ['id_golongan' => 6, 'golongan' => 'III/d'],
            ],
            'jabatan' => [
                ['id_jabatan' => 56, 'jabatan' => 'Epidemiolog Kesehatan Ahli Madya (JFT)'],
            ],
            'status_pegawai' => [
                ['id_status_pegawai' => 2, 'status_pegawai' => 'PNS'],
                ['id_status_pegawai' => 3, 'status_pegawai' => 'PPPK'],
            ],
        ];
        $masters['unit_kerja_by_id'] = array_column($masters['unit_kerja'], null, 'id_unit_kerja');
        $masters['tim_kerja_by_id'] = array_column($masters['tim_kerja'], null, 'id_tim_kerja');
        $masters['substansi_by_id'] = array_column($masters['substansi'], null, 'id_substansi');
        $masters['golongan_by_id'] = array_column($masters['golongan'], null, 'id_golongan');
        $masters['jabatan_by_id'] = array_column($masters['jabatan'], null, 'id_jabatan');
        $masters['status_pegawai_by_id'] = array_column($masters['status_pegawai'], null, 'id_status_pegawai');

        $this->assertSame(13, AdminDukImportHelper::resolveUnitKerjaId('Induk BKK Bandung', $masters['unit_kerja']));
        $this->assertSame(5, AdminDukImportHelper::resolveUnitKerjaId('Wilker indramayu', $masters['unit_kerja']));
        $this->assertSame(9, AdminDukImportHelper::resolveUnitKerjaId('Wilker Pelabuhanratu', $masters['unit_kerja']));

        $dukRow = [
            'nip'            => '197107301993032001',
            'nama'           => 'YANI DWIYULI SETIANI, SKM, MKM',
            'tim_kerja'      => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan',
            'lokasi'         => 'Wilker Cirebon',
            'golongan'       => 'IV/c',
            'jabatan'        => 'Epidemiolog Kesehatan Ahli Madya (JFT)',
            'tmt_cpns'       => '1993-03-01',
            'no_telp'        => '08156420782',
            'email'          => 'yanidwiyuli71@gmail.com',
            'status_pegawai' => 'PNS',
        ];

        $existing = [
            'id_data_pegawai'   => 10,
            'id_user'           => 10,
            'nama'              => 'YANI DWIYULI SETIANI, SKM, MKM',
            'id_unit_kerja'     => 13,
            'id_tim_kerja'      => 1,
            'id_substansi'      => 2,
            'id_golongan'       => 6,
            'id_jabatan'        => 56,
            'id_status_pegawai' => 2,
            'tgl_awal_masa'     => '1993-03-01',
            'email'             => 'yanidwiyuli71@gmail.com',
            'u_no_telp'         => '',
            'status_bekerja'    => 'Aktif',
        ];

        $plan = AdminDukImportHelper::buildSyncPlanForRow($dukRow, $existing, $masters);
        $this->assertSame('update', $plan['action']);
        $fields = array_column($plan['changes'], 'field');
        $this->assertContains('Unit Kerja', $fields);
        $this->assertContains('Golongan', $fields);
        $this->assertContains('No. Telp', $fields);

        $createPlan = AdminDukImportHelper::buildSyncPlanForRow($dukRow, null, $masters);
        $this->assertSame('create', $createPlan['action']);
    }

    public function testParseDukSpreadsheetReadsStandardDukRows(): void
    {
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('LAPORAN DUK');
        $sh->setCellValue('A1', 'LAPORAN DAFTAR URUT KEPANGKATAN');
        $sh->setCellValue('A6', 'No');
        $sh->setCellValue('B6', 'Nama Tempat/Tanggal Lahir');
        $sh->setCellValue('C6', 'Tim Kerja');
        $sh->setCellValue('D6', 'Lokasi Penempatan');
        $sh->setCellValue('E6', 'NIP Baru');
        $sh->setCellValue('F6', 'Pangkat');
        $sh->setCellValue('F7', 'Golongan');
        $sh->setCellValue('H6', 'Jabatan');
        $sh->setCellValue('H7', 'Nama');
        $sh->setCellValue('N6', 'TMT CPNS');
        $sh->setCellValue('W6', 'Telp');
        $sh->setCellValue('X7', 'e-mail Pribadi');

        $sh->setCellValue('A8', 1);
        $sh->setCellValue('B8', "PEGAWAI UJI, SKM\nBandung - 01 Januari 1990");
        $sh->setCellValue('C8', 'Tim Kerja Dukungan Manajemen');
        $sh->setCellValue('D8', 'Induk BKK Bandung');
        $sh->setCellValue('E8', "'199001012020121001");
        $sh->setCellValue('F8', 'III/c');
        $sh->setCellValue('H8', 'Pranata Komputer Ahli Pertama (JFT)');
        $sh->setCellValue('N8', '01-12-2020');
        $sh->setCellValue('W8', '08123456789');
        $sh->setCellValue('X8', 'pegawai.uji@gmail.com');

        $tmpFile = WRITEPATH . 'cache/test_duk_' . bin2hex(random_bytes(4)) . '.xlsx';
        (new Xlsx($ss))->save($tmpFile);

        try {
            $parsed = AdminDukImportHelper::parseDukSpreadsheet($tmpFile);
            $this->assertCount(1, $parsed);
            $this->assertSame('199001012020121001', $parsed[0]['nip']);
            $this->assertSame('PEGAWAI UJI, SKM', $parsed[0]['nama']);
            $this->assertSame('2020-12-01', $parsed[0]['tmt_cpns']);
            $this->assertSame('PNS', $parsed[0]['status_pegawai']);
        } finally {
            @unlink($tmpFile);
        }
    }
}
