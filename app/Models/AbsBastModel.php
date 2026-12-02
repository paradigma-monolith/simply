<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Model;

class AbsBastModel extends Model
{
    protected $table = 'abs_bast';
    protected $primaryKey = 'id_abs_bast';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'nomor_urut',
        'bulan',
        'tahun',
        'nomor_bast',
        'tanggal_bast',
        'id_pegawai_pihak_pertama',
        'pihak_pertama_nama',
        'pihak_pertama_nip',
        'pihak_pertama_jabatan',
        'pihak_pertama_ttd',
        'id_pegawai_pihak_kedua',
        'pihak_kedua_nama',
        'pihak_kedua_nip',
        'pihak_kedua_jabatan',
        'pihak_kedua_ttd',
        'id_pegawai_kepala_balai',
        'kepala_balai_nama',
        'kepala_balai_nip',
        'kepala_balai_jabatan',
        'kepala_balai_ttd',
        'jenis_barang',
        'id_unit_kerja',
        'wilker_nama',
        'id_abs_lantai',
        'id_abs_ruang',
        'keterangan_tambahan',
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

        if (!$conn->tableExists('abs_bast')) {
            $conn->query("
                CREATE TABLE IF NOT EXISTS `abs_bast` (
                    `id_abs_bast` INT(11) NOT NULL AUTO_INCREMENT,
                    `nomor_urut` INT(11) NOT NULL,
                    `bulan` TINYINT(2) NOT NULL,
                    `tahun` SMALLINT(4) NOT NULL,
                    `nomor_bast` VARCHAR(80) NOT NULL,
                    `tanggal_bast` DATE NOT NULL,
                    `id_pegawai_pihak_pertama` INT(11) NULL,
                    `pihak_pertama_nama` VARCHAR(200) NOT NULL,
                    `pihak_pertama_nip` VARCHAR(64) NULL,
                    `pihak_pertama_jabatan` VARCHAR(255) NULL,
                    `pihak_pertama_ttd` MEDIUMTEXT NULL,
                    `id_pegawai_pihak_kedua` INT(11) NULL,
                    `pihak_kedua_nama` VARCHAR(200) NOT NULL,
                    `pihak_kedua_nip` VARCHAR(64) NULL,
                    `pihak_kedua_jabatan` VARCHAR(255) NULL,
                    `pihak_kedua_ttd` MEDIUMTEXT NULL,
                    `id_pegawai_kepala_balai` INT(11) NULL,
                    `kepala_balai_nama` VARCHAR(200) NOT NULL,
                    `kepala_balai_nip` VARCHAR(64) NULL,
                    `kepala_balai_jabatan` VARCHAR(255) NULL,
                    `kepala_balai_ttd` MEDIUMTEXT NULL,
                    `jenis_barang` VARCHAR(255) NOT NULL,
                    `id_unit_kerja` INT(11) NOT NULL DEFAULT 0,
                    `wilker_nama` VARCHAR(255) NOT NULL,
                    `id_abs_lantai` INT(11) NULL DEFAULT 0,
                    `id_abs_ruang` INT(11) NULL DEFAULT 0,
                    `keterangan_tambahan` TEXT NULL,
                    `created_by` INT(11) NULL,
                    `updated_by` INT(11) NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id_abs_bast`),
                    UNIQUE KEY `uniq_abs_bast_nomor` (`nomor_bast`),
                    UNIQUE KEY `uniq_abs_bast_tahun_urut` (`tahun`, `nomor_urut`),
                    KEY `idx_abs_bast_tanggal` (`tanggal_bast`),
                    KEY `idx_abs_bast_unit_kerja` (`id_unit_kerja`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (!$conn->tableExists('abs_bast_item')) {
            $conn->query("
                CREATE TABLE IF NOT EXISTS `abs_bast_item` (
                    `id_abs_bast_item` INT(11) NOT NULL AUTO_INCREMENT,
                    `id_abs_bast` INT(11) NOT NULL,
                    `id_abs_bangunan` INT(11) NOT NULL,
                    `kode_barang` VARCHAR(100) NOT NULL,
                    `nama_barang` VARCHAR(255) NOT NULL,
                    `merk_tipe` VARCHAR(255) NULL,
                    `no_register` VARCHAR(150) NULL,
                    `nup` VARCHAR(64) NULL,
                    `keterangan` VARCHAR(255) NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id_abs_bast_item`),
                    KEY `idx_abs_bast_item_parent` (`id_abs_bast`),
                    KEY `idx_abs_bast_item_bmn` (`id_abs_bangunan`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        self::ensureSignatureColumns($conn);
    }

    private static function ensureSignatureColumns(BaseConnection $conn): void
    {
        $flagFile = defined('WRITEPATH') ? WRITEPATH . 'cache/abs_bast_ttd_cols_v1.flag' : '';
        if ($flagFile !== '' && is_file($flagFile)) {
            return;
        }

        try {
            $columns = [
                'pihak_pertama_ttd' => 'ALTER TABLE `abs_bast` ADD COLUMN `pihak_pertama_ttd` MEDIUMTEXT NULL AFTER `pihak_pertama_jabatan`',
                'pihak_kedua_ttd'   => 'ALTER TABLE `abs_bast` ADD COLUMN `pihak_kedua_ttd` MEDIUMTEXT NULL AFTER `pihak_kedua_jabatan`',
                'kepala_balai_ttd'  => 'ALTER TABLE `abs_bast` ADD COLUMN `kepala_balai_ttd` MEDIUMTEXT NULL AFTER `kepala_balai_jabatan`',
            ];

            $existing = [];
            $res = $conn->query('SHOW COLUMNS FROM `abs_bast`');
            if ($res) {
                foreach ($res->getResultArray() as $row) {
                    $existing[(string) ($row['Field'] ?? '')] = true;
                }
            }

            foreach ($columns as $col => $sql) {
                if (!isset($existing[$col])) {
                    $conn->query($sql);
                }
            }

            if ($flagFile !== '') {
                $dir = dirname($flagFile);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                @file_put_contents($flagFile, (string) time());
            }
        } catch (\Throwable $e) {
            // Abaikan bila privilege ALTER tidak tersedia
        }
    }
}
