<?php

namespace App\Models;

use CodeIgniter\Model;

class ArkabPinjamArsipItemModel extends Model
{
    protected $table = 'arkab_pinjam_arsip_item';
    protected $primaryKey = 'id_pinjam_arsip_item';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id_pinjam_arsip',
        'kode_arsip',
        'judul_arsip',
        'tahun_kurun',
        'jumlah',
        'keterangan_kondisi',
    ];
}
