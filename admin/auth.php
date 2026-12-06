<?php
/**
 * PPDB MA Subhanah Subah — Penjaga halaman admin.
 * Sertakan file ini di awal setiap halaman admin yang butuh login.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../config.php';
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
