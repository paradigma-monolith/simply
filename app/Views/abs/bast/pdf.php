<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>BAST <?= esc($bast['nomor_bast'] ?? ''); ?></title>
  <style>
    @page {
      margin: 14mm 18mm 14mm 18mm;
    }
    body {
      font-family: 'Times New Roman', Times, serif;
      font-size: 11pt;
      line-height: 1.45;
      color: #000000;
      margin: 0;
      padding: 0;
    }
    .kop-surat {
      width: 100%;
      margin-bottom: 12px;
    }
    .kop-surat img {
      width: 100%;
      height: auto;
    }
    .title-block {
      text-align: center;
      margin-bottom: 14px;
    }
    .title-main {
      font-size: 12.5pt;
      font-weight: bold;
      text-decoration: underline;
    }
    .title-num {
      font-size: 11pt;
      font-weight: bold;
      margin-top: 2px;
    }
    p {
      margin: 0 0 8px 0;
      text-align: justify;
    }
    .party-table {
      width: 100%;
      border-collapse: collapse;
      margin: 4px 0 6px 18px;
    }
    .party-table td {
      padding: 1.5px 2px;
      vertical-align: top;
    }
    .items-table {
      width: 100%;
      border-collapse: collapse;
      margin: 8px 0 12px 0;
      font-size: 10pt;
    }
    .items-table th,
    .items-table td {
      border: 1px solid #000000;
      padding: 5px 6px;
      vertical-align: middle;
    }
    .items-table th {
      background-color: #f2f4f7;
      text-align: center;
      font-weight: bold;
    }
    .sig-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 18px;
      text-align: center;
      page-break-inside: avoid;
    }
    .sig-space {
      height: 62px;
    }
    .text-center {
      text-align: center;
    }
  </style>
</head>
<body>
  <?php if (!empty($kop)) : ?>
    <div class="kop-surat">
      <img src="<?= $kop; ?>" alt="Kop Surat">
    </div>
  <?php endif; ?>

  <div class="title-block">
    <div class="title-main">BERITA ACARA SERAH TERIMA BARANG</div>
    <div class="title-num">NOMOR : <?= esc($bast['nomor_bast'] ?? '-'); ?></div>
  </div>

  <p>
    Pada hari ini <strong><?= esc($narasi['hari'] ?? '-'); ?></strong> tanggal <strong><?= esc($narasi['tanggal'] ?? '-'); ?></strong> bulan <strong><?= esc($narasi['bulan'] ?? '-'); ?></strong> tahun <strong><?= esc($narasi['tahun'] ?? '-'); ?></strong> bertempat di Balai Kekarantinaan Kesehatan Kelas I Bandung yang bertanda tangan di bawah ini :
  </p>

  <table class="party-table">
    <tr>
      <td width="90">Nama</td>
      <td width="14">:</td>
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
  <p>untuk selanjutnya disebut Pihak Pertama ;</p>

  <table class="party-table">
    <tr>
      <td width="90">Nama</td>
      <td width="14">:</td>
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
  <p>untuk selanjutnya disebut Pihak Kedua ;</p>

  <p>
    Dengan ini menerangkan bahwa PIHAK PERTAMA menyerahkan kepada PIHAK KEDUA berupa <strong><?= esc($bast['jenis_barang'] ?? '-'); ?></strong> dengan rincian sebagaimana terlampir :
  </p>

  <table class="items-table">
    <thead>
      <tr>
        <th width="6%">No</th>
        <th width="18%">Kode Barang</th>
        <th width="30%">Nama Barang / Type / Merk</th>
        <th width="26%">No. Register / NUP</th>
        <th width="20%">Keterangan</th>
      </tr>
    </thead>
    <tbody>
      <?php $no = 1; foreach (($items ?? []) as $it) :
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
          <td style="word-break: break-all;"><?= esc($regNup); ?></td>
          <td class="text-center"><?= esc($it['keterangan'] ?: ($bast['wilker_nama'] ?? '-')); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <p>PIHAK PERTAMA menyerahkan kepada PIHAK KEDUA dalam kondisi baik dan lengkap.</p>
  <p>Demikian Berita Acara Serah Terima ini dibuat untuk dapat dilaksanakan dengan penuh tanggung jawab.</p>

  <table class="sig-table">
    <tr>
      <td width="50%" style="vertical-align: top;">
        Yang Menerima,<br>
        <strong>PIHAK KEDUA</strong>
        <div class="sig-space"></div>
        <strong><u><?= esc($bast['pihak_kedua_nama'] ?? '-'); ?></u></strong><br>
        NIP. <?= esc($bast['pihak_kedua_nip'] ?: '-'); ?>
      </td>
      <td width="50%" style="vertical-align: top;">
        Yang Menyerahkan,<br>
        <strong>PIHAK PERTAMA</strong>
        <div class="sig-space"></div>
        <strong><u><?= esc($bast['pihak_pertama_nama'] ?? '-'); ?></u></strong><br>
        NIP. <?= esc($bast['pihak_pertama_nip'] ?: '-'); ?>
      </td>
    </tr>
    <tr>
      <td colspan="2" style="padding-top: 22px;">
        Mengetahui,<br>
        Kepala Balai Kekarantinaan Kesehatan Kelas I Bandung
        <div class="sig-space"></div>
        <strong><u><?= esc($bast['kepala_balai_nama'] ?? '-'); ?></u></strong><br>
        NIP. <?= esc($bast['kepala_balai_nip'] ?: '-'); ?>
      </td>
    </tr>
  </table>
</body>
</html>
