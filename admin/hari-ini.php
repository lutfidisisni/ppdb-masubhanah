<?php
/**
 * PPDB MA Subhanah Subah — Admin: Pendaftar Hari Ini
 * Daftar pendaftar yang mendaftar hari ini saja (tanggal server),
 * lengkap dengan export Excel dan cetak (kertas F4).
 */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

$nav_active = 'hari-ini';

try {
    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT id, no_pendaftaran, nama_lengkap, nik, peminatan, jalur, status, created_at
         FROM pendaftar WHERE DATE(created_at) = CURDATE() ORDER BY id DESC'
    );
    $stmt->execute();
    $rows = $stmt->fetchAll();
    $error = '';
} catch (PDOException $ex) {
    $rows = [];
    $error = 'Tidak dapat membaca data. Periksa config.php dan pastikan install.sql sudah di-import.';
}

// Rekap kumulatif (total pendaftar sampai hari ini) untuk bagian rekap di atas tabel.
$total_sd_ini = 0;
$rekap_jalur = $rekap_peminatan = $rekap_status = [];
if (isset($pdo)) {
    try {
        $total_sd_ini = (int) $pdo->query('SELECT COUNT(*) FROM pendaftar')->fetchColumn();
        $rekap_jalur = $pdo->query('SELECT jalur, COUNT(*) c FROM pendaftar GROUP BY jalur')->fetchAll(PDO::FETCH_KEY_PAIR);
        $rekap_peminatan = $pdo->query('SELECT peminatan, COUNT(*) c FROM pendaftar GROUP BY peminatan')->fetchAll(PDO::FETCH_KEY_PAIR);
        $rekap_status = $pdo->query('SELECT status, COUNT(*) c FROM pendaftar GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $ex) {
        // Rekap kosong bila DB belum siap; tabel hari ini tetap tampil.
    }
}

// Rekap jenis kelamin: hari ini dan kumulatif s.d. hari ini (untuk laporan WA).
// DB menyimpan 'L'/'P' (bukan 'Laki-laki'/'Perempuan') — petakan di sini.
$jk_hari_ini = ['Laki-laki' => 0, 'Perempuan' => 0];
$jk_total = ['Laki-laki' => 0, 'Perempuan' => 0];
if (isset($pdo)) {
    try {
        $q = $pdo->query('SELECT jenis_kelamin, COUNT(*) c FROM pendaftar WHERE DATE(created_at) = CURDATE() GROUP BY jenis_kelamin')->fetchAll(PDO::FETCH_KEY_PAIR);
        $jk_hari_ini['Laki-laki'] = isset($q['L']) ? (int) $q['L'] : 0;
        $jk_hari_ini['Perempuan'] = isset($q['P']) ? (int) $q['P'] : 0;
        $q = $pdo->query('SELECT jenis_kelamin, COUNT(*) c FROM pendaftar GROUP BY jenis_kelamin')->fetchAll(PDO::FETCH_KEY_PAIR);
        $jk_total['Laki-laki'] = isset($q['L']) ? (int) $q['L'] : 0;
        $jk_total['Perempuan'] = isset($q['P']) ? (int) $q['P'] : 0;
    } catch (PDOException $ex) {
        // Biarkan nol bila gagal; laporan WA tetap tampil.
    }
}

// Teks laporan harian untuk WhatsApp (tanpa nomor tujuan — admin pilih penerima di WA).
$hari_id = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][(int) date('w')];
$tgl_laporan = $hari_id . ', ' . tgl_panjang(date('Y-m-d')) . ', ' . date('H:i') . ' WIB';
$teks_wa = 'Laporan Harian PPDB MA Subhanah Subah' . "\n" . $tgl_laporan . "\n\n"
    . 'Hari ini: ' . count($rows) . ' pendaftar (Laki-laki: ' . $jk_hari_ini['Laki-laki'] . ', Perempuan: ' . $jk_hari_ini['Perempuan'] . ')' . "\n"
    . 'Total s.d. hari ini: ' . (int) $total_sd_ini . ' pendaftar (Laki-laki: ' . $jk_total['Laki-laki'] . ', Perempuan: ' . $jk_total['Perempuan'] . ')';
$wa_url = 'https://wa.me/?text=' . rawurlencode($teks_wa);

function rekap_stat($arr, $k): int
{
    return isset($arr[$k]) ? (int) $arr[$k] : 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pendaftar Hari Ini — Admin PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo kop_cetak('Pendaftar Hari Ini — ' . date('d/m/Y')); ?>
    <?php echo judul_halaman('fa-calendar-day', 'Pendaftar Hari Ini', 'Daftar pendaftar yang mendaftar hari ini saja (tanggal server).', [['Dashboard', 'index.php'], ['Pendaftar Hari Ini', null]], '<span class="count-pill">Hari ini: <strong>' . count($rows) . '</strong> pendaftar</span>'); ?>

    <?php if ($error !== ''): ?>
    <div class="alert alert-error no-print"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="kpi-grid kpi-grid-3">
      <div class="kpi kpi-g-blue"><div><div class="kpi-label">Total s.d. Hari Ini</div><div class="kpi-num"><?php echo (int) $total_sd_ini; ?></div><div class="muted" style="font-size:12.5px; margin-top:2px;">Laki-laki: <?php echo $jk_total['Laki-laki']; ?> &middot; Perempuan: <?php echo $jk_total['Perempuan']; ?></div></div><div class="kpi-icon"><i class="fa-solid fa-users"></i></div></div>
      <div class="kpi kpi-g-teal"><div><div class="kpi-label">Pendaftar Hari Ini</div><div class="kpi-num"><?php echo count($rows); ?></div><div class="muted" style="font-size:12.5px; margin-top:2px;">Laki-laki: <?php echo $jk_hari_ini['Laki-laki']; ?> &middot; Perempuan: <?php echo $jk_hari_ini['Perempuan']; ?></div></div><div class="kpi-icon"><i class="fa-solid fa-user-plus"></i></div></div>
      <div class="kpi kpi-g-green"><div><div class="kpi-label">Diterima s.d. Hari Ini</div><div class="kpi-num"><?php echo rekap_stat($rekap_status, 'Diterima'); ?></div></div><div class="kpi-icon"><i class="fa-solid fa-circle-check"></i></div></div>
    </div>
    <div class="grid grid-3">
      <div class="card">
        <div class="card-head"><h3><i class="fa-solid fa-chart-simple"></i> Per Jalur (s.d. hari ini)</h3><span class="pill-total"><?php echo (int) $total_sd_ini; ?> Total</span></div>
        <?php foreach (['Reguler', 'Prestasi', 'Afirmasi'] as $j): ?>
        <div class="bar-row">
          <span class="bar-label"><?php echo e($j); ?></span>
          <span class="bar-track"><span class="bar-fill" style="display:block; width:<?php echo $total_sd_ini > 0 ? round(rekap_stat($rekap_jalur, $j) / $total_sd_ini * 100) : 0; ?>%;"></span></span>
          <span class="bar-val"><?php echo rekap_stat($rekap_jalur, $j); ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="card">
        <div class="card-head"><h3><i class="fa-solid fa-graduation-cap"></i> Per Peminatan (s.d. hari ini)</h3><span class="pill-total"><?php echo (int) $total_sd_ini; ?> Total</span></div>
        <?php foreach (['MIPA', 'IPS'] as $p): ?>
        <div class="bar-row">
          <span class="bar-label"><?php echo e($p); ?></span>
          <span class="bar-track"><span class="bar-fill" style="display:block; width:<?php echo $total_sd_ini > 0 ? round(rekap_stat($rekap_peminatan, $p) / $total_sd_ini * 100) : 0; ?>%;"></span></span>
          <span class="bar-val"><?php echo rekap_stat($rekap_peminatan, $p); ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="card">
        <div class="card-head"><h3><i class="fa-solid fa-user-check"></i> Per Status (s.d. hari ini)</h3><span class="pill-total"><?php echo (int) $total_sd_ini; ?> Total</span></div>
        <?php foreach (['Baru', 'Diverifikasi', 'Diterima', 'Ditolak'] as $s): ?>
        <div class="bar-row">
          <span class="bar-label"><?php echo e($s); ?></span>
          <span class="bar-track"><span class="bar-fill" style="display:block; width:<?php echo $total_sd_ini > 0 ? round(rekap_stat($rekap_status, $s) / $total_sd_ini * 100) : 0; ?>%;"></span></span>
          <span class="bar-val"><?php echo rekap_stat($rekap_status, $s); ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="section-head">
      <h3>Data Pendaftar Hari Ini</h3>
      <div class="toolbar no-print">
        <a class="btn btn-sm" href="<?php echo e($wa_url); ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Kirim ke WhatsApp</a>
        <a class="btn btn-outline btn-sm" href="export.php?mode=hari-ini"><i class="fa-solid fa-file-export"></i> Export Excel</a>
        <button type="button" class="btn btn-sm" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak</button>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data data-hari-ini">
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
          <tr><td colspan="8" class="empty-cell"><div class="empty-state"><i class="fa-solid fa-inbox" aria-hidden="true"></i><p><strong>Belum ada pendaftar hari ini.</strong></p><p class="muted">Pendaftar baru akan muncul di sini begitu mendaftar.</p></div></td></tr>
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
            <td class="no-print"><a class="btn btn-outline btn-sm" href="detail.php?id=<?php echo (int) $r['id']; ?>">Detail</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>
