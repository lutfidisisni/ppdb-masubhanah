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
