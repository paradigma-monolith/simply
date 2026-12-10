<?= $this->extend('layouts/adminLTE-3.2.0'); ?>
<?= $this->section('content'); ?>

<style>
  .imp-hero {
    background: linear-gradient(135deg, #0f766e 0%, #0d9488 55%, #14b8a6 100%);
    color: #ffffff;
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 14px;
    box-shadow: 0 6px 18px rgba(15, 118, 110, 0.16);
  }
  .imp-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 11px;
    border-radius: 999px;
    font-size: 0.78rem;
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.28);
    color: #ffffff;
  }
  .imp-diff-item {
    display: inline-block;
    font-size: 0.75rem;
    padding: 2px 7px;
    margin: 2px 3px 2px 0;
    border-radius: 6px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
  }
  .imp-diff-old {
    color: #64748b;
    text-decoration: line-through;
  }
  .imp-diff-new {
    color: #0f766e;
    font-weight: 700;
  }
</style>

<section class="content pt-2 pb-4">
  <div class="container-fluid">

    <div class="imp-hero d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
      <div>
        <h5 class="font-weight-bold mb-1">
          <i class="fas fa-file-excel mr-2"></i>Import &amp; Sinkronisasi Data Pegawai (Excel DUK)
        </h5>
        <div class="d-flex flex-wrap" style="gap: 6px;">
          <span class="imp-pill"><i class="fas fa-users"></i> Pegawai Aktif Saat Ini: <strong><?= (int) ($aktifCount ?? 0); ?></strong></span>
          <span class="imp-pill"><i class="fas fa-database"></i> Total Record DB: <strong><?= (int) ($totalCount ?? 0); ?></strong></span>
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
        <a href="/admin/pegawai" class="btn btn-sm font-weight-bold text-white px-3" style="background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.34);">
          <i class="fas fa-arrow-left mr-1"></i> Data Pegawai
        </a>
        <a href="/admin/import-pegawai/template" class="btn btn-light btn-sm font-weight-bold text-teal px-3">
          <i class="fas fa-download mr-1"></i> Download Template DUK Saat Ini
        </a>
      </div>
    </div>

    <div class="row">
      <div class="col-lg-5 mb-3">
        <div class="card shadow-sm h-100" style="border-radius: 12px;">
          <div class="card-header bg-white font-weight-bold">
            <i class="fas fa-upload text-teal mr-1"></i> Upload File Excel DUK (.xlsx / .xls / .csv)
          </div>
          <div class="card-body">
            <form id="formPreviewDuk" enctype="multipart/form-data">
              <div class="form-group">
                <label class="small font-weight-bold">Pilih File Laporan DUK</label>
                <div class="custom-file">
                  <input type="file" class="custom-file-input" id="dukFileInput" name="file" accept=".xlsx,.xls,.csv" required>
                  <label class="custom-file-label" for="dukFileInput">Pilih file Excel DUK...</label>
                </div>
                <small class="text-muted d-block mt-1">
                  Mendukung format <strong>LAPORAN DUK</strong> standar BKK Bandung / Kemenkes (kolom <code>B</code> Nama, <code>C</code> Tim Kerja, <code>D</code> Lokasi Penempatan, <code>E</code> NIP Baru, <code>F</code> Golongan, <code>H</code> Jabatan, <code>N</code> TMT CPNS, <code>W</code> Telp, <code>X/Y</code> Email).
                </small>
              </div>

              <div class="form-group mb-3">
                <div class="custom-control custom-switch">
                  <input type="checkbox" class="custom-control-input" id="chkCreateMissing" checked>
                  <label class="custom-control-label small font-weight-bold" for="chkCreateMissing">
                    Buat otomatis akun &amp; data pegawai baru jika NIP belum ada di database
                  </label>
                </div>
                <small class="text-muted">Password awal akun baru menggunakan NIP masing-masing pegawai.</small>
              </div>

              <div class="d-flex flex-wrap" style="gap: 8px;">
                <button type="submit" id="btnPreviewDuk" class="btn btn-primary btn-sm font-weight-bold px-3">
                  <i class="fas fa-search mr-1"></i> Analisis &amp; Preview Perubahan
                </button>
                <button type="button" id="btnExecuteDuk" class="btn btn-success btn-sm font-weight-bold px-3" disabled>
                  <i class="fas fa-check-double mr-1"></i> Terapkan Update ke Database
                </button>
              </div>
            </form>

            <div id="dukStatusAlert" class="mt-3" style="display: none;"></div>
          </div>
        </div>
      </div>

      <div class="col-lg-7 mb-3">
        <div class="card shadow-sm h-100" style="border-radius: 12px;">
          <div class="card-header bg-white font-weight-bold">
            <i class="fas fa-info-circle text-teal mr-1"></i> Panduan Sinkronisasi &amp; Ringkasan Hasil
          </div>
          <div class="card-body small">
            <ul class="pl-3 mb-3">
              <li>Pencocokan data menggunakan <strong>NIP Baru (18 digit)</strong> secara presisi (tanda petik tunggal <code>'</code> otomatis dibersihkan).</li>
              <li>Field yang disinkronkan: <strong>Nama + Gelar</strong>, <strong>Unit Kerja / Lokasi Penempatan</strong>, <strong>Tim Kerja &amp; Substansi</strong>, <strong>Golongan</strong>, <strong>Jabatan</strong> (master baru dibuat otomatis bila belum ada), <strong>Status Pegawai (PNS/PPPK)</strong>, <strong>TMT CPNS</strong>, <strong>No. Telp</strong>, dan <strong>Email</strong> (ke tabel <code>data_pegawai</code> dan <code>user</code>).</li>
              <li>Pegawai non-DUK seperti akun Wilker, PPNPN, dan Magang tetap dipertahankan dan <strong>tidak dinonaktifkan</strong> otomatis.</li>
            </ul>

            <div id="dukSummaryGrid" class="row text-center" style="display: none;">
              <div class="col-6 col-md-3 mb-2">
                <div class="p-2 border rounded bg-light">
                  <div class="text-muted font-weight-bold" style="font-size: 0.7rem;">BARIS EXCEL</div>
                  <div class="h5 font-weight-bold mb-0 text-dark" id="sumTotalExcel">0</div>
                </div>
              </div>
              <div class="col-6 col-md-3 mb-2">
                <div class="p-2 border rounded" style="background: #fffbeb; border-color: #fde68a !important;">
                  <div class="text-warning font-weight-bold" style="font-size: 0.7rem;">DIPERBARUI</div>
                  <div class="h5 font-weight-bold mb-0 text-dark" id="sumUpdate">0</div>
                </div>
              </div>
              <div class="col-6 col-md-3 mb-2">
                <div class="p-2 border rounded" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                  <div class="text-success font-weight-bold" style="font-size: 0.7rem;">PEGAWAI BARU</div>
                  <div class="h5 font-weight-bold mb-0 text-dark" id="sumCreate">0</div>
                </div>
              </div>
              <div class="col-6 col-md-3 mb-2">
                <div class="p-2 border rounded bg-light">
                  <div class="text-secondary font-weight-bold" style="font-size: 0.7rem;">SUDAH SAMA</div>
                  <div class="h5 font-weight-bold mb-0 text-dark" id="sumUnchanged">0</div>
                </div>
              </div>
            </div>
            <div id="dukNewMastersInfo" class="alert alert-light border small py-2 px-3 mt-2 mb-0" style="display: none;"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- PREVIEW DIFF TABLE -->
    <div id="dukPreviewCard" class="card shadow-sm" style="border-radius: 12px; display: none;">
      <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
        <span class="font-weight-bold text-dark">
          <i class="fas fa-list-alt text-teal mr-1"></i> Preview Perubahan Data Pegawai
        </span>
        <div class="d-flex align-items-center" style="gap: 6px;">
          <select id="filterPreviewAction" class="form-control form-control-sm" style="width: auto;">
            <option value="changed">Hanya yang Berubah / Baru</option>
            <option value="all">Tampilkan Semua Baris</option>
            <option value="update">Hanya Update</option>
            <option value="create">Hanya Baru</option>
            <option value="unchanged">Hanya Sudah Sama</option>
          </select>
        </div>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm table-bordered table-hover mb-0" id="tableDukPreview">
            <thead class="thead-light">
              <tr class="text-center small">
                <th width="5%">No</th>
                <th width="16%">NIP</th>
                <th width="22%">Nama Pegawai</th>
                <th width="11%">Status</th>
                <th>Rincian Perubahan</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</section>

<script>
$(function() {
  var currentToken = '';
  var currentPlans = [];

  $('#dukFileInput').on('change', function() {
    var fileName = (this.files && this.files[0]) ? this.files[0].name : 'Pilih file Excel DUK...';
    $(this).next('.custom-file-label').text(fileName);
    currentToken = '';
    currentPlans = [];
    $('#btnExecuteDuk').prop('disabled', true);
    $('#dukPreviewCard').hide();
    $('#dukSummaryGrid').hide();
    $('#dukNewMastersInfo').hide();
    $('#dukStatusAlert').hide();
  });

  function escHtml(str) {
    return $('<div>').text(str || '').html();
  }

  function renderPreviewTable() {
    var filter = $('#filterPreviewAction').val() || 'changed';
    var $tbody = $('#tableDukPreview tbody');
    $tbody.empty();

    var filtered = currentPlans.filter(function(p) {
      if (filter === 'all') return true;
      if (filter === 'changed') return p.action === 'update' || p.action === 'create';
      return p.action === filter;
    });

    if (filtered.length === 0) {
      $tbody.append('<tr><td colspan="5" class="text-center text-muted py-3">Tidak ada baris untuk filter ini.</td></tr>');
      return;
    }

    filtered.forEach(function(p, idx) {
      var badgeCls = p.action === 'update' ? 'badge-warning' : (p.action === 'create' ? 'badge-success' : 'badge-secondary');
      var badgeTxt = p.action === 'update' ? 'Update' : (p.action === 'create' ? 'Baru' : 'Sama');

      var diffHtml = '<span class="text-muted small">Tidak ada perubahan</span>';
      if (p.changes && p.changes.length > 0) {
        diffHtml = p.changes.map(function(c) {
          return '<span class="imp-diff-item">' +
            '<strong>' + escHtml(c.field) + ':</strong> ' +
            '<span class="imp-diff-old">' + escHtml(c.old) + '</span> ' +
            '<i class="fas fa-arrow-right mx-1 text-muted" style="font-size:0.65rem;"></i> ' +
            '<span class="imp-diff-new">' + escHtml(c.new) + '</span>' +
            '</span>';
        }).join('');
      }

      $tbody.append(
        '<tr>' +
          '<td class="text-center align-middle">' + (idx + 1) + '</td>' +
          '<td class="align-middle small"><code>' + escHtml(p.nip) + '</code></td>' +
          '<td class="align-middle small font-weight-bold">' + escHtml(p.nama) + '</td>' +
          '<td class="text-center align-middle"><span class="badge ' + badgeCls + '">' + badgeTxt + '</span></td>' +
          '<td class="align-middle">' + diffHtml + '</td>' +
        '</tr>'
      );
    });
  }

  $('#filterPreviewAction').on('change', renderPreviewTable);

  $('#formPreviewDuk').on('submit', function(e) {
    e.preventDefault();
    var fileInput = $('#dukFileInput')[0];
    if (!fileInput.files || !fileInput.files[0]) {
      Swal.fire('File Kosong', 'Silakan pilih file Excel DUK terlebih dahulu.', 'warning');
      return;
    }

    var fd = new FormData(this);
    $('#btnPreviewDuk').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menganalisis...');

    $.ajax({
      url: '/admin/import-pegawai/preview',
      type: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function(res) {
        if (!res || !res.success) {
          Swal.fire('Gagal', (res && res.message) || 'Gagal menganalisis file.', 'error');
          return;
        }
        currentToken = res.token || '';
        currentPlans = res.plans || [];

        var s = res.summary || {};
        $('#sumTotalExcel').text(s.total_excel || 0);
        $('#sumUpdate').text(s.update || 0);
        $('#sumCreate').text(s.create || 0);
        $('#sumUnchanged').text(s.unchanged || 0);
        $('#dukSummaryGrid').show();

        var newMsgs = [];
        if (s.new_jabatan && s.new_jabatan.length > 0) {
          newMsgs.push('<strong>Master Jabatan Baru (akan ditambahkan otomatis):</strong> ' + escHtml(s.new_jabatan.join(', ')));
        }
        if (s.new_golongan && s.new_golongan.length > 0) {
          newMsgs.push('<strong>Master Golongan Baru:</strong> ' + escHtml(s.new_golongan.join(', ')));
        }
        if (newMsgs.length > 0) {
          $('#dukNewMastersInfo').html(newMsgs.join('<br>')).show();
        } else {
          $('#dukNewMastersInfo').hide();
        }

        renderPreviewTable();
        $('#dukPreviewCard').show();
        $('#btnExecuteDuk').prop('disabled', (s.update || 0) === 0 && (s.create || 0) === 0);

        if ((s.update || 0) === 0 && (s.create || 0) === 0) {
          $('#dukStatusAlert').html('<div class="alert alert-info mb-0 small py-2"><i class="fas fa-check mr-1"></i> Semua data pegawai sudah sinkron dengan file Excel yang diupload.</div>').show();
        } else {
          $('#dukStatusAlert').html('<div class="alert alert-warning mb-0 small py-2"><i class="fas fa-info-circle mr-1"></i> Ditemukan <strong>' + (s.update || 0) + ' update</strong> dan <strong>' + (s.create || 0) + ' data baru</strong>. Klik <strong>Terapkan Update ke Database</strong> untuk menyimpan.</div>').show();
        }
      },
      error: function(xhr) {
        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan saat membaca file Excel.', 'error');
      },
      complete: function() {
        $('#btnPreviewDuk').prop('disabled', false).html('<i class="fas fa-search mr-1"></i> Analisis &amp; Preview Perubahan');
      }
    });
  });

  $('#btnExecuteDuk').on('click', function() {
    if (!currentToken) return;
    Swal.fire({
      title: 'Terapkan Update Data Pegawai?',
      text: 'Data pegawai yang berubah akan langsung diperbarui sesuai hasil preview.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Ya, Terapkan Sekarang',
      cancelButtonText: 'Batal'
    }).then(function(result) {
      if (!result.isConfirmed) return;
      $('#btnExecuteDuk').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
      $.post('/admin/import-pegawai/execute', {
        token: currentToken,
        create_missing: $('#chkCreateMissing').is(':checked') ? '1' : '0'
      }, function(res) {
        if (res && res.success) {
          $('#dukStatusAlert').html('<div class="alert alert-success mb-0 small py-2"><i class="fas fa-check-circle mr-1"></i> ' + escHtml(res.message) + ' <a href="/admin/pegawai" class="font-weight-bold ml-1">Lihat Data Pegawai &rarr;</a></div>').show();
          Swal.fire('Berhasil!', res.message, 'success');
          currentToken = '';
        } else {
          Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan perubahan.', 'error');
          $('#btnExecuteDuk').prop('disabled', false);
        }
      }, 'json').fail(function(xhr) {
        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menyimpan ke database.', 'error');
        $('#btnExecuteDuk').prop('disabled', false);
      }).always(function() {
        $('#btnExecuteDuk').html('<i class="fas fa-check-double mr-1"></i> Terapkan Update ke Database');
      });
    });
  });
});
</script>

<?= $this->endSection(); ?>
