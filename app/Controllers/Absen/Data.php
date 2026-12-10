<?php

namespace App\Controllers\Absen;

use App\Controllers\BaseController;
use Config\Services;

class Data extends BaseController
{
  public function directWFO() {
      session()->setFlashdata('isWFO', 'isWFO');
      return redirect()->to('/absensi');
  }
  public function index()
  {
    $cache = Services::cache();
    $nip = \App\Libraries\AbsenNipPersistence::resolveNip($this->request, $this->response);
    $data['nip'] = $nip;
    $data['persistent_token'] = ($nip !== '') ? \App\Libraries\AbsenNipPersistence::getValidCookieToken($this->request) : '';

    $absenSetting = $cache->get('absen_setting_v1');
    if (!is_array($absenSetting)) {
      $absenSettingModel = new \App\Models\AbsenSettingModel();
      $absenSetting = $absenSettingModel->first() ?: [];
      $cache->save('absen_setting_v1', $absenSetting, 300);
    }
    $data['absenSetting'] = $absenSetting;
    
    // if (session()->has('role') && session()->get('role') === "Admin") {
    //     return view('absen/index_v2', $data);
    // }
    
    return view('absen/index', $data);
  }
  public function wfa()
  {
    $currentHour = (int) date('H'); // Ambil jam saat ini dalam format 24 jam

    // Rentang waktu absensi
    $startHour = 6; // Jam mulai absensi
    $endHour = 18; // Jam akhir absensi
    
    if ($currentHour < $startHour || $currentHour >= $endHour) {
        // Jika di luar rentang waktu absensi
        echo "
        <style>
        * {
            font-family: sans-serif;
        }
        </style>
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Absensi Ditutup',
                    html: 'Sesuai peraturan yang sudah ditetapkan. Khusus untuk <i>Work From Anywhere</i> (WFA) absensi hanya tersedia dari pukul 06:00 s.d 18:00 WIB.',
                    confirmButtonText: 'Kembali'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '/menu'; // Arahkan kembali ke halaman utama
                    }
                });
            });
        </script>
        ";
        exit; // Hentikan eksekusi script lebih lanjut
    }
      
    $cache = Services::cache();
    $nip = \App\Libraries\AbsenNipPersistence::resolveNip($this->request, $this->response);
    $data['nip'] = $nip;
    $data['persistent_token'] = ($nip !== '') ? \App\Libraries\AbsenNipPersistence::getValidCookieToken($this->request) : '';

    $absenSetting = $cache->get('absen_setting_v1');
    if (!is_array($absenSetting)) {
      $absenSettingModel = new \App\Models\AbsenSettingModel();
      $absenSetting = $absenSettingModel->first() ?: [];
      $cache->save('absen_setting_v1', $absenSetting, 300);
    }
    $data['absenSetting'] = $absenSetting;
    
    // if (session()->has('role') && session()->get('role') === "Admin") {
    //     return view('absen/index_v2', $data);
    // }
    
    return view('absen/index-wfa', $data);
  }
  public function zonaAbsen()
  {
    $data['title'] = "Absen | Zona yang Terdaftar";
    $data['activeMenu'] = "zonaAbsen";
      
    $data['area'] = $this->absenTargetModel
        ->select('unit_kerja.unit_kerja, absen_target.*')
        ->join('unit_kerja','id_unit_kerja')
        ->findAll();
        
    $data['mark'] = $this->absenModel
        ->select('latitude_masuk, longitude_masuk, latitude_pulang, longitude_pulang, nama')
        ->join('data_pegawai', 'id_data_pegawai')
        ->where("DATE(jam_masuk)", date('Y-m-d'))
        ->findAll();
        

    return view('absen/zona_absen', $data);
  }
  public function getZonaAbsen()
  {
    if ($this->request->isAJAX()) {
      $data['alamat'] = $this->request->getVar("alamat");
      $data['latitude'] = $this->request->getVar("latitude");
      $data['longitude'] = $this->request->getVar("longitude");

      $msg = [
        'data' => view('absen/get_zona_absen', $data)
      ];

      echo json_encode($msg);
    }
  }
  public function dataAbsen()
  {
    $data['title'] = "Absen | Daftar Hadir";
    $data['activeMenu'] = "absenHarian";

    $username = (string) session()->get('username');
    $data['isAdmin'] = (session()->get('role') === 'Admin');

    // Step 1: Ambil 1 profil pegawai untuk user login (< 1 ms)
    $pegawai = $this->dataPegawaiModel->builder()
      ->select('data_pegawai.id_data_pegawai AS dp_id_data_pegawai, data_pegawai.nama, golongan.id_golongan, golongan.golongan, golongan.urutan')
      ->join('user', 'user.id_user = data_pegawai.id_user')
      ->join('golongan', 'data_pegawai.id_golongan = golongan.id_golongan')
      ->where('user.username', $username)
      ->limit(1)
      ->get()
      ->getRowArray();

    $rows = [];
    if ($pegawai) {
      $idPegawai = (int) $pegawai['dp_id_data_pegawai'];
      $db = \Config\Database::connect();

      // Step 2a (Deferred PK lookup): Hanya baca kolom inline kecil, TANPA menyentuh kolom BLOB/mediumtext/longtext!
      // ORDER BY id_absen DESC memanfaatkan backward PRIMARY KEY scan sehingga langsung berhenti setelah 40 baris
      // bahkan di server produksi yang belum memiliki index tambahan pada tabel absen.
      $idRows = $db->query(
        "SELECT id_absen
         FROM absen
         WHERE id_data_pegawai = ?
           AND (status_masuk != 'DL' OR status_masuk IS NULL)
           AND (status_pulang != 'DL' OR status_pulang IS NULL)
         ORDER BY id_absen DESC
         LIMIT 40",
        [$idPegawai]
      )->getResultArray();

      if (!empty($idRows)) {
        $ids = array_map(static fn ($r) => (int) $r['id_absen'], $idRows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        // Step 2b: Ambil detail HANYA untuk <= 40 baris via PRIMARY KEY, TANPA membaca kolom image_masuk_*/image_pulang_*!
        $absenRows = $db->query(
          "SELECT
              id_absen,
              status_masuk,
              status_pulang,
              longitude_masuk,
              latitude_masuk,
              longitude_pulang,
              latitude_pulang,
              alamat_masuk,
              alamat_pulang,
              jam_masuk,
              jam_pulang,
              validation_masuk,
              validation_pulang,
              keterangan,
              aturan_jam_masuk,
              aturan_jam_pulang,
              toleransi_keterlambatan,
              updated_at,
              CASE
                  WHEN rekam_absen IS NULL OR rekam_absen = '' OR NOT JSON_VALID(rekam_absen) THEN 0
                  ELSE JSON_LENGTH(rekam_absen)
              END AS jumlah_array
           FROM absen
           WHERE id_absen IN ({$placeholders})
           ORDER BY jam_masuk DESC, id_absen DESC",
          $ids
        )->getResultArray();

        foreach ($absenRows as $aRow) {
          $rows[] = array_merge($pegawai, $aRow);
        }
      } else {
        // Pertahankan 1 baris kosong (sama seperti perilaku LEFT JOIN sebelumnya jika pegawai belum pernah absen)
        $rows[] = array_merge($pegawai, [
          'id_absen'                => null,
          'status_masuk'            => null,
          'status_pulang'           => null,
          'longitude_masuk'         => null,
          'latitude_masuk'          => null,
          'longitude_pulang'        => null,
          'latitude_pulang'         => null,
          'alamat_masuk'            => null,
          'alamat_pulang'           => null,
          'jam_masuk'               => null,
          'jam_pulang'              => null,
          'validation_masuk'        => null,
          'validation_pulang'       => null,
          'keterangan'              => '',
          'aturan_jam_masuk'        => null,
          'aturan_jam_pulang'       => null,
          'toleransi_keterlambatan' => null,
          'updated_at'              => null,
          'jumlah_array'            => 0,
        ]);
      }
    }

    \App\Libraries\AbsenZonaEvaluator::enrichRows($rows);
    $data['absen'] = $rows;

    // Gunakan cache absen_target yang sama agar tidak query DB tambahan
    $data['alamat'] = \App\Libraries\AbsenZonaEvaluator::getAlamatList();

    $data['superUser'] = false;
    $data['aksesEditDel'] = false;

    $cek = $this->absenAksesModel
      ->select('absen_akses.akses_edit_del')
      ->join('user', 'user.id_user = absen_akses.id_user')
      ->where(['user.username' => $username, 'absen_akses.status' => 'Akses Diterima'])
      ->first();

    if ($cek) {
      $data['superUser'] = true;
      if (isset($cek['akses_edit_del']) && (int) $cek['akses_edit_del'] === 1) {
        $data['aksesEditDel'] = true;
      }
    }

    return view('absen/absen_harian', $data);
  }
  public function absenDinasLuar()
  {
    $data['title'] = "Absen | Dinas Luar";
    $data['activeMenu'] = "absenDinasLuar";

    $username = (string) session()->get('username');
    $data['isAdmin'] = (session()->get('role') === 'Admin');

    // Gunakan cache absen_target yang sama agar tidak query DB tambahan
    $data['alamat'] = \App\Libraries\AbsenZonaEvaluator::getAlamatList();

    $data['superUser'] = false;
    $data['aksesEditDel'] = false;

    $cek = $this->absenAksesModel
      ->select('absen_akses.akses_edit_del')
      ->join('user', 'user.id_user = absen_akses.id_user')
      ->where(['user.username' => $username, 'absen_akses.status' => 'Akses Diterima'])
      ->first();

    if ($cek) {
      $data['superUser'] = true;
      if (isset($cek['akses_edit_del']) && (int) $cek['akses_edit_del'] === 1) {
        $data['aksesEditDel'] = true;
      }
    }

    // Step 1: Ambil 1 profil pegawai untuk user login (< 1 ms)
    $pegawai = $this->dataPegawaiModel->builder()
      ->select('data_pegawai.id_data_pegawai AS dp_id_data_pegawai, data_pegawai.nama, golongan.id_golongan, golongan.golongan, golongan.urutan')
      ->join('user', 'user.id_user = data_pegawai.id_user')
      ->join('golongan', 'data_pegawai.id_golongan = golongan.id_golongan')
      ->where('user.username', $username)
      ->limit(1)
      ->get()
      ->getRowArray();

    $rows = [];
    if ($pegawai) {
      $idPegawai = (int) $pegawai['dp_id_data_pegawai'];
      $db = \Config\Database::connect();

      // Step 2a (Deferred PK lookup): Hanya baca kolom inline kecil, TANPA menyentuh BLOB/mediumtext (image_*, ttd_*, rekam_absen)!
      $idRows = $db->query(
        "SELECT id_absen
         FROM absen
         WHERE id_data_pegawai = ?
           AND (status_masuk = 'DL' OR status_pulang = 'DL')
         ORDER BY id_absen DESC
         LIMIT 40",
        [$idPegawai]
      )->getResultArray();

      if (!empty($idRows)) {
        $ids = array_map(static fn ($r) => (int) $r['id_absen'], $idRows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        // Step 2b: Ambil detail HANYA untuk <= 40 baris via PRIMARY KEY, TANPA mengirim base64 image_*/ttd_* ke HTML!
        $absenRows = $db->query(
          "SELECT
              id_absen,
              status_masuk,
              status_pulang,
              longitude_masuk,
              latitude_masuk,
              longitude_pulang,
              latitude_pulang,
              alamat_masuk,
              alamat_pulang,
              jam_masuk,
              jam_pulang,
              validation_masuk,
              validation_pulang,
              keterangan,
              aturan_jam_masuk,
              aturan_jam_pulang,
              toleransi_keterlambatan,
              updated_at,
              CASE WHEN ttd_masuk IS NOT NULL AND ttd_masuk != '' THEN 1 ELSE 0 END AS has_ttd_masuk,
              CASE WHEN ttd_pulang IS NOT NULL AND ttd_pulang != '' THEN 1 ELSE 0 END AS has_ttd_pulang,
              CASE
                  WHEN rekam_absen IS NULL OR rekam_absen = '' OR NOT JSON_VALID(rekam_absen) THEN 0
                  ELSE JSON_LENGTH(rekam_absen)
              END AS jumlah_array
           FROM absen
           WHERE id_absen IN ({$placeholders})
           ORDER BY jam_masuk DESC, id_absen DESC",
          $ids
        )->getResultArray();

        foreach ($absenRows as $aRow) {
          $rows[] = array_merge($pegawai, $aRow);
        }
      }
    }

    \App\Libraries\AbsenZonaEvaluator::enrichRows($rows);
    $data['absen'] = $rows;

    return view('absen/absen_dinas_luar', $data);
  }
  public function pengaturan()
  {
    $data['title'] = "Absen | Full Akses Data & Verifikasi"; // kelola_data_cuti
    $data['activeMenu'] = "pengaturanAbsen";

    $data['akses'] = $this->userModel
      ->join('absen_akses', 'absen_akses.id_user=user.id_user', 'LEFT')
      ->where("user.username", session()->get('username'))
      ->first();

    if ($data['akses']['id_absen_akses']) {
      if ($data['akses']['status'] == 'Akses Diblokir') {
        $data['activeMenu'] = "absenBlockir";
      }
    } else {
      $data['activeMenu'] = "absenBlockir";
    }


    $data['user'] = $this->userModel
      ->select('user.id_user,user.nama, user.id_user, absen_akses.id_absen_akses, absen_akses.status, absen_akses.akses_wfa, absen_akses.akses_edit_del')
      ->join('absen_akses', 'absen_akses.id_user=user.id_user', 'LEFT')
      ->where("user.status_pegawai_aktif", "Aktif")
      ->orderBy("user.nama", "ASC")
      ->findAll();
      
      
    $data['targetAkses'] = $this->absenTargetAksesModel->join('data_pegawai', 'id_data_pegawai', 'right')->where('status_bekerja', 'Aktif')
      ->orderBy("data_pegawai.nama", "ASC")->findAll();
    $data['unitKerja'] = $this->unitKerjaModel->findAll();
    
    $data['day1'] = $this->absenJamModel->select('user.nama, absen_jam.*')->join('user', 'user.id_user=absen_jam.updated_by')->where('hari', '1')->orderBy('created_at', 'DESC')->limit(1)->first();
    $data['day2'] = $this->absenJamModel->select('user.nama, absen_jam.*')->join('user', 'user.id_user=absen_jam.updated_by')->where('hari', '2')->orderBy('created_at', 'DESC')->limit(1)->first();
    $data['day3'] = $this->absenJamModel->select('user.nama, absen_jam.*')->join('user', 'user.id_user=absen_jam.updated_by')->where('hari', '3')->orderBy('created_at', 'DESC')->limit(1)->first();
    $data['day4'] = $this->absenJamModel->select('user.nama, absen_jam.*')->join('user', 'user.id_user=absen_jam.updated_by')->where('hari', '4')->orderBy('created_at', 'DESC')->limit(1)->first();
    $data['day5'] = $this->absenJamModel->select('user.nama, absen_jam.*')->join('user', 'user.id_user=absen_jam.updated_by')->where('hari', '5')->orderBy('created_at', 'DESC')->limit(1)->first();
    $data['day6'] = $this->absenJamModel->select('user.nama, absen_jam.*')->join('user', 'user.id_user=absen_jam.updated_by')->where('hari', '6')->orderBy('created_at', 'DESC')->limit(1)->first();
    $data['day7'] = $this->absenJamModel->select('user.nama, absen_jam.*')->join('user', 'user.id_user=absen_jam.updated_by')->where('hari', '7')->orderBy('created_at', 'DESC')->limit(1)->first();

    $absenSettingModel = new \App\Models\AbsenSettingModel();
      $data['absenSetting'] = $absenSettingModel->first();
      
      $data['absenTargets'] = $this->absenTargetModel->select('unit_kerja.unit_kerja, absen_target.*')->join('unit_kerja', 'id_unit_kerja', 'left')->findAll();

      return view("absen/setting", $data);
  }

  public function dashboardPegawai()
  {
    $role = session()->get('role');
    $accessMenu = (array) (session()->get('accessMenu') ?? []);
    if (!\App\Libraries\AbsenDashboardHelper::isSuperAdminSession($role, $accessMenu)) {
      return redirect()->to('/absen/absen_harian')->with('error', 'Dashboard Pegawai hanya dapat diakses oleh Super Admin.');
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
      session_write_close();
    }

    helper('tanggal');
    $range = \App\Libraries\AbsenDashboardHelper::normalizeTanggalRange(
      (string) ($this->request->getGet('tanggal_awal') ?? $this->request->getGet('tanggal')),
      (string) $this->request->getGet('tanggal_akhir')
    );
    $payload = \App\Libraries\AbsenDashboardHelper::loadDashboardPayload(
      \Config\Database::connect(),
      $range['tanggal_awal'],
      $range['tanggal_akhir']
    );

    return view('absen/dashboard_pegawai', [
      'title'         => 'Absen | Dashboard Kehadiran Pegawai per Wilker',
      'activeMenu'    => 'absenDashboard',
      'tanggal'       => $payload['tanggal'],
      'tanggal_awal'  => $payload['tanggal_awal'],
      'tanggal_akhir' => $payload['tanggal_akhir'],
      'initialData'   => $payload,
    ]);
  }
}
