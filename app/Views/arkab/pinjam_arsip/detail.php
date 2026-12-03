<?= $this->extend('layouts/adminLTE-3.2.0'); ?>
<?= $this->section('content'); ?>

<?php
use App\Libraries\ArkabPinjamArsipHelper;

$record = $record ?? [];
$jenisArr = $jenisArr ?? [];
$items = $items ?? [];
$pegawaiList = $pegawaiList ?? [];
$kop = (string) ($kop ?? '');
$idRecord = (int) ($record['id_pinjam_arsip'] ?? 0);
$st = (string) ($record['status_peminjaman'] ?? ArkabPinjamArsipHelper::resolveStatusFromRecord($record));

$pegawaiJsonMap = [];
foreach ($pegawaiList as $p) {
    $pegawaiJsonMap[(int) $p['id_data_pegawai']] = [
        'nama' => (string) ($p['nama'] ?? ''),
        'nip'  => (string) ($p['nip'] ?? ''),
    ];
}

$cbMark = static fn (bool $checked): string => $checked ? '[&#10003;]' : '[ &nbsp; ]';
?>

<style>
  .pa-sheet {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 26px 34px;
    max-width: 920px;
    margin: 0 auto;
    font-family: Arial, Helvetica, sans-serif;
    color: #000000;
    font-size: 10pt;
    line-height: 1.38;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
  }
  .pa-meta-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 8px;
    border: none;
  }
  .pa-meta-table td {
    border: none;
    padding: 1.5px 2px;
    vertical-align: top;
  }
  .pa-sheet-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 8px;
  }
  .pa-sheet-table th,
  .pa-sheet-table td {
    border: 1px solid #000000;
    padding: 4px 7px;
    vertical-align: top;
  }
  .pa-sheet-table th {
    background: #E6EAF0;
    text-align: center;
    vertical-align: middle;
    font-weight: bold;
  }
  .pa-sheet-table td.pa-lbl-cell {
    background: #F2F4F7;
    font-weight: bold;
  }
  .pa-sec-title {
    font-weight: bold;
    margin: 9px 0 4px 0;
    font-size: 10pt;
  }
  .pa-sig-slot {
    height: 54px;
    margin: 4px auto;
    max-width: 190px;
    border: 1px dashed #cbd5e1;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease;
    padding: 2px;
  }
  .pa-sig-slot.has-sig {
    border-color: transparent;
  }
  .pa-sig-row-e td {
    padding-top: 6px;
    padding-bottom: 14px;
  }
  .pa-sig-row-e .pa-sig-slot {
    height: 62px;
    margin: 6px auto 8px auto;
  }
  .pa-sig-slot:hover {
    border-color: #0d9488;
    background-color: #f0fdfa;
  }
  .pa-sig-slot img {
    max-height: 50px;
    max-width: 180px;
    width: auto;
    height: auto;
    display: block;
  }
  .pa-sig-placeholder {
    font-family: sans-serif;
    font-size: 0.72rem;
    color: #64748b;
  }
  #modalDetailSigCanvas {
    width: 100%;
    height: 205px;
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
      <div class="alert alert-success alert-dismissible fade show mx-auto" style="max-width: 920px;">
        <i class="fas fa-check-circle mr-1"></i> <?= esc(session()->getFlashdata('pesan')); ?>
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
      </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mx-auto" style="max-width: 920px; gap: 8px;">
      <div class="d-flex align-items-center" style="gap: 8px;">
        <a href="/tata_naskah_dinas/pinjam_arsip" class="btn btn-light border btn-sm font-weight-bold">
          <i class="fas fa-arrow-left mr-1"></i> Daftar Pinjam Arsip
        </a>
        <span class="badge <?= $st === 'Dikembalikan' ? 'badge-success' : ($st === 'Dipinjam' ? 'badge-warning' : 'badge-primary'); ?> px-2 py-1">
          Status: <?= esc($st); ?>
        </span>
      </div>
      <div class="d-flex flex-wrap" style="gap: 6px;">
        <a href="/tata_naskah_dinas/pinjam_arsip/edit/<?= $idRecord; ?>" class="btn btn-warning btn-sm font-weight-bold">
          <i class="fas fa-edit mr-1"></i> Edit
        </a>
        <button type="button" class="btn btn-teal btn-sm font-weight-bold text-white" style="background-color:#0d9488;" data-toggle="modal" data-target="#modalPengembalian">
          <i class="fas fa-undo-alt mr-1"></i> Catat Pengembalian (Bagian E)
        </button>
        <a href="/tata_naskah_dinas/pinjam_arsip/pdf/<?= $idRecord; ?>" target="_blank" class="btn btn-primary btn-sm font-weight-bold">
          <i class="fas fa-print mr-1"></i> Cetak PDF
        </a>
        <a href="/tata_naskah_dinas/pinjam_arsip/pdf/<?= $idRecord; ?>?download=1" class="btn btn-success btn-sm font-weight-bold">
          <i class="fas fa-download mr-1"></i> Download PDF
        </a>
      </div>
    </div>

    <div class="pa-sheet">
      <?php if ($kop !== '') : ?>
        <div class="mb-3">
          <img src="<?= $kop; ?>" alt="Kop Surat BKK Bandung" style="width: 100%; height: auto;">
        </div>
      <?php endif; ?>

      <div class="text-center" style="font-size: 12pt; font-weight: bold; margin-top: 4px; margin-bottom: 14px;">
        FORMULIR PEMINJAMAN ARSIP
      </div>

      <!-- HEADER METADATA (tanpa garis tabel sesuai template Srikandi) -->
      <?php
        $detailSetting = $setting ?? ArkabPinjamArsipHelper::normalizeSettingRow(null);
        $displayNomorDetail = (($detailSetting['pdf_nomor_mode'] ?? 'srikandi') === ArkabPinjamArsipHelper::PDF_NOMOR_MODE_REGISTRASI)
            ? esc($record['nomor_registrasi'] ?? '-')
            : '${nomor_naskah}';
        $pernyataanDetail = (string) ($detailSetting['pernyataan_tanggung_jawab'] ?? ArkabPinjamArsipHelper::DEFAULT_PERNYATAAN_TANGGUNG_JAWAB);
      ?>
      <table class="pa-meta-table">
        <tr>
          <td width="19%">Tanggal Pengajuan</td>
          <td width="2%">:</td>
          <td width="29%"><?= !empty($record['tanggal_pengajuan']) ? esc(mediumdate_indo($record['tanggal_pengajuan'])) : '-'; ?></td>
          <td width="18%">Nomor Registrasi</td>
          <td width="2%">:</td>
          <td width="30%"><?= $displayNomorDetail; ?></td>
        </tr>
        <tr>
          <td></td>
          <td></td>
          <td></td>
          <td>Batas Waktu</td>
          <td>:</td>
          <td><?= (int) ($record['batas_waktu_hari'] ?? 7); ?> Hari</td>
        </tr>
      </table>

      <!-- A. IDENTITAS PEMINJAM -->
      <div class="pa-sec-title">A. IDENTITAS PEMINJAM</div>
      <table class="pa-sheet-table">
        <tr>
          <td width="24%" class="pa-lbl-cell">Nama Lengkap</td>
          <td width="3%" class="text-center">:</td>
          <td><strong><?= esc($record['nama_peminjam'] ?? '-'); ?></strong></td>
        </tr>
        <tr>
          <td class="pa-lbl-cell">NIP</td>
          <td class="text-center">:</td>
          <td><?= esc(($record['nip_peminjam'] ?? '') ?: '-'); ?></td>
        </tr>
        <tr>
          <td class="pa-lbl-cell">Jabatan / Pangkat</td>
          <td class="text-center">:</td>
          <td><?= esc(($record['jabatan_pangkat'] ?? '') ?: '-'); ?></td>
        </tr>
        <tr>
          <td class="pa-lbl-cell">Unit Kerja</td>
          <td class="text-center">:</td>
          <td><?= esc(($record['unit_kerja'] ?? '') ?: '-'); ?></td>
        </tr>
        <tr>
          <td class="pa-lbl-cell">Tujuan Peminjaman</td>
          <td class="text-center">:</td>
          <td>
            <?php $tuj = (string) ($record['tujuan_peminjaman'] ?? ''); ?>
            <?= $cbMark($tuj === 'Kedinasan'); ?> Kedinasan &nbsp;&nbsp;
            <?= $cbMark($tuj === 'Penelitian'); ?> Penelitian &nbsp;&nbsp;
            <?= $cbMark($tuj === 'Layanan Publik'); ?> Layanan Publik &nbsp;&nbsp;
            <?= $cbMark($tuj === 'Lainnya'); ?> Lainnya: <?= $tuj === 'Lainnya' ? esc(($record['tujuan_lainnya'] ?? '') ?: '-') : '.........................'; ?>
            <div class="mt-1"><strong>Uraian Keperluan:</strong> <?= esc(($record['uraian_keperluan'] ?? '') ?: '-'); ?></div>
          </td>
        </tr>
      </table>

      <!-- B. JENIS / BENTUK ARSIP -->
      <div class="pa-sec-title">B. JENIS / BENTUK ARSIP YANG DIPINJAM</div>
      <table class="pa-sheet-table">
        <?php $opts = ArkabPinjamArsipHelper::JENIS_ARSIP_OPTIONS; ?>
        <tr>
          <td width="50%"><?= $cbMark(in_array($opts[0], $jenisArr, true)); ?> <?= esc($opts[0]); ?></td>
          <td width="50%"><?= $cbMark(in_array($opts[1], $jenisArr, true)); ?> <?= esc($opts[1]); ?></td>
        </tr>
        <tr>
          <td><?= $cbMark(in_array($opts[2], $jenisArr, true)); ?> <?= esc($opts[2]); ?></td>
          <td><?= $cbMark(in_array($opts[3], $jenisArr, true)); ?> <?= esc($opts[3]); ?></td>
        </tr>
      </table>

      <!-- C. RINCIAN ARSIP -->
      <div class="pa-sec-title">C. RINCIAN ARSIP YANG DIPINJAM</div>
      <table class="pa-sheet-table">
        <thead>
          <tr>
            <th width="6%">No.</th>
            <th width="16%">Kode / No. Arsip</th>
            <th width="34%">Judul / Uraian Informasi Arsip</th>
            <th width="14%">Tahun / Kurun</th>
            <th width="11%">Jumlah</th>
            <th width="19%">Keterangan / Kondisi</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $displayCount = max(3, count($items));
            for ($i = 0; $i < $displayCount; $i++) :
              $it = $items[$i] ?? null;
          ?>
            <tr>
              <td class="text-center"><?= $i + 1; ?>.</td>
              <td><?= esc($it['kode_arsip'] ?? ''); ?></td>
              <td><?= esc($it['judul_arsip'] ?? ''); ?></td>
              <td class="text-center"><?= esc($it['tahun_kurun'] ?? ''); ?></td>
              <td class="text-center"><?= esc($it['jumlah'] ?? ''); ?></td>
              <td><?= esc($it['keterangan_kondisi'] ?? ''); ?></td>
            </tr>
          <?php endfor; ?>
        </tbody>
      </table>

      <!-- D. PERNYATAAN TANGGUNG JAWAB & PENGESAHAN -->
      <div class="pa-sec-title">D. PERNYATAAN TANGGUNG JAWAB &amp; PENGESAHAN</div>
      <p style="margin-bottom: 6px; text-align: justify; font-style: italic;">
        <?= esc($pernyataanDetail); ?>
      </p>
      <table class="pa-sheet-table text-center">
        <tr>
          <td width="33.33%">
            Menyetujui,<br>
            Pimpinan Unit Kearsipan / Atasan
            <div class="pa-sig-slot <?= !empty($record['pimpinan_ttd']) ? 'has-sig' : ''; ?>" data-role="pimpinan" data-label="Menyetujui — Pimpinan Unit Kearsipan / Atasan" data-name="<?= esc($record['pimpinan_nama'] ?? '', 'attr'); ?>" data-nip="<?= esc($record['pimpinan_nip'] ?? '', 'attr'); ?>">
              <?php if (!empty($record['pimpinan_ttd'])) : ?>
                <img src="<?= esc($record['pimpinan_ttd'], 'attr'); ?>" alt="TTD Pimpinan">
              <?php else : ?>
                <span class="pa-sig-placeholder"><i class="fas fa-pen-nib mr-1"></i>Klik untuk TTD Cursor</span>
              <?php endif; ?>
            </div>
            <strong>(<?= esc(($record['pimpinan_nama'] ?? '') ?: '........................................'); ?>)</strong><br>
            NIP. <?= esc(($record['pimpinan_nip'] ?? '') ?: '...................................'); ?>
          </td>
          <td width="33.33%">
            Petugas Layanan / Arsiparis,<br>&nbsp;
            <div class="pa-sig-slot <?= !empty($record['petugas_ttd']) ? 'has-sig' : ''; ?>" data-role="petugas" data-label="Petugas Layanan / Arsiparis" data-name="<?= esc($record['petugas_nama'] ?? '', 'attr'); ?>" data-nip="<?= esc($record['petugas_nip'] ?? '', 'attr'); ?>">
              <?php if (!empty($record['petugas_ttd'])) : ?>
                <img src="<?= esc($record['petugas_ttd'], 'attr'); ?>" alt="TTD Petugas">
              <?php else : ?>
                <span class="pa-sig-placeholder"><i class="fas fa-pen-nib mr-1"></i>Klik untuk TTD Cursor</span>
              <?php endif; ?>
            </div>
            <strong>(<?= esc(($record['petugas_nama'] ?? '') ?: '........................................'); ?>)</strong><br>
            NIP. <?= esc(($record['petugas_nip'] ?? '') ?: '...................................'); ?>
          </td>
          <td width="33.33%">
            Peminjam / Pemohon,<br>&nbsp;
            <div class="pa-sig-slot <?= !empty($record['peminjam_ttd']) ? 'has-sig' : ''; ?>" data-role="peminjam" data-label="Peminjam / Pemohon" data-name="<?= esc($record['nama_peminjam'] ?? '', 'attr'); ?>" data-nip="<?= esc($record['nip_peminjam'] ?? '', 'attr'); ?>">
              <?php if (!empty($record['peminjam_ttd'])) : ?>
                <img src="<?= esc($record['peminjam_ttd'], 'attr'); ?>" alt="TTD Peminjam">
              <?php else : ?>
                <span class="pa-sig-placeholder"><i class="fas fa-pen-nib mr-1"></i>Klik untuk TTD Cursor</span>
              <?php endif; ?>
            </div>
            <strong>(<?= esc(($record['nama_peminjam'] ?? '') ?: '........................................'); ?>)</strong><br>
            NIP/ID. <?= esc(($record['nip_peminjam'] ?? '') ?: '................................'); ?>
          </td>
        </tr>
      </table>

      <!-- E. CATATAN PENGEMBALIAN ARSIP -->
      <div class="pa-sec-title">E. CATATAN PENGEMBALIAN ARSIP <span style="font-weight: normal;">(Diisi oleh Petugas saat Pengembalian)</span></div>
      <table class="pa-sheet-table">
        <tr>
          <td width="50%">
            Tanggal Pinjam &nbsp;&nbsp;: <strong><?= !empty($record['tanggal_pinjam']) ? esc(mediumdate_indo($record['tanggal_pinjam'])) : '..............................'; ?></strong><br>
            Tanggal Kembali : <strong><?= !empty($record['tanggal_kembali']) ? esc(mediumdate_indo($record['tanggal_kembali'])) : '..............................'; ?></strong>
          </td>
          <td width="50%">
            Kondisi Arsip saat Kembali:<br>
            <?php $kond = (string) ($record['kondisi_kembali'] ?? ''); ?>
            <?= $cbMark($kond === 'Lengkap & Baik'); ?> Lengkap &amp; Baik &nbsp;&nbsp;
            <?= $cbMark($kond === 'Rusak/Kurang'); ?> Rusak/Kurang: <?= $kond === 'Rusak/Kurang' ? esc(($record['kondisi_kembali_catatan'] ?? '') ?: '-') : '..................'; ?>
          </td>
        </tr>
        <tr class="text-center pa-sig-row-e">
          <td>
            Yang Mengembalikan (Peminjam),<br>&nbsp;
            <div class="pa-sig-slot <?= !empty($record['kembali_peminjam_ttd']) ? 'has-sig' : ''; ?>" data-role="kembali_peminjam" data-label="Yang Mengembalikan (Peminjam)" data-name="<?= esc((($record['kembali_peminjam_nama'] ?? '') ?: ($record['nama_peminjam'] ?? '')), 'attr'); ?>" data-nip="">
              <?php if (!empty($record['kembali_peminjam_ttd'])) : ?>
                <img src="<?= esc($record['kembali_peminjam_ttd'], 'attr'); ?>" alt="TTD Pengembali">
              <?php else : ?>
                <span class="pa-sig-placeholder"><i class="fas fa-pen-nib mr-1"></i>Klik untuk TTD Cursor</span>
              <?php endif; ?>
            </div>
            <strong>(<?= esc((($record['kembali_peminjam_nama'] ?? '') ?: ($record['nama_peminjam'] ?? '')) ?: '........................................'); ?>)</strong>
          </td>
          <td>
            Penerima Kembali (Petugas Arsip),<br>&nbsp;
            <div class="pa-sig-slot <?= !empty($record['kembali_petugas_ttd']) ? 'has-sig' : ''; ?>" data-role="kembali_petugas" data-label="Penerima Kembali (Petugas Arsip)" data-name="<?= esc((($record['kembali_petugas_nama'] ?? '') ?: ($record['petugas_nama'] ?? '')), 'attr'); ?>" data-nip="">
              <?php if (!empty($record['kembali_petugas_ttd'])) : ?>
                <img src="<?= esc($record['kembali_petugas_ttd'], 'attr'); ?>" alt="TTD Penerima Kembali">
              <?php else : ?>
                <span class="pa-sig-placeholder"><i class="fas fa-pen-nib mr-1"></i>Klik untuk TTD Cursor</span>
              <?php endif; ?>
            </div>
            <strong>(<?= esc((($record['kembali_petugas_nama'] ?? '') ?: ($record['petugas_nama'] ?? '')) ?: '........................................'); ?>)</strong>
          </td>
        </tr>
      </table>
    </div>
  </div>
</section>

<!-- Modal Tanda Tangan Cursor -->
<div class="modal fade" id="modalDetailSig" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-teal text-white py-2">
        <h5 class="modal-title font-weight-bold" style="font-size: 0.98rem;">
          <i class="fas fa-pen-nib mr-1"></i> <span id="detailSigModalTitle">Tanda Tangan Cursor</span>
        </h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="detailSigRole" value="">
        <div id="detailSigIdentityWrap" class="mb-2">
          <div class="form-group mb-2">
            <label class="small font-weight-bold mb-1">Pilih dari DUK <span class="text-muted font-weight-normal">(opsional)</span></label>
            <select id="detailSigPegawaiSelect" class="form-control form-control-sm">
              <option value="0">-- Isi / Pertahankan Nama di Bawah --</option>
              <?php foreach ($pegawaiList as $p) : ?>
                <option value="<?= (int) $p['id_data_pegawai']; ?>"><?= esc($p['nama']); ?><?= !empty($p['nip']) ? ' (' . esc($p['nip']) . ')' : ''; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <div class="col-7">
              <label class="small font-weight-bold mb-1">Nama Penanda Tangan</label>
              <input type="text" id="detailSigName" class="form-control form-control-sm" placeholder="Nama lengkap...">
            </div>
            <div class="col-5">
              <label class="small font-weight-bold mb-1">NIP</label>
              <input type="text" id="detailSigNip" class="form-control form-control-sm" placeholder="NIP...">
            </div>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-1">
          <small class="font-weight-bold text-dark">Goreskan tanda tangan di area bawah:</small>
          <button type="button" class="btn btn-outline-secondary btn-xs" id="btnDetailSigClear">
            <i class="fas fa-eraser mr-1"></i> Bersihkan
          </button>
        </div>
        <canvas id="modalDetailSigCanvas"></canvas>
      </div>
      <div class="modal-footer justify-content-between py-2">
        <button type="button" class="btn btn-outline-danger btn-sm" id="btnDetailSigDelete">
          <i class="fas fa-trash mr-1"></i> Hapus TTD
        </button>
        <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btnDetailSigSave">
          <i class="fas fa-save mr-1"></i> Simpan Tanda Tangan
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Catat Pengembalian (Bagian E) -->
<div class="modal fade" id="modalPengembalian" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <form action="/tata_naskah_dinas/pinjam_arsip/pengembalian/<?= $idRecord; ?>" method="post">
        <div class="modal-header bg-dark text-white py-2">
          <h5 class="modal-title font-weight-bold" style="font-size: 0.98rem;">
            <i class="fas fa-undo-alt mr-1"></i> Catatan Pengembalian Arsip (Bagian E)
          </h5>
          <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-row">
            <div class="col-6 mb-2">
              <label class="small font-weight-bold mb-1">Tanggal Pinjam</label>
              <input type="date" name="tanggal_pinjam" class="form-control form-control-sm" value="<?= esc($record['tanggal_pinjam'] ?: ($record['tanggal_pengajuan'] ?? date('Y-m-d'))); ?>">
            </div>
            <div class="col-6 mb-2">
              <label class="small font-weight-bold mb-1">Tanggal Kembali</label>
              <input type="date" name="tanggal_kembali" class="form-control form-control-sm" value="<?= esc($record['tanggal_kembali'] ?? ''); ?>">
            </div>
          </div>
          <div class="form-group mb-2">
            <label class="small font-weight-bold mb-1">Kondisi Arsip saat Kembali</label>
            <?php $kondCur = (string) ($record['kondisi_kembali'] ?? 'Lengkap & Baik'); ?>
            <div class="d-flex" style="gap: 16px;">
              <div class="custom-control custom-radio">
                <input class="custom-control-input kondisi-radio" type="radio" id="kondBaik" name="kondisi_kembali" value="Lengkap & Baik" <?= $kondCur !== 'Rusak/Kurang' ? 'checked' : ''; ?>>
                <label class="custom-control-label small" for="kondBaik">Lengkap &amp; Baik</label>
              </div>
              <div class="custom-control custom-radio">
                <input class="custom-control-input kondisi-radio" type="radio" id="kondRusak" name="kondisi_kembali" value="Rusak/Kurang" <?= $kondCur === 'Rusak/Kurang' ? 'checked' : ''; ?>>
                <label class="custom-control-label small" for="kondRusak">Rusak / Kurang</label>
              </div>
            </div>
            <input type="text" name="kondisi_kembali_catatan" id="kondisiCatatanInput" class="form-control form-control-sm mt-2"
              style="<?= $kondCur === 'Rusak/Kurang' ? '' : 'display:none;'; ?>"
              value="<?= esc($record['kondisi_kembali_catatan'] ?? ''); ?>" placeholder="Jelaskan bagian yang rusak/kurang...">
          </div>
          <div class="form-row">
            <div class="col-6">
              <label class="small font-weight-bold mb-1">Nama Yang Mengembalikan</label>
              <input type="text" name="kembali_peminjam_nama" class="form-control form-control-sm" value="<?= esc($record['kembali_peminjam_nama'] ?: ($record['nama_peminjam'] ?? '')); ?>">
            </div>
            <div class="col-6">
              <label class="small font-weight-bold mb-1">Nama Penerima Kembali (Petugas)</label>
              <input type="text" name="kembali_petugas_nama" class="form-control form-control-sm" value="<?= esc($record['kembali_petugas_nama'] ?: ($record['petugas_nama'] ?? (session()->get('nama') ?? ''))); ?>">
            </div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
          <button type="submit" class="btn btn-success btn-sm font-weight-bold">
            <i class="fas fa-save mr-1"></i> Simpan Catatan Pengembalian
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?= $this->include('abs/bast/_signature_pad_script'); ?>
<script>
$(function() {
  var idRecord = <?= $idRecord; ?>;
  var pegawaiMap = <?= json_encode($pegawaiJsonMap, JSON_UNESCAPED_UNICODE); ?>;
  var sigPad = window.createBastSignaturePad(document.getElementById('modalDetailSigCanvas'), {
    penColor: '#0f172a',
    lineWidth: 2.2
  });

  $('.kondisi-radio').on('change', function() {
    if ($('input[name="kondisi_kembali"]:checked').val() === 'Rusak/Kurang') {
      $('#kondisiCatatanInput').show().focus();
    } else {
      $('#kondisiCatatanInput').hide().val('');
    }
  });

  $('#detailSigPegawaiSelect').on('change', function() {
    var meta = pegawaiMap[$(this).val()];
    if (!meta) return;
    $('#detailSigName').val(meta.nama || '');
    $('#detailSigNip').val(meta.nip || '');
  });

  $('.pa-sig-slot').on('click', function() {
    var role = $(this).data('role');
    var label = $(this).data('label');
    var name = $(this).data('name') || '';
    var nip = $(this).data('nip') || '';
    var imgEl = $(this).find('img').get(0);

    $('#detailSigRole').val(role);
    $('#detailSigModalTitle').text(label);
    $('#detailSigPegawaiSelect').val('0');
    $('#detailSigName').val(name);
    $('#detailSigNip').val(nip);
    $('#detailSigNip').closest('.col-5').toggle(role === 'pimpinan' || role === 'petugas');
    $('#detailSigIdentityWrap').toggle(role !== 'peminjam');

    $('#modalDetailSig').data('existing-src', imgEl ? imgEl.src : '');
    $('#modalDetailSig').modal('show');
  });

  $('#modalDetailSig').on('shown.bs.modal', function() {
    if (!sigPad) return;
    sigPad.resize();
    var existingSrc = $(this).data('existing-src') || '';
    if (existingSrc) {
      sigPad.loadDataUrl(existingSrc);
    } else {
      sigPad.clear();
    }
  });

  $('#btnDetailSigClear').on('click', function() {
    if (sigPad) sigPad.clear();
  });

  function sendSig(sigVal) {
    $.post('/tata_naskah_dinas/pinjam_arsip/save_signature/' + idRecord, {
      role: $('#detailSigRole').val(),
      signer_name: $('#detailSigName').val(),
      signer_nip: $('#detailSigNip').val(),
      signature: sigVal
    }, function(res) {
      if (res && res.success) {
        location.reload();
      } else {
        Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan TTD.', 'error');
      }
    }, 'json').fail(function(xhr) {
      Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan.', 'error');
    });
  }

  $('#btnDetailSigSave').on('click', function() {
    if (!sigPad || sigPad.isEmpty()) {
      Swal.fire('Tanda Tangan Kosong', 'Silakan goreskan tanda tangan dengan cursor terlebih dahulu.', 'warning');
      return;
    }
    sendSig(sigPad.getDataUrl());
  });

  $('#btnDetailSigDelete').on('click', function() {
    if (sigPad) sigPad.clear();
    sendSig('');
  });
});
</script>

<?= $this->endSection(); ?>
