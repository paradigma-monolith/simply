<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Model;

class ArkabPinjamArsipModel extends Model
{
    protected $table = 'arkab_pinjam_arsip';
    protected $primaryKey = 'id_pinjam_arsip';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'nomor_urut',
        'bulan',
        'tahun',
        'nomor_registrasi',
        'tanggal_pengajuan',
        'batas_waktu_hari',
        'id_pegawai_peminjam',
        'nama_peminjam',
        'nip_peminjam',
        'jabatan_pangkat',
        'unit_kerja',
        'tujuan_peminjaman',
        'tujuan_lainnya',
        'uraian_keperluan',
        'jenis_arsip',
        'id_pegawai_pimpinan',
        'pimpinan_nama',
        'pimpinan_nip',
        'pimpinan_ttd',
        'id_pegawai_petugas',
        'petugas_nama',
        'petugas_nip',
        'petugas_ttd',
        'peminjam_ttd',
        'tanggal_pinjam',
        'tanggal_kembali',
        'kondisi_kembali',
        'kondisi_kembali_catatan',
        'kembali_peminjam_nama',
        'kembali_peminjam_ttd',
        'kembali_petugas_nama',
        'kembali_petugas_ttd',
        'status_peminjaman',
        'created_by',
        'updated_by',
    ];

    private static bool $tablesChecked = false;

    public static function ensureTables(?BaseConnection $db = null): void
    {
        if (self::$tablesChecked) {
            return;
        }
        self::$tablesChecked = true;

        $conn = $db ?? \Config\Database::connect();

        if (!$conn->tableExists('arkab_pinjam_arsip')) {
            $conn->query("
                CREATE TABLE IF NOT EXISTS `arkab_pinjam_arsip` (
                    `id_pinjam_arsip` INT(11) NOT NULL AUTO_INCREMENT,
                    `nomor_urut` INT(11) NOT NULL,
                    `bulan` TINYINT(2) NOT NULL,
                    `tahun` SMALLINT(4) NOT NULL,
                    `nomor_registrasi` VARCHAR(100) NOT NULL,
                    `tanggal_pengajuan` DATE NOT NULL,
                    `batas_waktu_hari` INT(11) NOT NULL DEFAULT 7,
                    `id_pegawai_peminjam` INT(11) NULL,
                    `nama_peminjam` VARCHAR(200) NOT NULL,
                    `nip_peminjam` VARCHAR(64) NULL,
                    `jabatan_pangkat` VARCHAR(255) NULL,
                    `unit_kerja` VARCHAR(255) NULL,
                    `tujuan_peminjaman` VARCHAR(50) NOT NULL DEFAULT 'Kedinasan',
                    `tujuan_lainnya` VARCHAR(255) NULL,
                    `uraian_keperluan` TEXT NULL,
                    `jenis_arsip` TEXT NULL,
                    `id_pegawai_pimpinan` INT(11) NULL,
                    `pimpinan_nama` VARCHAR(200) NULL,
                    `pimpinan_nip` VARCHAR(64) NULL,
                    `pimpinan_ttd` MEDIUMTEXT NULL,
                    `id_pegawai_petugas` INT(11) NULL,
                    `petugas_nama` VARCHAR(200) NULL,
                    `petugas_nip` VARCHAR(64) NULL,
                    `petugas_ttd` MEDIUMTEXT NULL,
                    `peminjam_ttd` MEDIUMTEXT NULL,
                    `tanggal_pinjam` DATE NULL,
                    `tanggal_kembali` DATE NULL,
                    `kondisi_kembali` VARCHAR(50) NULL,
                    `kondisi_kembali_catatan` VARCHAR(255) NULL,
                    `kembali_peminjam_nama` VARCHAR(200) NULL,
                    `kembali_peminjam_ttd` MEDIUMTEXT NULL,
                    `kembali_petugas_nama` VARCHAR(200) NULL,
                    `kembali_petugas_ttd` MEDIUMTEXT NULL,
                    `status_peminjaman` VARCHAR(50) NOT NULL DEFAULT 'Diajukan',
                    `created_by` INT(11) NULL,
                    `updated_by` INT(11) NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id_pinjam_arsip`),
                    UNIQUE KEY `uniq_arkab_pinjam_nomor` (`nomor_registrasi`),
                    UNIQUE KEY `uniq_arkab_pinjam_tahun_urut` (`tahun`, `nomor_urut`),
                    KEY `idx_arkab_pinjam_tanggal` (`tanggal_pengajuan`),
                    KEY `idx_arkab_pinjam_status` (`status_peminjaman`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (!$conn->tableExists('arkab_pinjam_arsip_item')) {
            $conn->query("
                CREATE TABLE IF NOT EXISTS `arkab_pinjam_arsip_item` (
                    `id_pinjam_arsip_item` INT(11) NOT NULL AUTO_INCREMENT,
                    `id_pinjam_arsip` INT(11) NOT NULL,
                    `kode_arsip` VARCHAR(100) NULL,
                    `judul_arsip` VARCHAR(255) NOT NULL,
                    `tahun_kurun` VARCHAR(50) NULL,
                    `jumlah` VARCHAR(50) NULL,
                    `keterangan_kondisi` VARCHAR(255) NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id_pinjam_arsip_item`),
                    KEY `idx_arkab_pinjam_item_parent` (`id_pinjam_arsip`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }
}
