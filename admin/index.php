<?php
/**
 * PPDB MA Subhanah Subah — Admin: Dashboard (Beranda)
 * Kartu statistik: total, hari ini, per jalur, per peminatan, per status,
 * dan tren pendaftar harian 7 hari terakhir (tabel + grafik batang CSS).
 */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

$nav_active = 'dashboard';

try {
    $pdo = db();
    $total = (int) $pdo->query('SELECT COUNT(*) FROM pendaftar')->fetchColumn();
    $hari_ini = (int) $pdo->query('SELECT COUNT(*) FROM pendaftar WHERE DATE(created_at) = CURDATE()')->fetchColumn();
    $per_jalur = $pdo->query('SELECT jalur, COUNT(*) c FROM pendaftar GROUP BY jalur')->fetchAll(PDO::FETCH_KEY_PAIR);
    $per_peminatan = $pdo->query('SELECT peminatan, COUNT(*) c FROM pendaftar GROUP BY peminatan')->fetchAll(PDO::FETCH_KEY_PAIR);
    $per_status = $pdo->query('SELECT status, COUNT(*) c FROM pendaftar GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    $tren = $pdo->query(
        'SELECT DATE(created_at) d, COUNT(*) c FROM pendaftar
         WHERE created_at >= CURDATE() - INTERVAL 6 DAY
         GROUP BY DATE(created_at) ORDER BY d ASC'
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    $feeds = $pdo->query(
        'SELECT admin_username, aksi, detail, created_at FROM admin_logs
         ORDER BY id DESC LIMIT 5'
    )->fetchAll();
    $error = '';
} catch (PDOException $ex) {
    $total = $hari_ini = 0;
    $per_jalur = $per_peminatan = $per_status = $tren = $feeds = [];
    $error = 'Tidak dapat membaca data. Periksa config.php dan pastikan install.sql sudah di-import.';
}

// Lengkapi 7 hari terakhir (hari tanpa pendaftar = 0)
$tren7 = [];
$max_tren = 0;
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime('-' . $i . ' days'));
    $c = isset($tren[$d]) ? (int) $tren[$d] : 0;
    $tren7[$d] = $c;
    if ($c > $max_tren) {
        $max_tren = $c;
    }
}
function ambil_stat($arr, $k): int
{
    return isset($arr[$k]) ? (int) $arr[$k] : 0;
}
// Donat per jalur (SVG): persen dari data $per_jalur yang sudah ada.
$donut_warna = ['Reguler' => '#38bdf8', 'Prestasi' => '#fbbf24', 'Afirmasi' => '#2dd4bf'];
$donut = [];
$donut_off = 0.0;
$donut_kel = 2 * M_PI * 70; // r=70
foreach (['Reguler', 'Prestasi', 'Afirmasi'] as $j) {
    $c = ambil_stat($per_jalur, $j);
    $pct = $total > 0 ? $c / $total : 0;
    $donut[] = ['label' => $j, 'count' => $c, 'pct' => $pct,
        'dash' => $pct * $donut_kel, 'off' => -$donut_off * $donut_kel, 'warna' => $donut_warna[$j]];
    $donut_off += $pct;
}
/** Ikon + warna lingkaran Feeds berdasarkan jenis aksi log. */
function feed_icon($aksi): array
{
    if (stripos($aksi, 'Login') !== false) { return ['fa-right-to-bracket', 'feed-blue']; }
    if (stripos($aksi, 'Logout') !== false) { return ['fa-right-from-bracket', 'feed-gray']; }
    if (stripos($aksi, 'Hapus') !== false) { return ['fa-trash', 'feed-red']; }
    if (stripos($aksi, 'Backup') !== false) { return ['fa-database', 'feed-teal']; }
    if (stripos($aksi, 'Export') !== false) { return ['fa-file-export', 'feed-sky']; }
    if (stripos($aksi, 'Pengaturan') !== false) { return ['fa-gear', 'feed-green']; }
    if (stripos($aksi, 'Pendaftar Baru') !== false) { return ['fa-user-plus', 'feed-teal']; }
    if (stripos($aksi, 'Status') !== false || stripos($aksi, 'Ubah') !== false) { return ['fa-pen', 'feed-amber']; }
    return ['fa-circle-info', 'feed-sky'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard — Admin PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo judul_halaman('fa-gauge-high', 'Dashboard', '', [], '<span class="count-pill">T.A. <strong>' . e(setting('tahun_ajaran', '2027/2028')) . '</strong></span>'); ?>

    <div class="hero-card no-print">
      <div>
        <div class="hero-greet">Halo, <span><?php echo e($_SESSION['admin_username']); ?></span>!</div>
        <p>Sistem Penerimaan Peserta Didik Baru T.A. <?php echo e(setting('tahun_ajaran', '2027/2028')); ?> &middot; MA Subhanah Subah</p>
      </div>
      <div class="hero-chips">
        <span class="hero-chip"><i class="fa-solid fa-graduation-cap"></i> T.A. <?php echo e(setting('tahun_ajaran', '2027/2028')); ?></span>
        <span class="hero-chip"><i class="fa-regular fa-calendar"></i> <?php echo e(date('d/m/Y')); ?></span>
      </div>
    </div>

    <?php if ($error !== ''): ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="kpi-grid">
      <div class="kpi kpi-g-blue"><div><div class="kpi-label">Total Pendaftar</div><div class="kpi-num"><?php echo (int) $total; ?></div></div><div class="kpi-icon"><i class="fa-solid fa-users"></i></div></div>
      <div class="kpi kpi-g-teal"><div><div class="kpi-label">Pendaftar Hari Ini</div><div class="kpi-num"><?php echo (int) $hari_ini; ?></div></div><div class="kpi-icon"><i class="fa-solid fa-user-plus"></i></div></div>
      <div class="kpi kpi-g-sky"><div><div class="kpi-label">Status Baru</div><div class="kpi-num"><?php echo ambil_stat($per_status, 'Baru'); ?></div></div><div class="kpi-icon"><i class="fa-solid fa-user-clock"></i></div></div>
      <div class="kpi kpi-g-amber"><div><div class="kpi-label">Diverifikasi</div><div class="kpi-num"><?php echo ambil_stat($per_status, 'Diverifikasi'); ?></div></div><div class="kpi-icon"><i class="fa-solid fa-user-check"></i></div></div>
      <div class="kpi kpi-g-green"><div><div class="kpi-label">Diterima</div><div class="kpi-num"><?php echo ambil_stat($per_status, 'Diterima'); ?></div></div><div class="kpi-icon"><i class="fa-solid fa-circle-check"></i></div></div>
      <div class="kpi kpi-g-rose"><div><div class="kpi-label">Ditolak</div><div class="kpi-num"><?php echo ambil_stat($per_status, 'Ditolak'); ?></div></div><div class="kpi-icon"><i class="fa-solid fa-circle-xmark"></i></div></div>
    </div>

    <div class="grid grid-2">
      <div class="card">
        <div class="card-head"><h3><i class="fa-solid fa-arrow-trend-up"></i> Tren Pendaftar — 7 Hari Terakhir</h3><span class="pill-total">7 Hari</span></div>
        <div class="chart-bars">
          <?php foreach ($tren7 as $d => $c): $h = $max_tren > 0 ? round($c / $max_tren * 100) : 0; ?>
          <div class="chart-bar-col">
            <span class="chart-bar-val"><?php echo (int) $c; ?></span>
            <span class="chart-bar-track"><span class="chart-bar" style="height:<?php echo max($h, 3); ?>%"></span></span>
            <span class="chart-bar-lab"><?php echo e(date('d/m', strtotime($d))); ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <p class="mt-2"><a href="laporan.php">Lihat Laporan Pendaftaran &rarr;</a></p>
      </div>
      <div class="card">
        <div class="card-head"><h3><i class="fa-solid fa-chart-pie"></i> Per Jalur Pendaftaran</h3><span class="pill-total"><?php echo (int) $total; ?> Total</span></div>
        <div class="donut-wrap">
          <svg class="donut" width="180" height="180" viewBox="0 0 200 200" role="img" aria-label="Donat per jalur pendaftaran">
            <circle cx="100" cy="100" r="70" fill="none" stroke="#eef1f0" stroke-width="28"></circle>
            <?php foreach ($donut as $seg): if ($seg['pct'] <= 0) { continue; } ?>
            <circle cx="100" cy="100" r="70" fill="none" stroke="<?php echo $seg['warna']; ?>" stroke-width="28" stroke-dasharray="<?php echo round($seg['dash'], 1); ?> <?php echo round($donut_kel - $seg['dash'], 1); ?>" stroke-dashoffset="<?php echo round($seg['off'], 1); ?>" transform="rotate(-90 100 100)"></circle>
            <?php endforeach; ?>
            <text x="100" y="96" text-anchor="middle" class="donut-center"><?php echo (int) $total; ?></text>
            <text x="100" y="118" text-anchor="middle" class="donut-center-sub">pendaftar</text>
          </svg>
          <div class="donut-legend">
            <?php foreach ($donut as $seg): ?>
            <div class="donut-legend-row"><span class="legend-dot" style="background:<?php echo $seg['warna']; ?>"></span><?php echo e($seg['label']); ?><b><?php echo (int) $seg['count']; ?> (<?php echo $total > 0 ? round($seg['pct'] * 100) : 0; ?>%)</b></div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-2 mt-3">
      <div class="card">
        <div class="card-head"><h3><i class="fa-solid fa-graduation-cap"></i> Per Peminatan</h3><span class="pill-total"><?php echo (int) $total; ?> Total</span></div>
        <?php foreach (['MIPA', 'IPS'] as $p): ?>
        <div class="bar-row">
          <span class="bar-label"><?php echo e($p); ?></span>
          <span class="bar-track"><span class="bar-fill" style="display:block; width:<?php echo $total > 0 ? round(ambil_stat($per_peminatan, $p) / $total * 100) : 0; ?>%;"></span></span>
          <span class="bar-val"><?php echo ambil_stat($per_peminatan, $p); ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="card">
        <div class="card-head"><h3><i class="fa-solid fa-bell"></i> Aktivitas Terbaru</h3><a href="logs.php" class="pill-total">Lihat Log</a></div>
        <?php if (empty($feeds)): ?>
        <div class="empty-state"><i class="fa-solid fa-bell" aria-hidden="true"></i><p><strong>Belum ada aktivitas tercatat.</strong></p><p class="muted">Aktivitas admin akan muncul di sini.</p></div>
        <?php else: ?>
        <div class="feed-list">
          <?php foreach ($feeds as $f): $ic = feed_icon($f['aksi']); ?>
          <div class="feed-item">
            <span class="feed-ic <?php echo $ic[1]; ?>"><i class="fa-solid <?php echo $ic[0]; ?>" aria-hidden="true"></i></span>
            <div class="feed-body">
              <p><strong><?php echo e($f['admin_username']); ?></strong> — <?php echo e($f['aksi']); ?><?php echo $f['detail'] !== '' ? ': ' . e($f['detail']) : ''; ?></p>
              <span class="feed-time"><?php echo e(date('d/m/Y H:i', strtotime($f['created_at']))); ?></span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
</body>
</html>
