<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AdminDukImportHelper;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportPegawai extends BaseController
{
    private function isAdminSession(): bool
    {
        return strtolower(trim((string) session()->get('role'))) === 'admin';
    }

    private function getCurrentUserId(): int
    {
        $sessId = (int) (session()->get('id_user') ?? 0);
        if ($sessId > 0) {
            return $sessId;
        }
        $uname = trim((string) session()->get('username'));
        if ($uname !== '') {
            $u = $this->userModel->where('username', $uname)->first();
            if (!empty($u['id_user'])) {
                return (int) $u['id_user'];
            }
        }
        $fallback = $this->userModel
            ->select('user.id_user')
            ->join('role_access', 'role_access.id_role_access = user.id_role_access', 'left')
            ->orderBy("CASE WHEN role_access.role = 'Admin' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('user.id_user', 'ASC')
            ->first();

        return (int) ($fallback['id_user'] ?? 1);
    }

    private function loadMasters(): array
    {
        $unit = $this->unitKerjaModel->orderBy('id_unit_kerja', 'ASC')->findAll();
        $tim = $this->timKerjaModel->orderBy('id_tim_kerja', 'ASC')->findAll();
        $sub = $this->substansiModel->orderBy('id_substansi', 'ASC')->findAll();
        $gol = $this->golonganModel->orderBy('urutan', 'DESC')->findAll();
        $jab = $this->jabatanModel->orderBy('id_jabatan', 'ASC')->findAll();
        $sp = $this->statusPegawaiModel->orderBy('id_status_pegawai', 'ASC')->findAll();
        $roles = $this->roleAccessModel->orderBy('id_role_access', 'ASC')->findAll();

        $indexBy = static function (array $rows, string $key): array {
            $map = [];
            foreach ($rows as $r) {
                $map[(int) $r[$key]] = $r;
            }
            return $map;
        };

        return [
            'unit_kerja'           => $unit,
            'tim_kerja'            => $tim,
            'substansi'            => $sub,
            'golongan'             => $gol,
            'jabatan'              => $jab,
            'status_pegawai'       => $sp,
            'role_access'          => $roles,
            'unit_kerja_by_id'     => $indexBy($unit, 'id_unit_kerja'),
            'tim_kerja_by_id'      => $indexBy($tim, 'id_tim_kerja'),
            'substansi_by_id'      => $indexBy($sub, 'id_substansi'),
            'golongan_by_id'       => $indexBy($gol, 'id_golongan'),
            'jabatan_by_id'        => $indexBy($jab, 'id_jabatan'),
            'status_pegawai_by_id' => $indexBy($sp, 'id_status_pegawai'),
        ];
    }

    private function loadExistingPegawaiByNip(): array
    {
        $rows = $this->dataPegawaiModel
            ->select('data_pegawai.*, user.no_telp AS u_no_telp, user.email AS u_email, user.username AS u_username')
            ->join('user', 'user.id_user = data_pegawai.id_user', 'left')
            ->orderBy('data_pegawai.id_data_pegawai', 'ASC')
            ->findAll();

        $byNip = [];
        $all = [];
        foreach ($rows as $r) {
            $all[] = $r;
            $nip = AdminDukImportHelper::cleanNip((string) ($r['nip'] ?? ''));
            if ($nip !== '') {
                $byNip[$nip] = $r;
            }
        }

        return ['by_nip' => $byNip, 'all' => $all];
    }

    private function analyzeSpreadsheet(string $filePath): array
    {
        $dukRows = AdminDukImportHelper::parseDukSpreadsheet($filePath);
        $masters = $this->loadMasters();
        $existing = $this->loadExistingPegawaiByNip();
        $byNip = $existing['by_nip'];

        $plans = [];
        $dukNipSet = [];
        $summary = [
            'total_excel' => count($dukRows),
            'update'      => 0,
            'create'      => 0,
            'unchanged'   => 0,
            'new_jabatan' => [],
            'new_golongan'=> [],
        ];

        foreach ($dukRows as $dr) {
            $nip = $dr['nip'];
            $dukNipSet[$nip] = true;
            $plan = AdminDukImportHelper::buildSyncPlanForRow($dr, $byNip[$nip] ?? null, $masters);
            $plans[] = $plan;

            $summary[$plan['action']]++;

            if (empty($plan['target']['id_jabatan']) && !empty($plan['target']['jabatan_text'])) {
                $jTxt = $plan['target']['jabatan_text'];
                if (!in_array($jTxt, $summary['new_jabatan'], true)) {
                    $summary['new_jabatan'][] = $jTxt;
                }
            }
            if (empty($plan['target']['id_golongan']) && !empty($plan['target']['golongan_text'])) {
                $gTxt = $plan['target']['golongan_text'];
                if (!in_array($gTxt, $summary['new_golongan'], true)) {
                    $summary['new_golongan'][] = $gTxt;
                }
            }
        }

        $notInExcel = [];
        foreach ($existing['all'] as $er) {
            if (($er['status_bekerja'] ?? '') !== 'Aktif') {
                continue;
            }
            $nip = AdminDukImportHelper::cleanNip((string) ($er['nip'] ?? ''));
            if ($nip === '' || !isset($dukNipSet[$nip])) {
                $notInExcel[] = [
                    'id_data_pegawai' => (int) $er['id_data_pegawai'],
                    'nip'             => $nip,
                    'nama'            => (string) ($er['nama'] ?? ''),
                ];
            }
        }

        return [
            'plans'        => $plans,
            'summary'      => $summary,
            'not_in_excel' => $notInExcel,
            'masters'      => $masters,
        ];
    }

    public function index()
    {
        if (!$this->isAdminSession()) {
            return redirect()->to('/home')->with('error', 'Halaman ini hanya dapat diakses oleh Admin.');
        }

        $aktifCount = $this->dataPegawaiModel->where('status_bekerja', 'Aktif')->countAllResults();
        $totalCount = $this->dataPegawaiModel->countAllResults();

        return view('admin/import_pegawai', [
            'title'      => 'Admin | Import & Update Data Pegawai (Excel DUK)',
            'activeMenu' => 'import_pegawai',
            'aktifCount' => (int) $aktifCount,
            'totalCount' => (int) $totalCount,
        ]);
    }

    public function preview()
    {
        if (!$this->isAdminSession()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang diizinkan.',
            ]);
        }

        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid()) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Silakan pilih file Excel (.xlsx / .xls / .csv) yang valid.',
            ]);
        }

        $ext = strtolower((string) $file->getClientExtension());
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Format file harus .xlsx, .xls, atau .csv.',
            ]);
        }

        $uploadDir = WRITEPATH . 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        // Hapus preview lama di session jika ada
        $oldToken = (string) (session()->get('duk_import_preview_file') ?? '');
        if ($oldToken !== '' && is_file($uploadDir . basename($oldToken))) {
            @unlink($uploadDir . basename($oldToken));
        }

        $storedName = 'duk_import_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($uploadDir, $storedName);
        $fullPath = $uploadDir . $storedName;

        try {
            $analysis = $this->analyzeSpreadsheet($fullPath);
        } catch (\Throwable $e) {
            @unlink($fullPath);
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Gagal membaca file Excel: ' . $e->getMessage(),
            ]);
        }

        if (empty($analysis['plans'])) {
            @unlink($fullPath);
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Tidak ada baris data pegawai (NIP & Nama) yang terdeteksi di sheet aktif.',
            ]);
        }

        session()->set('duk_import_preview_file', $storedName);

        return $this->response->setJSON([
            'success'      => true,
            'token'        => $storedName,
            'summary'      => $analysis['summary'],
            'plans'        => $analysis['plans'],
            'not_in_excel' => $analysis['not_in_excel'],
        ]);
    }

    public function execute()
    {
        if (!$this->isAdminSession()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang diizinkan.',
            ]);
        }

        $uploadDir = WRITEPATH . 'uploads/';
        $token = basename(trim((string) ($this->request->getPost('token') ?: session()->get('duk_import_preview_file'))));
        $fullPath = ($token !== '' && str_starts_with($token, 'duk_import_')) ? ($uploadDir . $token) : '';

        // Dukung juga upload langsung tanpa step preview terpisah
        if ($fullPath === '' || !is_file($fullPath)) {
            $file = $this->request->getFile('file');
            if ($file && $file->isValid()) {
                $ext = strtolower((string) $file->getClientExtension());
                if (in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
                    $token = 'duk_import_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $file->move($uploadDir, $token);
                    $fullPath = $uploadDir . $token;
                }
            }
        }

        if ($fullPath === '' || !is_file($fullPath)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'File preview tidak ditemukan atau sudah kedaluwarsa. Silakan upload ulang file Excel.',
            ]);
        }

        $createMissing = ((string) ($this->request->getPost('create_missing') ?? '1')) === '1';

        try {
            $analysis = $this->analyzeSpreadsheet($fullPath);
            $masters = $analysis['masters'];
            $plans = $analysis['plans'];
        } catch (\Throwable $e) {
            @unlink($fullPath);
            session()->remove('duk_import_preview_file');
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Gagal memproses file Excel: ' . $e->getMessage(),
            ]);
        }

        $actorId = $this->getCurrentUserId();
        $pegawaiRoleId = 12863;
        foreach ($masters['role_access'] ?? [] as $ra) {
            if (strtolower(trim((string) ($ra['role'] ?? ''))) === 'pegawai') {
                $pegawaiRoleId = (int) $ra['id_role_access'];
                break;
            }
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // Pastikan master jabatan & golongan baru tersedia terlebih dahulu
        $jabatanCache = [];
        foreach ($masters['jabatan'] as $j) {
            $jabatanCache[strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $j['jabatan'])))] = (int) $j['id_jabatan'];
        }
        $golonganCache = [];
        foreach ($masters['golongan'] as $g) {
            $golonganCache[strtolower(trim((string) $g['golongan']))] = (int) $g['id_golongan'];
        }

        $updatedCount = 0;
        $createdCount = 0;
        $unchangedCount = 0;
        $newMasterJabatanCount = 0;
        $newMasterGolonganCount = 0;

        foreach ($plans as $plan) {
            $t = $plan['target'];

            $jabId = $t['id_jabatan'];
            if (empty($jabId) && !empty($t['jabatan_text'])) {
                $jKey = strtolower(trim((string) preg_replace('/\s+/u', ' ', $t['jabatan_text'])));
                if (isset($jabatanCache[$jKey])) {
                    $jabId = $jabatanCache[$jKey];
                } else {
                    $this->jabatanModel->insert(['jabatan' => $t['jabatan_text']]);
                    $jabId = (int) $this->jabatanModel->getInsertID();
                    $jabatanCache[$jKey] = $jabId;
                    $newMasterJabatanCount++;
                }
            }

            $golId = $t['id_golongan'];
            if (empty($golId) && !empty($t['golongan_text'])) {
                $gKey = strtolower(trim($t['golongan_text']));
                if (isset($golonganCache[$gKey])) {
                    $golId = $golonganCache[$gKey];
                } else {
                    $this->golonganModel->insert(['golongan' => $t['golongan_text'], 'urutan' => 0]);
                    $golId = (int) $this->golonganModel->getInsertID();
                    $golonganCache[$gKey] = $golId;
                    $newMasterGolonganCount++;
                }
            }

            if ($plan['action'] === 'update') {
                $pegPayload = [
                    'id_data_pegawai' => (int) $plan['id_data_pegawai'],
                    'nama'            => $t['nama'],
                    'nip'             => $t['nip'],
                    'status_bekerja'  => 'Aktif',
                    'updated_by'      => $actorId > 0 ? $actorId : null,
                ];
                if (!empty($t['id_unit_kerja'])) $pegPayload['id_unit_kerja'] = (int) $t['id_unit_kerja'];
                if (!empty($t['id_tim_kerja'])) $pegPayload['id_tim_kerja'] = (int) $t['id_tim_kerja'];
                if (!empty($t['id_substansi'])) $pegPayload['id_substansi'] = (int) $t['id_substansi'];
                if (!empty($golId)) $pegPayload['id_golongan'] = (int) $golId;
                if (!empty($jabId)) $pegPayload['id_jabatan'] = (int) $jabId;
                if (!empty($t['id_status_pegawai'])) $pegPayload['id_status_pegawai'] = (int) $t['id_status_pegawai'];
                if (!empty($t['tgl_awal_masa'])) $pegPayload['tgl_awal_masa'] = $t['tgl_awal_masa'];
                if (!empty($t['email'])) $pegPayload['email'] = $t['email'];

                $this->dataPegawaiModel->save($pegPayload);

                if (!empty($plan['id_user'])) {
                    $userPayload = [
                        'id_user'              => (int) $plan['id_user'],
                        'nama'                 => $t['nama'],
                        'status_pegawai_aktif' => 'Aktif',
                    ];
                    if (!empty($t['email'])) $userPayload['email'] = $t['email'];
                    if (!empty($t['no_telp'])) $userPayload['no_telp'] = $t['no_telp'];
                    $this->userModel->save($userPayload);
                }

                $updatedCount++;
            } elseif ($plan['action'] === 'create' && $createMissing) {
                $userPayload = [
                    'id_role_access'       => $pegawaiRoleId,
                    'nama'                 => $t['nama'],
                    'username'             => $t['nip'],
                    'password'             => password_hash($t['nip'], PASSWORD_DEFAULT),
                    'status_pegawai_aktif' => 'Aktif',
                    'email'                => $t['email'] ?: '',
                    'no_telp'              => $t['no_telp'] ?: '',
                ];
                $this->userModel->insert($userPayload);
                $newUserId = (int) $this->userModel->getInsertID();

                $pegPayload = [
                    'id_user'           => $newUserId,
                    'id_unit_kerja'     => (int) ($t['id_unit_kerja'] ?: 13),
                    'id_substansi'      => (int) ($t['id_substansi'] ?: 1),
                    'id_tim_kerja'      => (int) ($t['id_tim_kerja'] ?: 12),
                    'id_jabatan'        => (int) ($jabId ?: 40),
                    'id_golongan'       => (int) ($golId ?: 18),
                    'id_status_pegawai' => (int) ($t['id_status_pegawai'] ?: 2),
                    'nama'              => $t['nama'],
                    'nip'               => $t['nip'],
                    'masa_kerja'        => 0,
                    'tgl_awal_masa'     => $t['tgl_awal_masa'] ?: date('Y-m-d'),
                    'email'             => $t['email'] ?: '',
                    'status_bekerja'    => 'Aktif',
                    'created_by'        => $actorId > 0 ? $actorId : null,
                    'updated_by'        => $actorId > 0 ? $actorId : null,
                ];
                $this->dataPegawaiModel->insert($pegPayload);
                $createdCount++;
            } else {
                $unchangedCount++;
            }
        }

        $db->transComplete();
        @unlink($fullPath);
        session()->remove('duk_import_preview_file');

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Transaksi database gagal saat menyimpan data pegawai.',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => sprintf(
                'Sinkronisasi DUK selesai: %d pegawai diperbarui, %d pegawai baru ditambahkan, %d data sudah sama.',
                $updatedCount,
                $createdCount,
                $unchangedCount
            ),
            'result' => [
                'updated'              => $updatedCount,
                'created'              => $createdCount,
                'unchanged'            => $unchangedCount,
                'new_master_jabatan'   => $newMasterJabatanCount,
                'new_master_golongan'  => $newMasterGolonganCount,
            ],
        ]);
    }

    public function downloadTemplate()
    {
        if (!$this->isAdminSession()) {
            return redirect()->to('/home')->with('error', 'Hanya Admin yang dapat mengunduh template DUK.');
        }

        $this->releaseSessionLock();

        $rows = $this->dataPegawaiModel
            ->select('data_pegawai.*, unit_kerja.unit_kerja, tim_kerja.nama_tim_kerja, golongan.golongan, jabatan.jabatan, user.no_telp, user.email AS u_email')
            ->join('unit_kerja', 'unit_kerja.id_unit_kerja = data_pegawai.id_unit_kerja', 'left')
            ->join('tim_kerja', 'tim_kerja.id_tim_kerja = data_pegawai.id_tim_kerja', 'left')
            ->join('golongan', 'golongan.id_golongan = data_pegawai.id_golongan', 'left')
            ->join('jabatan', 'jabatan.id_jabatan = data_pegawai.id_jabatan', 'left')
            ->join('user', 'user.id_user = data_pegawai.id_user', 'left')
            ->where('data_pegawai.status_bekerja', 'Aktif')
            ->orderBy('golongan.urutan', 'DESC')
            ->orderBy('data_pegawai.nama', 'ASC')
            ->findAll();

        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('LAPORAN DUK');

        $sheet->setCellValue('A1', 'LAPORAN DAFTAR URUT KEPANGKATAN');
        $sheet->setCellValue('A2', 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG');
        $sheet->setCellValue('A3', 'KEMENTERIAN KESEHATAN RI');
        $sheet->setCellValue('A4', 'TEMPLATE EXPORT SIMPLY (' . date('d-m-Y') . ')');

        $sheet->setCellValue('A6', 'No');
        $sheet->setCellValue('B6', 'Nama');
        $sheet->setCellValue('C6', 'Tim Kerja');
        $sheet->setCellValue('D6', 'Lokasi Penempatan');
        $sheet->setCellValue('E6', 'NIP Baru');
        $sheet->setCellValue('F6', 'Pangkat');
        $sheet->setCellValue('F7', 'Golongan');
        $sheet->setCellValue('H6', 'Jabatan');
        $sheet->setCellValue('H7', 'Nama');
        $sheet->setCellValue('N6', 'TMT CPNS');
        $sheet->setCellValue('W6', 'Telp');
        $sheet->setCellValue('X6', 'e-mail');
        $sheet->setCellValue('X7', 'e-mail Pribadi');
        $sheet->setCellValue('Y7', 'e-mail Kemenkes');

        $rowNum = 8;
        $no = 1;
        foreach ($rows as $r) {
            $nip = AdminDukImportHelper::cleanNip((string) ($r['nip'] ?? ''));
            if (strlen($nip) < 8 || str_starts_with($nip, '00000000')) {
                continue;
            }
            $tmt = !empty($r['tgl_awal_masa']) && $r['tgl_awal_masa'] !== '0000-00-00'
                ? date('d-m-Y', strtotime((string) $r['tgl_awal_masa']))
                : '';

            $sheet->setCellValue('A' . $rowNum, $no++);
            $sheet->setCellValue('B' . $rowNum, (string) ($r['nama'] ?? ''));
            $sheet->setCellValue('C' . $rowNum, (string) ($r['nama_tim_kerja'] ?? ''));
            $sheet->setCellValue('D' . $rowNum, (string) ($r['unit_kerja'] ?? ''));
            $sheet->setCellValueExplicit('E' . $rowNum, $nip, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('F' . $rowNum, (string) ($r['golongan'] ?? ''));
            $sheet->setCellValue('H' . $rowNum, (string) ($r['jabatan'] ?? ''));
            $sheet->setCellValue('N' . $rowNum, $tmt);
            $sheet->setCellValueExplicit('W' . $rowNum, (string) ($r['no_telp'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('X' . $rowNum, (string) (($r['email'] ?? '') ?: ($r['u_email'] ?? '')));
            $rowNum++;
        }

        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'H', 'N', 'W', 'X'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($ss);
        ob_start();
        $writer->save('php://output');
        $bytes = (string) ob_get_clean();

        $filename = 'Template_DUK_Pegawai_SIMPLY_' . date('Ymd_His') . '.xlsx';

        return $this->response
            ->setStatusCode(200)
            ->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) strlen($bytes))
            ->setHeader('Cache-Control', 'private, max-age=0, must-revalidate')
            ->setHeader('Pragma', 'public')
            ->setBody($bytes);
    }
}
