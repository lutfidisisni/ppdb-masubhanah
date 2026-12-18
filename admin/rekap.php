<?php
/**
 * PPDB MA Subhanah Subah — Admin: Rekap Komprehensif
 * Rekap per jalur, per peminatan, per jenis kelamin, per status,
 * per tanggal (harian, 30 hari terakhir), per kabupaten/kota,
 * per kecamatan, dan rekap jalur Prestasi (jenis prestasi + nama lomba).
 * Setiap rekap bisa di-export Excel dan seluruh halaman bisa dicetak (F4).
 */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

$nav_active = 'rekap';
$error = '';

try {
    $pdo = db();
    $rekap_jalur = $pdo->query('SELECT jalur, COUNT(*) c FROM pendaftar GROUP BY jalur ORDER BY c DESC')->fetchAll();
    $rekap_peminatan = $pdo->query('SELECT peminatan, COUNT(*) c FROM pendaftar GROUP BY peminatan ORDER BY c DESC')->fetchAll();
    $rekap_jk = $pdo->query('SELECT jenis_kelamin, COUNT(*) c FROM pendaftar GROUP BY jenis_kelamin ORDER BY c DESC')->fetchAll();
    $rekap_status = $pdo->query('SELECT status, COUNT(*) c FROM pendaftar GROUP BY status ORDER BY c DESC')->fetchAll();
    $rekap_tanggal = $pdo->query(
        'SELECT DATE(created_at) d, COUNT(*) c FROM pendaftar
         WHERE created_at >= CURDATE() - INTERVAL 29 DAY
         GROUP BY DATE(created_at) ORDER BY d DESC'
    )->fetchAll();
    $rekap_kab = $pdo->query('SELECT kabupaten, COUNT(*) c FROM pendaftar GROUP BY kabupaten ORDER BY c DESC')->fetchAll();
    $rekap_kec = $pdo->query(
        'SELECT kecamatan, kabupaten, COUNT(*) c FROM pendaftar
         GROUP BY kecamatan, kabupaten ORDER BY c DESC LIMIT 20'
    )->fetchAll();
    $rekap_prestasi = $pdo->query(
        "SELECT jenis_prestasi, nama_lomba, COUNT(*) c FROM pendaftar
         WHERE jalur = 'Prestasi' GROUP BY jenis_prestasi, nama_lomba ORDER BY c DESC"
    )->fetchAll();
} catch (PDOException $ex) {
    $rekap_jalur = $rekap_peminatan = $rekap_jk = $rekap_status = [];
    $rekap_tanggal = $rekap_kab = $rekap_kec = $rekap_prestasi = [];
    $error = 'Tidak dapat membaca data. Periksa config.php dan pastikan install.sql sudah di-import.';
}

function jk_label($v): string
{
    if ($v === 'L') {
        return 'Laki-laki';
    }
    if ($v === 'P') {
        return 'Perempuan';
    }
    return '-';
}
function rekap_tabel($rows, $cols, $export_jenis): string
{
    $html = '<div class="table-wrap"><table class="data data-rekap"><thead><tr>';
    foreach ($cols as $c) {
        $html .= '<th>' . e($c) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    if (empty($rows)) {
        $html .= '<tr><td colspan="' . count($cols) . '" class="empty-cell"><div class="empty-state"><i class="fa-solid fa-inbox" aria-hidden="true"></i><p><strong>Belum ada data.</strong></p></div></td></tr>';
    } else {
        foreach ($rows as $r) {
            $html .= '<tr>';
            foreach (array_keys($r) as $k) {
                if (is_int($k)) {
                    continue;
                }
                $v = $r[$k];
                if ($k === 'jenis_kelamin') {
                    $v = jk_label($v);
                } elseif ($k === 'd') {
                    $v = date('d/m/Y', strtotime($v));
                }
                if ($k === 'status') {
                    $html .= '<td><span class="status status-' . e($v) . '">' . e($v) . '</span></td>';
                } else {
                    $html .= '<td>' . e($v === null ? '-' : $v) . '</td>';
                }
            }
            $html .= '</tr>';
        }
    }
    $html .= '</tbody></table></div>';
    $html .= '<p class="mt-2 no-print"><a class="btn btn-outline btn-sm" href="export.php?mode=rekap&amp;jenis=' . e($export_jenis) . '">Export Excel</a></p>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rekap — Admin PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo kop_cetak('Rekap Pendaftaran PPDB ' . setting('tahun_ajaran', '2027/2028')); ?>
    <?php echo judul_halaman('fa-chart-simple', 'Rekap', 'Rekap komprehensif pendaftar PPDB Tahun Ajaran ' . setting('tahun_ajaran', '2027/2028') . '.', [['Dashboard', 'index.php'], ['Rekap', null]]); ?>

    <?php if ($error !== ''): ?>
    <div class="alert alert-error no-print"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="toolbar no-print">
      <button type="button" class="btn btn-sm" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Semua Rekap</button>
    </div>

    <div class="grid grid-2">
      <div class="card cetak-section">
        <h3><i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Per Jalur Pendaftaran</h3>
        <?php echo rekap_tabel($rekap_jalur, ['Jalur', 'Jumlah'], 'jalur'); ?>
      </div>
      <div class="card cetak-section">
        <h3><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Per Peminatan</h3>
        <?php echo rekap_tabel($rekap_peminatan, ['Peminatan', 'Jumlah'], 'peminatan'); ?>
      </div>
      <div class="card cetak-section">
        <h3><i class="fa-solid fa-venus-mars" aria-hidden="true"></i> Per Jenis Kelamin</h3>
        <?php echo rekap_tabel($rekap_jk, ['Jenis Kelamin', 'Jumlah'], 'jk'); ?>
      </div>
      <div class="card cetak-section">
        <h3><i class="fa-solid fa-user-check" aria-hidden="true"></i> Per Status</h3>
        <?php echo rekap_tabel($rekap_status, ['Status', 'Jumlah'], 'status'); ?>
      </div>
    </div>

    <div class="card mt-3 cetak-section">
      <h3><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Per Tanggal (Harian, 30 Hari Terakhir)</h3>
      <?php echo rekap_tabel($rekap_tanggal, ['Tanggal', 'Jumlah'], 'tanggal'); ?>
    </div>

    <div class="grid grid-2 mt-3">
      <div class="card cetak-section">
        <h3><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> Per Kabupaten/Kota Asal</h3>
        <?php echo rekap_tabel($rekap_kab, ['Kabupaten/Kota', 'Jumlah'], 'kabupaten'); ?>
      </div>
      <div class="card cetak-section">
        <h3><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Per Kecamatan Asal (20 Teratas)</h3>
        <?php echo rekap_tabel($rekap_kec, ['Kecamatan', 'Kabupaten/Kota', 'Jumlah'], 'kecamatan'); ?>
      </div>
    </div>

    <div class="card mt-3 cetak-section">
      <h3><i class="fa-solid fa-trophy" aria-hidden="true"></i> Rekap Jalur Prestasi</h3>
      <?php echo rekap_tabel($rekap_prestasi, ['Jenis Prestasi', 'Nama Lomba/Event & Tingkat', 'Jumlah'], 'prestasi'); ?>
    </div>
  </div>
</main>
</body>
</html>
