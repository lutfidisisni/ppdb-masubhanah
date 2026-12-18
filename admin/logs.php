<?php
/**
 * PPDB MA Subhanah Subah — Admin: Log Aktivitas
 * Daftar aktivitas admin (login/logout, lihat/tambah/ubah/hapus pendaftar,
 * ubah status, export, backup, ubah pengaturan) — terbaru dulu,
 * filter tanggal dan aksi. Di balik login (auth.php).
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

// Terima filter tanggal dalam format dd/mm/yyyy (tampilan) maupun yyyy-mm-dd
// (tautan lama/paginasi); kembalikan '' bila tidak valid agar filter
// diabaikan, sama seperti masukan tanggal yang gagal regex sebelumnya.
function tanggal_filter($v): string
{
    $v = trim((string) $v);
    if ($v === '') {
        return '';
    }
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $v, $m)) {
        if (!checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return '';
        }
        return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
        return $v;
    }
    return '';
}
function tanggal_tampil($ymd): string
{
    if ($ymd === '') {
        return '';
    }
    $t = strtotime($ymd);
    return $t === false ? '' : date('d/m/Y', $t);
}

$dari   = tanggal_filter($_GET['dari'] ?? '');
$sampai = tanggal_filter($_GET['sampai'] ?? '');
$dari_tampil   = tanggal_tampil($dari);
$sampai_tampil = tanggal_tampil($sampai);
$aksi   = trim($_GET['aksi'] ?? '');
$hal    = max(1, (int) ($_GET['hal'] ?? 1));
$per_hal = 30;

$where = [];
$param = [];
if ($dari !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
    $where[] = 'DATE(created_at) >= :dari';
    $param[':dari'] = $dari;
}
if ($sampai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $where[] = 'DATE(created_at) <= :sampai';
    $param[':sampai'] = $sampai;
}
if ($aksi !== '') {
    $where[] = 'aksi = :aksi';
    $param[':aksi'] = $aksi;
}
$w = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

try {
    $daftar_aksi = db()->query('SELECT DISTINCT aksi FROM admin_logs ORDER BY aksi')->fetchAll(PDO::FETCH_COLUMN);
    $stmt = db()->prepare('SELECT COUNT(*) FROM admin_logs ' . $w);
    $stmt->execute($param);
    $total = (int) $stmt->fetchColumn();
    $stmt = db()->prepare(
        'SELECT * FROM admin_logs ' . $w
        . ' ORDER BY id DESC LIMIT :lim OFFSET :off'
    );
    foreach ($param as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':lim', $per_hal, PDO::PARAM_INT);
    $stmt->bindValue(':off', ($hal - 1) * $per_hal, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll();
} catch (PDOException $ex) {
    $daftar_aksi = [];
    $total = 0;
    $logs = [];
}
$total_hal = max(1, (int) ceil($total / $per_hal));

$qs = function ($over = []) use ($dari, $sampai, $aksi) {
    $q = ['dari' => $dari, 'sampai' => $sampai, 'aksi' => $aksi];
    foreach ($over as $k => $v) {
        $q[$k] = $v;
    }
    return 'logs.php?' . http_build_query(array_filter($q, function ($v) {
        return $v !== '';
    }));
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log Aktivitas — Admin PPDB <?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?></title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>

<?php $nav_active = 'log'; include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo judul_halaman('fa-clock-rotate-left', 'Log', 'Aktivitas yang tercatat: login/logout, lihat/tambah/ubah/hapus pendaftar, ubah status, export Excel, backup database, dan ubah pengaturan. Terbaru dulu.', [['Dashboard', 'index.php'], ['Log', null]], '<span class="count-pill">Total: <strong>' . number_format($total, 0, ',', '.') . '</strong> catatan</span>'); ?>

    <form method="get" action="logs.php" class="toolbar toolbar-filter no-print">
      <div class="field">
        <label for="dari">Dari tanggal</label>
        <input id="dari" name="dari" type="text" class="date-id" inputmode="numeric" maxlength="10" autocomplete="off" placeholder="dd/mm/yyyy" value="<?php echo e($dari_tampil); ?>">
      </div>
      <div class="field">
        <label for="sampai">Sampai tanggal</label>
        <input id="sampai" name="sampai" type="text" class="date-id" inputmode="numeric" maxlength="10" autocomplete="off" placeholder="dd/mm/yyyy" value="<?php echo e($sampai_tampil); ?>">
      </div>
      <div class="field">
        <label for="aksi">Aksi</label>
        <select id="aksi" name="aksi">
          <option value="">Semua aksi</option>
          <?php foreach ($daftar_aksi as $a): ?>
            <option value="<?php echo e($a); ?>"<?php echo $aksi === $a ? ' selected' : ''; ?>><?php echo e($a); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="toolbar-actions span-2">
        <button class="btn" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
        <a class="btn btn-outline" href="logs.php"><i class="fa-solid fa-rotate-left"></i> Reset</a>
      </div>
    </form>

    <?php if (empty($logs)): ?>
      <div class="card empty-state"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><p><strong>Tidak ada log yang cocok dengan filter.</strong></p><p class="muted">Coba ubah rentang tanggal atau jenis aksi.</p></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table-log">
          <thead>
            <tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>Detail</th><th>IP</th></tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $l): ?>
            <tr>
              <td><?php echo e(date('d/m/Y H:i:s', strtotime($l['created_at']))); ?></td>
              <td><?php echo e($l['admin_username']); ?></td>
              <td><?php echo e($l['aksi']); ?></td>
              <td><?php echo e($l['detail']); ?></td>
              <td><?php echo e($l['ip']); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($total_hal > 1): ?>
        <p class="mt-2">
          <?php if ($hal > 1): ?><a class="btn btn-outline btn-sm" href="<?php echo e($qs(['hal' => $hal - 1])); ?>">&laquo; Sebelumnya</a><?php endif; ?>
          Halaman <?php echo $hal; ?> dari <?php echo $total_hal; ?>
          <?php if ($hal < $total_hal): ?><a class="btn btn-outline btn-sm" href="<?php echo e($qs(['hal' => $hal + 1])); ?>">Berikutnya &raquo;</a><?php endif; ?>
        </p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

</body>
</html>
