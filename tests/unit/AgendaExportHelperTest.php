<?php

declare(strict_types=1);

use App\Libraries\AgendaExportHelper;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;

final class AgendaExportHelperTest extends TestCase
{
    public function testSuperAdminAccessControl(): void
    {
        $this->assertTrue(AgendaExportHelper::canExportAllAgenda('199404082022031001', 'User'));
        $this->assertTrue(AgendaExportHelper::canExportAllAgenda('19940408 202203 1 001', ''));
        $this->assertTrue(AgendaExportHelper::canExportAllAgenda('198001012005011001', 'Admin'));
        $this->assertTrue(AgendaExportHelper::canExportAllAgenda('198001012005011001', 'Super Admin'));
        $this->assertFalse(AgendaExportHelper::canExportAllAgenda('198001012005011001', 'User'));
        $this->assertFalse(AgendaExportHelper::canExportAllAgenda(null, null));
    }

    public function testDateFilterResolutionAndDescriptionCleanup(): void
    {
        $this->assertSame(
            ['start' => '2026-11-01', 'end' => '2026-11-30'],
            AgendaExportHelper::resolveDateFilter('2026-11-01', '2026-11-30')
        );
        $this->assertSame(
            ['start' => '2026-11-01', 'end' => '2026-11-30'],
            AgendaExportHelper::resolveDateFilter('2026-11-30', '2026-11-01')
        );
        $this->assertSame(
            ['start' => '', 'end' => '2026-11-30'],
            AgendaExportHelper::resolveDateFilter('invalid-date', '2026-11-30')
        );
        $this->assertSame(
            ['start' => '', 'end' => ''],
            AgendaExportHelper::resolveDateFilter('', '')
        );

        $this->assertSame('-', AgendaExportHelper::cleanDescription(''));
        $this->assertSame(
            "Baris 1 & Info\nBaris 2",
            AgendaExportHelper::cleanDescription('<p>Baris 1 &amp; Info</p><p>Baris 2</p>')
        );
    }

    public function testBuildExportRowsFiltersAndExpandsMonthlySchedules(): void
    {
        $userMap = [
            1 => ['nama' => 'Mohamad Dahlan Fazhry', 'username' => '199404082022031001'],
            2 => ['nama' => 'Pegawai Dua', 'username' => '199001012015031002'],
        ];

        $agendas = [
            [
                'id_agenda_user'        => 10,
                'topik'                 => 'Rapat Bulanan',
                'deskripsi'             => '<p>Evaluasi <b>kinerja</b></p>',
                'peruntukan'            => serialize([1, 2]),
                'waktu_pelaksana_awal'  => '2026-10-15 08:30:00',
                'waktu_pelaksana_akhir' => '2026-10-15 10:00:00',
                'ulangi_bulanan'        => 1,
                'batas_ulangi_bulanan'  => '2026-11-30',
                'created_by'            => 1,
            ],
            [
                'id_agenda_user'        => 11,
                'topik'                 => 'Apel Khusus',
                'deskripsi'             => '',
                'peruntukan'            => serialize([2]),
                'waktu_pelaksana_awal'  => '2026-11-10 07:30:00',
                'waktu_pelaksana_akhir' => '2026-11-10 08:30:00',
                'ulangi_bulanan'        => 0,
                'batas_ulangi_bulanan'  => null,
                'created_by'            => 2,
            ],
            [
                'id_agenda_user'        => 12,
                'topik'                 => 'Agenda Desember',
                'deskripsi'             => 'Di luar rentang Oktober-November',
                'peruntukan'            => serialize([1]),
                'waktu_pelaksana_awal'  => '2026-12-05 09:00:00',
                'waktu_pelaksana_akhir' => '2026-12-05 11:00:00',
                'ulangi_bulanan'        => 0,
                'batas_ulangi_bulanan'  => null,
                'created_by'            => 1,
            ],
        ];

        $rows = AgendaExportHelper::buildExportRows($agendas, $userMap, '2026-10-01', '2026-11-30');

        // Rapat Bulanan occurs twice (Oct 15 & Nov 15) + Apel Khusus once (Nov 10); Desember excluded
        $this->assertCount(3, $rows['rekap']);
        $this->assertSame('2026-10-15', $rows['rekap'][0]['tgl_mulai']);
        $this->assertSame('2026-11-10', $rows['rekap'][1]['tgl_mulai']);
        $this->assertSame('2026-11-15', $rows['rekap'][2]['tgl_mulai']);
        $this->assertSame(2, $rows['rekap'][0]['jumlah_pegawai']);
        $this->assertSame('Mohamad Dahlan Fazhry, Pegawai Dua', $rows['rekap'][0]['daftar_pegawai']);
        $this->assertSame('Evaluasi kinerja', $rows['rekap'][0]['deskripsi']);

        // Detail: 2 recipients * 2 monthly occurrences + 1 recipient * 1 Apel = 5 detail rows
        $this->assertCount(5, $rows['detail']);
        $this->assertSame('Mohamad Dahlan Fazhry', $rows['detail'][0]['nama_pegawai']);
        $this->assertSame('199404082022031001', $rows['detail'][0]['nip']);
    }

    public function testBuildSpreadsheetBinaryGeneratesValidXlsxWithStringNips(): void
    {
        $userMap = [
            1 => ['nama' => 'Mohamad Dahlan Fazhry', 'username' => '199404082022031001'],
        ];
        $agendas = [[
            'id_agenda_user'        => 1,
            'topik'                 => 'Koordinasi SIMPLY',
            'deskripsi'             => '<p>Update sistem</p>',
            'peruntukan'            => serialize([1]),
            'waktu_pelaksana_awal'  => '2026-11-20 09:00:00',
            'waktu_pelaksana_akhir' => '2026-11-20 11:00:00',
            'ulangi_bulanan'        => 0,
            'batas_ulangi_bulanan'  => null,
            'created_by'            => 1,
        ]];

        $rows = AgendaExportHelper::buildExportRows($agendas, $userMap, '2026-11-01', '2026-11-30');
        $binary = AgendaExportHelper::buildSpreadsheetBinary(
            $rows['rekap'],
            $rows['detail'],
            ['start' => '2026-11-01', 'end' => '2026-11-30', 'exporter' => 'Mohamad Dahlan Fazhry']
        );

        $xlsxPath = __DIR__ . DIRECTORY_SEPARATOR . '.tmp_agenda_export_' . str_replace('.', '_', uniqid('', true)) . '.xlsx';
        $written = file_put_contents($xlsxPath, $binary);
        $this->assertNotFalse($written);

        try {
            $spreadsheet = IOFactory::load($xlsxPath);
            $this->assertSame(['Rekap Agenda', 'Detail Per Pegawai'], $spreadsheet->getSheetNames());

            $rekapSheet = $spreadsheet->getSheet(0);
            $this->assertSame('Koordinasi SIMPLY', $rekapSheet->getCell('F5')->getValue());
            $this->assertSame('2026-11-20', $rekapSheet->getCell('B5')->getValue());

            $detailSheet = $spreadsheet->getSheet(1);
            $nipCell = $detailSheet->getCell('C5');
            $this->assertSame(DataType::TYPE_STRING, $nipCell->getDataType());
            $this->assertSame('199404082022031001', $nipCell->getValue());
        } finally {
            @unlink($xlsxPath);
        }

        // Empty dataset also generates a readable valid XLSX
        $emptyBinary = AgendaExportHelper::buildSpreadsheetBinary([], [], ['start' => '', 'end' => '']);
        $this->assertSame('PK', substr($emptyBinary, 0, 2));
    }
}
