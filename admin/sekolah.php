<?php
/**
 * PPDB MA Subhanah Subah — Admin: Laporan Berdasarkan Sekolah
 * Rekap dikelompokkan per SMP/MTs asal: nama sekolah, jumlah pendaftar,
 * rincian per peminatan. Klik nama sekolah untuk melihat daftar
 * pendaftar dari sekolah itu. Export Excel + cetak (kertas F4).
 */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

$nav_active = 'sekolah';

try {
    $pdo = db();
    $stmt = $pdo->query(
        'SELECT asal_sekolah, COUNT(*) total,
                SUM(CASE WHEN peminatan = \'MIPA\' THEN 1 ELSE 0 END) mipa,
                SUM(CASE WHEN peminatan = \'IPS\' THEN 1 ELSE 0 END) ips
         FROM pendaftar GROUP BY asal_sekolah ORDER BY total DESC, asal_sekolah ASC'
    );
    $rows = $stmt->fetchAll();
    $error = '';
} catch (PDOException $ex) {
    $rows = [];
    $error = 'Tidak dapat membaca data. Periksa config.php dan pastikan install.sql sudah di-import.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Per Sekolah — Admin PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo kop_cetak('Laporan Pendaftaran Per Sekolah Asal'); ?>
    <?php echo judul_halaman('fa-school', 'Per Sekolah', 'Rekap pendaftar dikelompokkan per SMP/MTs asal. Klik nama sekolah untuk melihat daftar pendaftarnya.', [['Dashboard', 'index.php'], ['Per Sekolah', null]], '<span class="count-pill">Total: <strong>' . count($rows) . '</strong> sekolah</span>'); ?>

    <?php if ($error !== ''): ?>
    <div class="alert alert-error no-print"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="toolbar no-print">
      <a class="btn btn-outline btn-sm" href="export.php?mode=sekolah"><i class="fa-solid fa-file-export"></i> Export Excel</a>
      <button type="button" class="btn btn-sm" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak</button>
    </div>

    <div class="table-wrap">
      <table class="data data-sekolah">
        <thead>
          <tr>
            <th>No.</th>
            <th>SMP/MTs Asal</th>
            <th>Jumlah Pendaftar</th>
            <th>MIPA</th>
            <th>IPS</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
          <tr><td colspan="5" class="empty-cell"><div class="empty-state"><i class="fa-solid fa-school" aria-hidden="true"></i><p><strong>Belum ada pendaftar.</strong></p><p class="muted">Rekap per sekolah akan muncul di sini begitu ada pendaftar.</p></div></td></tr>
          <?php endif; ?>
          <?php $no = 1; ?>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td><?php echo (int) $no++; ?></td>
            <td><a href="laporan.php?sekolah=<?php echo urlencode($r['asal_sekolah']); ?>"><?php echo e($r['asal_sekolah']); ?></a></td>
            <td><strong><?php echo (int) $r['total']; ?></strong></td>
            <td><?php echo (int) $r['mipa']; ?></td>
            <td><?php echo (int) $r['ips']; ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>
