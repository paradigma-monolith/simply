<?php

namespace App\Controllers\Arkab;

use App\Controllers\BaseController;
use App\Libraries\ArkabPinjamArsipHelper;
use App\Models\ArkabPinjamArsipItemModel;
use App\Models\ArkabPinjamArsipModel;
use App\Models\ArkabPinjamArsipSettingModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class PinjamArsip extends BaseController
{
    protected ArkabPinjamArsipModel $pinjamModel;
    protected ArkabPinjamArsipItemModel $itemModel;
    protected ArkabPinjamArsipSettingModel $settingModel;
    protected ?array $cachedSetting = null;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        $db = \Config\Database::connect();
        ArkabPinjamArsipModel::ensureTables($db);
        ArkabPinjamArsipSettingModel::ensureTable($db);
        $this->pinjamModel = new ArkabPinjamArsipModel();
        $this->itemModel = new ArkabPinjamArsipItemModel();
        $this->settingModel = new ArkabPinjamArsipSettingModel();
    }

    private function getSetting(): array
    {
        if ($this->cachedSetting === null) {
            $this->cachedSetting = $this->settingModel->getEffectiveSetting();
        }
        return $this->cachedSetting;
    }

    private function getCurrentUserPegawaiId(): int
    {
        $userId = (int) (session()->get('id_user') ?? 0);
        if ($userId <= 0) {
            return 0;
        }
        $peg = $this->dataPegawaiModel
            ->select('id_data_pegawai')
            ->where('id_user', $userId)
            ->first();

        return (int) ($peg['id_data_pegawai'] ?? 0);
    }

    private function canCurrentUserManage(?array $setting = null): bool
    {
        $cfg = $setting ?? $this->getSetting();
        return ArkabPinjamArsipHelper::canUserManage(
            (int) (session()->get('id_user') ?? 0),
            (string) (session()->get('role') ?? ''),
            $cfg
        );
    }

    private function getPegawaiDukList(): array
    {
        return $this->dataPegawaiModel
            ->select('data_pegawai.id_data_pegawai, data_pegawai.id_user, data_pegawai.nama, data_pegawai.nip, data_pegawai.status_bekerja, jabatan.jabatan, golongan.golongan, unit_kerja.unit_kerja, substansi.nama_substansi')
            ->join('jabatan', 'jabatan.id_jabatan = data_pegawai.id_jabatan', 'left')
            ->join('golongan', 'golongan.id_golongan = data_pegawai.id_golongan', 'left')
            ->join('unit_kerja', 'unit_kerja.id_unit_kerja = data_pegawai.id_unit_kerja', 'left')
            ->join('substansi', 'substansi.id_substansi = data_pegawai.id_substansi', 'left')
            ->orderBy("CASE WHEN data_pegawai.status_bekerja = 'Aktif' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('data_pegawai.nama', 'ASC')
            ->findAll();
    }

    private function getNextNomorUrutPreview(int $tahun): int
    {
        $row = $this->pinjamModel
            ->select('COALESCE(MAX(nomor_urut), 0) AS max_urut', false)
            ->where('tahun', $tahun)
            ->first();

        return (int) ($row['max_urut'] ?? 0) + 1;
    }

    private function resolveKopBase64(): string
    {
        $kopPath = FCPATH . 'dist/img/Kop_BKK_bandung.png';
        if (!is_file($kopPath)) {
            $kopPath = ROOTPATH . 'public/dist/img/Kop_BKK_bandung.png';
        }
        return is_file($kopPath) ? generate_base64($kopPath) : '';
    }

    private function extractHeaderPayload(array $pegawaiMap, ?array $existing = null): array
    {
        $idPegPeminjam = (int) ($this->request->getPost('id_pegawai_peminjam') ?? 0);
        $pegPeminjam = $idPegPeminjam > 0 ? ($pegawaiMap[$idPegPeminjam] ?? null) : null;

        $namaPeminjam = trim((string) ($this->request->getPost('nama_peminjam') ?? ''));
        $nipPeminjam = trim((string) ($this->request->getPost('nip_peminjam') ?? ''));
        $jabatanPangkat = trim((string) ($this->request->getPost('jabatan_pangkat') ?? ''));
        $unitKerja = trim((string) ($this->request->getPost('unit_kerja') ?? ''));

        if ($pegPeminjam !== null) {
            if ($namaPeminjam === '') {
                $namaPeminjam = trim((string) ($pegPeminjam['nama'] ?? ''));
            }
            if ($nipPeminjam === '') {
                $nipPeminjam = trim((string) ($pegPeminjam['nip'] ?? ''));
            }
            if ($jabatanPangkat === '') {
                $jabParts = array_values(array_filter([
                    trim((string) ($pegPeminjam['jabatan'] ?? '')),
                    trim((string) ($pegPeminjam['golongan'] ?? '')),
                ], static fn (string $v): bool => $v !== ''));
                $jabatanPangkat = implode(' / ', $jabParts);
            }
            if ($unitKerja === '') {
                $ukParts = array_values(array_filter([
                    trim((string) ($pegPeminjam['nama_substansi'] ?? '')),
                    trim((string) ($pegPeminjam['unit_kerja'] ?? '')),
                ], static fn (string $v): bool => $v !== ''));
                $unitKerja = implode(' — ', $ukParts);
            }
        }

        $idPegPimpinan = (int) ($this->request->getPost('id_pegawai_pimpinan') ?? 0);
        $pegPimpinan = $idPegPimpinan > 0 ? ($pegawaiMap[$idPegPimpinan] ?? null) : null;
        $pimpinanNama = trim((string) ($this->request->getPost('pimpinan_nama') ?? ''));
        $pimpinanNip = trim((string) ($this->request->getPost('pimpinan_nip') ?? ''));
        if ($pegPimpinan !== null) {
            if ($pimpinanNama === '') {
                $pimpinanNama = trim((string) ($pegPimpinan['nama'] ?? ''));
            }
            if ($pimpinanNip === '') {
                $pimpinanNip = trim((string) ($pegPimpinan['nip'] ?? ''));
            }
        }

        $idPegPetugas = (int) ($this->request->getPost('id_pegawai_petugas') ?? 0);
        $pegPetugas = $idPegPetugas > 0 ? ($pegawaiMap[$idPegPetugas] ?? null) : null;
        $petugasNama = trim((string) ($this->request->getPost('petugas_nama') ?? ''));
        $petugasNip = trim((string) ($this->request->getPost('petugas_nip') ?? ''));
        if ($pegPetugas !== null) {
            if ($petugasNama === '') {
                $petugasNama = trim((string) ($pegPetugas['nama'] ?? ''));
            }
            if ($petugasNip === '') {
                $petugasNip = trim((string) ($pegPetugas['nip'] ?? ''));
            }
        }

        $tujuan = trim((string) ($this->request->getPost('tujuan_peminjaman') ?? 'Kedinasan'));
        if (!in_array($tujuan, ArkabPinjamArsipHelper::TUJUAN_OPTIONS, true)) {
            $tujuan = 'Kedinasan';
        }
        $tujuanLainnya = $tujuan === 'Lainnya'
            ? trim((string) ($this->request->getPost('tujuan_lainnya') ?? ''))
            : '';

        $jenisArr = ArkabPinjamArsipHelper::normalizeJenisArsip($this->request->getPost('jenis_arsip'));

        $peminjamTtdRaw = (string) ($this->request->getPost('peminjam_ttd') ?? '');
        $peminjamTtdClean = ArkabPinjamArsipHelper::sanitizeSignatureDataUri($peminjamTtdRaw);
        $hapusPeminjamTtd = ((string) ($this->request->getPost('hapus_peminjam_ttd') ?? '0')) === '1';

        $setting = $this->getSetting();
        $data = [
            'tanggal_pengajuan'   => trim((string) ($this->request->getPost('tanggal_pengajuan') ?? date('Y-m-d'))) ?: date('Y-m-d'),
            'batas_waktu_hari'    => max(1, min((int) $setting['max_batas_waktu_hari'], (int) ($this->request->getPost('batas_waktu_hari') ?? $setting['default_batas_waktu_hari']))),
            'id_pegawai_peminjam' => $idPegPeminjam > 0 ? $idPegPeminjam : null,
            'nama_peminjam'       => $namaPeminjam,
            'nip_peminjam'        => $nipPeminjam,
            'jabatan_pangkat'     => $jabatanPangkat,
            'unit_kerja'          => $unitKerja,
            'tujuan_peminjaman'   => $tujuan,
            'tujuan_lainnya'      => $tujuanLainnya,
            'uraian_keperluan'    => trim((string) ($this->request->getPost('uraian_keperluan') ?? '')),
            'jenis_arsip'         => json_encode($jenisArr, JSON_UNESCAPED_UNICODE),
            'id_pegawai_pimpinan' => $idPegPimpinan > 0 ? $idPegPimpinan : null,
            'pimpinan_nama'       => $pimpinanNama,
            'pimpinan_nip'        => $pimpinanNip,
            'id_pegawai_petugas'  => $idPegPetugas > 0 ? $idPegPetugas : null,
            'petugas_nama'        => $petugasNama,
            'petugas_nip'         => $petugasNip,
        ];

        if ($peminjamTtdClean !== '') {
            $data['peminjam_ttd'] = $peminjamTtdClean;
        } elseif ($hapusPeminjamTtd || $existing === null) {
            $data['peminjam_ttd'] = null;
        }

        // Opsional tanda tangan cursor lain saat create/edit jika disediakan
        foreach (['pimpinan_ttd', 'petugas_ttd'] as $sigField) {
            $rawSig = (string) ($this->request->getPost($sigField) ?? '');
            $cleanSig = ArkabPinjamArsipHelper::sanitizeSignatureDataUri($rawSig);
            if ($cleanSig !== '') {
                $data[$sigField] = $cleanSig;
            }
        }

        return [
            'data'          => $data,
            'jenis_arr'     => $jenisArr,
            'invalid_ttd'   => (trim($peminjamTtdRaw) !== '' && $peminjamTtdClean === ''),
        ];
    }

    public function index()
    {
        $statusFilter = trim((string) ($this->request->getGet('status') ?? ''));
        $tujuanFilter = trim((string) ($this->request->getGet('tujuan') ?? ''));
        $jenisFilter = trim((string) ($this->request->getGet('jenis') ?? ''));
        $tahunFilter = trim((string) ($this->request->getGet('tahun') ?? ''));

        $allRows = $this->pinjamModel
            ->orderBy('tanggal_pengajuan', 'DESC')
            ->orderBy('id_pinjam_arsip', 'DESC')
            ->findAll();

        $itemCounts = [];
        $itemPreviewMap = [];
        if (!empty($allRows)) {
            $ids = array_column($allRows, 'id_pinjam_arsip');
            $allItems = $this->itemModel
                ->whereIn('id_pinjam_arsip', $ids)
                ->orderBy('id_pinjam_arsip_item', 'ASC')
                ->findAll();
            foreach ($allItems as $it) {
                $pid = (int) $it['id_pinjam_arsip'];
                $itemCounts[$pid] = ($itemCounts[$pid] ?? 0) + 1;
                if (!isset($itemPreviewMap[$pid])) {
                    $itemPreviewMap[$pid] = $it;
                }
            }
        }

        $setting = $this->getSetting();
        $summary = [
            'total'        => count($allRows),
            'diajukan'     => 0,
            'dipinjam'     => 0,
            'dikembalikan' => 0,
            'terlambat'    => 0,
        ];

        $yearMap = [];
        $yearNow = (int) date('Y');
        $yearMap[$yearNow] = (string) $yearNow;

        $normalizedRows = [];
        foreach ($allRows as $row) {
            $st = (string) ($row['status_peminjaman'] ?: ArkabPinjamArsipHelper::resolveStatusFromRecord($row));
            $row['status_peminjaman'] = $st;
            if ($st === ArkabPinjamArsipHelper::STATUS_DIAJUKAN) {
                $summary['diajukan']++;
            } elseif ($st === ArkabPinjamArsipHelper::STATUS_DIPINJAM) {
                $summary['dipinjam']++;
            } elseif ($st === ArkabPinjamArsipHelper::STATUS_DIKEMBALIKAN) {
                $summary['dikembalikan']++;
            }

            $row['_due_date'] = ArkabPinjamArsipHelper::computeDueDateYmd($row);
            $row['_is_overdue'] = ArkabPinjamArsipHelper::isOverdueRecord($row);
            if ($row['_is_overdue']) {
                $summary['terlambat']++;
            }

            $yr = (int) ($row['tahun'] ?? 0);
            if ($yr <= 0 && !empty($row['tanggal_pengajuan'])) {
                $ts = strtotime((string) $row['tanggal_pengajuan']);
                if ($ts !== false) {
                    $yr = (int) date('Y', $ts);
                }
            }
            if ($yr > 0) {
                $row['_tahun_filter'] = (string) $yr;
                $yearMap[$yr] = (string) $yr;
            } else {
                $row['_tahun_filter'] = '';
            }
            $normalizedRows[] = $row;
        }
        krsort($yearMap);

        return view('arkab/pinjam_arsip/index', [
            'title'          => 'Tata Naskah Dinas | Pinjam Arsip',
            'activeMenu'     => 'pinjam_arsip',
            'rows'           => $normalizedRows,
            'summary'        => $summary,
            'setting'        => $setting,
            'canManage'      => $this->canCurrentUserManage($setting),
            'statusFilter'   => $statusFilter,
            'tujuanFilter'   => $tujuanFilter,
            'jenisFilter'    => $jenisFilter,
            'tahunFilter'    => $tahunFilter,
            'availableYears' => array_values($yearMap),
            'itemCounts'     => $itemCounts,
            'itemPreviewMap' => $itemPreviewMap,
        ]);
    }

    public function create()
    {
        $setting = $this->getSetting();
        $pegawaiList = $this->getPegawaiDukList();
        $tahunNow = (int) date('Y');
        $bulanNow = (int) date('n');
        $nextUrut = $this->getNextNomorUrutPreview($tahunNow);

        $currentUserId = (int) (session()->get('id_user') ?? 0);
        $currentPegawai = null;
        foreach ($pegawaiList as $p) {
            if ($currentUserId > 0 && (int) ($p['id_user'] ?? 0) === $currentUserId) {
                $currentPegawai = $p;
                break;
            }
        }

        return view('arkab/pinjam_arsip/create', [
            'title'                => 'Tata Naskah Dinas | Formulir Peminjaman Arsip',
            'activeMenu'           => 'pinjam_arsip',
            'mode'                 => 'create',
            'record'               => null,
            'items'                => [],
            'pegawaiList'          => $pegawaiList,
            'currentPegawai'       => $currentPegawai,
            'setting'              => $setting,
            'previewNomorReg'      => ArkabPinjamArsipHelper::formatNomorRegistrasi(
                $nextUrut,
                $bulanNow,
                $tahunNow,
                (string) $setting['prefix_nomor'],
                (string) $setting['kode_satker']
            ),
        ]);
    }

    public function edit($id)
    {
        $setting = $this->getSetting();
        $row = $this->pinjamModel->find((int) $id);
        if (!$row) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip')->with('error', 'Data Peminjaman Arsip tidak ditemukan.');
        }

        $userId = (int) (session()->get('id_user') ?? 0);
        if (!empty($setting['enforce_role_restriction'])
            && !$this->canCurrentUserManage($setting)
            && (int) ($row['created_by'] ?? 0) !== $userId) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip/detail/' . (int) $id)
                ->with('error', 'Hanya pembuat formulir atau Pengelola Pinjam Arsip yang dapat mengedit data ini.');
        }

        $items = $this->itemModel
            ->where('id_pinjam_arsip', (int) $id)
            ->orderBy('id_pinjam_arsip_item', 'ASC')
            ->findAll();

        return view('arkab/pinjam_arsip/create', [
            'title'           => 'Tata Naskah Dinas | Edit Peminjaman Arsip',
            'activeMenu'      => 'pinjam_arsip',
            'mode'            => 'edit',
            'record'          => $row,
            'items'           => $items,
            'pegawaiList'     => $this->getPegawaiDukList(),
            'currentPegawai'  => null,
            'setting'         => $setting,
            'previewNomorReg' => (string) ($row['nomor_registrasi'] ?? ''),
        ]);
    }

    public function store()
    {
        return $this->persistForm(0);
    }

    public function update($id)
    {
        return $this->persistForm((int) $id);
    }

    private function persistForm(int $id)
    {
        $isAjax = $this->request->isAJAX();
        $errResp = function (string $msg, int $code = 422) use ($isAjax) {
            if ($isAjax) {
                return $this->response->setStatusCode($code)->setJSON([
                    'success' => false,
                    'message' => $msg,
                ]);
            }
            return redirect()->back()->withInput()->with('error', $msg);
        };

        $existing = null;
        if ($id > 0) {
            $existing = $this->pinjamModel->find($id);
            if (!$existing) {
                return $errResp('Data Peminjaman Arsip tidak ditemukan.', 404);
            }
        }

        $pegawaiList = $this->getPegawaiDukList();
        $pegawaiMap = [];
        foreach ($pegawaiList as $p) {
            $pegawaiMap[(int) $p['id_data_pegawai']] = $p;
        }

        $parsed = $this->extractHeaderPayload($pegawaiMap, $existing);
        if ($parsed['invalid_ttd']) {
            return $errResp('Format tanda tangan cursor tidak valid (harus PNG maksimal 512 KB).');
        }

        $header = $parsed['data'];
        if ($header['nama_peminjam'] === '') {
            return $errResp('Nama Lengkap Peminjam wajib diisi.');
        }
        if (empty($parsed['jenis_arr'])) {
            return $errResp('Pilih minimal satu Jenis / Bentuk Arsip yang dipinjam.');
        }

        $itemsInput = $this->request->getPost('items');
        $cleanItems = ArkabPinjamArsipHelper::normalizeItems(is_array($itemsInput) ? $itemsInput : []);
        if (empty($cleanItems)) {
            return $errResp('Isi minimal satu rincian arsip yang dipinjam.');
        }

        if ($id === 0 && empty($header['peminjam_ttd'])) {
            return $errResp('Tanda tangan cursor Peminjam / Pemohon wajib diisi.');
        }

        $userId = (int) (session()->get('id_user') ?? 0);
        $db = \Config\Database::connect();
        $db->transStart();

        if ($id > 0) {
            $header['updated_by'] = $userId > 0 ? $userId : ($existing['updated_by'] ?? null);
            $mergedForStatus = array_merge($existing, $header);
            $header['status_peminjaman'] = ArkabPinjamArsipHelper::resolveStatusFromRecord($mergedForStatus);

            $this->pinjamModel->update($id, $header);
            $this->itemModel->where('id_pinjam_arsip', $id)->delete();
            $targetId = $id;
            $nomorRegistrasi = (string) $existing['nomor_registrasi'];
        } else {
            $ts = strtotime((string) $header['tanggal_pengajuan']) ?: time();
            $tahun = (int) date('Y', $ts);
            $bulan = (int) date('n', $ts);

            $setting = $this->getSetting();
            $maxRow = $this->pinjamModel
                ->select('COALESCE(MAX(nomor_urut), 0) AS max_urut', false)
                ->where('tahun', $tahun)
                ->first();
            $nextUrut = (int) ($maxRow['max_urut'] ?? 0) + 1;
            $nomorRegistrasi = ArkabPinjamArsipHelper::formatNomorRegistrasi(
                $nextUrut,
                $bulan,
                $tahun,
                (string) $setting['prefix_nomor'],
                (string) $setting['kode_satker']
            );

            $header['nomor_urut'] = $nextUrut;
            $header['bulan'] = $bulan;
            $header['tahun'] = $tahun;
            $header['nomor_registrasi'] = $nomorRegistrasi;
            $header['status_peminjaman'] = ArkabPinjamArsipHelper::resolveStatusFromRecord($header);
            $header['created_by'] = $userId > 0 ? $userId : null;
            $header['updated_by'] = $userId > 0 ? $userId : null;

            $targetId = (int) $this->pinjamModel->insert($header, true);
        }

        foreach ($cleanItems as $item) {
            $item['id_pinjam_arsip'] = $targetId;
            $this->itemModel->insert($item);
        }

        $db->transComplete();
        if ($db->transStatus() === false) {
            return $errResp('Gagal menyimpan Formulir Peminjaman Arsip ke database.', 500);
        }

        $msg = $id > 0
            ? "Formulir Peminjaman Arsip ({$nomorRegistrasi}) berhasil diperbarui."
            : "Formulir Peminjaman Arsip Nomor {$nomorRegistrasi} berhasil dibuat.";

        if ($isAjax) {
            return $this->response->setJSON([
                'success'          => true,
                'id_pinjam_arsip'  => $targetId,
                'nomor_registrasi' => $nomorRegistrasi,
                'message'          => $msg,
                'redirect_url'     => base_url('tata_naskah_dinas/pinjam_arsip/detail/' . $targetId),
            ]);
        }

        return redirect()->to('/tata_naskah_dinas/pinjam_arsip/detail/' . $targetId)->with('pesan', $msg);
    }

    public function detail($id)
    {
        $row = $this->pinjamModel->find((int) $id);
        if (!$row) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip')->with('error', 'Data Peminjaman Arsip tidak ditemukan.');
        }

        $items = $this->itemModel
            ->where('id_pinjam_arsip', (int) $id)
            ->orderBy('id_pinjam_arsip_item', 'ASC')
            ->findAll();

        $setting = $this->getSetting();

        return view('arkab/pinjam_arsip/detail', [
            'title'       => 'Tata Naskah Dinas | ' . ($row['nomor_registrasi'] ?? 'Formulir Peminjaman Arsip'),
            'activeMenu'  => 'pinjam_arsip',
            'record'      => $row,
            'jenisArr'    => ArkabPinjamArsipHelper::normalizeJenisArsip($row['jenis_arsip'] ?? ''),
            'items'       => $items,
            'pegawaiList' => $this->getPegawaiDukList(),
            'kop'         => $this->resolveKopBase64(),
            'setting'     => $setting,
            'canManage'   => $this->canCurrentUserManage($setting),
        ]);
    }

    public function pdf($id)
    {
        $this->releaseSessionLock();

        $row = $this->pinjamModel->find((int) $id);
        if (!$row) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip')->with('error', 'Data Peminjaman Arsip tidak ditemukan.');
        }

        $items = $this->itemModel
            ->where('id_pinjam_arsip', (int) $id)
            ->orderBy('id_pinjam_arsip_item', 'ASC')
            ->findAll();

        $html = view('arkab/pinjam_arsip/pdf', [
            'record'   => $row,
            'jenisArr' => ArkabPinjamArsipHelper::normalizeJenisArsip($row['jenis_arsip'] ?? ''),
            'items'    => $items,
            'kop'      => $this->resolveKopBase64(),
            'setting'  => $this->getSetting(),
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Times New Roman');
        $chrootDirs = array_values(array_filter([
            realpath(ROOTPATH),
            realpath(FCPATH),
            realpath(WRITEPATH),
        ]));
        if (!empty($chrootDirs)) {
            $options->set('chroot', $chrootDirs);
        }
        $cacheDir = WRITEPATH . 'cache';
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            $options->set('tempDir', $cacheDir);
        }

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeNo = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($row['nomor_registrasi'] ?? 'PinjamArsip'));
        $attachment = ((string) ($this->request->getGet('download') ?? '0')) === '1';
        $disposition = $attachment ? 'attachment' : 'inline';

        return $this->response
            ->setStatusCode(200)
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', $disposition . '; filename="Pinjam_Arsip_' . $safeNo . '.pdf"')
            ->setHeader('Cache-Control', 'private, max-age=0, must-revalidate')
            ->setBody((string) $dompdf->output());
    }

    public function signatures($id)
    {
        $row = $this->pinjamModel->find((int) $id);
        if (!$row) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data Peminjaman Arsip tidak ditemukan.',
            ]);
        }

        return $this->response->setJSON([
            'success'          => true,
            'id_pinjam_arsip'  => (int) $row['id_pinjam_arsip'],
            'nomor_registrasi' => (string) ($row['nomor_registrasi'] ?? ''),
            'signers'          => [
                'peminjam' => [
                    'role'      => 'peminjam',
                    'label'     => 'Peminjam / Pemohon',
                    'nama'      => (string) ($row['nama_peminjam'] ?? '-'),
                    'signature' => (string) ($row['peminjam_ttd'] ?? ''),
                ],
                'petugas' => [
                    'role'      => 'petugas',
                    'label'     => 'Petugas Layanan / Arsiparis',
                    'nama'      => (string) (($row['petugas_nama'] ?? '') ?: 'Petugas Layanan / Arsiparis'),
                    'signature' => (string) ($row['petugas_ttd'] ?? ''),
                ],
                'pimpinan' => [
                    'role'      => 'pimpinan',
                    'label'     => 'Menyetujui (Pimpinan Unit Kearsipan / Atasan)',
                    'nama'      => (string) (($row['pimpinan_nama'] ?? '') ?: 'Pimpinan Unit Kearsipan / Atasan'),
                    'signature' => (string) ($row['pimpinan_ttd'] ?? ''),
                ],
                'kembali_peminjam' => [
                    'role'      => 'kembali_peminjam',
                    'label'     => 'Yang Mengembalikan (Peminjam)',
                    'nama'      => (string) (($row['kembali_peminjam_nama'] ?? '') ?: ($row['nama_peminjam'] ?? '-')),
                    'signature' => (string) ($row['kembali_peminjam_ttd'] ?? ''),
                ],
                'kembali_petugas' => [
                    'role'      => 'kembali_petugas',
                    'label'     => 'Penerima Kembali (Petugas Arsip)',
                    'nama'      => (string) (($row['kembali_petugas_nama'] ?? '') ?: ($row['petugas_nama'] ?? 'Petugas Arsip')),
                    'signature' => (string) ($row['kembali_petugas_ttd'] ?? ''),
                ],
            ],
        ]);
    }

    public function saveSignature($id)
    {
        $row = $this->pinjamModel->find((int) $id);
        if (!$row) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data Peminjaman Arsip tidak ditemukan.',
            ]);
        }

        $roleMap = [
            'peminjam'         => 'peminjam_ttd',
            'petugas'          => 'petugas_ttd',
            'pimpinan'         => 'pimpinan_ttd',
            'kembali_peminjam' => 'kembali_peminjam_ttd',
            'kembali_petugas'  => 'kembali_petugas_ttd',
        ];
        $role = trim((string) ($this->request->getPost('role') ?? ''));
        if (!isset($roleMap[$role])) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Peran penanda tangan tidak valid.',
            ]);
        }

        $setting = $this->getSetting();
        $userId = (int) (session()->get('id_user') ?? 0);
        $pegawaiId = $this->getCurrentUserPegawaiId();
        $sessionRole = (string) (session()->get('role') ?? '');
        if (!ArkabPinjamArsipHelper::canUserSignRole($role, $userId, $pegawaiId, $sessionRole, $setting)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Anda tidak terdaftar sebagai penanda tangan berwenang untuk peran ini (lihat Pengaturan Manajemen Pinjam Arsip).',
            ]);
        }

        $rawSig = (string) ($this->request->getPost('signature') ?? '');
        $cleanSig = ArkabPinjamArsipHelper::sanitizeSignatureDataUri($rawSig);
        if (trim($rawSig) !== '' && $cleanSig === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Format tanda tangan tidak valid (harus PNG maksimal 512 KB).',
            ]);
        }

        $col = $roleMap[$role];
        $signerName = trim((string) ($this->request->getPost('signer_name') ?? ''));
        $signerNip = trim((string) ($this->request->getPost('signer_nip') ?? ''));
        $userId = (int) (session()->get('id_user') ?? 0);

        $update = [
            $col         => $cleanSig !== '' ? $cleanSig : null,
            'updated_by' => $userId > 0 ? $userId : ($row['updated_by'] ?? null),
        ];
        if ($role === 'pimpinan' && $signerName !== '') {
            $update['pimpinan_nama'] = $signerName;
            if ($signerNip !== '') $update['pimpinan_nip'] = $signerNip;
        } elseif ($role === 'petugas' && $signerName !== '') {
            $update['petugas_nama'] = $signerName;
            if ($signerNip !== '') $update['petugas_nip'] = $signerNip;
        } elseif ($role === 'kembali_peminjam' && $signerName !== '') {
            $update['kembali_peminjam_nama'] = $signerName;
        } elseif ($role === 'kembali_petugas' && $signerName !== '') {
            $update['kembali_petugas_nama'] = $signerName;
        }

        $merged = array_merge($row, $update);
        $update['status_peminjaman'] = ArkabPinjamArsipHelper::resolveStatusFromRecord($merged);

        if (!$this->pinjamModel->update((int) $id, $update)) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan tanda tangan ke database.',
            ]);
        }

        return $this->response->setJSON([
            'success'           => true,
            'role'              => $role,
            'signature'         => $cleanSig,
            'status_peminjaman' => $update['status_peminjaman'],
            'message'           => $cleanSig !== '' ? 'Tanda tangan berhasil disimpan.' : 'Tanda tangan berhasil dihapus.',
        ]);
    }

    public function savePengembalian($id)
    {
        $row = $this->pinjamModel->find((int) $id);
        if (!$row) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip')->with('error', 'Data Peminjaman Arsip tidak ditemukan.');
        }

        $setting = $this->getSetting();
        $userId = (int) (session()->get('id_user') ?? 0);
        $pegawaiId = $this->getCurrentUserPegawaiId();
        $sessionRole = (string) (session()->get('role') ?? '');
        if (!ArkabPinjamArsipHelper::canUserSignRole('kembali_petugas', $userId, $pegawaiId, $sessionRole, $setting)) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip/detail/' . (int) $id)
                ->with('error', 'Hanya Petugas Arsiparis atau Pengelola yang dapat mencatat pengembalian arsip.');
        }

        $tanggalPinjam = trim((string) ($this->request->getPost('tanggal_pinjam') ?? ''));
        $tanggalKembali = trim((string) ($this->request->getPost('tanggal_kembali') ?? ''));
        $kondisi = trim((string) ($this->request->getPost('kondisi_kembali') ?? ''));
        if ($kondisi !== '' && !in_array($kondisi, ArkabPinjamArsipHelper::KONDISI_KEMBALI_OPTIONS, true)) {
            $kondisi = 'Lengkap & Baik';
        }
        $kondisiCatatan = $kondisi === 'Rusak/Kurang'
            ? trim((string) ($this->request->getPost('kondisi_kembali_catatan') ?? ''))
            : '';

        $kembaliPeminjamNama = trim((string) ($this->request->getPost('kembali_peminjam_nama') ?? ''));
        $kembaliPetugasNama = trim((string) ($this->request->getPost('kembali_petugas_nama') ?? ''));

        $userId = (int) (session()->get('id_user') ?? 0);
        $update = [
            'tanggal_pinjam'          => $tanggalPinjam !== '' ? $tanggalPinjam : null,
            'tanggal_kembali'         => $tanggalKembali !== '' ? $tanggalKembali : null,
            'kondisi_kembali'         => $kondisi !== '' ? $kondisi : null,
            'kondisi_kembali_catatan' => $kondisiCatatan,
            'kembali_peminjam_nama'   => $kembaliPeminjamNama !== '' ? $kembaliPeminjamNama : ($row['nama_peminjam'] ?? ''),
            'kembali_petugas_nama'    => $kembaliPetugasNama !== '' ? $kembaliPetugasNama : ($row['petugas_nama'] ?? ''),
            'updated_by'              => $userId > 0 ? $userId : ($row['updated_by'] ?? null),
        ];

        $merged = array_merge($row, $update);
        $update['status_peminjaman'] = ArkabPinjamArsipHelper::resolveStatusFromRecord($merged);

        $this->pinjamModel->update((int) $id, $update);

        return redirect()->to('/tata_naskah_dinas/pinjam_arsip/detail/' . (int) $id)
            ->with('pesan', 'Catatan peminjaman / pengembalian arsip berhasil diperbarui.');
    }

    public function delete($id)
    {
        $row = $this->pinjamModel->find((int) $id);
        if (!$row) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip')->with('error', 'Data Peminjaman Arsip tidak ditemukan.');
        }

        $setting = $this->getSetting();
        $userId = (int) (session()->get('id_user') ?? 0);
        if (!empty($setting['enforce_role_restriction'])
            && !$this->canCurrentUserManage($setting)
            && (int) ($row['created_by'] ?? 0) !== $userId) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip')
                ->with('error', 'Hanya pembuat formulir atau Pengelola Pinjam Arsip yang dapat menghapus data ini.');
        }

        $this->itemModel->where('id_pinjam_arsip', (int) $id)->delete();
        $this->pinjamModel->delete((int) $id);

        return redirect()->to('/tata_naskah_dinas/pinjam_arsip')
            ->with('pesan', 'Data Peminjaman Arsip ' . ($row['nomor_registrasi'] ?? '') . ' berhasil dihapus.');
    }

    public function pengaturan()
    {
        $setting = $this->getSetting();
        if (!$this->canCurrentUserManage($setting)) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip')
                ->with('error', 'Hanya Admin atau Pengelola Pinjam Arsip yang dapat mengakses Pengaturan Manajemen.');
        }

        $users = $this->userModel
            ->select('user.id_user, user.nama, user.username, role_access.role')
            ->join('role_access', 'role_access.id_role_access = user.id_role_access', 'left')
            ->orderBy('user.nama', 'ASC')
            ->findAll();

        $pegawaiList = $this->getPegawaiDukList();

        $allRows = $this->pinjamModel
            ->orderBy('tanggal_pengajuan', 'DESC')
            ->orderBy('id_pinjam_arsip', 'DESC')
            ->findAll();

        $stats = [
            'total'        => count($allRows),
            'diajukan'     => 0,
            'dipinjam'     => 0,
            'dikembalikan' => 0,
            'terlambat'    => 0,
        ];
        $monitoringRows = [];
        $todayYmd = date('Y-m-d');
        foreach ($allRows as $r) {
            $st = (string) ($r['status_peminjaman'] ?: ArkabPinjamArsipHelper::resolveStatusFromRecord($r));
            $r['status_peminjaman'] = $st;
            if ($st === ArkabPinjamArsipHelper::STATUS_DIAJUKAN) {
                $stats['diajukan']++;
            } elseif ($st === ArkabPinjamArsipHelper::STATUS_DIPINJAM) {
                $stats['dipinjam']++;
            } elseif ($st === ArkabPinjamArsipHelper::STATUS_DIKEMBALIKAN) {
                $stats['dikembalikan']++;
            }
            $due = ArkabPinjamArsipHelper::computeDueDateYmd($r);
            $overdue = ArkabPinjamArsipHelper::isOverdueRecord($r, $todayYmd);
            if ($overdue) {
                $stats['terlambat']++;
            }
            $r['_due_date'] = $due;
            $r['_is_overdue'] = $overdue;
            if ($st !== ArkabPinjamArsipHelper::STATUS_DIKEMBALIKAN) {
                $monitoringRows[] = $r;
            }
        }

        $tahunNow = (int) date('Y');
        $bulanNow = (int) date('n');
        $nextUrut = $this->getNextNomorUrutPreview($tahunNow);

        return view('arkab/pinjam_arsip/pengaturan', [
            'title'          => 'Tata Naskah Dinas | Pengaturan Manajemen Pinjam Arsip',
            'activeMenu'     => 'pinjam_arsip_pengaturan',
            'setting'        => $setting,
            'users'          => $users,
            'pegawaiList'    => $pegawaiList,
            'stats'          => $stats,
            'monitoringRows' => $monitoringRows,
            'nextUrut'       => $nextUrut,
            'bulanNow'       => $bulanNow,
            'tahunNow'       => $tahunNow,
            'previewNomor'   => ArkabPinjamArsipHelper::formatNomorRegistrasi(
                $nextUrut,
                $bulanNow,
                $tahunNow,
                (string) $setting['prefix_nomor'],
                (string) $setting['kode_satker']
            ),
        ]);
    }

    public function savePengaturan()
    {
        $setting = $this->getSetting();
        if (!$this->canCurrentUserManage($setting)) {
            return redirect()->to('/tata_naskah_dinas/pinjam_arsip')
                ->with('error', 'Anda tidak memiliki izin mengubah Pengaturan Manajemen Pinjam Arsip.');
        }

        $prefix = ArkabPinjamArsipHelper::sanitizeCodeSegment(
            (string) ($this->request->getPost('prefix_nomor') ?? ''),
            ArkabPinjamArsipHelper::DEFAULT_PREFIX_NOMOR
        );
        $kodeSatker = ArkabPinjamArsipHelper::sanitizeCodeSegment(
            (string) ($this->request->getPost('kode_satker') ?? ''),
            ArkabPinjamArsipHelper::DEFAULT_KODE_SATKER
        );

        $maxHari = max(1, min(365, (int) ($this->request->getPost('max_batas_waktu_hari') ?? 30)));
        $defaultHari = max(1, min($maxHari, (int) ($this->request->getPost('default_batas_waktu_hari') ?? 7)));

        $defaultPimpinan = (int) ($this->request->getPost('default_id_pegawai_pimpinan') ?? 0);
        $defaultPetugas = (int) ($this->request->getPost('default_id_pegawai_petugas') ?? 0);

        $pengelolaIds = ArkabPinjamArsipHelper::decodeIdList($this->request->getPost('pengelola_user_ids') ?? []);
        $pimpinanIds = ArkabPinjamArsipHelper::decodeIdList($this->request->getPost('pimpinan_pegawai_ids') ?? []);
        $petugasIds = ArkabPinjamArsipHelper::decodeIdList($this->request->getPost('petugas_pegawai_ids') ?? []);

        if ($defaultPimpinan > 0 && !empty($pimpinanIds) && !in_array($defaultPimpinan, $pimpinanIds, true)) {
            $pimpinanIds[] = $defaultPimpinan;
        }
        if ($defaultPetugas > 0 && !empty($petugasIds) && !in_array($defaultPetugas, $petugasIds, true)) {
            $petugasIds[] = $defaultPetugas;
        }

        $enforce = ((string) ($this->request->getPost('enforce_role_restriction') ?? '0')) === '1' ? 1 : 0;
        $pdfMode = trim((string) ($this->request->getPost('pdf_nomor_mode') ?? ArkabPinjamArsipHelper::PDF_NOMOR_MODE_SRIKANDI));
        if (!in_array($pdfMode, [ArkabPinjamArsipHelper::PDF_NOMOR_MODE_SRIKANDI, ArkabPinjamArsipHelper::PDF_NOMOR_MODE_REGISTRASI], true)) {
            $pdfMode = ArkabPinjamArsipHelper::PDF_NOMOR_MODE_SRIKANDI;
        }

        $pernyataan = trim((string) ($this->request->getPost('pernyataan_tanggung_jawab') ?? ''));
        if ($pernyataan === '') {
            $pernyataan = ArkabPinjamArsipHelper::DEFAULT_PERNYATAAN_TANGGUNG_JAWAB;
        }

        $userId = (int) (session()->get('id_user') ?? 0);
        $payload = [
            'prefix_nomor'                => $prefix,
            'kode_satker'                 => $kodeSatker,
            'default_batas_waktu_hari'    => $defaultHari,
            'max_batas_waktu_hari'        => $maxHari,
            'default_id_pegawai_pimpinan' => $defaultPimpinan > 0 ? $defaultPimpinan : null,
            'default_id_pegawai_petugas'  => $defaultPetugas > 0 ? $defaultPetugas : null,
            'pengelola_user_ids'          => json_encode($pengelolaIds),
            'pimpinan_pegawai_ids'        => json_encode($pimpinanIds),
            'petugas_pegawai_ids'         => json_encode($petugasIds),
            'enforce_role_restriction'    => $enforce,
            'pdf_nomor_mode'              => $pdfMode,
            'pernyataan_tanggung_jawab'   => $pernyataan,
            'updated_by'                  => $userId > 0 ? $userId : null,
        ];

        $this->settingModel->update((int) $setting['id_setting'], $payload);

        return redirect()->to('/tata_naskah_dinas/pinjam_arsip/pengaturan')
            ->with('pesan', 'Pengaturan manajemen Pinjam Arsip berhasil disimpan.');
    }
}
