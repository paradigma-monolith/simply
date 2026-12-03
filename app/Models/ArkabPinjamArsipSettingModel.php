<?php

namespace App\Models;

use App\Libraries\ArkabPinjamArsipHelper;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Model;

class ArkabPinjamArsipSettingModel extends Model
{
    protected $table = 'arkab_pinjam_arsip_setting';
    protected $primaryKey = 'id_setting';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'prefix_nomor',
        'kode_satker',
        'default_batas_waktu_hari',
        'max_batas_waktu_hari',
        'default_id_pegawai_pimpinan',
        'default_id_pegawai_petugas',
        'pengelola_user_ids',
        'pimpinan_pegawai_ids',
        'petugas_pegawai_ids',
        'enforce_role_restriction',
        'pdf_nomor_mode',
        'pernyataan_tanggung_jawab',
        'updated_by',
    ];

    private static bool $tableChecked = false;

    public static function ensureTable(?BaseConnection $db = null): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        $conn = $db ?? \Config\Database::connect();

        if (!$conn->tableExists('arkab_pinjam_arsip_setting')) {
            $conn->query("
                CREATE TABLE IF NOT EXISTS `arkab_pinjam_arsip_setting` (
                    `id_setting` INT(11) NOT NULL AUTO_INCREMENT,
                    `prefix_nomor` VARCHAR(30) NOT NULL DEFAULT 'REG-ARS',
                    `kode_satker` VARCHAR(40) NOT NULL DEFAULT 'BKK-BDG',
                    `default_batas_waktu_hari` INT(11) NOT NULL DEFAULT 7,
                    `max_batas_waktu_hari` INT(11) NOT NULL DEFAULT 30,
                    `default_id_pegawai_pimpinan` INT(11) NULL,
                    `default_id_pegawai_petugas` INT(11) NULL,
                    `pengelola_user_ids` TEXT NULL,
                    `pimpinan_pegawai_ids` TEXT NULL,
                    `petugas_pegawai_ids` TEXT NULL,
                    `enforce_role_restriction` TINYINT(1) NOT NULL DEFAULT 0,
                    `pdf_nomor_mode` VARCHAR(30) NOT NULL DEFAULT 'srikandi',
                    `pernyataan_tanggung_jawab` TEXT NULL,
                    `updated_by` INT(11) NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id_setting`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    public function getEffectiveSetting(): array
    {
        self::ensureTable($this->db);
        $row = $this->orderBy('id_setting', 'ASC')->first();
        if (!$row) {
            $defaults = ArkabPinjamArsipHelper::normalizeSettingRow(null);
            $this->insert([
                'prefix_nomor'               => $defaults['prefix_nomor'],
                'kode_satker'                => $defaults['kode_satker'],
                'default_batas_waktu_hari'   => $defaults['default_batas_waktu_hari'],
                'max_batas_waktu_hari'       => $defaults['max_batas_waktu_hari'],
                'pengelola_user_ids'         => json_encode([]),
                'pimpinan_pegawai_ids'       => json_encode([]),
                'petugas_pegawai_ids'        => json_encode([]),
                'enforce_role_restriction'   => 0,
                'pdf_nomor_mode'             => $defaults['pdf_nomor_mode'],
                'pernyataan_tanggung_jawab'  => $defaults['pernyataan_tanggung_jawab'],
            ]);
            $row = $this->orderBy('id_setting', 'ASC')->first();
        }

        return ArkabPinjamArsipHelper::normalizeSettingRow(is_array($row) ? $row : null);
    }
}
