<?= $this->extend('layouts/adminLTE-3.2.0'); ?>
<?= $this->section('content'); ?>

<?php
$bast = $bast ?? [];
$items = $items ?? [];
$narasi = $narasi ?? ['hari' => '-', 'tanggal' => '-', 'bulan' => '-', 'tahun' => '-'];
$idBast = (int) ($bast['id_abs_bast'] ?? 0);
?>

<style>
  .bast-sheet {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 28px 36px;
    max-width: 880px;
    margin: 0 auto;
    font-family: 'Times New Roman', Times, serif;
    color: #000000;
    font-size: 11.5pt;
    line-height: 1.5;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
  }
  .bast-table-items th,
  .bast-table-items td {
    border: 1px solid #000000 !important;
    padding: 6px 8px;
    vertical-align: middle;
  }
  .bast-table-items th {
    background: #f1f5f9;
    text-align: center;
  }
  .bast-sig-slot {
    height: 74px;
    margin: 4px auto;
    max-width: 220px;
    border: 1px dashed #cbd5e1;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease;
    padding: 3px;
  }
  .bast-sig-slot:hover {
    border-color: #0d9488;
    background-color: #f0fdfa;
  }
  .bast-sig-slot img {
    max-height: 64px;
    max-width: 200px;
    width: auto;
    height: auto;
    display: block;
  }
  .bast-sig-placeholder {
    font-family: sans-serif;
    font-size: 0.75rem;
    color: #64748b;
  }
  #modalBastSigCanvas {
    width: 100%;
    height: 210px;
    display: block;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    cursor: crosshair;
    touch-action: none;
  }
  @media print {
    .no-print { display: none !important; }
    .bast-sig-slot { border: none !important; }
    .bast-sig-placeholder { display: none !important; }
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

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="max-width: 880px; margin: 0 auto; gap: 8px;">
      <a href="/abs/bast" class="btn btn-light border btn-sm font-weight-bold">
        <i class="fas fa-arrow-left mr-1"></i> Daftar BAST
      </a>
      <div class="d-flex flex-wrap" style="gap: 8px;">
        <a href="/abs/bast/create" class="btn btn-outline-teal btn-sm font-weight-bold text-teal" style="border-color: #0d9488;">
          <i class="fas fa-plus mr-1"></i> Buat BAST Baru
        </a>
        <a href="/abs/bast/pdf/<?= $idBast; ?>" target="_blank" class="btn btn-primary btn-sm font-weight-bold">
          <i class="fas fa-print mr-1"></i> Cetak PDF BAST
        </a>
        <a href="/abs/bast/pdf/<?= $idBast; ?>?download=1" class="btn btn-success btn-sm font-weight-bold">
          <i class="fas fa-download mr-1"></i> Download PDF
        </a>
      </div>
    </div>

    <div class="bast-sheet">
      <?php if (!empty($kop)) : ?>
        <div class="mb-3">
          <img src="<?= $kop; ?>" alt="Kop Surat BKK Bandung" style="width: 100%; height: auto;">
        </div>
      <?php endif; ?>

      <div class="text-center mb-3">
        <div style="font-size: 13pt; font-weight: bold; text-decoration: underline;">BERITA ACARA SERAH TERIMA BARANG</div>
        <div style="font-size: 11.5pt; font-weight: bold;">NOMOR : <?= esc($bast['nomor_bast'] ?? '-'); ?></div>
      </div>

      <p class="mb-2">
        Pada hari ini <strong><?= esc($narasi['hari']); ?></strong> tanggal <strong><?= esc($narasi['tanggal']); ?></strong> bulan <strong><?= esc($narasi['bulan']); ?></strong> tahun <strong><?= esc($narasi['tahun']); ?></strong> bertempat di Balai Kekarantinaan Kesehatan Kelas I Bandung yang bertanda tangan di bawah ini :
      </p>

      <table class="mb-2" style="width: 100%; margin-left: 16px;">
        <tr>
          <td width="110">Nama</td>
          <td width="15">:</td>
          <td><strong><?= esc($bast['pihak_pertama_nama'] ?? '-'); ?></strong></td>
        </tr>
        <tr>
          <td>NIP</td>
          <td>:</td>
          <td><?= esc($bast['pihak_pertama_nip'] ?: '-'); ?></td>
        </tr>
        <tr>
          <td>Jabatan</td>
          <td>:</td>
          <td><?= esc($bast['pihak_pertama_jabatan'] ?: '-'); ?></td>
        </tr>
      </table>
      <p class="mb-2">untuk selanjutnya disebut <strong>Pihak Pertama</strong> ;</p>

      <table class="mb-2" style="width: 100%; margin-left: 16px;">
        <tr>
          <td width="110">Nama</td>
          <td width="15">:</td>
          <td><strong><?= esc($bast['pihak_kedua_nama'] ?? '-'); ?></strong></td>
        </tr>
        <tr>
          <td>NIP</td>
          <td>:</td>
          <td><?= esc($bast['pihak_kedua_nip'] ?: '-'); ?></td>
        </tr>
        <tr>
          <td>Jabatan</td>
          <td>:</td>
          <td><?= esc($bast['pihak_kedua_jabatan'] ?: '-'); ?></td>
        </tr>
      </table>
      <p class="mb-3">untuk selanjutnya disebut <strong>Pihak Kedua</strong> ;</p>

      <p class="mb-2">
        Dengan ini menerangkan bahwa <strong>PIHAK PERTAMA</strong> menyerahkan kepada <strong>PIHAK KEDUA</strong> berupa <strong><?= esc($bast['jenis_barang'] ?? '-'); ?></strong> dengan rincian sebagaimana terlampir :
      </p>

      <table class="table bast-table-items mb-3" style="width: 100%;">
        <thead>
          <tr>
            <th width="5%">No</th>
            <th width="15%">Kode Barang</th>
            <th width="28%">Nama Barang / Type / Merk</th>
            <th width="34%">No. Register / NUP</th>
            <th width="18%">Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = 1; foreach ($items as $it) :
            $namaMerk = trim((string) ($it['nama_barang'] ?? '-'));
            if (!empty($it['merk_tipe'])) {
                $namaMerk .= ' / ' . $it['merk_tipe'];
            }
            $regNup = trim((string) ($it['no_register'] ?: '-')) . ' / ' . trim((string) ($it['nup'] ?: '-'));
          ?>
            <tr>
              <td class="text-center"><?= $no++; ?></td>
              <td class="text-center"><?= esc($it['kode_barang'] ?? '-'); ?></td>
              <td><?= esc($namaMerk); ?></td>
              <td style="overflow-wrap: break-word;"><?= esc($regNup); ?></td>
              <td class="text-center"><?= esc($it['keterangan'] ?: ($bast['wilker_nama'] ?? '-')); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <p class="mb-2"><strong>PIHAK PERTAMA</strong> menyerahkan kepada <strong>PIHAK KEDUA</strong> dalam kondisi baik dan lengkap.</p>
      <p class="mb-4">Demikian Berita Acara Serah Terima ini dibuat untuk dapat dilaksanakan dengan penuh tanggung jawab.</p>

      <?php
      $renderSigSlot = static function (string $role, string $label, string $nama, string $dataUri): string {
          $hasSig = $dataUri !== '';
          $imgHtml = '<img src="' . esc($dataUri, 'attr') . '" alt="TTD ' . esc($label, 'attr') . '" class="' . ($hasSig ? '' : 'd-none') . '">';
          $phHtml = '<span class="bast-sig-placeholder ' . ($hasSig ? 'd-none' : '') . '"><i class="fas fa-pen-nib text-teal mr-1"></i>Klik untuk TTD Cursor</span>';
          $btnLabel = $hasSig ? 'Ubah TTD' : 'Tanda Tangan';
          return
              '<div class="bast-sig-slot" data-role="' . esc($role, 'attr') . '" data-label="' . esc($label, 'attr') . '" data-nama="' . esc($nama, 'attr') . '" title="Klik untuk tanda tangan dengan cursor">' .
                $imgHtml . $phHtml .
              '</div>' .
              '<div class="no-print mb-1">' .
                '<button type="button" class="btn btn-xs btn-outline-teal text-teal btn-open-sig-modal" style="border-color:#0d9488;" data-role="' . esc($role, 'attr') . '" data-label="' . esc($label, 'attr') . '" data-nama="' . esc($nama, 'attr') . '">' .
                  '<i class="fas fa-signature mr-1"></i><span class="btn-sig-text">' . $btnLabel . '</span>' .
                '</button>' .
              '</div>';
      };
      ?>
      <table style="width: 100%; text-align: center;">
        <tr>
          <td width="50%" style="vertical-align: top;">
            Yang Menerima,<br>
            <strong>PIHAK KEDUA</strong>
            <?= $renderSigSlot('pihak_kedua', 'Pihak Kedua (Yang Menerima)', (string) ($bast['pihak_kedua_nama'] ?? '-'), (string) ($bast['pihak_kedua_ttd'] ?? '')); ?>
            <strong><u><?= esc($bast['pihak_kedua_nama'] ?? '-'); ?></u></strong><br>
            NIP. <?= esc($bast['pihak_kedua_nip'] ?: '-'); ?>
          </td>
          <td width="50%" style="vertical-align: top;">
            Yang Menyerahkan,<br>
            <strong>PIHAK PERTAMA</strong>
            <?= $renderSigSlot('pihak_pertama', 'Pihak Pertama (Yang Menyerahkan)', (string) ($bast['pihak_pertama_nama'] ?? '-'), (string) ($bast['pihak_pertama_ttd'] ?? '')); ?>
            <strong><u><?= esc($bast['pihak_pertama_nama'] ?? '-'); ?></u></strong><br>
            NIP. <?= esc($bast['pihak_pertama_nip'] ?: '-'); ?>
          </td>
        </tr>
        <tr>
          <td colspan="2" style="padding-top: 26px;">
            Mengetahui,<br>
            Kepala Balai Kekarantinaan Kesehatan Kelas I Bandung
            <?= $renderSigSlot('kepala_balai', 'Mengetahui (Kepala Balai)', (string) ($bast['kepala_balai_nama'] ?? '-'), (string) ($bast['kepala_balai_ttd'] ?? '')); ?>
            <strong><u><?= esc($bast['kepala_balai_nama'] ?? '-'); ?></u></strong><br>
            NIP. <?= esc($bast['kepala_balai_nip'] ?: '-'); ?>
          </td>
        </tr>
      </table>
    </div>
  </div>
</section>

<!-- Modal Tanda Tangan Cursor -->
<div class="modal fade" id="modalBastSignature" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-teal text-white py-2">
        <h6 class="modal-title font-weight-bold mb-0">
          <i class="fas fa-pen-nib mr-1"></i> Tanda Tangan Cursor — <span id="sigModalRoleLabel"></span>
        </h6>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="small text-muted mb-2">
          Penanda tangan: <strong class="text-dark" id="sigModalSignerName"></strong>
        </div>
        <canvas id="modalBastSigCanvas"></canvas>
        <div class="d-flex justify-content-between align-items-center mt-2">
          <small class="text-muted">Goreskan tanda tangan menggunakan mouse/cursor atau sentuhan.</small>
          <button type="button" class="btn btn-xs btn-outline-secondary" id="btnModalSigClear">
            <i class="fas fa-eraser mr-1"></i> Ulangi
          </button>
        </div>
      </div>
      <div class="modal-footer justify-content-between py-2">
        <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnModalSigDelete">
          <i class="fas fa-trash mr-1"></i> Hapus TTD Tersimpan
        </button>
        <div class="ml-auto d-flex" style="gap: 6px;">
          <button type="button" class="btn btn-light border btn-sm" data-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-teal bg-teal text-white btn-sm font-weight-bold" id="btnModalSigSave">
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
    var BAST_ID = <?= $idBast; ?>;
    var activeRole = '';
    var modalCanvas = document.getElementById('modalBastSigCanvas');
    var modalPad = window.createBastSignaturePad(modalCanvas, { lineWidth: 2.4 });

    function updateSlotDom(role, sigDataUrl) {
      var $slot = $('.bast-sig-slot[data-role="' + role + '"]');
      var $btnText = $('.btn-open-sig-modal[data-role="' + role + '"] .btn-sig-text');
      var $img = $slot.find('img');
      var $ph = $slot.find('.bast-sig-placeholder');
      if (sigDataUrl) {
        $img.attr('src', sigDataUrl).removeClass('d-none');
        $ph.addClass('d-none');
        $btnText.text('Ubah TTD');
      } else {
        $img.attr('src', '').addClass('d-none');
        $ph.removeClass('d-none');
        $btnText.text('Tanda Tangan');
      }
    }

    function openSigModal(role, label, nama) {
      activeRole = role;
      var currentSrc = $('.bast-sig-slot[data-role="' + role + '"] img').attr('src') || '';
      $('#sigModalRoleLabel').text(label);
      $('#sigModalSignerName').text(nama);
      $('#btnModalSigDelete').toggleClass('d-none', currentSrc === '');
      $('#modalBastSignature').data('pendingSrc', currentSrc).modal('show');
    }

    $('#modalBastSignature').on('shown.bs.modal', function() {
      var pendingSrc = $(this).data('pendingSrc') || '';
      modalPad.resize();
      if (pendingSrc) {
        modalPad.loadDataUrl(pendingSrc);
      } else {
        modalPad.clear();
      }
    });

    $(document).on('click', '.bast-sig-slot, .btn-open-sig-modal', function() {
      var $el = $(this);
      openSigModal($el.data('role'), $el.data('label'), $el.data('nama'));
    });

    $('#btnModalSigClear').on('click', function() {
      modalPad.clear();
    });

    async function submitSignature(sigValue) {
      if (!activeRole) return;
      var $saveBtn = $('#btnModalSigSave');
      var $delBtn = $('#btnModalSigDelete');
      $saveBtn.prop('disabled', true);
      $delBtn.prop('disabled', true);
      try {
        var fd = new FormData();
        fd.append('role', activeRole);
        fd.append('signature', sigValue);
        var res = await fetch('/abs/bast/save_signature/' + BAST_ID, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: fd
        });
        var json = await res.json();
        if (res.ok && json.success) {
          updateSlotDom(activeRole, json.signature || '');
          $('#modalBastSignature').modal('hide');
          Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: json.message,
            timer: 1600,
            showConfirmButton: false
          });
        } else {
          Swal.fire('Gagal', (json && json.message) || 'Gagal menyimpan tanda tangan.', 'error');
        }
      } catch (err) {
        Swal.fire('Error', 'Terjadi kesalahan koneksi saat menyimpan tanda tangan.', 'error');
      } finally {
        $saveBtn.prop('disabled', false);
        $delBtn.prop('disabled', false);
      }
    }

    $('#btnModalSigSave').on('click', function() {
      if (modalPad.isEmpty()) {
        Swal.fire('Kosong', 'Silakan goreskan tanda tangan terlebih dahulu atau gunakan tombol Hapus TTD.', 'warning');
        return;
      }
      submitSignature(modalPad.toDataURL());
    });

    $('#btnModalSigDelete').on('click', function() {
      submitSignature('');
    });
  });
</script>

<?= $this->endSection(); ?>
