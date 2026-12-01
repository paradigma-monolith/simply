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

        $narasi = AbsBmnBastHelper::buildTanggalNarasi('2026-12-01');
        $this->assertSame('Selasa', $narasi['hari']);
        $this->assertSame('01', $narasi['tanggal']);
        $this->assertSame('Desember', $narasi['bulan']);
        $this->assertSame('2026', $narasi['tahun']);
    }
}
