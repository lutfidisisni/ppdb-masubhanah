<?php
/**
 * PPDB MA Subhanah Subah — Navigasi admin (disertakan di setiap halaman admin).
 * Header putih tinggi (72px) + sidebar putih (desktop) / drawer (HP).
 * Helper judul_halaman() dipakai semua halaman untuk blok judul + breadcrumb.
 * Helper inisial_nama() / avatar_warna() untuk avatar lingkaran di tabel.
 * Set $nav_active sebelum include:
 *   'dashboard' | 'laporan' | 'hari-ini' | 'sekolah' | 'rekap'
 *   | 'pengaturan' | 'backup' | 'log'
 */
if (!isset($nav_active)) {
    $nav_active = '';
}
function nav_link($key, $href, $icon, $label): string
{
    global $nav_active;
    $cls = ($nav_active === $key) ? ' class="active"' : '';
    return '<a href="' . $href . '"' . $cls . '><i class="fa-solid ' . $icon . ' fa-fw" aria-hidden="true"></i> ' . $label . '</a>';
}
/**
 * Blok judul halaman: ikon chip + H1 + breadcrumb + deskripsi + pil (opsional).
 * $crumbs: array [label, href|null]; $pil: HTML pil yang sudah di-escape.
 */
function judul_halaman($ikon, $judul, $deskripsi, $crumbs = [], $pil = ''): string
{
    $html = '<div class="page-title-block no-print"><div class="page-title-main">';
    $html .= '<span class="page-title-ic"><i class="fa-solid ' . $ikon . '" aria-hidden="true"></i></span><div>';
    $html .= '<h1>' . e($judul) . '</h1>';
    if (!empty($crumbs)) {
        $html .= '<nav class="breadcrumb" aria-label="Breadcrumb">';
        $parts = [];
        foreach ($crumbs as $c) {
            $parts[] = isset($c[1]) && $c[1] !== ''
                ? '<a href="' . e($c[1]) . '">' . e($c[0]) . '</a>'
                : '<span class="crumb-now">' . e($c[0]) . '</span>';
        }
        $html .= implode('<span class="crumb-sep">&rsaquo;</span>', $parts);
        $html .= '</nav>';
    }
    if ($deskripsi !== '') {
        $html .= '<p class="page-desc">' . e($deskripsi) . '</p>';
    }
    $html .= '</div></div>';
    if ($pil !== '') {
        $html .= '<div class="page-title-side">' . $pil . '</div>';
    }
    $html .= '</div>';
    return $html;
}
/** Inisial nama (maks 2 huruf) untuk avatar lingkaran. */
function inisial_nama($nama): string
{
    $kata = preg_split('/\s+/', trim((string) $nama));
    $ini = '';
    foreach ($kata as $k) {
        if ($k !== '') {
            $ini .= strtoupper(substr($k, 0, 1));
        }
        if (strlen($ini) >= 2) {
            break;
        }
    }
    return $ini !== '' ? $ini : '?';
}
/** Warna avatar deterministik dari nama. */
function avatar_warna($nama): string
{
    $daftar = ['av-blue', 'av-teal', 'av-amber', 'av-rose', 'av-green', 'av-sky'];
    return $daftar[abs(crc32((string) $nama)) % count($daftar)];
}
$inisial_admin = strtoupper(substr((string) ($_SESSION['admin_username'] ?? 'A'), 0, 1));
?>
<header class="admin-bar">
  <div class="admin-bar-inner">
    <button type="button" class="sidebar-toggle" id="sidebar-toggle" aria-label="Buka/tutup menu" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
    <a class="admin-brand" href="index.php">
      <?php if (setting('logo') !== ''): ?><img class="admin-logo" src="../assets/<?php echo e(setting('logo')); ?>" alt="Logo"><?php else: ?><span class="admin-brand-mark">S</span><?php endif; ?>
      <span class="admin-brand-text"><strong>Admin PPDB</strong><small><?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?></small></span>
    </a>
    <form class="admin-search" action="laporan.php" method="get" role="search">
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <input type="search" name="q" placeholder="Cari nama / NIK / no. pendaftaran…" aria-label="Cari pendaftar">
    </form>
    <span class="admin-bar-right">
      <span class="admin-date"><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?php echo e(date('d/m/Y')); ?></span>
      <span class="admin-user"><span class="avatar avatar-sm"><?php echo e($inisial_admin); ?></span> <?php echo e($_SESSION['admin_username']); ?></span>
    </span>
  </div>
</header>
<aside class="admin-sidebar" id="admin-sidebar" aria-label="Menu admin">
  <div class="sidebar-profile">
    <span class="avatar avatar-lg"><?php echo e($inisial_admin); ?></span>
    <div class="sidebar-profile-text">
      <strong><?php echo e($_SESSION['admin_username']); ?></strong>
      <small>Administrator</small>
    </div>
  </div>
  <div class="sidebar-cta">
    <a class="btn" href="../daftar.php" target="_blank" rel="noopener"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Lihat Formulir</a>
  </div>
  <nav class="sidebar-nav">
    <div class="sidebar-group">Utama</div>
    <?php echo nav_link('dashboard', 'index.php', 'fa-gauge-high', 'Dashboard'); ?>
    <div class="sidebar-group">Pendaftaran</div>
    <?php echo nav_link('laporan', 'laporan.php', 'fa-clipboard-list', 'Laporan Pendaftaran'); ?>
    <?php echo nav_link('hari-ini', 'hari-ini.php', 'fa-calendar-day', 'Pendaftar Hari Ini'); ?>
    <?php echo nav_link('sekolah', 'sekolah.php', 'fa-school', 'Per Sekolah'); ?>
    <?php echo nav_link('rekap', 'rekap.php', 'fa-chart-simple', 'Rekap'); ?>
    <div class="sidebar-group">Sistem</div>
    <?php echo nav_link('pengaturan', 'pengaturan.php', 'fa-gear', 'Pengaturan'); ?>
    <?php echo nav_link('backup', 'backup.php', 'fa-database', 'Backup'); ?>
    <?php echo nav_link('log', 'logs.php', 'fa-clock-rotate-left', 'Log'); ?>
  </nav>
  <div class="sidebar-foot">
    <a href="logout.php" class="sidebar-logout"><i class="fa-solid fa-right-from-bracket fa-fw" aria-hidden="true"></i> Keluar</a>
  </div>
</aside>
<div class="sidebar-backdrop" id="sidebar-backdrop"></div>
<script>
(function () {
  var btn = document.getElementById('sidebar-toggle');
  var backdrop = document.getElementById('sidebar-backdrop');
  if (!btn) { return; }
  function close() {
    document.body.classList.remove('sidebar-open');
    btn.setAttribute('aria-expanded', 'false');
  }
  btn.addEventListener('click', function () {
    var open = document.body.classList.toggle('sidebar-open');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  if (backdrop) { backdrop.addEventListener('click', close); }
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { close(); } });
  var links = document.querySelectorAll('#admin-sidebar a');
  for (var i = 0; i < links.length; i++) { links[i].addEventListener('click', close); }
})();
</script>
<script>
// Auto-format tanggal filter (dd/mm/yyyy) — sama seperti field Tanggal Lahir
// di formulir publik: ketik 11102011 menjadi 11/10/2011. Berlaku untuk
// input.filter tanggal bertanda class "date-id" (laporan.php, logs.php).
document.addEventListener('DOMContentLoaded', function () {
  function formatTgl(v) {
    var d = v.replace(/[^0-9]/g, '').slice(0, 8);
    var out = d.slice(0, 2);
    if (d.length > 2) { out += '/' + d.slice(2, 4); }
    if (d.length > 4) { out += '/' + d.slice(4, 8); }
    return out;
  }
  var inputs = document.querySelectorAll('input.date-id');
  for (var i = 0; i < inputs.length; i++) {
    (function (inp) {
      inp.addEventListener('input', function () {
        var start = inp.selectionStart || 0;
        var digitsBefore = inp.value.slice(0, start).replace(/[^0-9]/g, '').length;
        var formatted = formatTgl(inp.value);
        if (formatted === inp.value) { return; }
        inp.value = formatted;
        var pos = 0, seen = 0;
        while (pos < formatted.length && seen < digitsBefore) {
          if (/[0-9]/.test(formatted.charAt(pos))) { seen++; }
          pos++;
        }
        try { inp.setSelectionRange(pos, pos); } catch (e) { /* abaikan */ }
      });
      inp.addEventListener('blur', function () {
        var f = formatTgl(inp.value);
        if (f !== inp.value) { inp.value = f; }
      });
    })(inputs[i]);
  }
});
</script>
