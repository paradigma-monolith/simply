<?php

namespace App\Database\Migrations;

use App\Models\ArkabPinjamArsipModel;
use CodeIgniter\Database\Migration;

class CreateArkabPinjamArsipTables extends Migration
{
    public function up()
    {
        ArkabPinjamArsipModel::ensureTables($this->db);
    }

    public function down()
    {
        $this->forge->dropTable('arkab_pinjam_arsip_item', true);
        $this->forge->dropTable('arkab_pinjam_arsip', true);
    }
}
