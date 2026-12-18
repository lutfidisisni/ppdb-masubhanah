<?php
/**
 * PPDB MA Subhanah Subah — Penjaga halaman admin.
 * Sertakan file ini di awal setiap halaman admin yang butuh login.
 */
// Bootstrap memulai session dengan cookie yang diperkeras,
// jadi session harus dimulai lewat bootstrap sebelum memeriksa login.
require_once __DIR__ . '/../lib/bootstrap.php';
// Aplikasi belum diaktifkan: semua halaman admin ke halaman aktivasi.
lisensi_jaga_admin();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
// Batas diam: session admin yang tidak aktif lebih dari 2 jam
// diakhiri dan harus login lagi.
if (isset($_SESSION['admin_last']) && (time() - (int) $_SESSION['admin_last']) > 7200) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}
$_SESSION['admin_last'] = time();
// Muat nama admin untuk header (kolom `nama` mungkin belum ada di instalasi lama).
if (empty($_SESSION['admin_nama'])) {
    try {
        $stmt = db()->prepare('SELECT nama FROM admin WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $_SESSION['admin_id']]);
        $nm = $stmt->fetchColumn();
        $_SESSION['admin_nama'] = ($nm !== false && $nm !== '') ? (string) $nm : (string) $_SESSION['admin_username'];
    } catch (Throwable $ex) {
        $_SESSION['admin_nama'] = (string) $_SESSION['admin_username'];
    }
}
