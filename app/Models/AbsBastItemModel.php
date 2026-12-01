<?php

namespace App\Models;

use CodeIgniter\Model;

class AbsBastItemModel extends Model
{
    protected $table = 'abs_bast_item';
    protected $primaryKey = 'id_abs_bast_item';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id_abs_bast',
        'id_abs_bangunan',
        'kode_barang',
        'nama_barang',
        'merk_tipe',
        'no_register',
        'nup',
        'keterangan',
    ];
}
