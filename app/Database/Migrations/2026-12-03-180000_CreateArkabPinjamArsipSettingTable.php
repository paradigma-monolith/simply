<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateArkabPinjamArsipSettingTable extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('arkab_pinjam_arsip_setting')) {
            $this->forge->addField([
                'id_setting' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'auto_increment' => true,
                ],
                'prefix_nomor' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'REG-ARS',
                ],
                'kode_satker' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => 'BKK-BDG',
                ],
                'default_batas_waktu_hari' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 7,
                ],
                'max_batas_waktu_hari' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 30,
                ],
                'default_id_pegawai_pimpinan' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'default_id_pegawai_petugas' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'pengelola_user_ids' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'pimpinan_pegawai_ids' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'petugas_pegawai_ids' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'enforce_role_restriction' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'pdf_nomor_mode' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'srikandi',
                ],
                'pernyataan_tanggung_jawab' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'updated_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id_setting', true);
            $this->forge->createTable('arkab_pinjam_arsip_setting', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('arkab_pinjam_arsip_setting', true);
    }
}
