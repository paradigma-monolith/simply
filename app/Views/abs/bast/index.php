<?= $this->extend('layouts/adminLTE-3.2.0'); ?>
<?= $this->section('content'); ?>

<?php
$bastList = $bastList ?? [];
$itemCounts = $itemCounts ?? [];
$itemPreviewMap = $itemPreviewMap ?? [];
$totalBast = (int) ($totalBast ?? 0);
$totalItemsBast = (int) ($totalItemsBast ?? 0);
$totalUndistributed = (int) ($totalUndistributed ?? 0);
?>

<style>
  .bast-hero {
    background: linear-gradient(135deg, #0f766e 0%, #0d9488 55%, #0284c7 100%);
    color: #ffffff;
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 14px;
    box-shadow: 0 8px 22px rgba(15, 118, 110, 0.18);
  }
  .bast-kpi {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-left: 4px solid var(--accent, #0d9488);
    border-radius: 12px;
    padding: 12px 15px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
  }
  .bast-kpi-label {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.35px;
    color: #64748b;
  }
  .bast-kpi-val {
    font-size: 1.45rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
    margin-top: 2px;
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

    <div class="bast-hero d-flex flex-wrap justify-content-between align-items-center" style="gap: 12px;">
      <div>
        <h4 class="font-weight-bold mb-1">
          <i class="fas fa-file-contract mr-2"></i>Berita Acara Serah Terima (BAST) BMN
        </h4>
        <div class="small" style="opacity: 0.92;">
          Pembuatan BAST otomatis bernomor urut, terintegrasi DUK &amp; langsung memperbarui data lokasi BMN.
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
        <button type="button" class="btn btn-outline-light btn-sm font-weight-bold px-3" data-toggle="modal" data-target="#modalExportUndistributed">
          <i class="fas fa-file-excel mr-1"></i> Export BMN Belum Terdistribusi
        </button>
        <a href="/abs/bast/create" class="btn btn-light btn-sm font-weight-bold text-teal px-3">
          <i class="fas fa-plus-circle mr-1"></i> Buat BAST Baru
        </a>
      </div>
    </div>

    <div class="row mb-3">
      <div class="col-md-4 mb-2 mb-md-0">
        <div class="bast-kpi" style="--accent: #0d9488;">
          <div class="bast-kpi-label">Total BAST Terbit</div>
          <div class="bast-kpi-val"><?= number_format($totalBast, 0, ',', '.'); ?></div>
        </div>
      </div>
      <div class="col-md-4 mb-2 mb-md-0">
        <div class="bast-kpi" style="--accent: #0284c7;">
          <div class="bast-kpi-label">Total BMN Diserahterimakan</div>
          <div class="bast-kpi-val"><?= number_format($totalItemsBast, 0, ',', '.'); ?> <small class="text-muted font-weight-normal" style="font-size:0.78rem;">item</small></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="bast-kpi" style="--accent: #d97706;">
          <div class="bast-kpi-label">BMN Belum Terdistribusi</div>
          <div class="bast-kpi-val text-warning"><?= number_format($totalUndistributed, 0, ',', '.'); ?> <small class="text-muted font-weight-normal" style="font-size:0.78rem;">item</small></div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm" style="border-radius: 12px;">
      <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
        <h6 class="font-weight-bold mb-0"><i class="fas fa-list text-teal mr-1"></i> Riwayat Berita Acara Serah Terima</h6>
        <a href="/abs/data_barang" class="btn btn-xs btn-outline-secondary">
          <i class="fas fa-boxes mr-1"></i> Lihat Daftar Inventaris BMN
        </a>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="tableBastList" class="table table-bordered table-hover table-sm w-100" style="font-size: 0.84rem;">
            <thead class="thead-light">
              <tr class="text-center">
                <th width="4%">No</th>
                <th width="16%">Nomor BAST</th>
                <th width="11%">Tanggal</th>
                <th width="18%">Pihak Pertama &amp; Kedua</th>
                <th width="17%">Jenis &amp; Contoh Barang</th>
                <th width="14%">Wilker (Keterangan)</th>
                <th width="6%">Item</th>
                <th width="14%">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = 1; foreach ($bastList as $row) :
                $bid = (int) $row['id_abs_bast'];
                $cnt = (int) ($itemCounts[$bid] ?? 0);
                $sample = $itemPreviewMap[$bid] ?? null;
                $signedCount = (int) !empty($row['pihak_kedua_ttd'])
                             + (int) !empty($row['pihak_pertama_ttd'])
                             + (int) !empty($row['kepala_balai_ttd']);
              ?>
                <tr>
                  <td class="text-center align-middle"><?= $no++; ?></td>
                  <td class="align-middle font-weight-bold text-teal"><?= esc($row['nomor_bast']); ?></td>
                  <td class="text-center align-middle text-nowrap"><?= !empty($row['tanggal_bast']) ? esc(shortdate_indo2($row['tanggal_bast'])) : '-'; ?></td>
                  <td class="align-middle">
                    <div class="small"><strong>P1:</strong> <?= esc($row['pihak_pertama_nama']); ?></div>
                    <div class="small text-muted"><strong>P2:</strong> <?= esc($row['pihak_kedua_nama']); ?></div>
                  </td>
                  <td class="align-middle">
                    <div class="font-weight-bold"><?= esc($row['jenis_barang']); ?></div>
                    <?php if ($sample) : ?>
                      <small class="text-muted"><?= esc($sample['kode_barang']); ?> — <?= esc($sample['nama_barang']); ?></small>
                    <?php endif; ?>
                  </td>
                  <td class="align-middle">
                    <span class="badge badge-info"><?= esc($row['wilker_nama']); ?></span>
                  </td>
                  <td class="text-center align-middle">
                    <span class="badge badge-light border"><?= $cnt; ?></span>
                  </td>
                  <td class="text-center align-middle text-nowrap">
                    <a href="/abs/bast/detail/<?= $bid; ?>" class="btn btn-xs btn-info" title="Lihat Detail &amp; Pratinjau"><i class="fas fa-eye"></i></a>
                    <button type="button" class="btn btn-xs <?= $signedCount === 3 ? 'btn-outline-success' : 'btn-warning'; ?> btn-open-bast-sig" data-id="<?= $bid; ?>" title="Tanda Tangan Cursor (<?= $signedCount; ?>/3)">
                      <i class="fas fa-pen-nib"></i> <span class="sig-count-text"><?= $signedCount; ?>/3</span>
                    </button>
                    <a href="/abs/bast/pdf/<?= $bid; ?>" target="_blank" class="btn btn-xs btn-primary" title="Cetak PDF"><i class="fas fa-print"></i></a>
                    <a href="/abs/bast/pdf/<?= $bid; ?>?download=1" class="btn btn-xs btn-success" title="Download PDF"><i class="fas fa-download"></i></a>
                    <form action="/abs/bast/delete/<?= $bid; ?>" method="post" class="d-inline form-delete-bast">
                      <button type="submit" class="btn btn-xs btn-danger" title="Hapus"><i class="fas fa-trash"></i></button>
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

<!-- Modal Export Excel BMN Belum Terdistribusi -->
<div class="modal fade" id="modalExportUndistributed" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-file-excel mr-1"></i> Export Excel BMN Belum Terdistribusi</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form action="/abs/export_belum_terdistribusi" method="get" target="_blank">
        <div class="modal-body">
          <div class="form-group">
            <label class="font-weight-bold small">Filter Kategori / Jenis BMN (Opsional)</label>
            <select name="id_abs_jenis" class="form-control form-control-sm">
              <option value="0">-- Semua Kategori BMN --</option>
              <?php foreach (($jenisList ?? []) as $jn) : ?>
                <option value="<?= (int) $jn['id_abs_jenis']; ?>"><?= esc($jn['jenis']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="chkOnlyNoWilker" name="no_wilker" value="1">
            <label class="custom-control-label small" for="chkOnlyNoWilker">
              Hanya yang belum memiliki Wilayah Kerja sama sekali (abaikan yang sudah ber-wilker namun berstatus Tidak Tersedia)
            </label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border btn-sm" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success btn-sm font-weight-bold">
            <i class="fas fa-download mr-1"></i> Download Excel
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Tanda Tangan Cursor BAST -->
<div class="modal fade" id="modalIndexBastSignature" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-teal text-white py-2">
        <h6 class="modal-title font-weight-bold mb-0">
          <i class="fas fa-pen-nib mr-1"></i> Tanda Tangan Cursor BAST — <span id="indexSigBastNomor">-</span>
        </h6>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="btn-group btn-group-sm d-flex mb-3" role="group" id="indexSigRoleTabs">
          <button type="button" class="btn btn-outline-teal flex-fill text-left bast-role-tab" data-role="pihak_kedua">
            <div class="d-flex justify-content-between align-items-center">
              <strong>Pihak Kedua (Menerima)</strong>
              <span class="badge badge-secondary sig-role-badge">Belum</span>
            </div>
            <div class="small text-truncate sig-role-nama">-</div>
          </button>
          <button type="button" class="btn btn-outline-teal flex-fill text-left bast-role-tab" data-role="pihak_pertama">
            <div class="d-flex justify-content-between align-items-center">
              <strong>Pihak Pertama (Menyerahkan)</strong>
              <span class="badge badge-secondary sig-role-badge">Belum</span>
            </div>
            <div class="small text-truncate sig-role-nama">-</div>
          </button>
          <button type="button" class="btn btn-outline-teal flex-fill text-left bast-role-tab" data-role="kepala_balai">
            <div class="d-flex justify-content-between align-items-center">
              <strong>Mengetahui (Kepala Balai)</strong>
              <span class="badge badge-secondary sig-role-badge">Belum</span>
            </div>
            <div class="small text-truncate sig-role-nama">-</div>
          </button>
        </div>

        <div class="small text-muted mb-2">
          Menandatangani sebagai <strong class="text-dark" id="indexSigActiveRoleLabel">-</strong>:
          <strong class="text-teal" id="indexSigActiveSignerName">-</strong>
        </div>

        <canvas id="modalIndexSigCanvas" style="width:100%; height:210px; display:block; background:#fff; border:1px solid #cbd5e1; border-radius:8px; cursor:crosshair; touch-action:none;"></canvas>

        <div class="d-flex justify-content-between align-items-center mt-2">
          <small class="text-muted">Goreskan tanda tangan dengan mouse/cursor atau sentuhan.</small>
          <button type="button" class="btn btn-xs btn-outline-secondary" id="btnIndexSigClear">
            <i class="fas fa-eraser mr-1"></i> Ulangi
          </button>
        </div>
      </div>
      <div class="modal-footer justify-content-between py-2">
        <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnIndexSigDelete">
          <i class="fas fa-trash mr-1"></i> Hapus TTD Pihak Ini
        </button>
        <div class="ml-auto d-flex" style="gap: 6px;">
          <button type="button" class="btn btn-light border btn-sm" data-dismiss="modal">Tutup</button>
          <button type="button" class="btn btn-teal bg-teal text-white btn-sm font-weight-bold" id="btnIndexSigSave">
            <i class="fas fa-save mr-1"></i> Simpan Tanda Tangan
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->include('abs/bast/_signature_pad_script'); ?>

<script>
  $(function() {
    if ($.fn.DataTable) {
      $('#tableBastList').DataTable({
        order: [],
        pageLength: 25,
        language: {
          search: 'Cari BAST:',
          zeroRecords: 'Belum ada data BAST dibuat',
          info: 'Menampilkan _START_–_END_ dari _TOTAL_ BAST',
          infoEmpty: 'Belum ada data BAST',
          paginate: { previous: '&laquo;', next: '&raquo;' }
        }
      });
    }

    var activeBastId = 0;
    var activeRole = 'pihak_kedua';
    var activeSigners = {};
    var indexSigCanvas = document.getElementById('modalIndexSigCanvas');
    var indexSigPad = window.createBastSignaturePad(indexSigCanvas, { lineWidth: 2.4 });

    function refreshSigTabs() {
      var roles = ['pihak_kedua', 'pihak_pertama', 'kepala_balai'];
      var signedTotal = 0;
      roles.forEach(function(role) {
        var info = activeSigners[role] || {};
        var hasSig = Boolean(info.signature);
        if (hasSig) signedTotal++;
        var $tab = $('.bast-role-tab[data-role="' + role + '"]');
        $tab.find('.sig-role-nama').text(info.nama || '-');
        $tab.find('.sig-role-badge')
          .toggleClass('badge-success', hasSig)
          .toggleClass('badge-secondary', !hasSig)
          .text(hasSig ? 'Sudah TTD' : 'Belum');
        $tab.toggleClass('btn-teal bg-teal text-white', role === activeRole)
          .toggleClass('btn-outline-secondary bg-white text-dark', role !== activeRole);
      });

      if (activeBastId > 0) {
        var $rowBtn = $('.btn-open-bast-sig[data-id="' + activeBastId + '"]');
        $rowBtn.find('.sig-count-text').text(signedTotal + '/3');
        $rowBtn.attr('title', 'Tanda Tangan Cursor (' + signedTotal + '/3)');
        $rowBtn.toggleClass('btn-outline-success', signedTotal === 3)
          .toggleClass('btn-warning', signedTotal !== 3);
      }
    }

    function selectRole(role) {
      activeRole = role;
      var info = activeSigners[role] || {};
      var sig = info.signature || '';
      $('#indexSigActiveRoleLabel').text(info.label || role);
      $('#indexSigActiveSignerName').text(info.nama || '-');
      $('#btnIndexSigDelete').toggleClass('d-none', sig === '');
      refreshSigTabs();
      indexSigPad.resize();
      if (sig) {
        indexSigPad.loadDataUrl(sig);
      } else {
        indexSigPad.clear();
      }
    }

    $(document).on('click', '.btn-open-bast-sig', async function() {
      var id = parseInt($(this).data('id'), 10) || 0;
      if (!id) return;
      activeBastId = id;
      try {
        var res = await fetch('/abs/bast/signatures/' + id, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        var json = await res.json();
        if (!res.ok || !json.success) {
          Swal.fire('Gagal', (json && json.message) || 'Gagal memuat data tanda tangan.', 'error');
          return;
        }
        activeSigners = json.signers || {};
        $('#indexSigBastNomor').text(json.nomor_bast || '-');
        var firstUnsigned = ['pihak_kedua', 'pihak_pertama', 'kepala_balai'].find(function(r) {
          return !(activeSigners[r] && activeSigners[r].signature);
        }) || 'pihak_kedua';
        activeRole = firstUnsigned;
        refreshSigTabs();
        $('#modalIndexBastSignature').modal('show');
      } catch (err) {
        Swal.fire('Error', 'Terjadi kesalahan koneksi saat memuat data tanda tangan.', 'error');
      }
    });

    $('#modalIndexBastSignature').on('shown.bs.modal', function() {
      selectRole(activeRole);
    });

    $(document).on('click', '.bast-role-tab', function() {
      selectRole($(this).data('role'));
    });

    $('#btnIndexSigClear').on('click', function() {
      indexSigPad.clear();
    });

    async function saveIndexSignature(sigValue) {
      if (!activeBastId || !activeRole) return;
      var $save = $('#btnIndexSigSave');
      var $del = $('#btnIndexSigDelete');
      $save.prop('disabled', true);
      $del.prop('disabled', true);
      try {
        var fd = new FormData();
        fd.append('role', activeRole);
        fd.append('signature', sigValue);
        var res = await fetch('/abs/bast/save_signature/' + activeBastId, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: fd
        });
        var json = await res.json();
        if (res.ok && json.success) {
          if (!activeSigners[activeRole]) activeSigners[activeRole] = {};
          activeSigners[activeRole].signature = json.signature || '';
          selectRole(activeRole);
          Swal.fire({
            icon: 'success',
            title: 'Tersimpan',
            text: json.message,
            timer: 1300,
            showConfirmButton: false
          });
        } else {
          Swal.fire('Gagal', (json && json.message) || 'Gagal menyimpan tanda tangan.', 'error');
        }
      } catch (err) {
        Swal.fire('Error', 'Terjadi kesalahan koneksi saat menyimpan tanda tangan.', 'error');
      } finally {
        $save.prop('disabled', false);
        $del.prop('disabled', false);
      }
    }

    $('#btnIndexSigSave').on('click', function() {
      if (indexSigPad.isEmpty()) {
        Swal.fire('Kosong', 'Silakan goreskan tanda tangan terlebih dahulu atau gunakan tombol Hapus TTD.', 'warning');
        return;
      }
      saveIndexSignature(indexSigPad.toDataURL());
    });

    $('#btnIndexSigDelete').on('click', function() {
      saveIndexSignature('');
    });

    $(document).on('submit', '.form-delete-bast', function(e) {
      e.preventDefault();
      var form = this;
      Swal.fire({
        icon: 'warning',
        title: 'Hapus data BAST ini?',
        text: 'Arsip BAST akan dihapus dari riwayat.',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
      }).then(function(res) {
        if (res.isConfirmed) form.submit();
      });
    });
  });
</script>

<?= $this->endSection(); ?>
