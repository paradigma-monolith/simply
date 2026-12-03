<?= $this->extend('layouts/adminLTE-3.2.0'); ?>
<?= $this->section('content'); ?>

<?php
use App\Libraries\ArkabPinjamArsipHelper;

$rows = $rows ?? [];
$summary = $summary ?? ['total' => 0, 'diajukan' => 0, 'dipinjam' => 0, 'dikembalikan' => 0];
$statusFilter = (string) ($statusFilter ?? '');
$itemCounts = $itemCounts ?? [];
$itemPreviewMap = $itemPreviewMap ?? [];

$statusBadgeMap = [
    ArkabPinjamArsipHelper::STATUS_DIAJUKAN     => 'badge-primary',
    ArkabPinjamArsipHelper::STATUS_DIPINJAM     => 'badge-warning',
    ArkabPinjamArsipHelper::STATUS_DIKEMBALIKAN => 'badge-success',
];
?>

<style>
  .pa-hero {
    background: linear-gradient(135deg, #0f766e 0%, #0d9488 55%, #0284c7 100%);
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
    text-decoration: none !important;
    color: #0f172a;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    height: 100%;
  }
  .pa-kpi:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08);
    color: #0f172a;
  }
  .pa-kpi.is-active {
    background: #f0fdfa;
    border-color: #0d9488;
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
  #modalListPinjamSigCanvas {
    width: 100%;
    height: 195px;
    display: block;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    cursor: crosshair;
    touch-action: none;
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
          <i class="fas fa-folder-open mr-2"></i>Peminjaman Arsip — Tata Naskah Dinas
        </h4>
        <div class="small" style="opacity: 0.92;">
          Formulir peminjaman arsip digital bernomor registrasi otomatis, pengesahan tanda tangan cursor, dan catatan pengembalian.
        </div>
      </div>
      <div>
        <a href="/tata_naskah_dinas/pinjam_arsip/create" class="btn btn-light btn-sm font-weight-bold text-teal px-3">
          <i class="fas fa-plus-circle mr-1"></i> Buat Peminjaman Arsip
        </a>
      </div>
    </div>

    <div class="row mb-3">
      <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
        <a href="/tata_naskah_dinas/pinjam_arsip" class="pa-kpi <?= $statusFilter === '' ? 'is-active' : ''; ?>" style="--accent:#0284c7;">
          <div>
            <div class="pa-kpi-label">Total Pengajuan</div>
            <div class="pa-kpi-val"><?= (int) $summary['total']; ?></div>
          </div>
          <i class="fas fa-archive fa-lg text-info"></i>
        </a>
      </div>
      <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
        <a href="/tata_naskah_dinas/pinjam_arsip?status=Diajukan" class="pa-kpi <?= $statusFilter === 'Diajukan' ? 'is-active' : ''; ?>" style="--accent:#2563eb;">
          <div>
            <div class="pa-kpi-label">Diajukan</div>
            <div class="pa-kpi-val"><?= (int) $summary['diajukan']; ?></div>
          </div>
          <i class="fas fa-paper-plane fa-lg text-primary"></i>
        </a>
      </div>
      <div class="col-md-3 col-sm-6 mb-2 mb-sm-0">
        <a href="/tata_naskah_dinas/pinjam_arsip?status=Dipinjam" class="pa-kpi <?= $statusFilter === 'Dipinjam' ? 'is-active' : ''; ?>" style="--accent:#d97706;">
          <div>
            <div class="pa-kpi-label">Sedang Dipinjam</div>
            <div class="pa-kpi-val"><?= (int) $summary['dipinjam']; ?></div>
          </div>
          <i class="fas fa-book-reader fa-lg text-warning"></i>
        </a>
      </div>
      <div class="col-md-3 col-sm-6">
        <a href="/tata_naskah_dinas/pinjam_arsip?status=Dikembalikan" class="pa-kpi <?= $statusFilter === 'Dikembalikan' ? 'is-active' : ''; ?>" style="--accent:#16a34a;">
          <div>
            <div class="pa-kpi-label">Dikembalikan</div>
            <div class="pa-kpi-val"><?= (int) $summary['dikembalikan']; ?></div>
          </div>
          <i class="fas fa-check-double fa-lg text-success"></i>
        </a>
      </div>
    </div>

    <div class="card shadow-sm" style="border-radius: 12px;">
      <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
        <h3 class="card-title float-none mb-0 font-weight-bold text-dark">
          <i class="fas fa-list mr-1 text-teal"></i> Daftar Peminjaman Arsip
        </h3>
        <div class="btn-group btn-group-sm">
          <?php foreach (['' => 'Semua', 'Diajukan' => 'Diajukan', 'Dipinjam' => 'Dipinjam', 'Dikembalikan' => 'Dikembalikan'] as $stVal => $stLbl) : ?>
            <a href="<?= $stVal === '' ? '/tata_naskah_dinas/pinjam_arsip' : '/tata_naskah_dinas/pinjam_arsip?status=' . urlencode($stVal); ?>"
               class="btn <?= $statusFilter === $stVal ? 'btn-primary' : 'btn-outline-secondary'; ?>">
              <?= esc($stLbl); ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="card-body">
        <div class="table-responsive">
          <table id="tablePinjamArsip" class="table table-bordered table-hover w-100">
            <thead class="thead-light">
              <tr class="text-center">
                <th width="4%">No</th>
                <th width="16%">No. Registrasi &amp; Tanggal</th>
                <th width="18%">Peminjam</th>
                <th width="16%">Tujuan &amp; Jenis Arsip</th>
                <th>Rincian Arsip</th>
                <th width="11%">Status &amp; TTD</th>
                <th width="14%">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = 1; foreach ($rows as $r) :
                $pid = (int) $r['id_pinjam_arsip'];
                $st = (string) ($r['status_peminjaman'] ?? 'Diajukan');
                $badgeCls = $statusBadgeMap[$st] ?? 'badge-secondary';
                $jenisList = ArkabPinjamArsipHelper::normalizeJenisArsip($r['jenis_arsip'] ?? '');
                $cntItems = (int) ($itemCounts[$pid] ?? 0);
                $prevItem = $itemPreviewMap[$pid] ?? null;
                $ttdCount = (int) (!empty($r['peminjam_ttd']))
                    + (int) (!empty($r['petugas_ttd']))
                    + (int) (!empty($r['pimpinan_ttd']));
              ?>
                <tr>
                  <td class="text-center align-middle"><?= $no++; ?></td>
                  <td class="align-middle">
                    <a href="/tata_naskah_dinas/pinjam_arsip/detail/<?= $pid; ?>" class="font-weight-bold text-primary d-block">
                      <?= esc($r['nomor_registrasi'] ?? '-'); ?>
                    </a>
                    <small class="text-muted d-block">
                      <i class="far fa-calendar-alt mr-1"></i><?= !empty($r['tanggal_pengajuan']) ? esc(mediumdate_indo($r['tanggal_pengajuan'])) : '-'; ?>
                    </small>
                    <small class="text-muted">Batas: <strong><?= (int) ($r['batas_waktu_hari'] ?? 7); ?> Hari</strong></small>
                  </td>
                  <td class="align-middle">
                    <div class="font-weight-bold text-dark"><?= esc($r['nama_peminjam'] ?? '-'); ?></div>
                    <?php if (!empty($r['nip_peminjam'])) : ?>
                      <small class="text-muted d-block">NIP. <?= esc($r['nip_peminjam']); ?></small>
                    <?php endif; ?>
                    <?php if (!empty($r['unit_kerja'])) : ?>
                      <small class="text-info d-block"><?= esc($r['unit_kerja']); ?></small>
                    <?php endif; ?>
                  </td>
                  <td class="align-middle">
                    <span class="badge badge-light border text-dark mb-1">
                      <?= esc($r['tujuan_peminjaman'] ?? '-'); ?>
                      <?= ($r['tujuan_peminjaman'] === 'Lainnya' && !empty($r['tujuan_lainnya'])) ? ': ' . esc($r['tujuan_lainnya']) : ''; ?>
                    </span>
                    <div class="small text-muted" style="line-height: 1.25;">
                      <?= !empty($jenisList) ? esc(implode(', ', $jenisList)) : '-'; ?>
                    </div>
                  </td>
                  <td class="align-middle">
                    <?php if ($prevItem) : ?>
                      <div class="font-weight-bold text-dark small"><?= esc($prevItem['judul_arsip']); ?></div>
                      <?php if (!empty($prevItem['kode_arsip'])) : ?>
                        <small class="text-muted d-block">Kode: <?= esc($prevItem['kode_arsip']); ?></small>
                      <?php endif; ?>
                    <?php else : ?>
                      <span class="text-muted small">-</span>
                    <?php endif; ?>
                    <span class="badge badge-secondary mt-1"><?= $cntItems; ?> arsip</span>
                  </td>
                  <td class="text-center align-middle">
                    <span class="badge <?= $badgeCls; ?> d-inline-block mb-1"><?= esc($st); ?></span>
                    <div class="small text-muted">TTD Pengesahan: <strong><?= $ttdCount; ?>/3</strong></div>
                  </td>
                  <td class="text-center align-middle text-nowrap">
                    <a href="/tata_naskah_dinas/pinjam_arsip/detail/<?= $pid; ?>" class="btn btn-info btn-xs" title="Lihat Formulir &amp; Pengesahan">
                      <i class="fas fa-eye"></i>
                    </a>
                    <button type="button" class="btn btn-secondary btn-xs btn-open-ttd-modal"
                      data-id="<?= $pid; ?>"
                      data-nomor="<?= esc($r['nomor_registrasi'] ?? ''); ?>"
                      title="Tanda Tangan Cursor">
                      <i class="fas fa-signature"></i>
                    </button>
                    <a href="/tata_naskah_dinas/pinjam_arsip/edit/<?= $pid; ?>" class="btn btn-warning btn-xs" title="Edit Formulir">
                      <i class="fas fa-edit"></i>
                    </a>
                    <a href="/tata_naskah_dinas/pinjam_arsip/pdf/<?= $pid; ?>" target="_blank" class="btn btn-danger btn-xs" title="Cetak PDF">
                      <i class="fas fa-file-pdf"></i>
                    </a>
                    <form action="/tata_naskah_dinas/pinjam_arsip/delete/<?= $pid; ?>" method="post" class="d-inline"
                          onsubmit="return confirm('Hapus data peminjaman arsip <?= esc($r['nomor_registrasi'] ?? '', 'js'); ?>?');">
                      <button type="submit" class="btn btn-outline-danger btn-xs" title="Hapus">
                        <i class="fas fa-trash"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Modal Tanda Tangan Cursor Multi-Pihak -->
<div class="modal fade" id="modalListPinjamSig" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-teal text-white py-2">
        <h5 class="modal-title font-weight-bold" style="font-size: 1rem;">
          <i class="fas fa-signature mr-1"></i> Tanda Tangan Cursor — <span id="modalSigNomor"></span>
        </h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="modalSigId" value="">
        <div class="row">
          <div class="col-md-5 mb-2 mb-md-0">
            <label class="small font-weight-bold text-uppercase text-muted">Pilih Penanda Tangan</label>
            <div class="list-group" id="modalSigRoleList"></div>
          </div>
          <div class="col-md-7">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <strong class="small text-dark" id="modalSigActiveLabel">Pilih pihak di kiri</strong>
              <button type="button" class="btn btn-outline-secondary btn-xs" id="btnClearListSig">
                <i class="fas fa-eraser mr-1"></i> Bersihkan
              </button>
            </div>
            <div class="small text-muted mb-2" id="modalSigActiveName"></div>
            <canvas id="modalListPinjamSigCanvas"></canvas>
            <div class="d-flex justify-content-between align-items-center mt-2">
              <button type="button" class="btn btn-outline-danger btn-sm" id="btnDeleteListSig">
                <i class="fas fa-trash-alt mr-1"></i> Hapus TTD Pihak Ini
              </button>
              <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btnSaveListSig">
                <i class="fas fa-save mr-1"></i> Simpan Tanda Tangan
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->include('abs/bast/_signature_pad_script'); ?>
<script>
$(function() {
  if ($.fn.DataTable) {
    $('#tablePinjamArsip').DataTable({
      responsive: true,
      autoWidth: false,
      pageLength: 25,
      order: [],
      language: {
        search: 'Cari:',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
        emptyTable: 'Belum ada pengajuan peminjaman arsip.',
        paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
      }
    });
  }

  var activeRecordId = 0;
  var activeRole = 'peminjam';
  var signersCache = {};
  var sigPad = window.createBastSignaturePad(document.getElementById('modalListPinjamSigCanvas'), {
    penColor: '#0f172a',
    lineWidth: 2.2
  });

  function renderRoleList() {
    var $list = $('#modalSigRoleList').empty();
    Object.keys(signersCache).forEach(function(roleKey) {
      var s = signersCache[roleKey];
      var signed = !!(s.signature && s.signature.length > 0);
      var activeCls = (roleKey === activeRole) ? 'active' : '';
      var badgeCls = signed ? 'badge-success' : 'badge-light border text-muted';
      var badgeTxt = signed ? 'Sudah TTD' : 'Belum';
      $list.append(
        '<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 ' + activeCls + '" data-role="' + roleKey + '">' +
          '<div class="text-left pr-2"><div class="small font-weight-bold">' + $('<div>').text(s.label).html() + '</div>' +
          '<div class="small" style="opacity:0.8;">' + $('<div>').text(s.nama || '-').html() + '</div></div>' +
          '<span class="badge ' + badgeCls + '">' + badgeTxt + '</span>' +
        '</button>'
      );
    });
  }

  function selectRole(roleKey) {
    activeRole = roleKey;
    var s = signersCache[roleKey] || {};
    $('#modalSigActiveLabel').text(s.label || roleKey);
    $('#modalSigActiveName').text('Nama: ' + (s.nama || '-'));
    renderRoleList();
    if (sigPad) {
      sigPad.resize();
      if (s.signature) {
        sigPad.loadDataUrl(s.signature);
      } else {
        sigPad.clear();
      }
    }
  }

  $(document).on('click', '.btn-open-ttd-modal', function() {
    activeRecordId = $(this).data('id');
    $('#modalSigId').val(activeRecordId);
    $('#modalSigNomor').text($(this).data('nomor') || '');
    $.getJSON('/tata_naskah_dinas/pinjam_arsip/signatures/' + activeRecordId, function(res) {
      if (!res || !res.success) {
        Swal.fire('Gagal', (res && res.message) || 'Gagal memuat data TTD.', 'error');
        return;
      }
      signersCache = res.signers || {};
      $('#modalListPinjamSig').modal('show');
    });
  });

  $('#modalListPinjamSig').on('shown.bs.modal', function() {
    selectRole(activeRole in signersCache ? activeRole : Object.keys(signersCache)[0]);
  });

  $(document).on('click', '#modalSigRoleList [data-role]', function() {
    selectRole($(this).data('role'));
  });

  $('#btnClearListSig').on('click', function() {
    if (sigPad) sigPad.clear();
  });

  function postSignature(sigValue) {
    $.post('/tata_naskah_dinas/pinjam_arsip/save_signature/' + activeRecordId, {
      role: activeRole,
      signature: sigValue
    }, function(res) {
      if (res && res.success) {
        signersCache[activeRole].signature = res.signature || '';
        renderRoleList();
        Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1100, showConfirmButton: false });
      } else {
        Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan tanda tangan.', 'error');
      }
    }, 'json').fail(function(xhr) {
      Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan.', 'error');
    });
  }

  $('#btnSaveListSig').on('click', function() {
    if (!sigPad || sigPad.isEmpty()) {
      Swal.fire('Tanda Tangan Kosong', 'Silakan goreskan tanda tangan dengan cursor terlebih dahulu.', 'warning');
      return;
    }
    postSignature(sigPad.getDataUrl());
  });

  $('#btnDeleteListSig').on('click', function() {
    if (sigPad) sigPad.clear();
    postSignature('');
  });
});
</script>

<?= $this->endSection(); ?>
