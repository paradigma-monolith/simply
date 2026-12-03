<?= $this->extend('layouts/adminLTE-3.2.0'); ?>
<?= $this->section('content'); ?>

<?php
use App\Libraries\ArkabPinjamArsipHelper;

$mode = $mode ?? 'create';
$isEdit = ($mode === 'edit');
$record = $record ?? [];
$items = $items ?? [];
$pegawaiList = $pegawaiList ?? [];
$currentPegawai = $currentPegawai ?? null;
$previewNomorReg = (string) ($previewNomorReg ?? '');

$pegawaiJsonMap = [];
foreach ($pegawaiList as $p) {
    $jabParts = array_values(array_filter([
        trim((string) ($p['jabatan'] ?? '')),
        trim((string) ($p['golongan'] ?? '')),
    ], static fn (string $v): bool => $v !== ''));
    $ukParts = array_values(array_filter([
        trim((string) ($p['nama_substansi'] ?? '')),
        trim((string) ($p['unit_kerja'] ?? '')),
    ], static fn (string $v): bool => $v !== ''));

    $pegawaiJsonMap[(int) $p['id_data_pegawai']] = [
        'id'      => (int) $p['id_data_pegawai'],
        'nama'    => (string) ($p['nama'] ?? ''),
        'nip'     => (string) ($p['nip'] ?? ''),
        'jabatan' => implode(' / ', $jabParts),
        'unit'    => implode(' — ', $ukParts),
    ];
}

$defaultPegPeminjamId = (int) old('id_pegawai_peminjam', $record['id_pegawai_peminjam'] ?? ($currentPegawai['id_data_pegawai'] ?? 0));
$defaultPegPeminjamMeta = $pegawaiJsonMap[$defaultPegPeminjamId] ?? null;

$setting = $setting ?? ArkabPinjamArsipHelper::normalizeSettingRow(null);
$defaultBatasHari = (int) ($setting['default_batas_waktu_hari'] ?? 7);
$maxBatasHari = (int) ($setting['max_batas_waktu_hari'] ?? 30);

$tanggalPengajuanVal = (string) old('tanggal_pengajuan', $record['tanggal_pengajuan'] ?? date('Y-m-d'));
$batasWaktuVal = (int) old('batas_waktu_hari', $record['batas_waktu_hari'] ?? $defaultBatasHari);
$namaPeminjamVal = (string) old('nama_peminjam', $record['nama_peminjam'] ?? ($defaultPegPeminjamMeta['nama'] ?? (session()->get('nama') ?? '')));
$nipPeminjamVal = (string) old('nip_peminjam', $record['nip_peminjam'] ?? ($defaultPegPeminjamMeta['nip'] ?? ''));
$jabatanPangkatVal = (string) old('jabatan_pangkat', $record['jabatan_pangkat'] ?? ($defaultPegPeminjamMeta['jabatan'] ?? ''));
$unitKerjaVal = (string) old('unit_kerja', $record['unit_kerja'] ?? ($defaultPegPeminjamMeta['unit'] ?? ''));
$tujuanVal = (string) old('tujuan_peminjaman', $record['tujuan_peminjaman'] ?? 'Kedinasan');
$tujuanLainnyaVal = (string) old('tujuan_lainnya', $record['tujuan_lainnya'] ?? '');
$uraianVal = (string) old('uraian_keperluan', $record['uraian_keperluan'] ?? '');

$selectedJenis = old('jenis_arsip');
if (!is_array($selectedJenis)) {
    $selectedJenis = ArkabPinjamArsipHelper::normalizeJenisArsip($record['jenis_arsip'] ?? '');
}

$defaultCfgPimpinanId = (int) ($setting['default_id_pegawai_pimpinan'] ?? 0);
$defaultCfgPimpinanMeta = $defaultCfgPimpinanId > 0 ? ($pegawaiJsonMap[$defaultCfgPimpinanId] ?? null) : null;
$idPimpinanVal = (int) old('id_pegawai_pimpinan', $record['id_pegawai_pimpinan'] ?? $defaultCfgPimpinanId);
$pimpinanNamaVal = (string) old('pimpinan_nama', $record['pimpinan_nama'] ?? ($defaultCfgPimpinanMeta['nama'] ?? ''));
$pimpinanNipVal = (string) old('pimpinan_nip', $record['pimpinan_nip'] ?? ($defaultCfgPimpinanMeta['nip'] ?? ''));

$defaultCfgPetugasId = (int) ($setting['default_id_pegawai_petugas'] ?? 0);
$defaultCfgPetugasMeta = $defaultCfgPetugasId > 0 ? ($pegawaiJsonMap[$defaultCfgPetugasId] ?? null) : null;
$idPetugasVal = (int) old('id_pegawai_petugas', $record['id_pegawai_petugas'] ?? $defaultCfgPetugasId);
$petugasNamaVal = (string) old('petugas_nama', $record['petugas_nama'] ?? ($defaultCfgPetugasMeta['nama'] ?? ''));
$petugasNipVal = (string) old('petugas_nip', $record['petugas_nip'] ?? ($defaultCfgPetugasMeta['nip'] ?? ''));

$configuredPimpinanIds = $setting['pimpinan_ids'] ?? [];
$configuredPetugasIds = $setting['petugas_ids'] ?? [];
$pernyataanText = (string) ($setting['pernyataan_tanggung_jawab'] ?? ArkabPinjamArsipHelper::DEFAULT_PERNYATAAN_TANGGUNG_JAWAB);

$hasSavedPeminjamTtd = !empty($record['peminjam_ttd']);

$rowItems = !empty($items) ? $items : [
    ['kode_arsip' => '', 'judul_arsip' => '', 'tahun_kurun' => '', 'jumlah' => '', 'keterangan_kondisi' => ''],
    ['kode_arsip' => '', 'judul_arsip' => '', 'tahun_kurun' => '', 'jumlah' => '', 'keterangan_kondisi' => ''],
    ['kode_arsip' => '', 'judul_arsip' => '', 'tahun_kurun' => '', 'jumlah' => '', 'keterangan_kondisi' => ''],
];
?>

<style>
  .pa-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    margin-bottom: 14px;
  }
  .pa-card-header {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 10px 16px;
    border-radius: 12px 12px 0 0;
    font-weight: 700;
    color: #0f172a;
    font-size: 0.9rem;
  }
  .pa-sig-pad {
    border: 1px dashed #64748b;
    border-radius: 8px;
    background: #ffffff;
    height: 150px;
    position: relative;
  }
  .pa-sig-pad canvas {
    width: 100%;
    height: 150px;
    display: block;
    cursor: crosshair;
    touch-action: none;
  }
</style>

<section class="content pt-2 pb-4">
  <div class="container-fluid" style="max-width: 1040px;">

    <?php if (session()->getFlashdata('error')) : ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle mr-1"></i> <?= esc(session()->getFlashdata('error')); ?>
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
      </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
      <div>
        <h5 class="font-weight-bold mb-0 text-dark">
          <i class="fas fa-file-signature text-teal mr-1"></i>
          <?= $isEdit ? 'Edit Formulir Peminjaman Arsip' : 'Formulir Peminjaman Arsip'; ?>
        </h5>
        <small class="text-muted">Tata Naskah Dinas — Balai Kekarantinaan Kesehatan Kelas I Bandung</small>
      </div>
      <a href="/tata_naskah_dinas/pinjam_arsip" class="btn btn-light border btn-sm font-weight-bold">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar
      </a>
    </div>

    <form id="formPinjamArsip" action="<?= $isEdit ? '/tata_naskah_dinas/pinjam_arsip/update/' . (int) $record['id_pinjam_arsip'] : '/tata_naskah_dinas/pinjam_arsip/store'; ?>" method="post">

      <!-- HEADER REGISTRASI -->
      <div class="pa-card">
        <div class="pa-card-header d-flex flex-wrap justify-content-between align-items-center">
          <span><i class="fas fa-hashtag text-teal mr-1"></i> Registrasi Formulir Peminjaman Arsip</span>
          <span class="badge badge-info px-2 py-1"><?= esc($previewNomorReg); ?></span>
        </div>
        <div class="card-body py-3">
          <div class="form-row">
            <div class="col-md-4 mb-2 mb-md-0">
              <label class="small font-weight-bold mb-1">Tanggal Pengajuan <span class="text-danger">*</span></label>
              <input type="date" name="tanggal_pengajuan" id="tanggal_pengajuan" class="form-control form-control-sm" required value="<?= esc($tanggalPengajuanVal); ?>">
            </div>
            <div class="col-md-5 mb-2 mb-md-0">
              <label class="small font-weight-bold mb-1">Nomor Registrasi</label>
              <input type="text" class="form-control form-control-sm bg-light font-weight-bold" value="<?= esc($previewNomorReg); ?>" readonly>
              <small class="text-muted">Nomor registrasi diurutkan otomatis oleh sistem.</small>
            </div>
            <div class="col-md-3">
              <label class="small font-weight-bold mb-1">Batas Waktu Peminjaman (Hari) <span class="text-danger">*</span></label>
              <div class="input-group input-group-sm">
                <input type="number" name="batas_waktu_hari" min="1" max="<?= (int) $maxBatasHari; ?>" class="form-control" required value="<?= (int) $batasWaktuVal; ?>">
                <div class="input-group-append"><span class="input-group-text">Hari</span></div>
              </div>
              <small class="text-muted">Maksimal <?= (int) $maxBatasHari; ?> hari</small>
            </div>
          </div>
        </div>
      </div>

      <!-- A. IDENTITAS PEMINJAM -->
      <div class="pa-card">
        <div class="pa-card-header">A. IDENTITAS PEMINJAM</div>
        <div class="card-body py-3">
          <div class="form-group mb-2">
            <label class="small font-weight-bold mb-1">Pilih Pegawai dari DUK <span class="font-weight-normal text-muted">(opsional — otomatis mengisi Nama, NIP, Jabatan, Unit Kerja)</span></label>
            <select name="id_pegawai_peminjam" id="id_pegawai_peminjam" class="form-control form-control-sm select2bs4" style="width: 100%;">
              <option value="0">-- Isi Manual / Pilih Pegawai BKK Bandung --</option>
              <?php foreach ($pegawaiList as $p) : ?>
                <option value="<?= (int) $p['id_data_pegawai']; ?>" <?= $defaultPegPeminjamId === (int) $p['id_data_pegawai'] ? 'selected' : ''; ?>>
                  <?= esc($p['nama']); ?><?= !empty($p['nip']) ? ' (' . esc($p['nip']) . ')' : ''; ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <div class="col-md-6 mb-2">
              <label class="small font-weight-bold mb-1">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" name="nama_peminjam" id="nama_peminjam" class="form-control form-control-sm" required value="<?= esc($namaPeminjamVal); ?>" placeholder="Nama lengkap peminjam...">
            </div>
            <div class="col-md-6 mb-2">
              <label class="small font-weight-bold mb-1">NIP</label>
              <input type="text" name="nip_peminjam" id="nip_peminjam" class="form-control form-control-sm" value="<?= esc($nipPeminjamVal); ?>" placeholder="NIP / ID peminjam...">
            </div>
            <div class="col-md-6 mb-2">
              <label class="small font-weight-bold mb-1">Jabatan / Pangkat</label>
              <input type="text" name="jabatan_pangkat" id="jabatan_pangkat" class="form-control form-control-sm" value="<?= esc($jabatanPangkatVal); ?>" placeholder="Contoh: Arsiparis / Penata Muda Tk.I">
            </div>
            <div class="col-md-6 mb-2">
              <label class="small font-weight-bold mb-1">Unit Kerja</label>
              <input type="text" name="unit_kerja" id="unit_kerja" class="form-control form-control-sm" value="<?= esc($unitKerjaVal); ?>" placeholder="Substansi / Wilayah Kerja / Instansi...">
            </div>
          </div>

          <div class="form-group mb-2">
            <label class="small font-weight-bold mb-1">Tujuan Peminjaman <span class="text-danger">*</span></label>
            <div class="d-flex flex-wrap align-items-center" style="gap: 16px;">
              <?php foreach (ArkabPinjamArsipHelper::TUJUAN_OPTIONS as $tIdx => $tOpt) : ?>
                <div class="custom-control custom-radio">
                  <input class="custom-control-input tujuan-radio" type="radio" id="tujuan_<?= $tIdx; ?>" name="tujuan_peminjaman" value="<?= esc($tOpt); ?>" <?= $tujuanVal === $tOpt ? 'checked' : ''; ?>>
                  <label for="tujuan_<?= $tIdx; ?>" class="custom-control-label small"><?= esc($tOpt); ?></label>
                </div>
              <?php endforeach; ?>
              <input type="text" name="tujuan_lainnya" id="tujuan_lainnya" class="form-control form-control-sm"
                style="max-width: 260px; <?= $tujuanVal === 'Lainnya' ? '' : 'display:none;'; ?>"
                value="<?= esc($tujuanLainnyaVal); ?>" placeholder="Sebutkan tujuan lainnya...">
            </div>
          </div>

          <div class="form-group mb-0">
            <label class="small font-weight-bold mb-1">Uraian Keperluan</label>
            <textarea name="uraian_keperluan" rows="2" class="form-control form-control-sm" placeholder="Jelaskan keperluan peminjaman arsip..."><?= esc($uraianVal); ?></textarea>
          </div>
        </div>
      </div>

      <!-- B. JENIS / BENTUK ARSIP -->
      <div class="pa-card">
        <div class="pa-card-header">B. JENIS / BENTUK ARSIP YANG DIPINJAM <span class="text-danger">*</span></div>
        <div class="card-body py-3">
          <div class="row">
            <?php foreach (ArkabPinjamArsipHelper::JENIS_ARSIP_OPTIONS as $jIdx => $jOpt) : ?>
              <div class="col-md-6 mb-2">
                <div class="custom-control custom-checkbox">
                  <input type="checkbox" class="custom-control-input jenis-arsip-chk" id="jenis_<?= $jIdx; ?>" name="jenis_arsip[]" value="<?= esc($jOpt); ?>" <?= in_array($jOpt, $selectedJenis, true) ? 'checked' : ''; ?>>
                  <label class="custom-control-label small font-weight-bold text-dark" for="jenis_<?= $jIdx; ?>"><?= esc($jOpt); ?></label>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- C. RINCIAN ARSIP YANG DIPINJAM -->
      <div class="pa-card">
        <div class="pa-card-header d-flex justify-content-between align-items-center">
          <span>C. RINCIAN ARSIP YANG DIPINJAM <span class="text-danger">*</span></span>
          <button type="button" class="btn btn-outline-primary btn-xs font-weight-bold" id="btnAddArsipRow">
            <i class="fas fa-plus mr-1"></i> Tambah Baris Arsip
          </button>
        </div>
        <div class="card-body p-2">
          <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" id="tableRincianArsip">
              <thead class="thead-light text-center">
                <tr>
                  <th width="4%">No.</th>
                  <th width="16%">Kode / No. Arsip</th>
                  <th width="34%">Judul / Uraian Informasi Arsip</th>
                  <th width="14%">Tahun / Kurun</th>
                  <th width="11%">Jumlah</th>
                  <th width="16%">Keterangan / Kondisi</th>
                  <th width="5%"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rowItems as $rIdx => $it) : ?>
                  <tr class="arsip-item-row">
                    <td class="text-center align-middle row-num"><?= $rIdx + 1; ?></td>
                    <td><input type="text" name="items[<?= $rIdx; ?>][kode_arsip]" class="form-control form-control-sm" value="<?= esc($it['kode_arsip'] ?? ''); ?>" placeholder="Kode klasifikasi..."></td>
                    <td><input type="text" name="items[<?= $rIdx; ?>][judul_arsip]" class="form-control form-control-sm" value="<?= esc($it['judul_arsip'] ?? ''); ?>" placeholder="Judul / uraian informasi arsip..."></td>
                    <td><input type="text" name="items[<?= $rIdx; ?>][tahun_kurun]" class="form-control form-control-sm" value="<?= esc($it['tahun_kurun'] ?? ''); ?>" placeholder="2024 / 2022-2025"></td>
                    <td><input type="text" name="items[<?= $rIdx; ?>][jumlah]" class="form-control form-control-sm" value="<?= esc($it['jumlah'] ?? ''); ?>" placeholder="1 Berkas"></td>
                    <td><input type="text" name="items[<?= $rIdx; ?>][keterangan_kondisi]" class="form-control form-control-sm" value="<?= esc($it['keterangan_kondisi'] ?? ''); ?>" placeholder="Baik / Asli"></td>
                    <td class="text-center align-middle">
                      <button type="button" class="btn btn-outline-danger btn-xs btn-del-arsip-row" title="Hapus baris"><i class="fas fa-times"></i></button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- D. PERNYATAAN TANGGUNG JAWAB & PENGESAHAN (TTD CURSOR) -->
      <div class="pa-card">
        <div class="pa-card-header">D. PERNYATAAN TANGGUNG JAWAB &amp; PENGESAHAN</div>
        <div class="card-body py-3">
          <div class="alert alert-light border small text-dark mb-3">
            <i class="fas fa-shield-alt text-teal mr-1"></i>
            <strong>Pernyataan:</strong> <?= esc($pernyataanText); ?>
          </div>

          <div class="row mb-3">
            <div class="col-md-6 mb-2 mb-md-0">
              <div class="p-2 border rounded bg-light h-100">
                <div class="small font-weight-bold text-dark mb-2">Menyetujui — Pimpinan Unit Kearsipan / Atasan <span class="text-muted font-weight-normal">(opsional di awal)</span></div>
                <select name="id_pegawai_pimpinan" id="id_pegawai_pimpinan" class="form-control form-control-sm select2bs4 mb-2" style="width: 100%;">
                  <option value="0">-- Pilih Pimpinan / Atasan (DUK) --</option>
                  <?php foreach ($pegawaiList as $p) :
                    $pidOpt = (int) $p['id_data_pegawai'];
                    if (!empty($configuredPimpinanIds) && !in_array($pidOpt, $configuredPimpinanIds, true) && $pidOpt !== $idPimpinanVal) {
                        continue;
                    }
                  ?>
                    <option value="<?= $pidOpt; ?>" <?= $idPimpinanVal === $pidOpt ? 'selected' : ''; ?>>
                      <?= esc($p['nama']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <div class="form-row">
                  <div class="col-7"><input type="text" name="pimpinan_nama" id="pimpinan_nama" class="form-control form-control-sm" value="<?= esc($pimpinanNamaVal); ?>" placeholder="Nama Pimpinan..."></div>
                  <div class="col-5"><input type="text" name="pimpinan_nip" id="pimpinan_nip" class="form-control form-control-sm" value="<?= esc($pimpinanNipVal); ?>" placeholder="NIP..."></div>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="p-2 border rounded bg-light h-100">
                <div class="small font-weight-bold text-dark mb-2">Petugas Layanan / Arsiparis <span class="text-muted font-weight-normal">(opsional di awal)</span></div>
                <select name="id_pegawai_petugas" id="id_pegawai_petugas" class="form-control form-control-sm select2bs4 mb-2" style="width: 100%;">
                  <option value="0">-- Pilih Petugas Arsip (DUK) --</option>
                  <?php foreach ($pegawaiList as $p) :
                    $pidOpt = (int) $p['id_data_pegawai'];
                    if (!empty($configuredPetugasIds) && !in_array($pidOpt, $configuredPetugasIds, true) && $pidOpt !== $idPetugasVal) {
                        continue;
                    }
                  ?>
                    <option value="<?= $pidOpt; ?>" <?= $idPetugasVal === $pidOpt ? 'selected' : ''; ?>>
                      <?= esc($p['nama']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <div class="form-row">
                  <div class="col-7"><input type="text" name="petugas_nama" id="petugas_nama" class="form-control form-control-sm" value="<?= esc($petugasNamaVal); ?>" placeholder="Nama Petugas / Arsiparis..."></div>
                  <div class="col-5"><input type="text" name="petugas_nip" id="petugas_nip" class="form-control form-control-sm" value="<?= esc($petugasNipVal); ?>" placeholder="NIP..."></div>
                </div>
              </div>
            </div>
          </div>

          <div class="row align-items-start">
            <div class="col-md-7">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="small font-weight-bold mb-0">
                  Tanda Tangan Cursor — Peminjam / Pemohon <span class="text-danger">*</span>
                  <span class="text-muted font-weight-normal">(goreskan dengan mouse / layar sentuh)</span>
                </label>
                <button type="button" class="btn btn-outline-secondary btn-xs" id="btnClearFormTtd">
                  <i class="fas fa-eraser mr-1"></i> Bersihkan
                </button>
              </div>
              <div class="pa-sig-pad">
                <canvas id="canvasPeminjamTtd"></canvas>
              </div>
              <input type="hidden" name="peminjam_ttd" id="peminjam_ttd" value="">
              <input type="hidden" name="hapus_peminjam_ttd" id="hapus_peminjam_ttd" value="0">
            </div>
            <div class="col-md-5 mt-2 mt-md-0">
              <?php if ($hasSavedPeminjamTtd) : ?>
                <div class="p-2 border rounded bg-light mb-2">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <small class="font-weight-bold text-success">TTD Peminjam Tersimpan</small>
                    <button type="button" class="btn btn-outline-danger btn-xs" id="btnHapusSavedTtd"><i class="fas fa-trash"></i></button>
                  </div>
                  <img src="<?= esc($record['peminjam_ttd'], 'attr'); ?>" alt="TTD Tersimpan" id="savedTtdImg" style="max-height: 75px; max-width: 100%; background:#fff; border:1px solid #cbd5e1; padding:3px;">
                </div>
              <?php endif; ?>
              <div class="small text-muted">
                Tanda tangan <strong>Pimpinan Unit Kearsipan</strong>, <strong>Petugas Arsiparis</strong>, serta <strong>Catatan &amp; TTD Pengembalian (Bagian E)</strong> dapat dibubuhkan langsung dengan cursor pada halaman Formulir/Detail maupun dari kolom Aksi di daftar.
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-end mb-4" style="gap: 8px;">
        <a href="/tata_naskah_dinas/pinjam_arsip" class="btn btn-secondary btn-sm">Batal</a>
        <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-4" id="btnSubmitPinjamArsip">
          <i class="fas fa-save mr-1"></i> <?= $isEdit ? 'Simpan Perubahan Formulir' : 'Simpan Formulir Peminjaman Arsip'; ?>
        </button>
      </div>

    </form>
  </div>
</section>

<?= $this->include('abs/bast/_signature_pad_script'); ?>
<script>
$(function() {
  var pegawaiMap = <?= json_encode($pegawaiJsonMap, JSON_UNESCAPED_UNICODE); ?>;
  var hasSavedTtd = <?= $hasSavedPeminjamTtd ? 'true' : 'false'; ?>;
  var isEditMode = <?= $isEdit ? 'true' : 'false'; ?>;

  if ($.fn.select2) {
    $('.select2bs4').select2({ theme: 'bootstrap4' });
  }

  $('#id_pegawai_peminjam').on('change', function() {
    var meta = pegawaiMap[$(this).val()];
    if (!meta) return;
    $('#nama_peminjam').val(meta.nama || '');
    $('#nip_peminjam').val(meta.nip || '');
    $('#jabatan_pangkat').val(meta.jabatan || '');
    $('#unit_kerja').val(meta.unit || '');
  });

  $('#id_pegawai_pimpinan').on('change', function() {
    var meta = pegawaiMap[$(this).val()];
    if (meta) {
      $('#pimpinan_nama').val(meta.nama || '');
      $('#pimpinan_nip').val(meta.nip || '');
    }
  });

  $('#id_pegawai_petugas').on('change', function() {
    var meta = pegawaiMap[$(this).val()];
    if (meta) {
      $('#petugas_nama').val(meta.nama || '');
      $('#petugas_nip').val(meta.nip || '');
    }
  });

  $('.tujuan-radio').on('change', function() {
    if ($('input[name="tujuan_peminjaman"]:checked').val() === 'Lainnya') {
      $('#tujuan_lainnya').show().focus();
    } else {
      $('#tujuan_lainnya').hide().val('');
    }
  });

  function renumberRows() {
    $('#tableRincianArsip tbody .arsip-item-row').each(function(idx) {
      $(this).find('.row-num').text(idx + 1);
      $(this).find('input').each(function() {
        var nm = $(this).attr('name') || '';
        $(this).attr('name', nm.replace(/items\[\d+\]/, 'items[' + idx + ']'));
      });
    });
  }

  $('#btnAddArsipRow').on('click', function() {
    var idx = $('#tableRincianArsip tbody .arsip-item-row').length;
    var rowHtml = '<tr class="arsip-item-row">' +
      '<td class="text-center align-middle row-num">' + (idx + 1) + '</td>' +
      '<td><input type="text" name="items[' + idx + '][kode_arsip]" class="form-control form-control-sm" placeholder="Kode klasifikasi..."></td>' +
      '<td><input type="text" name="items[' + idx + '][judul_arsip]" class="form-control form-control-sm" placeholder="Judul / uraian informasi arsip..."></td>' +
      '<td><input type="text" name="items[' + idx + '][tahun_kurun]" class="form-control form-control-sm" placeholder="2024 / 2022-2025"></td>' +
      '<td><input type="text" name="items[' + idx + '][jumlah]" class="form-control form-control-sm" placeholder="1 Berkas"></td>' +
      '<td><input type="text" name="items[' + idx + '][keterangan_kondisi]" class="form-control form-control-sm" placeholder="Baik / Asli"></td>' +
      '<td class="text-center align-middle"><button type="button" class="btn btn-outline-danger btn-xs btn-del-arsip-row" title="Hapus baris"><i class="fas fa-times"></i></button></td>' +
      '</tr>';
    $('#tableRincianArsip tbody').append(rowHtml);
  });

  $(document).on('click', '.btn-del-arsip-row', function() {
    if ($('#tableRincianArsip tbody .arsip-item-row').length <= 1) {
      $(this).closest('tr').find('input').val('');
      return;
    }
    $(this).closest('tr').remove();
    renumberRows();
  });

  var peminjamPad = window.createBastSignaturePad(document.getElementById('canvasPeminjamTtd'), {
    penColor: '#0f172a',
    lineWidth: 2.2,
    hiddenInput: document.getElementById('peminjam_ttd'),
    onChange: function(hasInk) {
      if (hasInk) $('#hapus_peminjam_ttd').val('0');
    }
  });

  $('#btnClearFormTtd').on('click', function() {
    if (peminjamPad) peminjamPad.clear();
  });

  $('#btnHapusSavedTtd').on('click', function() {
    hasSavedTtd = false;
    $('#hapus_peminjam_ttd').val('1');
    $('#savedTtdImg').closest('div.p-2').remove();
  });

  $('#formPinjamArsip').on('submit', function(e) {
    e.preventDefault();

    if ($('.jenis-arsip-chk:checked').length === 0) {
      Swal.fire('Jenis Arsip Belum Dipilih', 'Pilih minimal satu jenis/bentuk arsip yang dipinjam.', 'warning');
      return;
    }

    var hasAnyItem = false;
    $('#tableRincianArsip tbody .arsip-item-row').each(function() {
      var filled = $(this).find('input').filter(function() {
        return $.trim($(this).val() || '') !== '';
      }).length > 0;
      if (filled) hasAnyItem = true;
    });
    if (!hasAnyItem) {
      Swal.fire('Rincian Arsip Kosong', 'Isi minimal satu baris rincian arsip yang dipinjam.', 'warning');
      return;
    }

    var hasDrawn = !!(peminjamPad && !peminjamPad.isEmpty());
    var hasValidTtd = hasDrawn || (hasSavedTtd && $('#hapus_peminjam_ttd').val() !== '1');
    if (!isEditMode && !hasValidTtd) {
      Swal.fire('Tanda Tangan Belum Diisi', 'Silakan bubuhkan tanda tangan cursor Peminjam / Pemohon terlebih dahulu.', 'warning');
      return;
    }

    var $btn = $('#btnSubmitPinjamArsip').prop('disabled', true);
    $.post($(this).attr('action'), $(this).serialize(), function(res) {
      if (res && res.success) {
        Swal.fire({
          icon: 'success',
          title: 'Berhasil',
          text: res.message,
          timer: 1300,
          showConfirmButton: false
        }).then(function() {
          window.location.href = res.redirect_url;
        });
      } else {
        $btn.prop('disabled', false);
        Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan formulir.', 'error');
      }
    }, 'json').fail(function(xhr) {
      $btn.prop('disabled', false);
      Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan saat menyimpan.', 'error');
    });
  });
});
</script>

<?= $this->endSection(); ?>
