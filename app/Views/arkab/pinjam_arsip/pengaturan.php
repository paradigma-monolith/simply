<?= $this->extend('layouts/adminLTE-3.2.0'); ?>
<?= $this->section('content'); ?>

<?php
use App\Libraries\ArkabPinjamArsipHelper;

$setting = $setting ?? ArkabPinjamArsipHelper::normalizeSettingRow(null);
$users = $users ?? [];
$pegawaiList = $pegawaiList ?? [];
$stats = $stats ?? ['total' => 0, 'diajukan' => 0, 'dipinjam' => 0, 'dikembalikan' => 0, 'terlambat' => 0];
$monitoringRows = $monitoringRows ?? [];
$previewNomor = (string) ($previewNomor ?? '');
$nextUrut = (int) ($nextUrut ?? 1);
$bulanNow = (int) ($bulanNow ?? date('n'));
$tahunNow = (int) ($tahunNow ?? date('Y'));

$pengelolaIds = $setting['pengelola_ids'] ?? [];
$pimpinanIds = $setting['pimpinan_ids'] ?? [];
$petugasIds = $setting['petugas_ids'] ?? [];
$romanNow = ArkabPinjamArsipHelper::ROMAN_BULAN[$bulanNow] ?? str_pad((string) $bulanNow, 2, '0', STR_PAD_LEFT);
$urutPadNow = str_pad((string) max(1, $nextUrut), 3, '0', STR_PAD_LEFT);
?>

<style>
  .pa-hero {
    background: linear-gradient(135deg, #0f766e 0%, #0d9488 55%, #14b8a6 100%);
    color: #ffffff;
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 14px;
    box-shadow: 0 8px 22px rgba(15, 118, 110, 0.18);
  }
  .pa-kpi {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-left: 4px solid var(--accent, #0d9488);
    border-radius: 12px;
    padding: 12px 15px;
    color: #0f172a;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    height: 100%;
  }
  .pa-kpi-label {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.35px;
    color: #64748b;
  }
  .pa-kpi-val {
    font-size: 1.45rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
    margin-top: 2px;
  }
  .pa-cfg-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    margin-bottom: 16px;
  }
  .pa-cfg-header {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 11px 16px;
    border-radius: 12px 12px 0 0;
    font-weight: 700;
    color: #0f172a;
    font-size: 0.92rem;
  }
  .pa-user-grid {
    max-height: 220px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 10px;
    background: #ffffff;
  }
</style>

<section class="content pt-2 pb-4">
  <div class="container-fluid">

    <?php if (session()->getFlashdata('pesan')) : ?>
      <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle mr-1"></i> <?= esc(session()->getFlashdata('pesan')); ?>
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
      </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')) : ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle mr-1"></i> <?= esc(session()->getFlashdata('error')); ?>
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
      </div>
    <?php endif; ?>

    <div class="pa-hero d-flex flex-wrap justify-content-between align-items-center" style="gap: 12px;">
      <div>
        <h4 class="font-weight-bold mb-1">
          <i class="fas fa-cogs mr-2"></i>Pengaturan Manajemen Pinjam Arsip
        </h4>
        <div class="small" style="opacity: 0.92;">
          Kelola hak akses pengelola &amp; penanda tangan, default pejabat arsiparis, format penomoran, parameter PDF Srikandi, serta monitoring jatuh tempo.
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
        <a href="/tata_naskah_dinas/pinjam_arsip" class="btn btn-sm font-weight-bold text-white px-3" style="background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.34);">
          <i class="fas fa-arrow-left mr-1"></i> Daftar Pinjam Arsip
        </a>
        <a href="/tata_naskah_dinas/pinjam_arsip/create" class="btn btn-light btn-sm font-weight-bold text-teal px-3">
          <i class="fas fa-plus-circle mr-1"></i> Buat Peminjaman
        </a>
      </div>
    </div>

    <!-- RINGKASAN MONITORING -->
    <div class="row mb-3">
      <div class="col-lg col-sm-6 mb-2 mb-lg-0">
        <div class="pa-kpi" style="--accent:#0d9488;">
          <div>
            <div class="pa-kpi-label">Total Transaksi</div>
            <div class="pa-kpi-val"><?= (int) $stats['total']; ?></div>
          </div>
          <i class="fas fa-archive fa-lg text-teal"></i>
        </div>
      </div>
      <div class="col-lg col-sm-6 mb-2 mb-lg-0">
        <div class="pa-kpi" style="--accent:#2563eb;">
          <div>
            <div class="pa-kpi-label">Diajukan</div>
            <div class="pa-kpi-val"><?= (int) $stats['diajukan']; ?></div>
          </div>
          <i class="fas fa-paper-plane fa-lg text-primary"></i>
        </div>
      </div>
      <div class="col-lg col-sm-6 mb-2 mb-lg-0">
        <div class="pa-kpi" style="--accent:#d97706;">
          <div>
            <div class="pa-kpi-label">Sedang Dipinjam</div>
            <div class="pa-kpi-val"><?= (int) $stats['dipinjam']; ?></div>
          </div>
          <i class="fas fa-book-reader fa-lg text-warning"></i>
        </div>
      </div>
      <div class="col-lg col-sm-6 mb-2 mb-lg-0">
        <div class="pa-kpi" style="--accent:#16a34a;">
          <div>
            <div class="pa-kpi-label">Dikembalikan</div>
            <div class="pa-kpi-val"><?= (int) $stats['dikembalikan']; ?></div>
          </div>
          <i class="fas fa-check-double fa-lg text-success"></i>
        </div>
      </div>
      <div class="col-lg col-sm-6">
        <div class="pa-kpi" style="--accent:#dc2626;">
          <div>
            <div class="pa-kpi-label">Melewati Batas</div>
            <div class="pa-kpi-val text-danger"><?= (int) $stats['terlambat']; ?></div>
          </div>
          <i class="fas fa-exclamation-circle fa-lg text-danger"></i>
        </div>
      </div>
    </div>

    <form action="/tata_naskah_dinas/pinjam_arsip/pengaturan/save" method="post">
      <div class="row">

        <!-- KOLOM KIRI: PENOMORAN, BATAS WAKTU & PDF -->
        <div class="col-lg-6">
          <div class="pa-cfg-card">
            <div class="pa-cfg-header">
              <i class="fas fa-sliders-h text-teal mr-1"></i> Parameter Penomoran, Batas Waktu &amp; Formulir
            </div>
            <div class="card-body">
              <div class="form-row">
                <div class="col-md-6 mb-3">
                  <label class="small font-weight-bold mb-1">Prefix Nomor Registrasi</label>
                  <input type="text" name="prefix_nomor" id="cfgPrefixNomor" class="form-control form-control-sm" value="<?= esc($setting['prefix_nomor']); ?>" maxlength="30" required>
                  <small class="text-muted">Contoh: <code>REG-ARS</code></small>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="small font-weight-bold mb-1">Kode Unit / Satker</label>
                  <input type="text" name="kode_satker" id="cfgKodeSatker" class="form-control form-control-sm" value="<?= esc($setting['kode_satker']); ?>" maxlength="40" required>
                  <small class="text-muted">Contoh: <code>BKK-BDG</code></small>
                </div>
              </div>

              <div class="alert alert-light border py-2 px-3 small mb-3">
                <strong>Preview Nomor Berikutnya:</strong>
                <span class="badge badge-info ml-1 px-2 py-1" id="cfgPreviewNomor"><?= esc($previewNomor); ?></span>
              </div>

              <div class="form-row">
                <div class="col-md-6 mb-3">
                  <label class="small font-weight-bold mb-1">Default Batas Waktu (Hari)</label>
                  <div class="input-group input-group-sm">
                    <input type="number" name="default_batas_waktu_hari" min="1" max="365" class="form-control" value="<?= (int) $setting['default_batas_waktu_hari']; ?>" required>
                    <div class="input-group-append"><span class="input-group-text">Hari</span></div>
                  </div>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="small font-weight-bold mb-1">Maksimal Batas Waktu (Hari)</label>
                  <div class="input-group input-group-sm">
                    <input type="number" name="max_batas_waktu_hari" min="1" max="365" class="form-control" value="<?= (int) $setting['max_batas_waktu_hari']; ?>" required>
                    <div class="input-group-append"><span class="input-group-text">Hari</span></div>
                  </div>
                </div>
              </div>

              <div class="form-group mb-3">
                <label class="small font-weight-bold mb-1">Tampilan Nomor Registrasi di PDF &amp; Pratinjau</label>
                <select name="pdf_nomor_mode" class="form-control form-control-sm">
                  <option value="srikandi" <?= ($setting['pdf_nomor_mode'] ?? 'srikandi') === 'srikandi' ? 'selected' : ''; ?>>
                    Placeholder Srikandi (${nomor_naskah}) — Direkomendasikan untuk penomoran Srikandi
                  </option>
                  <option value="registrasi" <?= ($setting['pdf_nomor_mode'] ?? '') === 'registrasi' ? 'selected' : ''; ?>>
                    Nomor Registrasi Aplikasi (<?= esc($previewNomor); ?>)
                  </option>
                </select>
              </div>

              <div class="form-group mb-0">
                <label class="small font-weight-bold mb-1">Pernyataan Tanggung Jawab (Bagian D)</label>
                <textarea name="pernyataan_tanggung_jawab" rows="3" class="form-control form-control-sm" required><?= esc($setting['pernyataan_tanggung_jawab']); ?></textarea>
                <small class="text-muted">Ditampilkan pada Bagian D di Formulir, Detail, dan Cetak PDF.</small>
              </div>
            </div>
          </div>
        </div>

        <!-- KOLOM KANAN: PEJABAT DEFAULT & HAK AKSES -->
        <div class="col-lg-6">
          <div class="pa-cfg-card">
            <div class="pa-cfg-header">
              <i class="fas fa-user-shield text-teal mr-1"></i> Pejabat Penandatangan &amp; Hak Akses Manajemen
            </div>
            <div class="card-body">

              <div class="form-row">
                <div class="col-md-6 mb-3">
                  <label class="small font-weight-bold mb-1">Default Pimpinan Unit Kearsipan</label>
                  <select name="default_id_pegawai_pimpinan" class="form-control form-control-sm select2bs4" style="width: 100%;">
                    <option value="0">-- Tidak Ada Default --</option>
                    <?php foreach ($pegawaiList as $p) : ?>
                      <option value="<?= (int) $p['id_data_pegawai']; ?>" <?= (int) $setting['default_id_pegawai_pimpinan'] === (int) $p['id_data_pegawai'] ? 'selected' : ''; ?>>
                        <?= esc($p['nama']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="small font-weight-bold mb-1">Default Petugas Layanan / Arsiparis</label>
                  <select name="default_id_pegawai_petugas" class="form-control form-control-sm select2bs4" style="width: 100%;">
                    <option value="0">-- Tidak Ada Default --</option>
                    <?php foreach ($pegawaiList as $p) : ?>
                      <option value="<?= (int) $p['id_data_pegawai']; ?>" <?= (int) $setting['default_id_pegawai_petugas'] === (int) $p['id_data_pegawai'] ? 'selected' : ''; ?>>
                        <?= esc($p['nama']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="form-group mb-3">
                <label class="small font-weight-bold mb-1">
                  Daftar Pimpinan Berwenang <span class="text-muted font-weight-normal">(kosongkan untuk mengizinkan semua pegawai)</span>
                </label>
                <select name="pimpinan_pegawai_ids[]" class="form-control form-control-sm select2bs4" multiple="multiple" data-placeholder="Pilih pegawai Pimpinan / Atasan..." style="width: 100%;">
                  <?php foreach ($pegawaiList as $p) : $pidOpt = (int) $p['id_data_pegawai']; ?>
                    <option value="<?= $pidOpt; ?>" <?= in_array($pidOpt, $pimpinanIds, true) ? 'selected' : ''; ?>>
                      <?= esc($p['nama']); ?><?= !empty($p['jabatan']) ? ' — ' . esc($p['jabatan']) : ''; ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group mb-3">
                <label class="small font-weight-bold mb-1">
                  Daftar Petugas Layanan / Arsiparis Berwenang <span class="text-muted font-weight-normal">(kosongkan untuk mengizinkan semua pegawai)</span>
                </label>
                <select name="petugas_pegawai_ids[]" class="form-control form-control-sm select2bs4" multiple="multiple" data-placeholder="Pilih Petugas Layanan / Arsiparis..." style="width: 100%;">
                  <?php foreach ($pegawaiList as $p) : $pidOpt = (int) $p['id_data_pegawai']; ?>
                    <option value="<?= $pidOpt; ?>" <?= in_array($pidOpt, $petugasIds, true) ? 'selected' : ''; ?>>
                      <?= esc($p['nama']); ?><?= !empty($p['jabatan']) ? ' — ' . esc($p['jabatan']) : ''; ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <label class="small font-weight-bold mb-0">
                    Pengelola Manajemen Pinjam Arsip <span class="text-muted font-weight-normal">(Role Admin selalu memiliki akses)</span>
                  </label>
                  <input type="text" id="filterUserPengelola" class="form-control form-control-sm" style="max-width: 185px;" placeholder="Cari nama user...">
                </div>
                <div class="pa-user-grid">
                  <div class="row">
                    <?php foreach ($users as $u) :
                      $uid = (int) ($u['id_user'] ?? 0);
                      $isChecked = in_array($uid, $pengelolaIds, true);
                      $isSysAdmin = strtolower(trim((string) ($u['role'] ?? ''))) === 'admin';
                    ?>
                      <div class="col-md-6 mb-1 pa-user-item" data-search="<?= esc(strtolower((string) ($u['nama'] ?? '') . ' ' . ($u['username'] ?? ''))); ?>">
                        <div class="custom-control custom-switch">
                          <input type="checkbox"
                                 class="custom-control-input"
                                 id="pengelolaUser<?= $uid; ?>"
                                 name="pengelola_user_ids[]"
                                 value="<?= $uid; ?>"
                                 <?= ($isChecked || $isSysAdmin) ? 'checked' : ''; ?>
                                 <?= $isSysAdmin ? 'disabled' : ''; ?>>
                          <label class="custom-control-label small" for="pengelolaUser<?= $uid; ?>">
                            <?= esc($u['nama'] ?? $u['username'] ?? 'User'); ?>
                            <?php if ($isSysAdmin) : ?>
                              <span class="badge badge-danger ml-1">Admin</span>
                            <?php endif; ?>
                          </label>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>

              <div class="p-2 rounded border bg-light">
                <div class="custom-control custom-switch">
                  <input type="checkbox"
                         class="custom-control-input"
                         id="enforceRoleRestriction"
                         name="enforce_role_restriction"
                         value="1"
                         <?= !empty($setting['enforce_role_restriction']) ? 'checked' : ''; ?>>
                  <label class="custom-control-label small font-weight-bold text-dark" for="enforceRoleRestriction">
                    Ketatkan Hak Akses TTD &amp; Pengembalian Sesuai Role
                  </label>
                </div>
                <small class="text-muted d-block mt-1">
                  Jika aktif, hanya Pimpinan terdaftar yang dapat TTD Menyetujui, hanya Petugas Arsiparis terdaftar yang dapat TTD Petugas &amp; mencatat pengembalian, serta Edit/Hapus dibatasi untuk pembuat data &amp; Pengelola.
                </small>
              </div>

            </div>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-end mb-4">
        <button type="submit" class="btn btn-teal text-white font-weight-bold px-4" style="background-color: #0d9488; border-color: #0f766e;">
          <i class="fas fa-save mr-1"></i> Simpan Pengaturan Manajemen
        </button>
      </div>
    </form>

    <!-- MONITORING PEMINJAMAN AKTIF & TERLAMBAT -->
    <div class="pa-cfg-card">
      <div class="pa-cfg-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-clock text-teal mr-1"></i> Monitoring Peminjaman Berjalan &amp; Jatuh Tempo</span>
        <span class="badge badge-secondary"><?= count($monitoringRows); ?> transaksi aktif</span>
      </div>
      <div class="card-body">
        <?php if (empty($monitoringRows)) : ?>
          <div class="text-center text-muted py-3 small">
            <i class="fas fa-check-circle text-success mr-1"></i> Tidak ada peminjaman arsip yang sedang berjalan atau melewati batas waktu.
          </div>
        <?php else : ?>
          <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover mb-0">
              <thead class="thead-light">
                <tr class="text-center small">
                  <th>No. Registrasi</th>
                  <th>Peminjam</th>
                  <th>Tgl Pengajuan / Pinjam</th>
                  <th>Jatuh Tempo</th>
                  <th>Status</th>
                  <th width="14%">Tindakan</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($monitoringRows as $mr) :
                  $mid = (int) $mr['id_pinjam_arsip'];
                  $mst = (string) ($mr['status_peminjaman'] ?? 'Diajukan');
                  $dueYmd = (string) ($mr['_due_date'] ?? '');
                  $isOverdue = !empty($mr['_is_overdue']);
                ?>
                  <tr class="<?= $isOverdue ? 'table-danger' : ''; ?>">
                    <td class="align-middle font-weight-bold small">
                      <a href="/tata_naskah_dinas/pinjam_arsip/detail/<?= $mid; ?>"><?= esc($mr['nomor_registrasi'] ?? '-'); ?></a>
                    </td>
                    <td class="align-middle small">
                      <strong><?= esc($mr['nama_peminjam'] ?? '-'); ?></strong>
                      <?php if (!empty($mr['unit_kerja'])) : ?>
                        <div class="text-muted"><?= esc($mr['unit_kerja']); ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="align-middle small text-center">
                      <?= !empty($mr['tanggal_pengajuan']) ? esc(mediumdate_indo($mr['tanggal_pengajuan'])) : '-'; ?>
                      <div class="text-muted">Batas: <?= (int) ($mr['batas_waktu_hari'] ?? 7); ?> Hari</div>
                    </td>
                    <td class="align-middle small text-center">
                      <?= $dueYmd !== '' ? esc(mediumdate_indo($dueYmd)) : '-'; ?>
                      <?php if ($isOverdue) : ?>
                        <div><span class="badge badge-danger">Melewati Batas</span></div>
                      <?php endif; ?>
                    </td>
                    <td class="align-middle text-center">
                      <span class="badge <?= $mst === 'Dipinjam' ? 'badge-warning' : 'badge-primary'; ?>"><?= esc($mst); ?></span>
                    </td>
                    <td class="align-middle text-center">
                      <a href="/tata_naskah_dinas/pinjam_arsip/detail/<?= $mid; ?>" class="btn btn-info btn-xs">
                        <i class="fas fa-eye mr-1"></i> Kelola / Kembali
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</section>

<script>
$(function() {
  if ($.fn.select2) {
    $('.select2bs4').select2({ theme: 'bootstrap4' });
  }

  function refreshNomorPreview() {
    var pref = ($('#cfgPrefixNomor').val() || 'REG-ARS').toUpperCase().replace(/[^A-Z0-9_-]+/g, '-').replace(/^-+|-+$/g, '') || 'REG-ARS';
    var satker = ($('#cfgKodeSatker').val() || 'BKK-BDG').toUpperCase().replace(/[^A-Z0-9_-]+/g, '-').replace(/^-+|-+$/g, '') || 'BKK-BDG';
    $('#cfgPreviewNomor').text(pref + '/<?= esc($urutPadNow); ?>/' + satker + '/<?= esc($romanNow); ?>/<?= (int) $tahunNow; ?>');
  }

  $('#cfgPrefixNomor, #cfgKodeSatker').on('input', refreshNomorPreview);

  $('#filterUserPengelola').on('input', function() {
    var q = ($(this).val() || '').toLowerCase().trim();
    $('.pa-user-item').each(function() {
      var hay = $(this).data('search') || '';
      $(this).toggle(q === '' || hay.indexOf(q) !== -1);
    });
  });
});
</script>

<?= $this->endSection(); ?>
