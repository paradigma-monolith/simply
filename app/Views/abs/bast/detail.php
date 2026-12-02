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

      <table style="width: 100%; text-align: center;">
        <tr>
          <td width="50%" style="vertical-align: top;">
            Yang Menerima,<br>
            <strong>PIHAK KEDUA</strong>
            <div style="height: 68px;"></div>
            <strong><u><?= esc($bast['pihak_kedua_nama'] ?? '-'); ?></u></strong><br>
            NIP. <?= esc($bast['pihak_kedua_nip'] ?: '-'); ?>
          </td>
          <td width="50%" style="vertical-align: top;">
            Yang Menyerahkan,<br>
            <strong>PIHAK PERTAMA</strong>
            <div style="height: 68px;"></div>
            <strong><u><?= esc($bast['pihak_pertama_nama'] ?? '-'); ?></u></strong><br>
            NIP. <?= esc($bast['pihak_pertama_nip'] ?: '-'); ?>
          </td>
        </tr>
        <tr>
          <td colspan="2" style="padding-top: 26px;">
            Mengetahui,<br>
            Kepala Balai Kekarantinaan Kesehatan Kelas I Bandung
            <div style="height: 68px;"></div>
            <strong><u><?= esc($bast['kepala_balai_nama'] ?? '-'); ?></u></strong><br>
            NIP. <?= esc($bast['kepala_balai_nip'] ?: '-'); ?>
          </td>
        </tr>
      </table>
    </div>
  </div>
</section>

<?= $this->endSection(); ?>
