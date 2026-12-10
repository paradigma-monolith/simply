<?php

declare(strict_types=1);

use App\Libraries\AbsenDashboardHelper;
use PHPUnit\Framework\TestCase;

if (!class_exists(AbsenDashboardHelper::class)) {
    require_once dirname(__DIR__, 2) . '/app/Libraries/AbsenDashboardHelper.php';
}

final class AbsenDashboardHelperTest extends TestCase
{
    public function testSuperAdminAuthorizationRejectsNonAdminRoles(): void
    {
        $this->assertTrue(AbsenDashboardHelper::isSuperAdminSession('Admin', []));
        $this->assertTrue(AbsenDashboardHelper::isSuperAdminSession('admin', []));
        $this->assertTrue(AbsenDashboardHelper::isSuperAdminSession('Pegawai', ['Dashboard', 'Admin']));

        $this->assertFalse(AbsenDashboardHelper::isSuperAdminSession('Pegawai', ['Dashboard', 'Cuti']));
        $this->assertFalse(AbsenDashboardHelper::isSuperAdminSession(null, []));
        $this->assertFalse(AbsenDashboardHelper::isSuperAdminSession('User', ['Absen']));
    }

    public function testServiceAccountFilteringExcludesWilkerKioskAccountsOnly(): void
    {
        $this->assertTrue(AbsenDashboardHelper::isServiceAccountPegawai([
            'nip'  => '000000000000000001',
            'nama' => 'Wilker Cirebon',
        ]));
        $this->assertTrue(AbsenDashboardHelper::isServiceAccountPegawai([
            'nip'  => '',
            'nama' => 'Wilker Patimban',
        ]));
        $this->assertFalse(AbsenDashboardHelper::isServiceAccountPegawai([
            'nip'  => '198408022006042002',
            'nama' => 'Nuning Yayuk Wulandari',
        ]));
        $this->assertFalse(AbsenDashboardHelper::isServiceAccountPegawai([
            'nip'  => '',
            'nama' => 'Tenaga PPNPN Lapangan',
        ]));
    }

    public function testNormalizeTanggalHandlesValidAndInvalidInputs(): void
    {
        $this->assertSame('2026-12-10', AbsenDashboardHelper::normalizeTanggal('2026-12-10', '2026-12-01'));
        $this->assertSame('2026-12-01', AbsenDashboardHelper::normalizeTanggal('invalid-date', '2026-12-01'));
        $this->assertSame('2026-12-01', AbsenDashboardHelper::normalizeTanggal('2026-02-30', '2026-12-01'));
    }

    public function testBuildWilkerSummaryAggregatesAttendancePunctualityAndCuti(): void
    {
        $units = [
            ['id_unit_kerja' => 13, 'unit_kerja' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung', 'lokasi' => 'Bandung'],
            ['id_unit_kerja' => 4, 'unit_kerja' => 'Wilayah Kerja Cirebon', 'lokasi' => 'Cirebon'],
            ['id_unit_kerja' => 7, 'unit_kerja' => 'Wilayah Kerja Patimban', 'lokasi' => 'Subang'],
        ];

        $employees = [
            [
                'id_data_pegawai'   => 1,
                'nama'              => 'Pegawai Induk Tepat',
                'nip'               => '199001012015031001',
                'id_status_pegawai' => 2,
                'status_pegawai'    => 'PNS',
                'id_unit_kerja'     => 13,
                'unit_kerja'        => 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
                'lokasi_unit'       => 'Bandung',
            ],
            [
                'id_data_pegawai'   => 2,
                'nama'              => 'Pegawai Induk Terlambat',
                'nip'               => '199102022015032002',
                'id_status_pegawai' => 3,
                'status_pegawai'    => 'PPPK',
                'id_unit_kerja'     => 13,
                'unit_kerja'        => 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
                'lokasi_unit'       => 'Bandung',
            ],
            [
                'id_data_pegawai'   => 3,
                'nama'              => 'Pegawai Cirebon DL',
                'nip'               => '199203032018011003',
                'id_status_pegawai' => 2,
                'status_pegawai'    => 'PNS',
                'id_unit_kerja'     => 4,
                'unit_kerja'        => 'Wilayah Kerja Cirebon',
                'lokasi_unit'       => 'Cirebon',
            ],
            [
                'id_data_pegawai'   => 4,
                'nama'              => 'Pegawai Cirebon Cuti',
                'nip'               => '199304042019022004',
                'id_status_pegawai' => 2,
                'status_pegawai'    => 'PNS',
                'id_unit_kerja'     => 4,
                'unit_kerja'        => 'Wilayah Kerja Cirebon',
                'lokasi_unit'       => 'Cirebon',
            ],
            [
                'id_data_pegawai'   => 5,
                'nama'              => 'Pegawai Patimban Belum Absen',
                'nip'               => '199405052020121005',
                'id_status_pegawai' => 3,
                'status_pegawai'    => 'PPPK',
                'id_unit_kerja'     => 7,
                'unit_kerja'        => 'Wilayah Kerja Patimban',
                'lokasi_unit'       => 'Subang',
            ],
            [
                'id_data_pegawai'   => 97,
                'nama'              => 'Pegawai PPNPN Non-DUK',
                'nip'               => '919870502201301201',
                'id_status_pegawai' => 4,
                'status_pegawai'    => 'PPNPN',
                'id_unit_kerja'     => 13,
                'unit_kerja'        => 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
                'lokasi_unit'       => 'Bandung',
            ],
            [
                'id_data_pegawai'   => 98,
                'nama'              => 'Peserta Magang',
                'nip'               => '200311152026081001',
                'id_status_pegawai' => 6,
                'status_pegawai'    => 'Magang',
                'id_unit_kerja'     => 13,
                'unit_kerja'        => 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
                'lokasi_unit'       => 'Bandung',
            ],
            [
                'id_data_pegawai'   => 99,
                'nama'              => 'Wilker Cirebon',
                'nip'               => '000000000000000002',
                'id_status_pegawai' => 1,
                'status_pegawai'    => 'default',
                'id_unit_kerja'     => 4,
                'unit_kerja'        => 'Wilayah Kerja Cirebon',
                'lokasi_unit'       => 'Cirebon',
            ],
        ];

        $absenRows = [
            [
                'id_absen'                => 101,
                'id_data_pegawai'         => 1,
                'status_masuk'            => 'WFO',
                'status_pulang'           => 'WFO',
                'jam_masuk'               => '2026-12-10 07:15:00',
                'jam_pulang'              => '2026-12-10 16:05:00',
                'aturan_jam_masuk'        => '07:30:00',
                'aturan_jam_pulang'       => '16:00:00',
                'toleransi_keterlambatan' => '00:30:00',
                'alamat_masuk'            => 'Jl. HOS Cokroaminoto Bandung',
                'eval_masuk'              => ['cell_class' => 'table-success'],
            ],
            [
                'id_absen'                => 102,
                'id_data_pegawai'         => 2,
                'status_masuk'            => 'WFA',
                'status_pulang'           => null,
                'jam_masuk'               => '2026-12-10 08:45:00',
                'jam_pulang'              => null,
                'aturan_jam_masuk'        => '07:30:00',
                'aturan_jam_pulang'       => '16:00:00',
                'toleransi_keterlambatan' => '00:30:00',
                'alamat_masuk'            => 'Bandung Timur',
                'eval_masuk'              => ['cell_class' => 'table-warning'],
            ],
            [
                'id_absen'                => 103,
                'id_data_pegawai'         => 3,
                'status_masuk'            => 'DL',
                'status_pulang'           => null,
                'jam_masuk'               => '2026-12-10 09:00:00',
                'jam_pulang'              => null,
                'aturan_jam_masuk'        => '07:30:00',
                'aturan_jam_pulang'       => '16:00:00',
                'toleransi_keterlambatan' => '00:30:00',
                'alamat_masuk'            => 'Pelabuhan Cirebon',
                'eval_masuk'              => ['cell_class' => 'table-warning'],
            ],
        ];

        $cutiByPegawai = [
            4 => ['jenis_permohonan' => 'Cuti Tahunan'],
        ];

        $result = AbsenDashboardHelper::buildWilkerSummaryAndRows($employees, $absenRows, $units, $cutiByPegawai);

        $this->assertSame(5, $result['summary']['total_pegawai']);
        $this->assertSame(3, $result['summary']['sudah_absen']);
        $this->assertSame(1, $result['summary']['belum_absen']);
        $this->assertSame(1, $result['summary']['cuti']);
        $this->assertSame(1, $result['summary']['wfo']);
        $this->assertSame(1, $result['summary']['wfa']);
        $this->assertSame(1, $result['summary']['dl']);
        $this->assertSame(2, $result['summary']['tepat_waktu']);
        $this->assertSame(1, $result['summary']['terlambat']);
        $this->assertSame(60.0, $result['summary']['persentase_hadir']);

        $this->assertCount(3, $result['wilkers']);
        $this->assertSame('Kantor Induk Bandung', $result['wilkers'][0]['short_name']);
        $this->assertSame(2, $result['wilkers'][0]['sudah_absen']);
        $this->assertSame(100.0, $result['wilkers'][0]['persentase_hadir']);
    }

    public function testCutiMatchesDate(): void
    {
        $this->assertTrue(AbsenDashboardHelper::cutiMatchesDate('2026-12-09, 2026-12-10, 2026-12-11', '2026-12-10'));
        $this->assertTrue(AbsenDashboardHelper::cutiMatchesDate('2026-12-08 s/d 2026-12-12', '2026-12-10'));
        $this->assertFalse(AbsenDashboardHelper::cutiMatchesDate('2026-12-01, 2026-12-02', '2026-12-10'));
    }

    public function testExtractActiveCutiByPegawaiMatchesPipeSeparatedDates(): void
    {
        $rows = [
            [
                'id_data_pegawai' => 11,
                'jenis_cuti'      => 'Cuti Tahunan',
                'alasan_cuti'     => 'Keluarga',
                'tanggal_awal'    => '2026/12/01|2026/12/09',
                'tanggal_akhir'   => '2026/12/02|2026/12/11',
            ],
            [
                'id_data_pegawai' => 12,
                'jenis_cuti'      => 'Cuti Sakit',
                'alasan_cuti'     => 'Demam',
                'tanggal_awal'    => '2026/12/01',
                'tanggal_akhir'   => '2026/12/03',
            ],
        ];

        $map = AbsenDashboardHelper::extractActiveCutiByPegawai($rows, '2026-12-10');
        $this->assertArrayHasKey(11, $map);
        $this->assertSame('Cuti Tahunan', $map[11]['jenis_permohonan']);
        $this->assertArrayNotHasKey(12, $map);

        $rangeMap = AbsenDashboardHelper::extractActiveCutiByPegawai($rows, '2026-12-02', '2026-12-08');
        $this->assertArrayHasKey(11, $rangeMap);
        $this->assertArrayHasKey(12, $rangeMap);
    }

    public function testNormalizeTanggalRangeSwapsReversedDatesAndParsesDashRange(): void
    {
        $swapped = AbsenDashboardHelper::normalizeTanggalRange('2026-12-10', '2026-12-01');
        $this->assertSame('2026-12-01', $swapped['tanggal_awal']);
        $this->assertSame('2026-12-10', $swapped['tanggal_akhir']);
        $this->assertTrue($swapped['is_range']);
        $this->assertSame(10, $swapped['total_hari']);

        $single = AbsenDashboardHelper::normalizeTanggalRange('2026-12-10', '2026-12-10');
        $this->assertFalse($single['is_range']);
        $this->assertSame(1, $single['total_hari']);

        $dash = AbsenDashboardHelper::normalizeTanggalRange('2026-12-05 - 2026-12-08');
        $this->assertSame('2026-12-05', $dash['tanggal_awal']);
        $this->assertSame('2026-12-08', $dash['tanggal_akhir']);
        $this->assertSame(4, $dash['total_hari']);
    }

    public function testBuildWilkerSummaryInRangeModeAggregatesMultiDayLogsAndUniqueHeadcount(): void
    {
        $units = [
            ['id_unit_kerja' => 13, 'unit_kerja' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung', 'lokasi' => 'Bandung'],
        ];
        $employees = [
            [
                'id_data_pegawai'   => 1,
                'nama'              => 'Pegawai A',
                'nip'               => '199001012015031001',
                'id_status_pegawai' => 2,
                'status_pegawai'    => 'PNS',
                'id_unit_kerja'     => 13,
                'unit_kerja'        => 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
                'lokasi_unit'       => 'Bandung',
            ],
            [
                'id_data_pegawai'   => 2,
                'nama'              => 'Pegawai B',
                'nip'               => '199102022015032002',
                'id_status_pegawai' => 2,
                'status_pegawai'    => 'PNS',
                'id_unit_kerja'     => 13,
                'unit_kerja'        => 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
                'lokasi_unit'       => 'Bandung',
            ],
        ];
        $absenRows = [
            [
                'id_absen'                => 201,
                'id_data_pegawai'         => 1,
                'status_masuk'            => 'WFO',
                'status_pulang'           => 'WFO',
                'jam_masuk'               => '2026-12-09 07:15:00',
                'jam_pulang'              => '2026-12-09 16:05:00',
                'aturan_jam_masuk'        => '07:30:00',
                'aturan_jam_pulang'       => '16:00:00',
                'toleransi_keterlambatan' => '00:30:00',
            ],
            [
                'id_absen'                => 202,
                'id_data_pegawai'         => 1,
                'status_masuk'            => 'WFA',
                'status_pulang'           => null,
                'jam_masuk'               => '2026-12-10 07:20:00',
                'jam_pulang'              => null,
                'aturan_jam_masuk'        => '07:30:00',
                'aturan_jam_pulang'       => '16:00:00',
                'toleransi_keterlambatan' => '00:30:00',
            ],
        ];

        $result = AbsenDashboardHelper::buildWilkerSummaryAndRows($employees, $absenRows, $units, [], true);
        $this->assertSame(2, $result['summary']['total_pegawai']);
        $this->assertSame(1, $result['summary']['pegawai_hadir']);
        $this->assertSame(2, $result['summary']['sudah_absen']);
        $this->assertSame(1, $result['summary']['belum_absen']);
        $this->assertSame(50.0, $result['summary']['persentase_hadir']);
        $this->assertCount(3, $result['rows']);
    }
}
