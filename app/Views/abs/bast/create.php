<?= $this->extend('layouts/adminLTE-3.2.0'); ?>
<?= $this->section('content'); ?>

<?php
$pegawaiList = $pegawaiList ?? [];
$wilkerList = $wilkerList ?? [];
$lantaiList = $lantaiList ?? [];
$ruangList = $ruangList ?? [];
$jenisList = $jenisList ?? [];
$defaultKepalaId = (int) ($defaultKepalaId ?? 0);
$previewNomorBast = (string) ($previewNomorBast ?? 'ABS-BMN/001/12/2026');
$preselectedItem = $preselectedItem ?? null;

$pegawaiJsonMap = [];
foreach ($pegawaiList as $p) {
    $pegawaiJsonMap[(int) $p['id_data_pegawai']] = [
        'id'      => (int) $p['id_data_pegawai'],
        'nama'    => (string) ($p['nama'] ?? ''),
        'nip'     => (string) ($p['nip'] ?? ''),
        'jabatan' => (string) ($p['jabatan'] ?? '-'),
    ];
}
?>

<style>
  .bast-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    margin-bottom: 14px;
  }
  .bast-card-header {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 11px 16px;
    border-radius: 12px 12px 0 0;
    font-weight: 700;
    color: #0f172a;
    font-size: 0.92rem;
  }
  .bast-pegawai-preview {
    background: #f0fdfa;
    border: 1px solid #99f6e4;
    border-radius: 8px;
    padding: 8px 11px;
    font-size: 0.78rem;
    margin-top: 6px;
  }
  .bast-sig-wrap {
    margin-top: 8px;
    border: 1px dashed #94a3b8;
    border-radius: 8px;
    background: #ffffff;
    padding: 6px 8px 8px;
  }
  .bast-sig-canvas {
    width: 100%;
    height: 105px;
    display: block;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    cursor: crosshair;
    touch-action: none;
  }
</style>

<section class="content pt-2 pb-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
      <div>
        <h4 class="font-weight-bold mb-0"><i class="fas fa-file-signature text-teal mr-2"></i>Buat Berita Acara Serah Terima (BAST) BMN</h4>
        <small class="text-muted">Membuat BAST akan otomatis memperbarui Wilayah Kerja &amp; status ketersediaan pada data BMN terpilih.</small>
      </div>
      <div class="d-flex align-items-center" style="gap: 8px;">
        <a href="/abs/export_belum_terdistribusi" class="btn btn-outline-success btn-sm font-weight-bold">
          <i class="fas fa-file-excel mr-1"></i> Export BMN Belum Terdistribusi (<?= number_format((int) ($totalUndistributed ?? 0), 0, ',', '.'); ?>)
        </a>
        <a href="/abs/bast" class="btn btn-light border btn-sm font-weight-bold">
          <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
      </div>
    </div>

    <form id="formBuatBast" action="/abs/bast/store" method="post">
      <!-- 1. Nomor & Tanggal BAST -->
      <div class="bast-card">
        <div class="bast-card-header d-flex flex-wrap justify-content-between align-items-center">
          <span><i class="fas fa-calendar-alt text-teal mr-1"></i> 1. Nomor Urut Otomatis &amp; Waktu Serah Terima</span>
          <span class="badge badge-info px-2 py-1" id="previewNomorBadge">Perkiraan Nomor: <?= esc($previewNomorBast); ?></span>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4">
              <label class="font-weight-bold small">Nomor BAST (Otomatis Anti-Duplikat)</label>
              <input type="text" class="form-control form-control-sm bg-light font-weight-bold text-teal" id="previewNomorInput" value="<?= esc($previewNomorBast); ?>" readonly>
              <small class="text-muted">Nomor urut dikunci &amp; dibuat otomatis saat disimpan agar tidak pernah ganda.</small>
            </div>
            <div class="col-md-3">
              <label class="font-weight-bold small" for="tanggal_bast">Tanggal BAST <span class="text-danger">*</span></label>
              <input type="date" class="form-control form-control-sm" id="tanggal_bast" name="tanggal_bast" value="<?= date('Y-m-d'); ?>" required>
            </div>
            <div class="col-md-5">
              <label class="font-weight-bold small">Narasi Hari, Tanggal, Bulan, Tahun</label>
              <div class="form-control form-control-sm bg-light text-dark" id="previewTanggalNarasi" style="height: auto; min-height: calc(1.8125rem + 2px);">-</div>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Pihak Pertama, Pihak Kedua & Mengetahui (Database DUK) -->
      <div class="bast-card">
        <div class="bast-card-header">
          <i class="fas fa-users text-teal mr-1"></i> 2. Para Pihak Penanda Tangan (Data Pegawai DUK)
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4 mb-3 mb-md-0">
              <label class="font-weight-bold small" for="id_pegawai_pihak_pertama">Pihak Pertama (Yang Menyerahkan) <span class="text-danger">*</span></label>
              <select class="form-control form-control-sm select2-duk" id="id_pegawai_pihak_pertama" name="id_pegawai_pihak_pertama" style="width:100%;" required>
                <option value="">-- Pilih Pegawai (DUK) --</option>
                <?php foreach ($pegawaiList as $peg) : ?>
                  <option value="<?= (int) $peg['id_data_pegawai']; ?>">
                    <?= esc($peg['nama']); ?> (<?= esc($peg['nip'] ?: '-'); ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="bast-pegawai-preview d-none" id="previewPihak1"></div>
              <div class="bast-sig-wrap">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <small class="font-weight-bold text-secondary"><i class="fas fa-pen-nib text-teal mr-1"></i>Tanda Tangan Cursor (Opsional)</small>
                  <button type="button" class="btn btn-xs btn-outline-secondary btn-clear-sig">Ulangi</button>
                </div>
                <canvas class="bast-sig-canvas"></canvas>
                <input type="hidden" name="pihak_pertama_ttd" class="bast-sig-input" value="">
                <small class="text-muted bast-sig-status d-block mt-1">Goreskan tanda tangan di kotak atas atau isi nanti di halaman Detail.</small>
              </div>
            </div>

            <div class="col-md-4 mb-3 mb-md-0">
              <label class="font-weight-bold small" for="id_pegawai_pihak_kedua">Pihak Kedua (Yang Menerima) <span class="text-danger">*</span></label>
              <select class="form-control form-control-sm select2-duk" id="id_pegawai_pihak_kedua" name="id_pegawai_pihak_kedua" style="width:100%;" required>
                <option value="">-- Pilih Pegawai (DUK) --</option>
                <?php foreach ($pegawaiList as $peg) : ?>
                  <option value="<?= (int) $peg['id_data_pegawai']; ?>">
                    <?= esc($peg['nama']); ?> (<?= esc($peg['nip'] ?: '-'); ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="bast-pegawai-preview d-none" id="previewPihak2"></div>
              <div class="bast-sig-wrap">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <small class="font-weight-bold text-secondary"><i class="fas fa-pen-nib text-teal mr-1"></i>Tanda Tangan Cursor (Opsional)</small>
                  <button type="button" class="btn btn-xs btn-outline-secondary btn-clear-sig">Ulangi</button>
                </div>
                <canvas class="bast-sig-canvas"></canvas>
                <input type="hidden" name="pihak_kedua_ttd" class="bast-sig-input" value="">
                <small class="text-muted bast-sig-status d-block mt-1">Goreskan tanda tangan di kotak atas atau isi nanti di halaman Detail.</small>
              </div>
            </div>

            <div class="col-md-4">
              <label class="font-weight-bold small" for="id_pegawai_kepala_balai">Mengetahui (Kepala Balai) <span class="text-danger">*</span></label>
              <select class="form-control form-control-sm select2-duk" id="id_pegawai_kepala_balai" name="id_pegawai_kepala_balai" style="width:100%;" required>
                <option value="">-- Pilih Kepala Balai (DUK) --</option>
                <?php foreach ($pegawaiList as $peg) : ?>
                  <option value="<?= (int) $peg['id_data_pegawai']; ?>" <?= ((int) $peg['id_data_pegawai'] === $defaultKepalaId) ? 'selected' : ''; ?>>
                    <?= esc($peg['nama']); ?> (<?= esc($peg['nip'] ?: '-'); ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="bast-pegawai-preview d-none" id="previewKepala"></div>
              <div class="bast-sig-wrap">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <small class="font-weight-bold text-secondary"><i class="fas fa-pen-nib text-teal mr-1"></i>Tanda Tangan Cursor (Opsional)</small>
                  <button type="button" class="btn btn-xs btn-outline-secondary btn-clear-sig">Ulangi</button>
                </div>
                <canvas class="bast-sig-canvas"></canvas>
                <input type="hidden" name="kepala_balai_ttd" class="bast-sig-input" value="">
                <small class="text-muted bast-sig-status d-block mt-1">Goreskan tanda tangan di kotak atas atau isi nanti di halaman Detail.</small>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. Tujuan Distribusi (Wilker) & Jenis Barang -->
      <div class="bast-card">
        <div class="bast-card-header">
          <i class="fas fa-building text-teal mr-1"></i> 3. Jenis Barang &amp; Tujuan Distribusi (Wilker)
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4 mb-2">
              <label class="font-weight-bold small" for="jenis_barang">Jenis Barang <span class="text-danger">*</span></label>
              <input type="text" class="form-control form-control-sm" id="jenis_barang" name="jenis_barang" list="listJenisBarang" placeholder="Contoh: Alat Angkutan Bermotor, Alat Rumah Tangga, dll." value="<?= esc($preselectedItem['jenis_bmn'] ?? ''); ?>" required>
              <datalist id="listJenisBarang">
                <?php foreach ($jenisList as $jn) : ?>
                  <option value="<?= esc($jn['jenis']); ?>"></option>
                <?php endforeach; ?>
              </datalist>
            </div>

            <div class="col-md-4 mb-2">
              <label class="font-weight-bold small" for="id_unit_kerja">Wilker (Tujuan &amp; Kolom Keterangan) <span class="text-danger">*</span></label>
              <select class="form-control form-control-sm select2-wilker" id="id_unit_kerja" name="id_unit_kerja" style="width:100%;" required>
                <option value="">-- Pilih Wilker --</option>
                <?php foreach ($wilkerList as $wk) : ?>
                  <option value="<?= (int) $wk['id_unit_kerja']; ?>" data-nama="<?= esc($wk['unit_kerja'], 'attr'); ?>">
                    <?= esc($wk['unit_kerja']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-2 mb-2">
              <label class="font-weight-bold small" for="id_abs_lantai">Lantai BMN (Opsional)</label>
              <select class="form-control form-control-sm" id="id_abs_lantai" name="id_abs_lantai">
                <option value="0">-- Tetap / Kosong --</option>
                <?php foreach ($lantaiList as $lt) : ?>
                  <option value="<?= (int) $lt['id_abs_lantai']; ?>"><?= esc($lt['lantai']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-2 mb-2">
              <label class="font-weight-bold small" for="id_abs_ruang">Ruang BMN (Opsional)</label>
              <select class="form-control form-control-sm" id="id_abs_ruang" name="id_abs_ruang">
                <option value="0">-- Tetap / Kosong --</option>
                <?php foreach ($ruangList as $rg) : ?>
                  <option value="<?= (int) $rg['id_abs_ruang']; ?>"><?= esc($rg['ruang']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- 4. Pemilihan Kode Barang & Daftar Rincian BMN -->
      <div class="bast-card">
        <div class="bast-card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
          <span><i class="fas fa-boxes text-teal mr-1"></i> 4. Pilih Kode Barang &amp; Rincian BMN (Otomatis Update BMN)</span>
          <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="chkOnlyUndistributed" checked>
            <label class="custom-control-label small font-weight-normal" for="chkOnlyUndistributed">Hanya BMN Belum Terdistribusi</label>
          </div>
        </div>
        <div class="card-body">
          <div class="p-3 rounded border bg-light mb-3">
            <div class="row align-items-end">
              <div class="col-md-4 mb-2">
                <label class="font-weight-bold small">Kode Barang (Cari &amp; Klik untuk Mengisi Nama Otomatis)</label>
                <select id="bmnSearchSelect" class="form-control form-control-sm" style="width:100%;">
                  <option value="">-- Ketik Kode Barang / Nama Barang / NUP / Register --</option>
                </select>
              </div>
              <div class="col-md-3 mb-2">
                <label class="font-weight-bold small">Nama Barang / Type / Merk</label>
                <input type="text" id="pickerNamaBarang" class="form-control form-control-sm bg-white" placeholder="Otomatis muncul..." readonly>
              </div>
              <div class="col-md-3 mb-2">
                <label class="font-weight-bold small">No. Register / NUP</label>
                <input type="text" id="pickerRegNup" class="form-control form-control-sm bg-white" placeholder="Otomatis..." readonly>
              </div>
              <div class="col-md-2 mb-2">
                <button type="button" class="btn btn-teal bg-teal text-white btn-sm btn-block font-weight-bold" id="btnAddBmnItem">
                  <i class="fas fa-plus mr-1"></i> Tambah ke BAST
                </button>
              </div>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0" id="bastItemsTable" style="font-size: 0.84rem;">
              <thead class="thead-light text-center">
                <tr>
                  <th width="5%">No</th>
                  <th width="16%">Kode Barang</th>
                  <th width="27%">Nama Barang / Type / Merk</th>
                  <th width="26%">No. Register / NUP</th>
                  <th width="20%">Keterangan (Wilker)</th>
                  <th width="6%">Aksi</th>
                </tr>
              </thead>
              <tbody id="bastItemsBody">
                <tr id="bastEmptyRow">
                  <td colspan="6" class="text-center text-muted py-4">
                    Belum ada barang dipilih. Cari &amp; klik <strong>Kode Barang</strong> di atas lalu tambahkan ke daftar.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-end" style="gap: 8px;">
        <a href="/abs/bast" class="btn btn-light border px-4 font-weight-bold">Batal</a>
        <button type="submit" class="btn btn-teal bg-teal text-white px-4 font-weight-bold" id="btnSubmitBast">
          <i class="fas fa-save mr-1"></i> Simpan BAST &amp; Update Data BMN
        </button>
      </div>
    </form>
  </div>
</section>

<?= $this->include('abs/bast/_signature_pad_script'); ?>

<script>
  $(function() {
    $('.bast-sig-wrap').each(function() {
      var $wrap = $(this);
      var canvas = $wrap.find('.bast-sig-canvas')[0];
      var hidden = $wrap.find('.bast-sig-input')[0];
      var $status = $wrap.find('.bast-sig-status');
      var pad = window.createBastSignaturePad(canvas, {
        hiddenInput: hidden,
        onChange: function(hasInk) {
          if (hasInk) {
            $status.text('Tanda tangan siap disimpan.').removeClass('text-muted').addClass('text-success font-weight-bold');
          } else {
            $status.text('Goreskan tanda tangan di kotak atas atau isi nanti di halaman Detail.').removeClass('text-success font-weight-bold').addClass('text-muted');
          }
        }
      });
      $wrap.find('.btn-clear-sig').on('click', function() {
        if (pad) pad.clear();
      });
    });

    var PEGAWAI_MAP = <?= json_encode(empty($pegawaiJsonMap) ? new \stdClass() : $pegawaiJsonMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>;
    var NEXT_URUT = <?= (int) ($nextNomorUrut ?? 1); ?>;
    var PRESELECTED = <?= json_encode($preselectedItem, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>;
    var HARI_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    var BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    function escHtml(str) {
      return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    if ($.fn && $.fn.select2) {
      $('select.select2-duk, select.select2-wilker').each(function() {
        var $el = $(this);
        if (!$el.hasClass('select2-hidden-accessible')) {
          $el.select2({ theme: 'bootstrap4', width: '100%' });
        }
      });
    }

    function updatePegawaiPreview(selectId, boxId) {
      var pid = parseInt($(selectId).val(), 10) || 0;
      var $box = $(boxId);
      if (!pid || !PEGAWAI_MAP[pid]) {
        $box.addClass('d-none').empty();
        return;
      }
      var p = PEGAWAI_MAP[pid];
      $box.html(
        '<div><strong>Nama:</strong> ' + escHtml(p.nama) + '</div>' +
        '<div><strong>NIP:</strong> ' + escHtml(p.nip || '-') + '</div>' +
        '<div><strong>Jabatan:</strong> ' + escHtml(p.jabatan || '-') + '</div>'
      ).removeClass('d-none');
    }

    $('#id_pegawai_pihak_pertama').on('change', function() { updatePegawaiPreview(this, '#previewPihak1'); });
    $('#id_pegawai_pihak_kedua').on('change', function() { updatePegawaiPreview(this, '#previewPihak2'); });
    $('#id_pegawai_kepala_balai').on('change', function() { updatePegawaiPreview(this, '#previewKepala'); });
    updatePegawaiPreview('#id_pegawai_kepala_balai', '#previewKepala');

    function angkaTerbilang(angka) {
      var n = parseInt(angka, 10);
      if (isNaN(n)) return '';
      if (n < 0) return 'minus ' + angkaTerbilang(Math.abs(n));
      var satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
      if (n === 0) return 'nol';
      if (n < 12) return satuan[n];
      if (n < 20) return satuan[n - 10] + ' belas';
      if (n < 100) {
        var sisa = n % 10;
        return satuan[Math.floor(n / 10)] + ' puluh' + (sisa > 0 ? ' ' + angkaTerbilang(sisa) : '');
      }
      if (n < 200) {
        var sisaRatus = n % 100;
        return 'seratus' + (sisaRatus > 0 ? ' ' + angkaTerbilang(sisaRatus) : '');
      }
      if (n < 1000) {
        var sisaRatus2 = n % 100;
        return angkaTerbilang(Math.floor(n / 100)) + ' ratus' + (sisaRatus2 > 0 ? ' ' + angkaTerbilang(sisaRatus2) : '');
      }
      if (n < 2000) {
        var sisaRibu = n % 1000;
        return 'seribu' + (sisaRibu > 0 ? ' ' + angkaTerbilang(sisaRibu) : '');
      }
      if (n < 1000000) {
        var sisaRibu2 = n % 1000;
        return angkaTerbilang(Math.floor(n / 1000)) + ' ribu' + (sisaRibu2 > 0 ? ' ' + angkaTerbilang(sisaRibu2) : '');
      }
      return String(n);
    }

    function updateTanggalNarasi() {
      var val = $('#tanggal_bast').val();
      if (!val) return;
      var parts = val.split('-');
      if (parts.length !== 3) return;
      var tahunNum = parseInt(parts[0], 10);
      var bulanNum = parseInt(parts[1], 10);
      var tanggalNum = parseInt(parts[2], 10);
      var dt = new Date(tahunNum, bulanNum - 1, tanggalNum);
      var hari = HARI_ID[dt.getDay()] || 'Senin';
      var bulanNama = BULAN_ID[bulanNum] || '';
      $('#previewTanggalNarasi').text(
        'Hari ' + hari + ', tanggal ' + angkaTerbilang(tanggalNum) + ' bulan ' + bulanNama + ' tahun ' + angkaTerbilang(tahunNum)
      );
      var urutPad = String(NEXT_URUT).padStart(3, '0');
      var noBast = 'ABS-BMN/' + urutPad + '/' + parts[1] + '/' + parts[0];
      $('#previewNomorInput').val(noBast);
      $('#previewNomorBadge').text('Perkiraan Nomor: ' + noBast);
    }
    $('#tanggal_bast').on('change', updateTanggalNarasi);
    updateTanggalNarasi();

    function getSelectedWilkerName() {
      var $opt = $('#id_unit_kerja option:selected');
      return $opt.val() ? ($opt.data('nama') || $opt.text() || '').trim() : '';
    }

    $('#id_unit_kerja').on('change', function() {
      var wilker = getSelectedWilkerName();
      $('#bastItemsBody .item-keterangan-input').each(function() {
        var cur = ($(this).val() || '').trim();
        if (cur === '' || $(this).data('auto-wilker') === true) {
          $(this).val(wilker).data('auto-wilker', true);
        }
      });
    });

    var currentSelectedBmn = null;
    if ($.fn && $.fn.select2) {
      $('#bmnSearchSelect').select2({
        theme: 'bootstrap4',
        width: '100%',
        placeholder: '-- Ketik Kode Barang / Nama Barang / NUP / Register --',
        allowClear: true,
        ajax: {
          url: '/abs/bast/search_bmn',
          dataType: 'json',
          delay: 250,
          data: function(params) {
            return {
              q: params.term || '',
              only_undistributed: $('#chkOnlyUndistributed').is(':checked') ? '1' : '0'
            };
          },
          processResults: function(data) {
            return { results: data.results || [] };
          },
          cache: false
        }
      }).on('select2:select', function(e) {
        var item = e.params.data || null;
        currentSelectedBmn = item;
        if (item) {
          var dispName = item.nama_barang + (item.merk_tipe ? ' (' + item.merk_tipe + ')' : '');
          $('#pickerNamaBarang').val(dispName);
          $('#pickerRegNup').val((item.no_register || '-') + ' / ' + (item.nup || '-'));
          if (!$('#jenis_barang').val().trim() && item.jenis_bmn) {
            $('#jenis_barang').val(item.jenis_bmn);
          }
        }
      }).on('select2:clear', function() {
        currentSelectedBmn = null;
        $('#pickerNamaBarang').val('');
        $('#pickerRegNup').val('');
      });
    }

    var rowIdx = 0;
    function renumberRows() {
      var rows = $('#bastItemsBody tr.bast-item-row');
      if (rows.length === 0) {
        $('#bastEmptyRow').show();
      } else {
        $('#bastEmptyRow').hide();
        rows.each(function(i) {
          $(this).find('.row-no').text(i + 1);
        });
      }
    }

    function appendBmnRow(item) {
      if (!item || !item.id_abs_bangunan) return;
      if ($('#bastItemsBody tr.bast-item-row[data-id-bmn="' + item.id_abs_bangunan + '"]').length > 0) {
        Swal.fire('Sudah Ada', 'Barang tersebut sudah masuk ke daftar BAST.', 'info');
        return;
      }

      var idx = rowIdx++;
      var wilker = getSelectedWilkerName();
      var namaTipe = item.nama_barang + (item.merk_tipe ? ' / ' + item.merk_tipe : '');

      var tr = '<tr class="bast-item-row" data-id-bmn="' + item.id_abs_bangunan + '">' +
        '<td class="text-center align-middle font-weight-bold row-no">1</td>' +
        '<td class="align-middle">' +
          '<input type="hidden" name="items[' + idx + '][id_abs_bangunan]" value="' + item.id_abs_bangunan + '">' +
          '<input type="hidden" name="items[' + idx + '][kode_barang]" value="' + escHtml(item.kode_barang) + '">' +
          '<span class="font-weight-bold text-dark">' + escHtml(item.kode_barang) + '</span>' +
        '</td>' +
        '<td class="align-middle">' +
          '<input type="hidden" name="items[' + idx + '][nama_barang]" value="' + escHtml(item.nama_barang) + '">' +
          '<input type="hidden" name="items[' + idx + '][merk_tipe]" value="' + escHtml(item.merk_tipe || '') + '">' +
          '<div>' + escHtml(namaTipe) + '</div>' +
        '</td>' +
        '<td class="align-middle">' +
          '<div class="input-group input-group-sm">' +
            '<input type="text" class="form-control" name="items[' + idx + '][no_register]" value="' + escHtml(item.no_register || '') + '" placeholder="No. Register">' +
            '<input type="text" class="form-control" style="max-width:75px;" name="items[' + idx + '][nup]" value="' + escHtml(item.nup || '') + '" placeholder="NUP">' +
          '</div>' +
        '</td>' +
        '<td class="align-middle">' +
          '<input type="text" class="form-control form-control-sm item-keterangan-input" name="items[' + idx + '][keterangan]" value="' + escHtml(wilker) + '" placeholder="Wilker / Keterangan">' +
        '</td>' +
        '<td class="text-center align-middle">' +
          '<button type="button" class="btn btn-xs btn-danger btn-remove-item" title="Hapus baris"><i class="fas fa-times"></i></button>' +
        '</td>' +
      '</tr>';

      var $tr = $(tr);
      $tr.find('.item-keterangan-input').data('auto-wilker', true);
      $('#bastItemsBody').append($tr);
      renumberRows();
    }

    $('#btnAddBmnItem').on('click', function() {
      if (!currentSelectedBmn) {
        Swal.fire('Pilih Barang', 'Silakan cari dan pilih Kode Barang terlebih dahulu.', 'warning');
        return;
      }
      appendBmnRow(currentSelectedBmn);
      $('#bmnSearchSelect').val(null).trigger('change');
      currentSelectedBmn = null;
      $('#pickerNamaBarang').val('');
      $('#pickerRegNup').val('');
    });

    $(document).on('click', '.btn-remove-item', function() {
      $(this).closest('tr').remove();
      renumberRows();
    });

    if (PRESELECTED && PRESELECTED.id_abs_bangunan) {
      appendBmnRow(PRESELECTED);
    }

    $('#formBuatBast').on('submit', async function(e) {
      e.preventDefault();
      if ($('#bastItemsBody tr.bast-item-row').length === 0) {
        Swal.fire('Barang Belum Dipilih', 'Tambahkan minimal 1 item BMN ke daftar BAST.', 'warning');
        return;
      }

      var $btn = $('#btnSubmitBast');
      $btn.prop('disabled', true);
      try {
        var fd = new FormData(this);
        var res = await fetch('/abs/bast/store', {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: fd
        });
        var json = await res.json();
        if (res.ok && json.success) {
          await Swal.fire({
            icon: 'success',
            title: 'BAST Berhasil Dibuat',
            text: json.message
          });
          window.location.href = json.redirect_url;
        } else {
          Swal.fire('Gagal', (json && json.message) || 'Gagal menyimpan BAST.', 'error');
        }
      } catch (err) {
        Swal.fire('Error', 'Terjadi kesalahan koneksi saat menyimpan BAST.', 'error');
      } finally {
        $btn.prop('disabled', false);
      }
    });
  });
</script>

<?= $this->endSection(); ?>
