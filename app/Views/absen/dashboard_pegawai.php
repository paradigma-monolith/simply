<?= $this->extend('layouts/adminLTE-3.2.0'); ?>

<?= $this->section('content'); ?>
<style>
  .absen-dash-wrap {
    padding: 0 4px 20px;
  }
  .absen-dash-hero {
    background: linear-gradient(135deg, #0d9488 0%, #0f766e 55%, #115e59 100%);
    color: #fff;
    border-radius: 14px;
    padding: 18px 22px;
    margin-bottom: 14px;
    box-shadow: 0 6px 18px rgba(13, 148, 136, 0.18);
  }
  .absen-dash-hero h4 {
    font-size: 1.18rem;
    font-weight: 700;
    margin: 0;
    letter-spacing: -0.01em;
  }
  .absen-dash-hero p {
    margin: 4px 0 0;
    font-size: 0.84rem;
    opacity: 0.9;
  }
  .absen-dash-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }
  .absen-dash-controls input[type="date"] {
    height: 34px;
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.32);
    background: rgba(255, 255, 255, 0.96);
    color: #0f172a;
    padding: 0 10px;
    font-size: 0.84rem;
    font-weight: 600;
  }
  .absen-kpi-row {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 14px;
  }
  @media (max-width: 1199px) {
    .absen-kpi-row {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }
  }
  @media (max-width: 575px) {
    .absen-kpi-row {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  .absen-kpi-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 11px 13px;
    cursor: pointer;
    transition: all 0.16s ease;
    position: relative;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
  }
  .absen-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08);
    border-color: #99f6e4;
  }
  .absen-kpi-card.is-active {
    border-color: #0d9488;
    box-shadow: 0 0 0 2px rgba(13, 148, 136, 0.22);
    background: #f0fdfa;
  }
  .absen-kpi-label {
    font-size: 0.71rem;
    font-weight: 700;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.03em;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .absen-kpi-value {
    font-size: 1.42rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
    margin-top: 3px;
  }
  .absen-kpi-sub {
    font-size: 0.74rem;
    color: #475569;
    margin-top: 2px;
  }
  .wilker-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(255px, 1fr));
    gap: 10px;
    margin-bottom: 16px;
  }
  .wilker-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 14px;
    cursor: pointer;
    transition: all 0.16s ease;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
  }
  .wilker-card:hover {
    border-color: #5eead4;
    box-shadow: 0 5px 14px rgba(13, 148, 136, 0.1);
  }
  .wilker-card.is-selected {
    border-color: #0d9488;
    background: #f0fdfa;
    box-shadow: 0 0 0 2px rgba(13, 148, 136, 0.25);
  }
  .wilker-card-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 8px;
  }
  .wilker-title {
    font-size: 0.88rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
  }
  .wilker-pct {
    font-size: 0.76rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    white-space: nowrap;
  }
  .wilker-progress {
    height: 7px;
    border-radius: 999px;
    background: #e2e8f0;
    overflow: hidden;
    margin-bottom: 8px;
  }
  .wilker-progress-bar {
    height: 100%;
    border-radius: 999px;
    transition: width 0.25s ease;
  }
  .wilker-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    font-size: 0.72rem;
  }
  .wilker-stat-pill {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 2px 6px;
    color: #334155;
    font-weight: 600;
  }
  .dash-table-card {
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    overflow: hidden;
  }
  .dash-table-header {
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    padding: 13px 16px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }
  .dash-table-title {
    min-width: 0;
    flex: 1 1 200px;
  }
  .dash-filter-bar {
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    flex: 0 0 auto;
  }
  .dash-filter-bar .form-control-sm,
  .dash-filter-bar .custom-select-sm {
    height: 34px;
    border-radius: 8px;
    font-size: 0.82rem;
    border-color: #cbd5e1;
    width: auto !important;
    flex: 0 0 auto;
  }
  #filterWilker {
    width: 225px !important;
  }
  #filterStatus {
    width: 168px !important;
  }
  #filterSearch {
    width: 215px !important;
  }
  #btnResetFilter {
    height: 34px;
    border-radius: 8px;
    padding: 0 11px;
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  @media (max-width: 991px) {
    .dash-filter-bar {
      flex-wrap: wrap;
      width: 100%;
      justify-content: flex-start;
    }
    #filterWilker,
    #filterStatus,
    #filterSearch {
      flex: 1 1 180px;
      width: auto !important;
    }
  }
  .table-absen-dash {
    margin-bottom: 0;
    width: 100%;
  }
  .table-absen-dash th {
    background: #f8fafc;
    color: #334155;
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    white-space: nowrap;
    border-top: 0;
    border-bottom: 1px solid #e2e8f0;
    padding: 10px 12px;
  }
  .table-absen-dash td {
    vertical-align: middle;
    font-size: 0.83rem;
    padding: 9px 12px;
    border-top: 1px solid #f1f5f9;
  }
  .table-absen-dash tbody tr:nth-child(even) {
    background-color: #fcfdfe;
  }
  .table-absen-dash tbody tr:hover {
    background-color: #f0fdfa;
  }
  .dash-num {
    font-variant-numeric: tabular-nums;
  }
  .dash-lokasi {
    max-width: 265px;
    font-size: 0.78rem;
    color: #475569;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .badge-soft-success { background: #dcfce7; color: #166534; }
  .badge-soft-warning { background: #fef3c7; color: #92400e; }
  .badge-soft-danger  { background: #fee2e2; color: #991b1b; }
  .badge-soft-info    { background: #e0f2fe; color: #075985; }
  .badge-soft-primary { background: #dbeafe; color: #1e40af; }
  .badge-soft-purple  { background: #f3e8ff; color: #6b21a8; }
  .badge-soft-muted   { background: #f1f5f9; color: #475569; }
  .btn-outline-teal {
    color: #0d9488;
    border-color: #0d9488;
    background: #fff;
  }
  .btn-outline-teal:hover {
    color: #fff;
    background: #0d9488;
    border-color: #0d9488;
  }
</style>

<section class="content absen-dash-wrap">
  <div class="container-fluid">

    <div class="absen-dash-hero d-flex flex-wrap justify-content-between align-items-center" style="gap: 12px;">
      <div>
        <div class="d-flex align-items-center" style="gap: 8px;">
          <i class="fas fa-chart-pie fa-lg"></i>
          <h4>Dashboard Kehadiran Pegawai per Wilker</h4>
          <span class="badge badge-light text-teal font-weight-bold">Super Admin</span>
        </div>
        <p>Monitoring absensi pegawai DUK aktif (PNS &amp; PPPK) per Wilayah Kerja untuk <span id="lblPeriodePrefix">tanggal</span> <strong id="lblTanggalJudul"><?= esc($tanggal) ?></strong> (<span id="lblGeneratedAt"><?= esc($initialData['generated_at'] ?? date('H:i:s')) ?></span>).</p>
      </div>

      <div class="absen-dash-controls">
        <div class="d-inline-flex align-items-center" style="gap: 6px;">
          <input type="date" id="filterTanggalAwal" value="<?= esc($tanggal_awal ?? date('Y-m-d')) ?>" aria-label="Tanggal awal absensi">
          <span class="font-weight-bold" style="font-size: 0.8rem; opacity: 0.9;">s/d</span>
          <input type="date" id="filterTanggalAkhir" value="<?= esc($tanggal_akhir ?? date('Y-m-d')) ?>" aria-label="Tanggal akhir absensi">
        </div>
        <div class="btn-group btn-group-sm" role="group" aria-label="Preset rentang tanggal">
          <button type="button" id="btnHariIni" class="btn btn-outline-light font-weight-bold">Hari Ini</button>
          <button type="button" id="btn7Hari" class="btn btn-outline-light font-weight-bold">7 Hari</button>
          <button type="button" id="btnBulanIni" class="btn btn-outline-light font-weight-bold">Bulan Ini</button>
        </div>
        <button type="button" id="btnRefreshDash" class="btn btn-sm btn-light text-teal font-weight-bold">
          <i class="fas fa-sync-alt mr-1" id="iconRefresh"></i> Muat Ulang
        </button>
      </div>
    </div>

    <!-- Global KPI Cards (clickable quick filter) -->
    <div class="absen-kpi-row" id="kpiRow">
      <div class="absen-kpi-card is-active" data-status-filter="ALL">
        <div class="absen-kpi-label"><span>Total Pegawai</span><i class="fas fa-users text-teal"></i></div>
        <div class="absen-kpi-value" id="kpiTotal">0</div>
        <div class="absen-kpi-sub">Pegawai DUK aktif</div>
      </div>
      <div class="absen-kpi-card" data-status-filter="SUDAH">
        <div class="absen-kpi-label"><span>Sudah Absen</span><i class="fas fa-user-check text-success"></i></div>
        <div class="absen-kpi-value text-success" id="kpiSudah">0</div>
        <div class="absen-kpi-sub"><span id="kpiPct">0%</span> kehadiran<span id="kpiLogWrap"></span></div>
      </div>
      <div class="absen-kpi-card" data-status-filter="BELUM">
        <div class="absen-kpi-label"><span>Belum Absen</span><i class="fas fa-user-clock text-danger"></i></div>
        <div class="absen-kpi-value text-danger" id="kpiBelum">0</div>
        <div class="absen-kpi-sub">Cuti: <strong id="kpiCuti">0</strong></div>
      </div>
      <div class="absen-kpi-card" data-status-filter="TEPAT">
        <div class="absen-kpi-label"><span>Tepat Waktu</span><i class="fas fa-check-circle text-info"></i></div>
        <div class="absen-kpi-value text-info" id="kpiTepat">0</div>
        <div class="absen-kpi-sub">Toleransi: <strong id="kpiToleransi">0</strong></div>
      </div>
      <div class="absen-kpi-card" data-status-filter="TERLAMBAT">
        <div class="absen-kpi-label"><span>Terlambat</span><i class="fas fa-exclamation-triangle text-warning"></i></div>
        <div class="absen-kpi-value text-warning" id="kpiTerlambat">0</div>
        <div class="absen-kpi-sub">Pulang tercatat: <strong id="kpiPulang">0</strong></div>
      </div>
      <div class="absen-kpi-card" data-status-filter="WFA_DL">
        <div class="absen-kpi-label"><span>WFO / WFA / DL</span><i class="fas fa-map-marked-alt text-primary"></i></div>
        <div class="absen-kpi-value text-primary" id="kpiWfo">0</div>
        <div class="absen-kpi-sub">WFA: <strong id="kpiWfa">0</strong> &middot; DL: <strong id="kpiDl">0</strong></div>
      </div>
    </div>

    <!-- Per-Wilker Summary Cards -->
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h6 class="font-weight-bold text-dark m-0">
        <i class="fas fa-building text-teal mr-1"></i> Rekap Kehadiran per Wilayah Kerja
      </h6>
      <small class="text-muted">Klik kartu Wilker untuk menyaring daftar pegawai di bawah</small>
    </div>
    <div class="wilker-grid" id="wilkerGrid"></div>

    <!-- Detailed Employee List -->
    <div class="card dash-table-card">
      <div class="dash-table-header">
        <div class="dash-table-title">
          <h6 class="font-weight-bold text-dark m-0">
            Daftar Pegawai <span class="badge badge-info ml-1" id="badgeRowCount">0 pegawai</span>
          </h6>
          <small class="text-muted" id="lblActiveFilter">Menampilkan seluruh wilayah kerja</small>
        </div>

        <div class="dash-filter-bar">
          <select id="filterWilker" class="custom-select custom-select-sm" aria-label="Filter Wilayah Kerja">
            <option value="ALL">Semua Wilker</option>
          </select>

          <select id="filterStatus" class="custom-select custom-select-sm" aria-label="Filter Status Kehadiran">
            <option value="ALL">Semua Status</option>
            <option value="SUDAH">Sudah Absen</option>
            <option value="BELUM">Belum Absen</option>
            <option value="CUTI">Sedang Cuti</option>
            <option value="WFO">WFO</option>
            <option value="WFA">WFA</option>
            <option value="DL">Dinas Luar (DL)</option>
            <option value="WFA_DL">WFA + Dinas Luar</option>
            <option value="TEPAT">Tepat Waktu</option>
            <option value="TOLERANSI">Dalam Toleransi</option>
            <option value="TERLAMBAT">Terlambat</option>
            <option value="PULANG">Sudah Absen Pulang</option>
            <option value="BELUM_PULANG">Belum Absen Pulang</option>
          </select>

          <input type="text" id="filterSearch" class="form-control form-control-sm" placeholder="Cari nama, NIP, tim kerja...">

          <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
            <i class="fas fa-undo"></i>
          </button>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover table-sm table-absen-dash mb-0">
          <thead>
            <tr>
              <th style="width: 44px;" class="text-center">No</th>
              <th style="min-width: 215px;">Pegawai</th>
              <th style="min-width: 175px;">Wilayah Kerja</th>
              <th style="width: 100px;" class="text-center">Mode</th>
              <th style="width: 165px;" class="text-center">Jam Masuk &amp; Ketepatan</th>
              <th style="width: 96px;" class="text-center">Jam Pulang</th>
              <th style="min-width: 210px;">Lokasi / Keterangan</th>
              <th class="text-center" style="width: 86px;">Foto</th>
            </tr>
          </thead>
          <tbody id="tbodyPegawaiDash"></tbody>
        </table>
      </div>
    </div>

  </div>
</section>

<!-- Modal Preview Foto Masuk/Pulang -->
<div class="modal fade" id="modalFotoDash" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h6 class="modal-title font-weight-bold" id="modalFotoTitle">Foto Kehadiran</h6>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body text-center">
        <div class="row" id="modalFotoBody"></div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var payload = <?= json_encode($initialData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var todayStr = <?= json_encode(date('Y-m-d')) ?>;

  var state = {
    wilker: 'ALL',
    status: 'ALL',
    search: ''
  };

  function escHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderSummary(s) {
    var hadirCount = (s.pegawai_hadir != null) ? s.pegawai_hadir : (s.sudah_absen || 0);
    document.getElementById('kpiTotal').textContent = s.total_pegawai || 0;
    document.getElementById('kpiSudah').textContent = hadirCount;
    document.getElementById('kpiPct').textContent = (s.persentase_hadir || 0) + '%';
    var logWrap = document.getElementById('kpiLogWrap');
    if (logWrap) {
      logWrap.innerHTML = payload.is_range ? (' &middot; <strong>' + (s.sudah_absen || 0) + '</strong> log') : '';
    }
    document.getElementById('kpiBelum').textContent = s.belum_absen || 0;
    document.getElementById('kpiCuti').textContent = s.cuti || 0;
    document.getElementById('kpiTepat').textContent = s.tepat_waktu || 0;
    document.getElementById('kpiToleransi').textContent = s.toleransi || 0;
    document.getElementById('kpiTerlambat').textContent = s.terlambat || 0;
    document.getElementById('kpiPulang').textContent = s.sudah_pulang || 0;
    document.getElementById('kpiWfo').textContent = s.wfo || 0;
    document.getElementById('kpiWfa').textContent = s.wfa || 0;
    document.getElementById('kpiDl').textContent = s.dl || 0;
  }

  function populateWilkerSelect(wilkers) {
    var sel = document.getElementById('filterWilker');
    var current = state.wilker;
    var html = '<option value="ALL">Semua Wilker (' + wilkers.length + ')</option>';
    wilkers.forEach(function (w) {
      var idStr = String(w.id_unit_kerja);
      var wHadir = (w.pegawai_hadir != null) ? w.pegawai_hadir : (w.sudah_absen || 0);
      html += '<option value="' + escHtml(idStr) + '">' + escHtml(w.short_name || w.unit_kerja) + ' (' + wHadir + '/' + (w.total_pegawai || 0) + ')</option>';
    });
    sel.innerHTML = html;
    sel.value = current;
    if (sel.value !== current) {
      sel.value = 'ALL';
      state.wilker = 'ALL';
    }
  }

  function renderWilkers(wilkers) {
    var grid = document.getElementById('wilkerGrid');
    if (!wilkers || !wilkers.length) {
      grid.innerHTML = '<div class="text-muted">Belum ada data Wilayah Kerja.</div>';
      return;
    }

    var html = '';
    wilkers.forEach(function (w) {
      var pct = Number(w.persentase_hadir || 0);
      var pctBadge = pct >= 80 ? 'badge-soft-success' : (pct >= 50 ? 'badge-soft-warning' : 'badge-soft-danger');
      var barColor = pct >= 80 ? '#16a34a' : (pct >= 50 ? '#d97706' : '#dc2626');
      var isSelected = String(state.wilker) === String(w.id_unit_kerja);
      var wHadir = (w.pegawai_hadir != null) ? w.pegawai_hadir : (w.sudah_absen || 0);

      html += '<div class="wilker-card ' + (isSelected ? 'is-selected' : '') + '" data-wilker-id="' + escHtml(String(w.id_unit_kerja)) + '">';
      html += '  <div class="wilker-card-head">';
      html += '    <div>';
      html += '      <div class="wilker-title">' + escHtml(w.short_name || w.unit_kerja) + '</div>';
      html += '      <small class="text-muted">' + escHtml(w.lokasi || '') + '</small>';
      html += '    </div>';
      html += '    <span class="wilker-pct ' + pctBadge + '">' + wHadir + '/' + (w.total_pegawai || 0) + ' (' + pct + '%)</span>';
      html += '  </div>';
      html += '  <div class="wilker-progress"><div class="wilker-progress-bar" style="width:' + Math.min(100, pct) + '%; background:' + barColor + ';"></div></div>';
      html += '  <div class="wilker-stats">';
      if (payload.is_range) {
        html += '    <span class="wilker-stat-pill">Log: ' + (w.sudah_absen || 0) + '</span>';
      }
      html += '    <span class="wilker-stat-pill">WFO: ' + (w.wfo || 0) + '</span>';
      html += '    <span class="wilker-stat-pill">WFA: ' + (w.wfa || 0) + '</span>';
      html += '    <span class="wilker-stat-pill">DL: ' + (w.dl || 0) + '</span>';
      if (w.terlambat > 0) {
        html += '    <span class="wilker-stat-pill text-warning">Telat: ' + w.terlambat + '</span>';
      }
      html += '    <span class="wilker-stat-pill ' + ((w.belum_absen || 0) > 0 ? 'text-danger' : 'text-success') + '">' + (payload.is_range ? 'Nihil: ' : 'Belum: ') + (w.belum_absen || 0) + '</span>';
      if (w.cuti > 0) {
        html += '    <span class="wilker-stat-pill text-info">Cuti: ' + w.cuti + '</span>';
      }
      html += '  </div>';
      html += '</div>';
    });

    grid.innerHTML = html;
  }

  function matchesStatus(r, filterVal) {
    switch (filterVal) {
      case 'ALL': return true;
      case 'SUDAH': return !!r.sudah_absen;
      case 'BELUM': return !r.sudah_absen && !r.is_cuti;
      case 'CUTI': return !!r.is_cuti;
      case 'WFO': return r.mode === 'WFO';
      case 'WFA': return r.mode === 'WFA';
      case 'DL': return r.mode === 'DL';
      case 'WFA_DL': return r.mode === 'WFA' || r.mode === 'DL';
      case 'TEPAT': return r.ketepatan === 'tepat_waktu';
      case 'TOLERANSI': return r.ketepatan === 'toleransi';
      case 'TERLAMBAT': return r.ketepatan === 'terlambat';
      case 'PULANG': return !!r.sudah_pulang;
      case 'BELUM_PULANG': return !!r.sudah_absen && !r.sudah_pulang;
      default: return true;
    }
  }

  function modeBadge(r) {
    if (r.mode === 'WFO') return '<span class="badge badge-soft-primary px-2 py-1">WFO</span>';
    if (r.mode === 'WFA') return '<span class="badge badge-soft-purple px-2 py-1">WFA</span>';
    if (r.mode === 'DL')  return '<span class="badge badge-soft-info px-2 py-1">Dinas Luar</span>';
    if (r.mode === 'CUTI') return '<span class="badge badge-soft-info px-2 py-1">' + escHtml(r.mode_label) + '</span>';
    return '<span class="badge badge-soft-muted px-2 py-1">Belum Absen</span>';
  }

  function ketepatanBadge(r) {
    if (!r.sudah_absen) {
      return r.is_cuti
        ? '<span class="badge badge-soft-info px-2 py-1">' + escHtml(r.ketepatan_label) + '</span>'
        : '<span class="badge badge-soft-danger px-2 py-1">Belum Absen</span>';
    }
    var badgeClass = 'badge-soft-success';
    if (r.ketepatan === 'toleransi') badgeClass = 'badge-soft-warning';
    if (r.ketepatan === 'terlambat') badgeClass = 'badge-soft-danger';

    var zonaBadge = '';
    if (r.zona_status === 'luar_zona') {
      zonaBadge = ' <span class="badge badge-soft-danger" title="Koordinat di luar polygon zona">' + escHtml(r.zona_label) + '</span>';
    } else if (r.zona_status === 'dalam_zona') {
      zonaBadge = ' <span class="badge badge-soft-success">' + escHtml(r.zona_label) + '</span>';
    }

    var datePrefix = (payload.is_range && r.tanggal_absen)
      ? '<span class="text-muted font-weight-normal mr-1" style="font-size:0.74rem;">' + escHtml(r.tanggal_absen) + '</span>'
      : '';

    return '<div class="font-weight-bold text-dark">' + datePrefix + escHtml(r.jam_masuk_short) + '</div>'
      + '<span class="badge ' + badgeClass + '">' + escHtml(r.ketepatan_label) + '</span>' + zonaBadge;
  }

  function renderTable() {
    var rows = payload.rows || [];
    var q = state.search.trim().toLowerCase();

    var filtered = rows.filter(function (r) {
      if (state.wilker !== 'ALL' && String(r.id_unit_kerja) !== String(state.wilker)) {
        return false;
      }
      if (!matchesStatus(r, state.status)) {
        return false;
      }
      if (q !== '') {
        var hay = (r.nama + ' ' + r.nip + ' ' + r.jabatan + ' ' + r.tim_kerja + ' ' + r.unit_kerja + ' ' + r.alamat_masuk).toLowerCase();
        if (hay.indexOf(q) === -1) {
          return false;
        }
      }
      return true;
    });

    document.getElementById('badgeRowCount').textContent = filtered.length + ' / ' + rows.length + (payload.is_range ? ' catatan' : ' pegawai');

    var activeLabels = [];
    if (state.wilker !== 'ALL') {
      var matchUnit = (payload.wilkers || []).find(function (w) { return String(w.id_unit_kerja) === String(state.wilker); });
      activeLabels.push('Wilker: ' + (matchUnit ? (matchUnit.short_name || matchUnit.unit_kerja) : state.wilker));
    } else {
      activeLabels.push('Semua Wilker');
    }
    if (state.status !== 'ALL') {
      var stOpt = document.querySelector('#filterStatus option[value="' + state.status + '"]');
      activeLabels.push('Status: ' + (stOpt ? stOpt.textContent : state.status));
    }
    document.getElementById('lblActiveFilter').textContent = activeLabels.join(' · ');

    document.querySelectorAll('.absen-kpi-card').forEach(function (card) {
      card.classList.toggle('is-active', card.getAttribute('data-status-filter') === state.status);
    });

    var tbody = document.getElementById('tbodyPegawaiDash');
    if (!filtered.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pegawai yang cocok dengan filter terpilih.</td></tr>';
      return;
    }

    var html = '';
    filtered.forEach(function (r, idx) {
      var fotoBtn = '<span class="text-muted">-</span>';
      if (r.sudah_absen && r.id_absen) {
        fotoBtn = '<button type="button" class="btn btn-xs btn-outline-teal btn-lihat-foto" data-id="' + escHtml(String(r.id_absen)) + '" data-nama="' + escHtml(r.nama) + '" data-pulang="' + (r.sudah_pulang ? '1' : '0') + '"><i class="fas fa-camera"></i> Lihat</button>';
      }

      var lokasiText = r.alamat_masuk || r.keterangan || (r.is_cuti ? r.ketepatan_label : '-');
      html += '<tr>';
      html += '  <td class="text-center text-muted font-weight-bold dash-num">' + (idx + 1) + '</td>';
      html += '  <td>';
      html += '    <div class="font-weight-bold text-dark">' + escHtml(r.nama) + '</div>';
      html += '    <small class="text-muted dash-num">' + escHtml(r.nip || '-') + (r.tim_kerja ? ' · ' + escHtml(r.tim_kerja) : '') + '</small>';
      html += '  </td>';
      html += '  <td><span class="font-weight-semibold text-dark">' + escHtml(r.unit_kerja) + '</span></td>';
      html += '  <td class="text-center">' + modeBadge(r) + '</td>';
      html += '  <td class="text-center dash-num">' + ketepatanBadge(r) + '</td>';
      html += '  <td class="text-center dash-num">' + (r.sudah_pulang ? '<span class="badge badge-soft-success font-weight-bold">' + escHtml(r.jam_pulang_short) + '</span>' : '<span class="text-muted">-</span>') + '</td>';
      html += '  <td><div class="dash-lokasi" title="' + escHtml(lokasiText) + '">' + escHtml(lokasiText) + '</div></td>';
      html += '  <td class="text-center">' + fotoBtn + '</td>';
      html += '</tr>';
    });

    tbody.innerHTML = html;
  }

  function renderAll() {
    var prefixEl = document.getElementById('lblPeriodePrefix');
    if (prefixEl) {
      prefixEl.textContent = payload.is_range ? 'rentang' : 'tanggal';
    }
    var judulText = payload.tanggal || todayStr;
    if (payload.is_range && payload.total_hari) {
      judulText += ' (' + payload.total_hari + ' hari)';
    }
    document.getElementById('lblTanggalJudul').textContent = judulText;
    document.getElementById('lblGeneratedAt').textContent = payload.generated_at || '';
    if (payload.tanggal_awal) {
      document.getElementById('filterTanggalAwal').value = payload.tanggal_awal;
    }
    if (payload.tanggal_akhir) {
      document.getElementById('filterTanggalAkhir').value = payload.tanggal_akhir;
    }
    renderSummary(payload.summary || {});
    populateWilkerSelect(payload.wilkers || []);
    renderWilkers(payload.wilkers || []);
    renderTable();
  }

  function fetchDashboard(tanggalAwal, tanggalAkhir) {
    var start = tanggalAwal || document.getElementById('filterTanggalAwal').value || todayStr;
    var end = tanggalAkhir || document.getElementById('filterTanggalAkhir').value || start;
    var icon = document.getElementById('iconRefresh');
    if (icon) icon.classList.add('fa-spin');

    var qs = 'tanggal_awal=' + encodeURIComponent(start) + '&tanggal_akhir=' + encodeURIComponent(end);
    fetch('/absen/dashboard/data?' + qs, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (res) {
        if (!res.ok) throw new Error('Gagal memuat data dashboard (' + res.status + ')');
        return res.json();
      })
      .then(function (json) {
        if (json && json.data) {
          payload = json.data;
          renderAll();
        }
      })
      .catch(function (err) {
        if (window.Swal) {
          Swal.fire('Gagal Memuat Data', err.message || 'Terjadi kesalahan.', 'error');
        }
      })
      .finally(function () {
        if (icon) icon.classList.remove('fa-spin');
      });
  }

  function formatYmd(dt) {
    var y = dt.getFullYear();
    var m = String(dt.getMonth() + 1).padStart(2, '0');
    var d = String(dt.getDate()).padStart(2, '0');
    return y + '-' + m + '-' + d;
  }

  document.getElementById('filterTanggalAwal').addEventListener('change', function () {
    fetchDashboard(this.value || todayStr, document.getElementById('filterTanggalAkhir').value || this.value || todayStr);
  });

  document.getElementById('filterTanggalAkhir').addEventListener('change', function () {
    fetchDashboard(document.getElementById('filterTanggalAwal').value || this.value || todayStr, this.value || todayStr);
  });

  document.getElementById('btnHariIni').addEventListener('click', function () {
    document.getElementById('filterTanggalAwal').value = todayStr;
    document.getElementById('filterTanggalAkhir').value = todayStr;
    fetchDashboard(todayStr, todayStr);
  });

  document.getElementById('btn7Hari').addEventListener('click', function () {
    var endDt = new Date(todayStr + 'T00:00:00');
    var startDt = new Date(endDt.getTime());
    startDt.setDate(startDt.getDate() - 6);
    var startStr = formatYmd(startDt);
    document.getElementById('filterTanggalAwal').value = startStr;
    document.getElementById('filterTanggalAkhir').value = todayStr;
    fetchDashboard(startStr, todayStr);
  });

  document.getElementById('btnBulanIni').addEventListener('click', function () {
    var startStr = todayStr.slice(0, 8) + '01';
    document.getElementById('filterTanggalAwal').value = startStr;
    document.getElementById('filterTanggalAkhir').value = todayStr;
    fetchDashboard(startStr, todayStr);
  });

  document.getElementById('btnRefreshDash').addEventListener('click', function () {
    fetchDashboard();
  });

  document.getElementById('filterWilker').addEventListener('change', function () {
    state.wilker = this.value;
    renderWilkers(payload.wilkers || []);
    renderTable();
  });

  document.getElementById('filterStatus').addEventListener('change', function () {
    state.status = this.value;
    renderTable();
  });

  document.getElementById('filterSearch').addEventListener('input', function () {
    state.search = this.value;
    renderTable();
  });

  document.getElementById('btnResetFilter').addEventListener('click', function () {
    state.wilker = 'ALL';
    state.status = 'ALL';
    state.search = '';
    document.getElementById('filterWilker').value = 'ALL';
    document.getElementById('filterStatus').value = 'ALL';
    document.getElementById('filterSearch').value = '';
    renderWilkers(payload.wilkers || []);
    renderTable();
  });

  document.getElementById('kpiRow').addEventListener('click', function (e) {
    var card = e.target.closest('.absen-kpi-card');
    if (!card) return;
    var nextStatus = card.getAttribute('data-status-filter') || 'ALL';
    state.status = (state.status === nextStatus && nextStatus !== 'ALL') ? 'ALL' : nextStatus;
    document.getElementById('filterStatus').value = state.status;
    renderTable();
  });

  document.getElementById('wilkerGrid').addEventListener('click', function (e) {
    var card = e.target.closest('.wilker-card');
    if (!card) return;
    var wid = card.getAttribute('data-wilker-id');
    state.wilker = (String(state.wilker) === String(wid)) ? 'ALL' : wid;
    document.getElementById('filterWilker').value = state.wilker;
    renderWilkers(payload.wilkers || []);
    renderTable();
  });

  document.getElementById('tbodyPegawaiDash').addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-lihat-foto');
    if (!btn) return;
    var idAbsen = btn.getAttribute('data-id');
    var nama = btn.getAttribute('data-nama') || 'Pegawai';
    var hasPulang = btn.getAttribute('data-pulang') === '1';

    document.getElementById('modalFotoTitle').textContent = 'Foto Absen — ' + nama;
    var bodyHtml = '<div class="' + (hasPulang ? 'col-md-6' : 'col-12') + ' mb-2">'
      + '<div class="font-weight-bold mb-1">Foto Masuk</div>'
      + '<img src="/absen/foto/' + encodeURIComponent(idAbsen) + '/masuk" class="img-fluid rounded border" style="max-height:360px;" alt="Foto Masuk" onerror="this.outerHTML=\'<div class=\\\'text-muted py-4\\\'>Foto masuk tidak tersedia</div>\'">'
      + '</div>';
    if (hasPulang) {
      bodyHtml += '<div class="col-md-6 mb-2">'
        + '<div class="font-weight-bold mb-1">Foto Pulang</div>'
        + '<img src="/absen/foto/' + encodeURIComponent(idAbsen) + '/pulang" class="img-fluid rounded border" style="max-height:360px;" alt="Foto Pulang" onerror="this.outerHTML=\'<div class=\\\'text-muted py-4\\\'>Foto pulang tidak tersedia</div>\'">'
        + '</div>';
    }
    document.getElementById('modalFotoBody').innerHTML = bodyHtml;
    if (window.jQuery) {
      window.jQuery('#modalFotoDash').modal('show');
    }
  });

  renderAll();
})();
</script>
<?= $this->endSection(); ?>
