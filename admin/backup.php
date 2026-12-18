<?php
/**
 * PPDB MA Subhanah Subah — Admin: Backup Database
 * Tombol "Unduh Backup" menghasilkan file .sql (dump tabel aplikasi)
 * dari dalam admin; riwayat backup (tanggal + ukuran) disimpan di
 * tabel backup_history. Di balik login (auth.php).
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

/**
 * Buat dump SQL (struktur + isi) semua tabel aplikasi, tanpa mysqldump.
 */
function buat_backup_sql(PDO $pdo): string
{
    $tables = ['pendaftar', 'admin', 'settings', 'admin_logs', 'backup_history'];
    $sql = "-- PPDB " . setting('nama_madrasah', 'MA Subhanah Subah') . " — Backup database\n";
    $sql .= '-- Dibuat: ' . date('Y-m-d H:i:s') . " WIB\n";
    $sql .= "-- Cara pakai: import file ini lewat phpMyAdmin (tab Import) atau mysql CLI.\n\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($tables as $t) {
        try {
            $create = $pdo->query('SHOW CREATE TABLE `' . $t . '`')->fetch(PDO::FETCH_NUM);
        } catch (PDOException $ex) {
            continue;
        }
        if (!$create) {
            continue;
        }
        $sql .= 'DROP TABLE IF EXISTS `' . $t . "`;\n" . $create[1] . ";\n\n";
        $cols = [];
        foreach ($pdo->query('SHOW COLUMNS FROM `' . $t . '`')->fetchAll() as $c) {
            $cols[] = '`' . $c['Field'] . '`';
        }
        $rows = $pdo->query('SELECT * FROM `' . $t . '`')->fetchAll(PDO::FETCH_NUM);
        foreach ($rows as $row) {
            $vals = [];
            foreach ($row as $v) {
                $vals[] = ($v === null) ? 'NULL' : $pdo->quote((string) $v);
            }
            $sql .= 'INSERT INTO `' . $t . '` (' . implode(', ', $cols) . ') VALUES ('
                . implode(', ', $vals) . ");\n";
        }
        $sql .= "\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $sql;
}

function ukuran_human($bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / (1024 * 1024), 2) . ' MB';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'backup') {
    if (!csrf_check($_POST['csrf_token'] ?? '')) {
        die('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
    $sql = buat_backup_sql(db());
    $filename = 'ppdb-backup-' . date('Ymd-His') . '.sql';
    $ukuran = strlen($sql);
    try {
        $stmt = db()->prepare(
            'INSERT INTO backup_history (filename, ukuran, admin_username) VALUES (:f, :u, :a)'
        );
        $stmt->execute([
            ':f' => $filename,
            ':u' => $ukuran,
            ':a' => $_SESSION['admin_username'] ?? '',
        ]);
    } catch (PDOException $ex) {
        // Riwayat gagal disimpan — unduhan tetap jalan.
    }
    log_admin('Backup Database', $filename . ' (' . ukuran_human($ukuran) . ')');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . $ukuran);
    header('Cache-Control: no-cache');
    echo $sql;
    exit;
}

try {
    $riwayat = db()->query(
        'SELECT * FROM backup_history ORDER BY id DESC LIMIT 20'
    )->fetchAll();
} catch (PDOException $ex) {
    $riwayat = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Backup Database — Admin PPDB <?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?></title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>

<?php $nav_active = 'backup'; include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo judul_halaman('fa-database', 'Backup', 'Unduh salinan seluruh data PPDB (pendaftar, admin, pengaturan, log, riwayat backup) sebagai file .sql. Simpan file ini di tempat aman di luar hosting.', [['Dashboard', 'index.php'], ['Backup', null]]); ?>

    <form method="post" action="backup.php">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="aksi" value="backup">
      <p><button class="btn" type="submit"><i class="fa-solid fa-download"></i> Unduh Backup (.sql)</button></p>
    </form>

    <div class="section-head">
      <h3>Riwayat Backup</h3>
      <span class="count-pill">Total: <strong><?php echo count($riwayat); ?></strong> backup</span>
    </div>
    <?php if (empty($riwayat)): ?>
      <div class="card empty-state"><i class="fa-solid fa-database" aria-hidden="true"></i><p><strong>Belum ada backup yang dibuat dari admin.</strong></p><p class="muted">Klik "Unduh Backup (.sql)" untuk membuat backup pertama.</p></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table-backup">
          <thead>
            <tr><th>Tanggal</th><th>Nama File</th><th>Ukuran</th><th>Oleh</th></tr>
          </thead>
          <tbody>
            <?php foreach ($riwayat as $b): ?>
            <tr>
              <td><?php echo e(date('d/m/Y H:i', strtotime($b['created_at']))); ?></td>
              <td><?php echo e($b['filename']); ?></td>
              <td><?php echo e(ukuran_human((int) $b['ukuran'])); ?></td>
              <td><?php echo e($b['admin_username']); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    <p class="muted">Catatan: backup ini HANYA berisi tabel aplikasi PPDB. Backup penuh akun hosting
      (file + semua database) tetap dilakukan lewat menu Backup di cPanel.</p>
  </div>
</main>

</body>
</html>
