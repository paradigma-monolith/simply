<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Formulir Peminjaman Arsip <?= esc($record['nomor_registrasi'] ?? ''); ?></title>
  <style>
    @page {
      margin: 8mm 14mm 8mm 14mm;
    }
    body {
      font-family: Helvetica, Arial, 'DejaVu Sans', sans-serif;
      font-size: 9pt;
      line-height: 1.3;
      color: #000000;
      margin: 0;
      padding: 0;
    }
    .kop-surat {
      width: 100%;
      margin-bottom: 6px;
    }
    .kop-surat img {
      width: 100%;
      height: auto;
      display: block;
    }
    .title-main {
      text-align: center;
      font-size: 11.5pt;
      font-weight: bold;
      margin-bottom: 6px;
    }
    table.meta-tbl {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 6px;
      border: none;
    }
    table.meta-tbl td {
      border: none;
      padding: 1.5px 2px;
      vertical-align: top;
    }
    table.form-tbl {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 6px;
    }
    table.form-tbl th,
    table.form-tbl td {
      border: 1px solid #000000;
      padding: 3.5px 6px;
      vertical-align: top;
    }
    table.form-tbl th {
      background-color: #E6EAF0;
      text-align: center;
      vertical-align: middle;
      font-weight: bold;
    }
    table.form-tbl td.lbl-cell {
      background-color: #F2F4F7;
      font-weight: bold;
    }
    .sec-title {
      font-weight: bold;
      font-size: 9.5pt;
      margin: 7px 0 3px 0;
    }
    .text-center {
      text-align: center;
    }
    .cb-mark {
      font-family: 'DejaVu Sans', sans-serif;
    }
    .sig-space {
      height: 46px;
      line-height: 46px;
      text-align: center;
      margin: 3px 0;
    }
    .sig-img {
      max-height: 44px;
      max-width: 165px;
      width: auto;
      height: auto;
      vertical-align: middle;
    }
    .no-break {
      page-break-inside: avoid;
    }
  </style>
</head>
<body>
<?php
use App\Libraries\ArkabPinjamArsipHelper;

$record = $record ?? [];
$jenisArr = $jenisArr ?? [];
$items = $items ?? [];
$kop = (string) ($kop ?? '');
$cbMark = static fn (bool $checked): string => $checked
    ? '<span class="cb-mark">[&#10003;]</span>'
    : '[ &nbsp; ]';
$opts = ArkabPinjamArsipHelper::JENIS_ARSIP_OPTIONS;
$tuj = (string) ($record['tujuan_peminjaman'] ?? '');
$kond = (string) ($record['kondisi_kembali'] ?? '');
$pdfSetting = $setting ?? ArkabPinjamArsipHelper::normalizeSettingRow(null);
$displayNomorPdf = (($pdfSetting['pdf_nomor_mode'] ?? 'srikandi') === ArkabPinjamArsipHelper::PDF_NOMOR_MODE_REGISTRASI)
    ? esc($record['nomor_registrasi'] ?? '-')
    : '${nomor_naskah}';
$pernyataanPdf = (string) ($pdfSetting['pernyataan_tanggung_jawab'] ?? ArkabPinjamArsipHelper::DEFAULT_PERNYATAAN_TANGGUNG_JAWAB);
?>

  <?php if ($kop !== '') : ?>
    <div class="kop-surat">
      <img src="<?= $kop; ?>" alt="Kop Surat BKK Bandung">
    </div>
  <?php endif; ?>

  <div class="title-main">FORMULIR PEMINJAMAN ARSIP</div>

  <table class="meta-tbl">
    <tr>
      <td width="19%">Tanggal Pengajuan</td>
      <td width="2%">:</td>
      <td width="29%"><?= !empty($record['tanggal_pengajuan']) ? esc(mediumdate_indo($record['tanggal_pengajuan'])) : '-'; ?></td>
      <td width="18%">Nomor Registrasi</td>
      <td width="2%">:</td>
      <td width="30%"><?= $displayNomorPdf; ?></td>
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

  <div class="sec-title">A. IDENTITAS PEMINJAM</div>
  <table class="form-tbl">
    <tr>
      <td width="24%" class="lbl-cell">Nama Lengkap</td>
      <td width="3%" class="text-center">:</td>
      <td><strong><?= esc($record['nama_peminjam'] ?? '-'); ?></strong></td>
    </tr>
    <tr>
      <td class="lbl-cell">NIP</td>
      <td class="text-center">:</td>
      <td><?= esc(($record['nip_peminjam'] ?? '') ?: '-'); ?></td>
    </tr>
    <tr>
      <td class="lbl-cell">Jabatan / Pangkat</td>
      <td class="text-center">:</td>
      <td><?= esc(($record['jabatan_pangkat'] ?? '') ?: '-'); ?></td>
    </tr>
    <tr>
      <td class="lbl-cell">Unit Kerja</td>
      <td class="text-center">:</td>
      <td><?= esc(($record['unit_kerja'] ?? '') ?: '-'); ?></td>
    </tr>
    <tr>
      <td class="lbl-cell">Tujuan Peminjaman</td>
      <td class="text-center">:</td>
      <td>
        <?= $cbMark($tuj === 'Kedinasan'); ?> Kedinasan &nbsp;&nbsp;
        <?= $cbMark($tuj === 'Penelitian'); ?> Penelitian &nbsp;&nbsp;
        <?= $cbMark($tuj === 'Layanan Publik'); ?> Layanan Publik &nbsp;&nbsp;
        <?= $cbMark($tuj === 'Lainnya'); ?> Lainnya: <?= $tuj === 'Lainnya' ? esc(($record['tujuan_lainnya'] ?? '') ?: '-') : '.........................'; ?>
        <div style="margin-top: 3px;"><strong>Uraian Keperluan:</strong> <?= esc(($record['uraian_keperluan'] ?? '') ?: '-'); ?></div>
      </td>
    </tr>
  </table>

  <div class="sec-title">B. JENIS / BENTUK ARSIP YANG DIPINJAM</div>
  <table class="form-tbl">
    <tr>
      <td width="50%"><?= $cbMark(in_array($opts[0], $jenisArr, true)); ?> <?= esc($opts[0]); ?></td>
      <td width="50%"><?= $cbMark(in_array($opts[1], $jenisArr, true)); ?> <?= esc($opts[1]); ?></td>
    </tr>
    <tr>
      <td><?= $cbMark(in_array($opts[2], $jenisArr, true)); ?> <?= esc($opts[2]); ?></td>
      <td><?= $cbMark(in_array($opts[3], $jenisArr, true)); ?> <?= esc($opts[3]); ?></td>
    </tr>
  </table>

  <div class="sec-title">C. RINCIAN ARSIP YANG DIPINJAM</div>
  <table class="form-tbl">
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
          <td><?= ($it && !empty($it['kode_arsip'])) ? esc($it['kode_arsip']) : '&nbsp;'; ?></td>
          <td><?= ($it && !empty($it['judul_arsip'])) ? esc($it['judul_arsip']) : '&nbsp;'; ?></td>
          <td class="text-center"><?= ($it && !empty($it['tahun_kurun'])) ? esc($it['tahun_kurun']) : '&nbsp;'; ?></td>
          <td class="text-center"><?= ($it && !empty($it['jumlah'])) ? esc($it['jumlah']) : '&nbsp;'; ?></td>
          <td><?= ($it && !empty($it['keterangan_kondisi'])) ? esc($it['keterangan_kondisi']) : '&nbsp;'; ?></td>
        </tr>
      <?php endfor; ?>
    </tbody>
  </table>

  <div class="no-break">
    <div class="sec-title">D. PERNYATAAN TANGGUNG JAWAB &amp; PENGESAHAN</div>
    <div style="margin-bottom: 5px; text-align: justify; font-style: italic;">
      <?= esc($pernyataanPdf); ?>
    </div>
    <table class="form-tbl text-center">
      <tr>
        <td width="33.33%">
          Menyetujui,<br>
          Pimpinan Unit Kearsipan / Atasan
          <div class="sig-space">
            <?php if (!empty($record['pimpinan_ttd'])) : ?>
              <img src="<?= esc($record['pimpinan_ttd'], 'attr'); ?>" alt="TTD Pimpinan" class="sig-img">
            <?php endif; ?>
          </div>
          <strong>( <?= esc(($record['pimpinan_nama'] ?? '') ?: '........................................'); ?> )</strong><br>
          NIP. <?= esc(($record['pimpinan_nip'] ?? '') ?: '...................................'); ?>
        </td>
        <td width="33.33%">
          Petugas Layanan / Arsiparis,<br>&nbsp;
          <div class="sig-space">
            <?php if (!empty($record['petugas_ttd'])) : ?>
              <img src="<?= esc($record['petugas_ttd'], 'attr'); ?>" alt="TTD Petugas" class="sig-img">
            <?php endif; ?>
          </div>
          <strong>( <?= esc(($record['petugas_nama'] ?? '') ?: '........................................'); ?> )</strong><br>
          NIP. <?= esc(($record['petugas_nip'] ?? '') ?: '...................................'); ?>
        </td>
        <td width="33.33%">
          Peminjam / Pemohon,<br>&nbsp;
          <div class="sig-space">
            <?php if (!empty($record['peminjam_ttd'])) : ?>
              <img src="<?= esc($record['peminjam_ttd'], 'attr'); ?>" alt="TTD Peminjam" class="sig-img">
            <?php endif; ?>
          </div>
          <strong>( <?= esc(($record['nama_peminjam'] ?? '') ?: '........................................'); ?> )</strong><br>
          NIP/ID. <?= esc(($record['nip_peminjam'] ?? '') ?: '................................'); ?>
        </td>
      </tr>
    </table>
  </div>

  <div class="no-break">
    <div class="sec-title">E. CATATAN PENGEMBALIAN ARSIP <span style="font-weight: normal;">(Diisi oleh Petugas saat Pengembalian)</span></div>
    <table class="form-tbl">
      <tr>
        <td width="50%">
          Tanggal Pinjam &nbsp;&nbsp;: <strong><?= !empty($record['tanggal_pinjam']) ? esc(mediumdate_indo($record['tanggal_pinjam'])) : '..............................'; ?></strong><br>
          Tanggal Kembali : <strong><?= !empty($record['tanggal_kembali']) ? esc(mediumdate_indo($record['tanggal_kembali'])) : '..............................'; ?></strong>
        </td>
        <td width="50%">
          Kondisi Arsip saat Kembali:<br>
          <?= $cbMark($kond === 'Lengkap & Baik'); ?> Lengkap &amp; Baik &nbsp;&nbsp;
          <?= $cbMark($kond === 'Rusak/Kurang'); ?> Rusak/Kurang: <?= $kond === 'Rusak/Kurang' ? esc(($record['kondisi_kembali_catatan'] ?? '') ?: '-') : '..................'; ?>
        </td>
      </tr>
      <tr class="text-center">
        <td>
          Yang Mengembalikan (Peminjam),
          <div class="sig-space">
            <?php if (!empty($record['kembali_peminjam_ttd'])) : ?>
              <img src="<?= esc($record['kembali_peminjam_ttd'], 'attr'); ?>" alt="TTD Pengembali" class="sig-img">
            <?php endif; ?>
          </div>
          <strong>( <?= esc((($record['kembali_peminjam_nama'] ?? '') ?: ($record['nama_peminjam'] ?? '')) ?: '........................................'); ?> )</strong>
        </td>
        <td>
          Penerima Kembali (Petugas Arsip),
          <div class="sig-space">
            <?php if (!empty($record['kembali_petugas_ttd'])) : ?>
              <img src="<?= esc($record['kembali_petugas_ttd'], 'attr'); ?>" alt="TTD Penerima" class="sig-img">
            <?php endif; ?>
          </div>
          <strong>( <?= esc((($record['kembali_petugas_nama'] ?? '') ?: ($record['petugas_nama'] ?? '')) ?: '........................................'); ?> )</strong>
        </td>
      </tr>
    </table>
  </div>
</body>
</html>
