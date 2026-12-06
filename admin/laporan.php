<?php
/**
 * PPDB MA Subhanah Subah — Admin: Laporan Pendaftaran
 * Tabel lengkap semua pendaftar: pencarian (nama/NIK/NISN/no. pendaftaran),
 * filter peminatan/jalur/status/rentang tanggal/sekolah, lihat detail,
 * ubah status, hapus, export Excel, cetak (kertas F4).
 */
require __DIR__ . '/auth.php';
require __DIR__ . '/../config.php';

$nav_active = 'laporan';
$pesan = '';
$error = '';

// --- Aksi POST: ubah status / hapus ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        $error = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        try {
            if ($aksi === 'status' && $id > 0) {
                $st = isset($_POST['status']) ? $_POST['status'] : '';
                if (in_array($st, ['Baru', 'Diverifikasi', 'Diterima', 'Ditolak'], true)) {
                    $s = db()->prepare('UPDATE pendaftar SET status = :st WHERE id = :id');
                    $s->execute([':st' => $st, ':id' => $id]);
                    log_admin('Ubah Status', 'Pendaftar #' . $id . ' -> ' . $st . '.');
                    $pesan = 'Status pendaftar #' . $id . ' diubah menjadi ' . $st . '.';
                }
            } elseif ($aksi === 'hapus' && $id > 0) {
                $s = db()->prepare('DELETE FROM pendaftar WHERE id = :id');
                $s->execute([':id' => $id]);
                log_admin('Hapus Pendaftar', 'Pendaftar #' . $id . ' dihapus.');
                $pesan = 'Pendaftar #' . $id . ' dihapus.';
            }
        } catch (PDOException $ex) {
            $error = 'Aksi gagal. Periksa database.';
        }
    }
}

// Terima filter tanggal dalam format dd/mm/yyyy (tampilan) maupun yyyy-mm-dd
// (tautan lama/paginasi/export); kembalikan '' bila tidak valid agar filter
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

// --- Filter ---
$q         = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$peminatan = isset($_GET['peminatan']) ? (string) $_GET['peminatan'] : '';
$jalur     = isset($_GET['jalur']) ? (string) $_GET['jalur'] : '';
$status    = isset($_GET['status']) ? (string) $_GET['status'] : '';
$sekolah   = isset($_GET['sekolah']) ? trim((string) $_GET['sekolah']) : '';
$dari      = tanggal_filter(isset($_GET['dari']) ? (string) $_GET['dari'] : '');
$sampai    = tanggal_filter(isset($_GET['sampai']) ? (string) $_GET['sampai'] : '');
$dari_tampil   = tanggal_tampil($dari);
$sampai_tampil = tanggal_tampil($sampai);
$page      = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$per_page  = 20;
$offset    = ($page - 1) * $per_page;

$where  = [];
$params = [];
if ($q !== '') {
    $where[] = '(nama_lengkap LIKE :q OR nik LIKE :q OR nisn LIKE :q OR no_pendaftaran LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if (in_array($peminatan, ['MIPA', 'IPS'], true)) {
    $where[] = 'peminatan = :peminatan';
    $params[':peminatan'] = $peminatan;
}
if (in_array($jalur, ['Reguler', 'Prestasi', 'Afirmasi'], true)) {
    $where[] = 'jalur = :jalur';
    $params[':jalur'] = $jalur;
}
if (in_array($status, ['Baru', 'Diverifikasi', 'Diterima', 'Ditolak'], true)) {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if ($sekolah !== '') {
    $where[] = 'asal_sekolah = :sekolah';
    $params[':sekolah'] = $sekolah;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
    $where[] = 'DATE(created_at) >= :dari';
    $params[':dari'] = $dari;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $where[] = 'DATE(created_at) <= :sampai';
    $params[':sampai'] = $sampai;
}
$sql_where = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

try {
    $pdo = db();
    $total_stmt = $pdo->prepare('SELECT COUNT(*) FROM pendaftar ' . $sql_where);
    $total_stmt->execute($params);
    $total = (int) $total_stmt->fetchColumn();
    $stmt = $pdo->prepare(
        'SELECT id, no_pendaftaran, nama_lengkap, nik, peminatan, jalur, status, created_at
         FROM pendaftar ' . $sql_where . ' ORDER BY id DESC LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
} catch (PDOException $ex) {
    $rows = [];
    $total = 0;
    $error = 'Tidak dapat membaca data. Periksa config.php dan pastikan install.sql sudah di-import.';
}

$pages = max(1, (int) ceil($total / $per_page));
$filter_q = array_filter(['q' => $q, 'peminatan' => $peminatan, 'jalur' => $jalur,
    'status' => $status, 'sekolah' => $sekolah, 'dari' => $dari, 'sampai' => $sampai]);
$base_q = http_build_query($filter_q);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Pendaftaran — Admin PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206d">
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo kop_cetak('Laporan Pendaftaran PPDB ' . setting('tahun_ajaran', '2027/2028')); ?>
    <?php echo judul_halaman('fa-clipboard-list', 'Laporan Pendaftaran', 'Tabel lengkap semua pendaftar — cari, filter, ubah status, hapus, export Excel, dan cetak (kertas F4).', [['Dashboard', 'index.php'], ['Laporan Pendaftaran', null]], '<span class="count-pill">Total: <strong>' . (int) $total . '</strong> pendaftar</span>' . ($sekolah !== '' ? ' <span class="count-pill">Sekolah: <strong>' . e($sekolah) . '</strong> <a href="laporan.php" title="Hapus filter sekolah">&times;</a></span>' : '')); ?>

    <?php if ($pesan !== ''): ?>
    <div class="alert alert-success no-print"><?php echo e($pesan); ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
    <div class="alert alert-error no-print"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form method="get" action="laporan.php" class="toolbar toolbar-filter no-print">
      <div class="field field-search">
        <label for="q">Pencarian</label>
        <input type="text" id="q" name="q" placeholder="Cari nama / NIK / NISN / no. pendaftaran" value="<?php echo e($q); ?>">
      </div>
      <div class="field">
        <label for="peminatan">Peminatan</label>
        <select id="peminatan" name="peminatan">
          <option value="">Semua peminatan</option>
          <option value="MIPA"<?php echo $peminatan === 'MIPA' ? ' selected' : ''; ?>>MIPA</option>
          <option value="IPS"<?php echo $peminatan === 'IPS' ? ' selected' : ''; ?>>IPS</option>
        </select>
      </div>
      <div class="field">
        <label for="jalur">Jalur</label>
        <select id="jalur" name="jalur">
          <option value="">Semua jalur</option>
          <option value="Reguler"<?php echo $jalur === 'Reguler' ? ' selected' : ''; ?>>Reguler</option>
          <option value="Prestasi"<?php echo $jalur === 'Prestasi' ? ' selected' : ''; ?>>Prestasi</option>
          <option value="Afirmasi"<?php echo $jalur === 'Afirmasi' ? ' selected' : ''; ?>>Afirmasi</option>
        </select>
      </div>
      <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="">Semua status</option>
          <?php foreach (['Baru', 'Diverifikasi', 'Diterima', 'Ditolak'] as $st): ?>
          <option value="<?php echo e($st); ?>"<?php echo $status === $st ? ' selected' : ''; ?>><?php echo e($st); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="dari">Dari tanggal</label>
        <input type="text" id="dari" name="dari" class="date-id" inputmode="numeric" maxlength="10" autocomplete="off" placeholder="dd/mm/yyyy" value="<?php echo e($dari_tampil); ?>">
      </div>
      <div class="field">
        <label for="sampai">Sampai tanggal</label>
        <input type="text" id="sampai" name="sampai" class="date-id" inputmode="numeric" maxlength="10" autocomplete="off" placeholder="dd/mm/yyyy" value="<?php echo e($sampai_tampil); ?>">
      </div>
      <?php if ($sekolah !== ''): ?>
      <input type="hidden" name="sekolah" value="<?php echo e($sekolah); ?>">
      <?php endif; ?>
      <div class="toolbar-actions">
        <button type="submit" class="btn btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
        <a class="btn btn-outline btn-sm" href="export.php?mode=laporan&amp;<?php echo e($base_q); ?>"><i class="fa-solid fa-file-export"></i> Export Excel</a>
        <button type="button" class="btn btn-sm" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak</button>
      </div>
    </form>

    <div class="table-wrap">
      <table class="data data-laporan">
        <thead>
          <tr>
            <th>No. Pendaftaran</th>
            <th>Nama Lengkap</th>
            <th>NIK</th>
            <th>Peminatan</th>
            <th>Jalur</th>
            <th>Status</th>
            <th>Tgl Daftar</th>
            <th class="no-print">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
          <tr><td colspan="8" class="empty-cell"><div class="empty-state"><i class="fa-solid fa-inbox" aria-hidden="true"></i><p><strong>Tidak ada pendaftar yang cocok.</strong></p><p class="muted">Coba ubah kata kunci atau filter tanggal.</p></div></td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td><strong><?php echo e($r['no_pendaftaran']); ?></strong></td>
            <td><span class="row-user"><span class="avatar <?php echo avatar_warna($r['nama_lengkap']); ?>"><?php echo e(inisial_nama($r['nama_lengkap'])); ?></span><span class="row-user-name"><?php echo e($r['nama_lengkap']); ?></span></span></td>
            <td><?php echo e($r['nik']); ?></td>
            <td><?php echo e($r['peminatan']); ?></td>
            <td><?php echo e($r['jalur']); ?></td>
            <td><span class="status status-<?php echo e($r['status']); ?>"><?php echo e($r['status']); ?></span></td>
            <td><?php echo e(date('d/m/Y H:i', strtotime($r['created_at']))); ?></td>
            <td class="no-print">
              <a class="btn btn-outline btn-sm" href="detail.php?id=<?php echo (int) $r['id']; ?>">Detail</a>
              <form method="post" action="laporan.php?<?php echo e($base_q); ?>&amp;page=<?php echo (int) $page; ?>" class="inline-form" onsubmit="return confirm('Ubah status pendaftar ini?');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="aksi" value="status">
                <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
                <select name="status">
                  <?php foreach (['Baru', 'Diverifikasi', 'Diterima', 'Ditolak'] as $st): ?>
                  <option value="<?php echo e($st); ?>"<?php echo $r['status'] === $st ? ' selected' : ''; ?>><?php echo e($st); ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm">Ubah</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($pages > 1): ?>
    <div class="pagination no-print">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <?php if ($p === $page): ?>
          <span class="current"><?php echo (int) $p; ?></span>
        <?php else: ?>
          <a href="laporan.php?<?php echo e($base_q); ?>&amp;page=<?php echo (int) $p; ?>"><?php echo (int) $p; ?></a>
        <?php endif; ?>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
