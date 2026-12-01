<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Export PDF QR Code - Data Kosong</title>
  <link rel="stylesheet" href="/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="/plugins/fontawesome-free/css/all.min.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height: 100vh; padding: 20px;">
  <div class="card shadow-sm" style="max-width: 520px; width: 100%; border-radius: 12px;">
    <div class="card-body text-center p-4">
      <div class="mb-3" style="font-size: 2.5rem; color: #d97706;">
        <i class="fas fa-exclamation-triangle"></i>
      </div>
      <h5 class="font-weight-bold text-dark mb-2">Tidak Ada Data BMN untuk Dicetak</h5>
      <p class="text-muted small mb-3">
        Kombinasi filter Wilayah Kerja, Lantai, Ruang, atau Kategori Barang yang dipilih tidak memiliki data inventaris BMN di database (0 item).
        Coba ubah filter ke <strong>-- Semua Lantai --</strong> / <strong>-- Semua Ruang --</strong> atau pilih lokasi yang sudah memiliki barang.
      </p>
      <div class="d-flex justify-content-center" style="gap: 8px;">
        <a href="/abs/manajemen_qr_code" class="btn btn-primary btn-sm">
          <i class="fas fa-arrow-left mr-1"></i> Kembali ke Manajemen QR Code
        </a>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.close();">
          Tutup Tab
        </button>
      </div>
    </div>
  </div>
</body>
</html>
