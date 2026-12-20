<?php
/**
 * PPDB MA Subhanah Subah — Aktivasi aplikasi.
 *
 * Halaman ini hanya tampil selama aplikasi belum diaktifkan
 * (pengaturan lisensi_aktif bukan '1' dan masa uji coba tidak
 * sedang berjalan). Kode aktivasi dipegang pengembang; yang
 * dibandingkan di sini adalah sidik jari SHA-256-nya dari
 * pengaturan lisensi_hash — kode aslinya tidak pernah disimpan di
 * server. Kode uji coba (lisensi_trial_hash) juga diterima di sini:
 * sekali dimasukkan, masa uji coba berjalan lisensi_trial_hari
 * hari sejak saat itu lalu aplikasi terkunci kembali. Percobaan
 * dibatasi per IP seperti login admin agar kode tidak bisa ditebak
 * berulang-ulang. Tidak perlu login admin: kode itu sendiri
 * kredensialnya.
 */
require_once __DIR__ . '/../lib/bootstrap.php';

if (lisensi_aktif()) {
    header('Location: login.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        $error = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (rate_limit_count('aktivasi', client_ip(), 900) >= 5) {
        // Terlalu banyak percobaan gagal dari IP ini: jangan periksa
        // kode sama sekali dan jangan catat percobaan baru.
        $error = 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.';
    } else {
        // Normalisasi: huruf besar, buang semua selain A-Z dan 0-9
        // (tanda hubung/spasi pada kode tidak ikut dihitung).
        $kode = strtoupper((string) (isset($_POST['kode']) ? $_POST['kode'] : ''));
        $kode = preg_replace('/[^A-Z0-9]/', '', $kode);
        $hashKode = hash('sha256', $kode);
        $hashTersimpan = setting('lisensi_hash', '');
        $hashTrial = setting('lisensi_trial_hash', '');
        if ($hashTersimpan !== '' && hash_equals($hashTersimpan, $hashKode)) {
            try {
                $stmt = db()->prepare(
                    'INSERT INTO settings (kunci, nilai) VALUES (\'lisensi_aktif\', \'1\')'
                    . ' ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
                );
                $stmt->execute();
                rate_limit_clear('aktivasi', client_ip());
                log_admin('Aktivasi Lisensi', 'Aplikasi diaktifkan dengan kode aktivasi.');
                header('Location: login.php?aktivasi=sukses');
                exit;
            } catch (PDOException $ex) {
                $error = 'Tidak dapat terhubung ke database. Periksa config.php.';
            }
        } elseif ($hashTrial !== '' && hash_equals($hashTrial, $hashKode)) {
            if ((int) setting('lisensi_trial_mulai', '0') > 0) {
                // Kode uji coba sekali pakai. Halaman ini hanya tampil
                // bila aplikasi terkunci, jadi masa cobanya sudah
                // berakhir dan tidak bisa dimulai ulang dengan kode
                // yang sama.
                rate_limit_record('aktivasi', client_ip());
                log_admin('Gagal Aktivasi', 'Kode uji coba sudah pernah digunakan.');
                $error = 'Kode uji coba sudah pernah digunakan dan masa cobanya telah berakhir. Hubungi pengembang untuk aktivasi.';
            } else {
                try {
                    $stmt = db()->prepare(
                        'INSERT INTO settings (kunci, nilai) VALUES (\'lisensi_trial_mulai\', :mulai)'
                        . ' ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
                    );
                    $stmt->execute([':mulai' => (string) time()]);
                    rate_limit_clear('aktivasi', client_ip());
                    log_admin('Aktivasi Uji Coba', 'Aplikasi diaktifkan dengan kode uji coba.');
                    header('Location: login.php?aktivasi=sukses');
                    exit;
                } catch (PDOException $ex) {
                    $error = 'Tidak dapat terhubung ke database. Periksa config.php.';
                }
            }
        } else {
            rate_limit_record('aktivasi', client_ip());
            log_admin('Gagal Aktivasi', 'Kode aktivasi salah.');
            $error = 'Kode aktivasi salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Aktivasi Aplikasi — PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>
<main class="section">
  <div class="container">
    <div class="card login-card">
      <h2 class="text-center">Aktivasi Aplikasi PPDB</h2>
      <p class="text-center muted">MA Subhanah Subah</p>
      <p class="text-center">Aplikasi ini belum diaktifkan. Masukkan kode aktivasi atau kode uji coba dari pengembang untuk mengaktifkan.</p>
      <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?php echo e($error); ?></div>
      <?php endif; ?>
      <form method="post" action="aktivasi.php">
        <?php echo csrf_field(); ?>
        <div class="field">
          <label for="kode">Kode Aktivasi</label>
          <input type="text" id="kode" name="kode" required autocomplete="off" placeholder="XXXX-XXXX-XXXX-XXXX">
        </div>
        <button type="submit" class="btn" style="width:100%;">Aktifkan</button>
      </form>
      <p class="text-center mt-3"><a href="../index.php">&larr; Kembali ke situs PPDB</a></p>
    </div>
  </div>
</main>
</body>
</html>
