<?php
/**
 * PPDB MA Subhanah Subah — Cek NIK (AJAX)
 * Dipanggil JavaScript saat calon siswa mengetik NIK.
 * POST nik=... [&kecuali=...]  ->  {"exists":true|false} atau {"error":"..."}
 * Memakai POST (bukan GET) agar NIK tidak tercatat di log akses server,
 * dan dibatasi jumlah permintaannya per IP agar tidak bisa dipakai
 * menebak-nebak NIK yang sudah terdaftar.
 * NIK yang sudah terdaftar ditolak saat submit (cek ulang di daftar.php).
 */
require_once __DIR__ . '/lib/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metode tidak diizinkan.']);
    exit;
}

// Aplikasi belum diaktifkan: cek NIK tidak tersedia.
if (!lisensi_aktif()) {
    http_response_code(503);
    echo json_encode(['error' => 'Aplikasi belum diaktifkan.']);
    exit;
}

if (rate_limit_count('cek-nik', client_ip(), 60) >= 30) {
    http_response_code(429);
    echo json_encode(['error' => 'Terlalu banyak permintaan. Coba lagi sebentar.']);
    exit;
}
rate_limit_record('cek-nik', client_ip());

$nik = isset($_POST['nik']) ? trim((string) $_POST['nik']) : '';
$kecuali = isset($_POST['kecuali']) ? (int) $_POST['kecuali'] : 0;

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
