<?php
/**
 * PPDB MA Subhanah Subah — Cek NIK (AJAX)
 * Dipanggil JavaScript saat calon siswa mengetik NIK.
 * GET ?nik=1234567890123456  ->  {"exists":true|false} atau {"error":"..."}
 * NIK yang sudah terdaftar ditolak saat submit (cek ulang di daftar.php).
 */
session_start();
require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$nik = isset($_GET['nik']) ? trim((string) $_GET['nik']) : '';
$kecuali = isset($_GET['kecuali']) ? (int) $_GET['kecuali'] : 0;

if (!preg_match('/^[0-9]{16}$/', $nik)) {
    echo json_encode(['error' => 'NIK harus 16 digit angka.']);
    exit;
}

try {
    if ($kecuali > 0) {
        // Mode edit: NIK milik pendaftar yang sedang diedit bukan duplikat.
        $stmt = db()->prepare('SELECT COUNT(*) FROM pendaftar WHERE nik = :nik AND id <> :kecuali');
        $stmt->execute([':nik' => $nik, ':kecuali' => $kecuali]);
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM pendaftar WHERE nik = :nik');
        $stmt->execute([':nik' => $nik]);
    }
    echo json_encode(['exists' => (int) $stmt->fetchColumn() > 0]);
} catch (PDOException $ex) {
    http_response_code(500);
    echo json_encode(['error' => 'Database tidak dapat dihubungi.']);
}
