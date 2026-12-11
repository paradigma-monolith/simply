<?php

namespace App\Controllers\Abs;

use App\Controllers\BaseController;
use App\Libraries\AbsBmnBastHelper;
use App\Models\AbsBastItemModel;
use App\Models\AbsBastModel;
use App\Models\AbsLokasiModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Bast extends BaseController
{
    protected AbsBastModel $bastModel;
    protected AbsBastItemModel $bastItemModel;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        AbsBastModel::ensureTables(\Config\Database::connect());
        $this->bastModel = new AbsBastModel();
        $this->bastItemModel = new AbsBastItemModel();
    }

    private function getPegawaiDukList(): array
    {
        return $this->dataPegawaiModel
            ->select('data_pegawai.id_data_pegawai, data_pegawai.nama, data_pegawai.nip, data_pegawai.status_bekerja, jabatan.jabatan')
            ->join('jabatan', 'jabatan.id_jabatan = data_pegawai.id_jabatan', 'left')
            ->orderBy("CASE WHEN data_pegawai.status_bekerja = 'Aktif' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('data_pegawai.nama', 'ASC')
            ->findAll();
    }

    private function getNextNomorUrutPreview(int $tahun): int
    {
        $row = $this->bastModel
            ->select('COALESCE(MAX(nomor_urut), 0) AS max_urut', false)
            ->where('tahun', $tahun)
            ->first();

        return (int) ($row['max_urut'] ?? 0) + 1;
    }

    private function countUndistributedBmn(): int
    {
        return $this->absLokasiModel
            ->groupStart()
                ->where('id_unit_kerja IS NULL')
                ->orWhere('id_unit_kerja', 0)
                ->orWhere('id_unit_kerja', '')
                ->orWhere('status_tersedia IS NULL')
                ->orWhere('status_tersedia', '')
                ->orWhere('status_tersedia !=', 'Tersedia')
            ->groupEnd()
            ->countAllResults();
    }

    public function index()
    {
        $bastList = $this->bastModel
            ->orderBy('tanggal_bast', 'DESC')
            ->orderBy('id_abs_bast', 'DESC')
            ->findAll();

        $itemCounts = [];
        $itemPreviewMap = [];
        if (!empty($bastList)) {
            $ids = array_column($bastList, 'id_abs_bast');
            $allItems = $this->bastItemModel
                ->whereIn('id_abs_bast', $ids)
                ->orderBy('id_abs_bast_item', 'ASC')
                ->findAll();
            foreach ($allItems as $it) {
                $bid = (int) $it['id_abs_bast'];
                $itemCounts[$bid] = ($itemCounts[$bid] ?? 0) + 1;
                if (!isset($itemPreviewMap[$bid])) {
                    $itemPreviewMap[$bid] = $it;
                }
            }
        }

        $totalBarangDistributed = array_sum($itemCounts);

        return view('abs/bast/index', [
            'title'               => 'ABS BMN | Berita Acara Serah Terima (BAST)',
            'activeMenu'          => 'abs_bast',
            'bastList'            => $bastList,
            'itemCounts'          => $itemCounts,
            'itemPreviewMap'      => $itemPreviewMap,
            'totalBast'           => count($bastList),
            'totalItemsBast'      => $totalBarangDistributed,
            'totalUndistributed'  => $this->countUndistributedBmn(),
            'jenisList'           => $this->absJenisModel->orderBy('jenis', 'ASC')->findAll(),
        ]);
    }

    private function findDefaultPegawaiId(array $pegawaiList, string $targetNip, string $nameKeyword): int
    {
        $cleanTargetNip = preg_replace('/\D+/', '', $targetNip);
        foreach ($pegawaiList as $peg) {
            $pegNip = preg_replace('/\D+/', '', (string) ($peg['nip'] ?? ''));
            if ($cleanTargetNip !== '' && $pegNip === $cleanTargetNip) {
                return (int) $peg['id_data_pegawai'];
            }
        }
        foreach ($pegawaiList as $peg) {
            if ($nameKeyword !== '' && stripos((string) ($peg['nama'] ?? ''), $nameKeyword) !== false) {
                return (int) $peg['id_data_pegawai'];
            }
        }
        return 0;
    }

    public function create()
    {
        $pegawaiList = $this->getPegawaiDukList();
        $defaultPihakPertamaId = $this->findDefaultPegawaiId($pegawaiList, '197802202006042003', 'YANI SALAM');
        $defaultKepalaId = $this->findDefaultPegawaiId($pegawaiList, '197606191999031001', 'WARTONI');
        if ($defaultKepalaId === 0) {
            foreach ($pegawaiList as $peg) {
                if (stripos((string) ($peg['jabatan'] ?? ''), 'Kepala Balai') !== false) {
                    $defaultKepalaId = (int) $peg['id_data_pegawai'];
                    break;
                }
            }
        }

        $tahunNow = (int) date('Y');
        $bulanNow = (int) date('n');
        $nextUrut = $this->getNextNomorUrutPreview($tahunNow);

        $preselectedItem = null;
        $preId = (int) ($this->request->getGet('id_bmn') ?? 0);
        if ($preId > 0) {
            $loc = $this->absLokasiModel
                ->select('abs_lokasi.*, abs_jenis.jenis, unit_kerja.unit_kerja')
                ->join('abs_jenis', 'abs_jenis.id_abs_jenis = abs_lokasi.id_abs_jenis', 'left')
                ->join('unit_kerja', 'unit_kerja.id_unit_kerja = abs_lokasi.id_unit_kerja', 'left')
                ->where('abs_lokasi.id_abs_bangunan', $preId)
                ->first();
            if ($loc) {
                $parsed = AbsBmnBastHelper::parseDataBarang($loc['data_barang'] ?? '');
                $preselectedItem = [
                    'id_abs_bangunan' => (int) $loc['id_abs_bangunan'],
                    'kode_barang'     => $parsed['kode_barang'],
                    'nama_barang'     => $parsed['nama_barang'],
                    'merk_tipe'       => $parsed['merk_tipe'],
                    'no_register'     => $parsed['no_register_bast'],
                    'nup'             => $parsed['nup'],
                    'jenis_bmn'       => (string) ($loc['jenis'] ?: $parsed['jenis_bmn']),
                ];
            }
        }

        return view('abs/bast/create', [
            'title'                 => 'ABS BMN | Buat Berita Acara Serah Terima',
            'activeMenu'            => 'abs_bast',
            'pegawaiList'           => $pegawaiList,
            'defaultPihakPertamaId' => $defaultPihakPertamaId,
            'defaultKepalaId'       => $defaultKepalaId,
            'wilkerList'          => $this->unitKerjaModel->orderBy('unit_kerja', 'ASC')->findAll(),
            'lantaiList'          => $this->absLantaiModel->orderBy('lantai', 'ASC')->findAll(),
            'ruangList'           => $this->absRuangModel->orderBy('ruang', 'ASC')->findAll(),
            'jenisList'           => $this->absJenisModel->orderBy('jenis', 'ASC')->findAll(),
            'nextNomorUrut'       => $nextUrut,
            'previewNomorBast'    => AbsBmnBastHelper::formatNomorBast($nextUrut, $bulanNow, $tahunNow),
            'totalUndistributed'  => $this->countUndistributedBmn(),
            'preselectedItem'     => $preselectedItem,
        ]);
    }

    /**
     * Pencarian BMN (untuk autocomplete Kode Barang pada formulir BAST).
     */
    public function searchBmn()
    {
        $this->releaseSessionLock();
        $q = trim((string) ($this->request->getVar('q') ?? ''));
        $onlyUndistributed = ($this->request->getVar('only_undistributed') ?? '1') === '1';
        $idJenis = (int) ($this->request->getVar('id_abs_jenis') ?? 0);
        $limit = max(10, min(60, (int) ($this->request->getVar('limit') ?? 40)));

        $builder = $this->absLokasiModel
            ->select('abs_lokasi.id_abs_bangunan, abs_lokasi.id_unit_kerja, abs_lokasi.id_abs_jenis, abs_lokasi.status_tersedia, abs_lokasi.kode_qr_code_pusat, abs_lokasi.data_barang, unit_kerja.unit_kerja, abs_jenis.jenis')
            ->join('unit_kerja', 'unit_kerja.id_unit_kerja = abs_lokasi.id_unit_kerja', 'left')
            ->join('abs_jenis', 'abs_jenis.id_abs_jenis = abs_lokasi.id_abs_jenis', 'left');

        if ($onlyUndistributed) {
            $builder->groupStart()
                ->where('abs_lokasi.id_unit_kerja IS NULL')
                ->orWhere('abs_lokasi.id_unit_kerja', 0)
                ->orWhere('abs_lokasi.id_unit_kerja', '')
                ->orWhere('abs_lokasi.status_tersedia IS NULL')
                ->orWhere('abs_lokasi.status_tersedia', '')
                ->orWhere('abs_lokasi.status_tersedia !=', 'Tersedia')
            ->groupEnd();
        }

        if ($idJenis > 0) {
            $builder->where('abs_lokasi.id_abs_jenis', $idJenis);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('abs_lokasi.data_barang', $q)
                ->orLike('abs_lokasi.kode_qr_code_pusat', $q)
                ->orLike('abs_jenis.jenis', $q)
            ->groupEnd();
        }

        $rows = $builder
            ->orderBy('abs_lokasi.id_abs_bangunan', 'ASC')
            ->limit($limit)
            ->findAll();

        $results = [];
        foreach ($rows as $row) {
            $parsed = AbsBmnBastHelper::parseDataBarang($row['data_barang'] ?? '');
            $kode = $parsed['kode_barang'] !== '' ? $parsed['kode_barang'] : ($row['kode_qr_code_pusat'] ?? '-');
            $nama = $parsed['nama_barang'] !== '' ? $parsed['nama_barang'] : 'Barang #' . $row['id_abs_bangunan'];
            $merkTipe = $parsed['merk_tipe'];
            $nup = $parsed['nup'];
            $wilker = trim((string) ($row['unit_kerja'] ?? ''));
            $isUndist = AbsBmnBastHelper::isUndistributed($row);

            $label = $kode . ' — ' . $nama;
            if ($merkTipe !== '') {
                $label .= ' (' . $merkTipe . ')';
            }
            if ($nup !== '') {
                $label .= ' | NUP ' . $nup;
            }
            if (!$isUndist && $wilker !== '') {
                $label .= ' [' . $wilker . ']';
            }

            $results[] = [
                'id'              => (int) $row['id_abs_bangunan'],
                'text'            => $label,
                'id_abs_bangunan' => (int) $row['id_abs_bangunan'],
                'kode_barang'     => $kode,
                'nama_barang'     => $nama,
                'merk_tipe'       => $merkTipe,
                'no_register'     => $parsed['no_register_bast'],
                'nup'             => $nup,
                'jenis_bmn'       => trim((string) ($row['jenis'] ?: $parsed['jenis_bmn'])),
                'id_abs_jenis'    => (int) ($row['id_abs_jenis'] ?? 0),
                'unit_kerja'      => $wilker,
                'status_tersedia' => (string) ($row['status_tersedia'] ?? ''),
                'undistributed'   => $isUndist,
            ];
        }

        return $this->response->setJSON(['results' => $results]);
    }

    /**
     * Simpan BAST baru dengan nomor urut otomatis & otomatis update data BMN (abs_lokasi).
     */
    public function store()
    {
        $isAjax = $this->request->isAJAX();
        $userId = (int) (session()->get('id_user') ?? 0);

        $tanggalBast = trim((string) ($this->request->getPost('tanggal_bast') ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalBast)) {
            $tanggalBast = date('Y-m-d');
        }

        $idPihak1 = (int) ($this->request->getPost('id_pegawai_pihak_pertama') ?? 0);
        $idPihak2 = (int) ($this->request->getPost('id_pegawai_pihak_kedua') ?? 0);
        $idKepala = (int) ($this->request->getPost('id_pegawai_kepala_balai') ?? 0);
        $jenisBarang = trim((string) ($this->request->getPost('jenis_barang') ?? ''));
        $idUnitKerja = (int) ($this->request->getPost('id_unit_kerja') ?? 0);
        $idLantai = (int) ($this->request->getPost('id_abs_lantai') ?? 0);
        $idRuang = (int) ($this->request->getPost('id_abs_ruang') ?? 0);
        $ketTambahan = trim((string) ($this->request->getPost('keterangan_tambahan') ?? ''));
        $itemsRaw = $this->request->getPost('items');

        $errResp = function (string $message, int $code = 422) use ($isAjax) {
            if ($isAjax) {
                return $this->response->setStatusCode($code)->setJSON(['success' => false, 'message' => $message]);
            }
            return redirect()->back()->withInput()->with('error', $message);
        };

        if ($idPihak1 <= 0 || $idPihak2 <= 0 || $idKepala <= 0) {
            return $errResp('Pihak Pertama, Pihak Kedua, dan Kepala Balai wajib dipilih dari daftar DUK.');
        }
        if ($jenisBarang === '') {
            return $errResp('Jenis barang wajib diisi.');
        }
        if ($idUnitKerja <= 0) {
            return $errResp('Wilayah Kerja (Wilker) tujuan distribusi wajib dipilih.');
        }
        if (!is_array($itemsRaw) || empty($itemsRaw)) {
            return $errResp('Pilih minimal 1 barang BMN untuk dicantumkan pada BAST.');
        }

        $fetchPegawai = function (int $idPeg) {
            return $this->dataPegawaiModel
                ->select('data_pegawai.id_data_pegawai, data_pegawai.nama, data_pegawai.nip, jabatan.jabatan')
                ->join('jabatan', 'jabatan.id_jabatan = data_pegawai.id_jabatan', 'left')
                ->where('data_pegawai.id_data_pegawai', $idPeg)
                ->first();
        };

        $pihak1 = $fetchPegawai($idPihak1);
        $pihak2 = $fetchPegawai($idPihak2);
        $kepala = $fetchPegawai($idKepala);
        $wilker = $this->unitKerjaModel->find($idUnitKerja);

        if (!$pihak1 || !$pihak2 || !$kepala) {
            return $errResp('Data pegawai DUK tidak ditemukan.');
        }
        if (!$wilker) {
            return $errResp('Data Wilayah Kerja tidak ditemukan.');
        }

        $ruangRow = $idRuang > 0 ? $this->absRuangModel->find($idRuang) : null;
        $wilkerNama = trim((string) ($wilker['unit_kerja'] ?? ''));

        $cleanItems = [];
        $seenBangunan = [];
        foreach ($itemsRaw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $idBmn = (int) ($row['id_abs_bangunan'] ?? 0);
            if ($idBmn <= 0 || isset($seenBangunan[$idBmn])) {
                continue;
            }
            $seenBangunan[$idBmn] = true;

            $kodeBarang = trim((string) ($row['kode_barang'] ?? ''));
            $namaBarang = trim((string) ($row['nama_barang'] ?? ''));
            $merkTipe = trim((string) ($row['merk_tipe'] ?? ''));
            $noReg = trim((string) ($row['no_register'] ?? ''));
            $nup = trim((string) ($row['nup'] ?? ''));
            $ketItem = trim((string) ($row['keterangan'] ?? ''));
            if ($ketItem === '') {
                $ketItem = $wilkerNama;
            } elseif (stripos($ketItem, $wilkerNama) === false) {
                $ketItem = $wilkerNama . ' - ' . $ketItem;
            }

            $cleanItems[] = [
                'id_abs_bangunan' => $idBmn,
                'kode_barang'     => $kodeBarang,
                'nama_barang'     => $namaBarang,
                'merk_tipe'       => $merkTipe,
                'no_register'     => $noReg,
                'nup'             => $nup,
                'keterangan'      => $ketItem,
            ];
        }

        if (empty($cleanItems)) {
            return $errResp('Tidak ada item BMN valid yang dipilih.');
        }

        $ts = strtotime($tanggalBast) ?: time();
        $bulan = (int) date('n', $ts);
        $tahun = (int) date('Y', $ts);

        $db = \Config\Database::connect();
        $db->transStart();

        $maxRow = $db->query('SELECT COALESCE(MAX(nomor_urut), 0) AS max_urut FROM abs_bast WHERE tahun = ? FOR UPDATE', [$tahun])->getRowArray();
        $nomorUrut = (int) ($maxRow['max_urut'] ?? 0) + 1;
        $nomorBast = AbsBmnBastHelper::formatNomorBast($nomorUrut, $bulan, $tahun);

        $idBast = (int) $this->bastModel->insert([
            'nomor_urut'               => $nomorUrut,
            'bulan'                    => $bulan,
            'tahun'                    => $tahun,
            'nomor_bast'               => $nomorBast,
            'tanggal_bast'             => $tanggalBast,
            'id_pegawai_pihak_pertama' => $idPihak1,
            'pihak_pertama_nama'       => (string) $pihak1['nama'],
            'pihak_pertama_nip'        => (string) ($pihak1['nip'] ?? ''),
            'pihak_pertama_jabatan'    => (string) ($pihak1['jabatan'] ?? '-'),
            'id_pegawai_pihak_kedua'   => $idPihak2,
            'pihak_kedua_nama'         => (string) $pihak2['nama'],
            'pihak_kedua_nip'          => (string) ($pihak2['nip'] ?? ''),
            'pihak_kedua_jabatan'      => (string) ($pihak2['jabatan'] ?? '-'),
            'id_pegawai_kepala_balai'  => $idKepala,
            'kepala_balai_nama'        => (string) $kepala['nama'],
            'kepala_balai_nip'         => (string) ($kepala['nip'] ?? ''),
            'kepala_balai_jabatan'     => (string) ($kepala['jabatan'] ?? 'Kepala Balai Kekarantinaan Kesehatan Kelas I Bandung'),
            'jenis_barang'             => $jenisBarang,
            'id_unit_kerja'            => $idUnitKerja,
            'wilker_nama'              => $wilkerNama,
            'id_abs_lantai'            => $idLantai,
            'id_abs_ruang'             => $idRuang,
            'keterangan_tambahan'      => $ketTambahan,
            'created_by'               => $userId > 0 ? $userId : null,
            'updated_by'               => $userId > 0 ? $userId : null,
        ], true);

        $updatedBmnCount = 0;
        foreach ($cleanItems as $it) {
            $loc = $this->absLokasiModel->find($it['id_abs_bangunan']);
            if (!$loc) {
                continue;
            }

            $parsed = AbsBmnBastHelper::parseDataBarang($loc['data_barang'] ?? '');
            $kodeFinal = $it['kode_barang'] !== '' ? $it['kode_barang'] : $parsed['kode_barang'];
            $namaFinal = $it['nama_barang'] !== '' ? $it['nama_barang'] : $parsed['nama_barang'];
            $merkFinal = $it['merk_tipe'] !== '' ? $it['merk_tipe'] : $parsed['merk_tipe'];
            $regFinal  = $it['no_register'] !== '' ? $it['no_register'] : $parsed['no_register_bast'];
            $nupFinal  = $it['nup'] !== '' ? $it['nup'] : $parsed['nup'];

            $this->bastItemModel->insert([
                'id_abs_bast'     => $idBast,
                'id_abs_bangunan' => $it['id_abs_bangunan'],
                'kode_barang'     => $kodeFinal !== '' ? $kodeFinal : '-',
                'nama_barang'     => $namaFinal !== '' ? $namaFinal : '-',
                'merk_tipe'       => $merkFinal,
                'no_register'     => $regFinal,
                'nup'             => $nupFinal,
                'keterangan'      => $it['keterangan'],
            ]);

            // Otomatis update data BMN di abs_lokasi
            $dataBarangArr = AbsLokasiModel::safeUnserialize($loc['data_barang'] ?? '');
            if ($regFinal !== '') {
                $dataBarangArr['Kode Register'] = $regFinal;
            }
            if ($nupFinal !== '') {
                $dataBarangArr['NUP'] = $nupFinal;
            }
            $dataBarangArr['Pengguna'] = (string) $pihak2['nama'];
            if ($ruangRow && !empty($ruangRow['ruang'])) {
                $dataBarangArr['Lokasi Ruang'] = (string) $ruangRow['ruang'];
            }

            $bmnUpdate = [
                'id_unit_kerja'   => $idUnitKerja,
                'status_tersedia' => 'Tersedia',
                'data_barang'     => serialize($dataBarangArr),
                'data_label'      => serialize(array_keys($dataBarangArr)),
                'updated_by'      => $userId > 0 ? $userId : ($loc['updated_by'] ?? null),
            ];
            if ($idLantai > 0) {
                $bmnUpdate['id_abs_lantai'] = $idLantai;
            }
            if ($idRuang > 0) {
                $bmnUpdate['id_abs_ruang'] = $idRuang;
            }

            $this->absLokasiModel->update($it['id_abs_bangunan'], $bmnUpdate);
            $updatedBmnCount++;
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $errResp('Gagal menyimpan Berita Acara Serah Terima ke database.', 500);
        }

        $msg = "BAST Nomor {$nomorBast} berhasil dibuat dan {$updatedBmnCount} data BMN otomatis diperbarui ke {$wilkerNama}.";
        if ($isAjax) {
            return $this->response->setJSON([
                'success'      => true,
                'id_abs_bast'  => $idBast,
                'nomor_bast'   => $nomorBast,
                'message'      => $msg,
                'redirect_url' => base_url('abs/bast/detail/' . $idBast),
            ]);
        }

        return redirect()->to('/abs/bast/detail/' . $idBast)->with('pesan', $msg);
    }

    public function detail($id)
    {
        $bast = $this->bastModel->find((int) $id);
        if (!$bast) {
            return redirect()->to('/abs/bast')->with('error', 'Data BAST tidak ditemukan.');
        }

        $items = $this->bastItemModel
            ->where('id_abs_bast', (int) $id)
            ->orderBy('id_abs_bast_item', 'ASC')
            ->findAll();

        $kopPath = FCPATH . 'dist/img/Kop_BKK_bandung.png';
        if (!is_file($kopPath)) {
            $kopPath = ROOTPATH . 'public/dist/img/Kop_BKK_bandung.png';
        }

        return view('abs/bast/detail', [
            'title'      => 'ABS BMN | Detail BAST ' . $bast['nomor_bast'],
            'activeMenu' => 'abs_bast',
            'bast'       => $bast,
            'items'      => $items,
            'narasi'     => AbsBmnBastHelper::buildTanggalNarasi((string) $bast['tanggal_bast']),
            'kop'        => is_file($kopPath) ? generate_base64($kopPath) : '',
        ]);
    }

    public function pdf($id)
    {
        $this->releaseSessionLock();

        $bast = $this->bastModel->find((int) $id);
        if (!$bast) {
            return redirect()->to('/abs/bast')->with('error', 'Data BAST tidak ditemukan.');
        }

        $items = $this->bastItemModel
            ->where('id_abs_bast', (int) $id)
            ->orderBy('id_abs_bast_item', 'ASC')
            ->findAll();

        $kopPath = FCPATH . 'dist/img/Kop_BKK_bandung.png';
        if (!is_file($kopPath)) {
            $kopPath = ROOTPATH . 'public/dist/img/Kop_BKK_bandung.png';
        }

        $html = view('abs/bast/pdf', [
            'bast'   => $bast,
            'items'  => $items,
            'narasi' => AbsBmnBastHelper::buildTanggalNarasi((string) $bast['tanggal_bast']),
            'kop'    => is_file($kopPath) ? generate_base64($kopPath) : '',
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

        $safeNo = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $bast['nomor_bast']);
        $attachment = ((string) ($this->request->getGet('download') ?? '0')) === '1';
        $disposition = $attachment ? 'attachment' : 'inline';

        return $this->response
            ->setStatusCode(200)
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', $disposition . '; filename="BAST_' . $safeNo . '.pdf"')
            ->setHeader('Cache-Control', 'private, max-age=0, must-revalidate')
            ->setBody((string) $dompdf->output());
    }

    /**
     * Ambil data tanda tangan ketiga pihak untuk modal TTD di halaman daftar BAST.
     */
    public function signatures($id)
    {
        $bast = $this->bastModel->find((int) $id);
        if (!$bast) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data BAST tidak ditemukan.',
            ]);
        }

        return $this->response->setJSON([
            'success'     => true,
            'id_abs_bast' => (int) $bast['id_abs_bast'],
            'nomor_bast'  => (string) ($bast['nomor_bast'] ?? ''),
            'signers'     => [
                'pihak_kedua' => [
                    'role'      => 'pihak_kedua',
                    'label'     => 'Pihak Kedua (Yang Menerima)',
                    'nama'      => (string) ($bast['pihak_kedua_nama'] ?? '-'),
                    'signature' => (string) ($bast['pihak_kedua_ttd'] ?? ''),
                ],
                'pihak_pertama' => [
                    'role'      => 'pihak_pertama',
                    'label'     => 'Pihak Pertama (Yang Menyerahkan)',
                    'nama'      => (string) ($bast['pihak_pertama_nama'] ?? '-'),
                    'signature' => (string) ($bast['pihak_pertama_ttd'] ?? ''),
                ],
                'kepala_balai' => [
                    'role'      => 'kepala_balai',
                    'label'     => 'Mengetahui (Kepala Balai)',
                    'nama'      => (string) ($bast['kepala_balai_nama'] ?? '-'),
                    'signature' => (string) ($bast['kepala_balai_ttd'] ?? ''),
                ],
            ],
        ]);
    }

    /**
     * Simpan atau hapus tanda tangan cursor per pihak pada dokumen BAST.
     */
    public function saveSignature($id)
    {
        $bast = $this->bastModel->find((int) $id);
        if (!$bast) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data BAST tidak ditemukan.',
            ]);
        }

        $roleMap = [
            'pihak_pertama' => 'pihak_pertama_ttd',
            'pihak_kedua'   => 'pihak_kedua_ttd',
            'kepala_balai'  => 'kepala_balai_ttd',
        ];
        $role = trim((string) ($this->request->getPost('role') ?? ''));
        if (!isset($roleMap[$role])) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Peran penanda tangan tidak valid.',
            ]);
        }

        $rawSig = (string) ($this->request->getPost('signature') ?? '');
        $cleanSig = AbsBmnBastHelper::sanitizeSignatureDataUri($rawSig);
        if (trim($rawSig) !== '' && $cleanSig === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Format tanda tangan tidak valid (harus gambar PNG maksimal 512 KB).',
            ]);
        }

        $userId = (int) (session()->get('id_user') ?? 0);
        $col = $roleMap[$role];
        $ok = $this->bastModel->update((int) $id, [
            $col         => $cleanSig !== '' ? $cleanSig : null,
            'updated_by' => $userId > 0 ? $userId : ($bast['updated_by'] ?? null),
        ]);

        if (!$ok) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan tanda tangan ke database.',
            ]);
        }

        return $this->response->setJSON([
            'success'   => true,
            'role'      => $role,
            'signature' => $cleanSig,
            'message'   => $cleanSig !== '' ? 'Tanda tangan berhasil disimpan.' : 'Tanda tangan berhasil dihapus.',
        ]);
    }

    public function delete($id)
    {
        $bast = $this->bastModel->find((int) $id);
        if (!$bast) {
            return redirect()->to('/abs/bast')->with('error', 'Data BAST tidak ditemukan.');
        }

        $this->bastItemModel->where('id_abs_bast', (int) $id)->delete();
        $this->bastModel->delete((int) $id);

        return redirect()->to('/abs/bast')->with('pesan', 'Data BAST ' . $bast['nomor_bast'] . ' berhasil dihapus.');
    }

    /**
     * Export Excel daftar BMN yang belum terdistribusi.
     */
    public function exportBelumTerdistribusi()
    {
        $this->releaseSessionLock();

        $idJenis = (int) ($this->request->getGet('id_abs_jenis') ?? 0);
        $onlyNoWilker = ((string) ($this->request->getGet('no_wilker') ?? '0')) === '1';

        $builder = $this->absLokasiModel
            ->select('abs_lokasi.id_abs_bangunan, abs_lokasi.id_unit_kerja, abs_lokasi.id_abs_lantai, abs_lokasi.id_abs_ruang, abs_lokasi.id_abs_jenis, abs_lokasi.status_tersedia, abs_lokasi.kode_qr_code_pusat, abs_lokasi.data_barang, unit_kerja.unit_kerja, abs_lantai.lantai, abs_ruang.ruang, abs_jenis.jenis')
            ->join('unit_kerja', 'unit_kerja.id_unit_kerja = abs_lokasi.id_unit_kerja', 'left')
            ->join('abs_lantai', 'abs_lantai.id_abs_lantai = abs_lokasi.id_abs_lantai', 'left')
            ->join('abs_ruang', 'abs_ruang.id_abs_ruang = abs_lokasi.id_abs_ruang', 'left')
            ->join('abs_jenis', 'abs_jenis.id_abs_jenis = abs_lokasi.id_abs_jenis', 'left');

        if ($onlyNoWilker) {
            $builder->groupStart()
                ->where('abs_lokasi.id_unit_kerja IS NULL')
                ->orWhere('abs_lokasi.id_unit_kerja', 0)
                ->orWhere('abs_lokasi.id_unit_kerja', '')
            ->groupEnd();
        } else {
            $builder->groupStart()
                ->where('abs_lokasi.id_unit_kerja IS NULL')
                ->orWhere('abs_lokasi.id_unit_kerja', 0)
                ->orWhere('abs_lokasi.id_unit_kerja', '')
                ->orWhere('abs_lokasi.status_tersedia IS NULL')
                ->orWhere('abs_lokasi.status_tersedia', '')
                ->orWhere('abs_lokasi.status_tersedia !=', 'Tersedia')
            ->groupEnd();
        }

        if ($idJenis > 0) {
            $builder->where('abs_lokasi.id_abs_jenis', $idJenis);
        }

        $rows = $builder->orderBy('abs_jenis.jenis', 'ASC')
            ->orderBy('abs_lokasi.id_abs_bangunan', 'ASC')
            ->findAll();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('BMN Belum Terdistribusi');

        $sheet->setCellValue('A1', 'DAFTAR BMN BELUM TERDISTRIBUSI - BKK KELAS I BANDUNG');
        $sheet->mergeCells('A1:N1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue('A2', 'Diekspor pada: ' . date('d/m/Y H:i') . ' | Total Data: ' . count($rows) . ' item');
        $sheet->mergeCells('A2:N2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $headers = [
            'No',
            'Kategori / Jenis BMN',
            'Kode Barang',
            'Nama Barang',
            'Merk / Tipe',
            'NUP',
            'Kode Register',
            'Kondisi',
            'Tanggal Perolehan',
            'Nilai Perolehan',
            'Wilayah Kerja',
            'Lantai',
            'Ruang',
            'Status Lokasi',
        ];

        $headerRow = 4;
        $colIdx = 1;
        foreach ($headers as $h) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue($colLetter . $headerRow, $h);
            $colIdx++;
        }

        $sheet->getStyle('A4:N4')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['argb' => 'FF0D9488']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);

        $rowNum = 5;
        $no = 1;
        foreach ($rows as $row) {
            $parsed = AbsBmnBastHelper::parseDataBarang($row['data_barang'] ?? '');
            $statusLokasi = trim((string) ($row['unit_kerja'] ?? '')) === ''
                ? 'Belum Terdistribusi (Wilker Kosong)'
                : 'Belum Tersedia (' . (string) ($row['status_tersedia'] ?? 'Tidak Tersedia') . ')';

            $sheet->setCellValue('A' . $rowNum, $no++);
            $sheet->setCellValue('B' . $rowNum, (string) ($row['jenis'] ?: $parsed['jenis_bmn'] ?: '-'));
            $sheet->setCellValueExplicit('C' . $rowNum, $parsed['kode_barang'] !== '' ? $parsed['kode_barang'] : '-', DataType::TYPE_STRING);
            $sheet->setCellValue('D' . $rowNum, $parsed['nama_barang'] !== '' ? $parsed['nama_barang'] : '-');
            $sheet->setCellValue('E' . $rowNum, $parsed['merk_tipe'] !== '' ? $parsed['merk_tipe'] : '-');
            $sheet->setCellValueExplicit('F' . $rowNum, $parsed['nup'] !== '' ? $parsed['nup'] : '-', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('G' . $rowNum, $parsed['no_register'] !== '' ? $parsed['no_register'] : '-', DataType::TYPE_STRING);
            $sheet->setCellValue('H' . $rowNum, $parsed['kondisi'] !== '' ? $parsed['kondisi'] : '-');
            $sheet->setCellValue('I' . $rowNum, $parsed['tgl_perolehan'] !== '' ? $parsed['tgl_perolehan'] : '-');

            $nilaiClean = preg_replace('/[^\d]/', '', $parsed['nilai_perolehan']);
            if ($nilaiClean !== '') {
                $sheet->setCellValue('J' . $rowNum, (float) $nilaiClean);
                $sheet->getStyle('J' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet->setCellValue('J' . $rowNum, '-');
            }

            $sheet->setCellValue('K' . $rowNum, trim((string) ($row['unit_kerja'] ?? '')) ?: '-');
            $sheet->setCellValue('L' . $rowNum, trim((string) ($row['lantai'] ?? '')) ?: '-');
            $sheet->setCellValue('M' . $rowNum, trim((string) ($row['ruang'] ?? '')) ?: '-');
            $sheet->setCellValue('N' . $rowNum, $statusLokasi);
            $rowNum++;
        }

        if ($rowNum > 5) {
            $sheet->getStyle('A5:N' . ($rowNum - 1))->applyFromArray([
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('A5:A' . ($rowNum - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        foreach (range('A', 'N') as $colLetter) {
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $filename = 'BMN_Belum_Terdistribusi_' . date('Ymd_His') . '.xlsx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
