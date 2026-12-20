<?php
/**
 * PPDB MA Subhanah Subah — Bootstrap (kode inti aplikasi)
 * ============================================================
 * File ini berisi SEMUA fungsi inti dan ikut masuk Git.
 * Kredensial database TIDAK ada di sini — kredensial dibaca dari
 * config.php di folder utama (file itu TIDAK masuk Git; contohnya
 * ada di config.example.php).
 *
 * Pemulihan situs cukup dengan: repo ini + config.php + backup
 * database.
 *
 * Kompatibel PHP 7.4 ke atas. Tanpa framework.
 */

declare(strict_types=1);

// Kredensial database + PPDB_TAHUN (config.php hanya berisi define).
require_once __DIR__ . '/../config.php';

// --- SESSION ---
// Cookie session diperkeras: HttpOnly (tidak terbaca JavaScript),
// SameSite=Lax (tidak ikut terkirim pada POST lintas situs), dan
// Secure (hanya HTTPS) bila permintaan memang lewat HTTPS.
if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Catatan transisi: config.php lama di server masih memuat salinan
// fungsi-fungsi di bawah ini. Setiap definisi dibungkus penjaga
// function_exists() agar tidak pernah terjadi fatal "Cannot
// redeclare" selama masa peralihan.

/**
 * Koneksi PDO (singleton). Lempar PDOException bila gagal.
 */
if (!function_exists('db')) {
    function db(): PDO
    {
        static $pdo = null;
        if ($pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return $pdo;
    }
}

/**
 * Escape output HTML (cegah XSS).
 */
if (!function_exists('e')) {
    function e($s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Token CSRF: buat/ambil dari session.
 */
if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

/**
 * Periksa token CSRF dari form.
 */
if (!function_exists('csrf_check')) {
    function csrf_check($token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return isset($_SESSION['csrf_token'])
            && is_string($token)
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}

/**
 * Input field untuk token CSRF (dipakai di dalam <form>).
 */
if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

/**
 * Semua pengaturan (tabel settings) sebagai array kunci => nilai.
 * Bila tabel belum ada / database belum diisi, kembalikan array kosong.
 */
if (!function_exists('settings')) {
    function settings(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $cache = [];
        try {
            $rows = db()->query('SELECT kunci, nilai FROM settings')->fetchAll();
            foreach ($rows as $row) {
                $cache[$row['kunci']] = $row['nilai'];
            }
        } catch (Throwable $ex) {
            $cache = [];
        }
        return $cache;
    }
}

/**
 * Satu nilai pengaturan; $default dipakai bila kunci kosong / tidak ada.
 */
if (!function_exists('setting')) {
    function setting($key, $default = ''): string
    {
        $s = settings();
        return (isset($s[$key]) && $s[$key] !== '') ? (string) $s[$key] : $default;
    }
}

/**
 * Format tanggal YYYY-MM-DD menjadi "5 Januari 2027" (Bahasa Indonesia).
 */
if (!function_exists('tgl_panjang')) {
    function tgl_panjang($ymd): string
    {
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $t = strtotime((string) $ymd);
        if ($t === false) {
            return (string) $ymd;
        }
        return (int) date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
    }
}

/**
 * Catat aktivitas admin ke tabel admin_logs (waktu + nama admin + aksi).
 * Tidak pernah mengganggu alur utama bila pencatatan gagal.
 */
if (!function_exists('log_admin')) {
    function log_admin($aksi, $detail = '')
    {
        try {
            if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                session_start();
            }
            $user = isset($_SESSION['admin_username']) ? (string) $_SESSION['admin_username'] : 'sistem';
            $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
            $stmt = db()->prepare(
                'INSERT INTO admin_logs (admin_username, aksi, detail, ip) VALUES (:u, :a, :d, :ip)'
            );
            $stmt->execute([':u' => $user, ':a' => $aksi, ':d' => $detail, ':ip' => $ip]);
        } catch (Throwable $ex) {
            // Abaikan: log tidak boleh menggagalkan aksi utama.
        }
    }
}

/**
 * Kop cetak: logo + identitas + alamat diambil dari PENGATURAN (tabel settings),
 * bukan hardcode. $tampil_layar=true untuk halaman cetak formulir yang
 * kop-nya juga tampil di layar. Kertas cetak: F4 (210mm x 330mm).
 */
if (!function_exists('kop_cetak')) {
    function kop_cetak($judul, $subjudul = '', $extra = '', $tampil_layar = false): string
    {
        $logo    = setting('logo');
        $nama    = setting('nama_madrasah', 'MA Subhanah Subah');
        $alamat  = setting('alamat', 'Jl. Delima No. 1 Kauman, Desa Subah, Kec. Subah, Kab. Batang, Jawa Tengah');
        $kodepos = setting('kode_pos', '51272');
        $npsn    = setting('npsn', '20364938');
        $style   = $tampil_layar ? ' style="display:block;"' : '';
        $html  = '<div class="print-only print-kop"' . $style . '>';
        if ($logo !== '') {
            $html .= '<img src="../assets/' . e($logo) . '" alt="Logo ' . e($nama) . '" style="max-height:64px;">';
        }
        $html .= '<h2>' . e($nama) . '</h2>';
        $html .= '<p>' . e($alamat) . ' ' . e($kodepos) . ' &middot; NPSN ' . e($npsn) . '</p>';
        $html .= '<h3>' . e($judul) . '</h3>';
        if ($subjudul !== '') {
            $html .= '<p>' . e($subjudul) . '</p>';
        }
        if ($extra !== '') {
            $html .= $extra; // $extra dibangun internal & sudah di-escape per bagian
        }
        $html .= '<p>Dicetak: ' . e(date('d/m/Y H:i')) . ' WIB</p>';
        $html .= '</div>';
        return $html;
    }
}

// ============================================================
// PEMBATASAN PERCOBAAN (RATE LIMIT)
// ============================================================
// Dipakai untuk login admin, formulir pendaftaran, dan cek NIK.
// Catatan percobaan disimpan di tabel rate_limits (dibuat otomatis
// saat pertama dipakai; juga ada di install.sql untuk instalasi baru).
// Semua helper ini GAGAL TERBUKA (fail open): bila database bermasalah,
// hitungan dianggap 0 dan pencatatan dilewati — pembatasan tidak boleh
// sampai mengunci admin atau menggagalkan pendaftaran yang sah.

/**
 * Alamat IP pengunjung. Hanya REMOTE_ADDR yang dipercaya;
 * X-Forwarded-For TIDAK dipakai karena mudah dipalsukan.
 */
if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    }
}

/**
 * Pastikan tabel rate_limits ada (dibuat sekali per permintaan).
 * Melempar PDOException bila gagal — pemanggil menangkapnya.
 */
if (!function_exists('rate_limit_ensure')) {
    function rate_limit_ensure(): void
    {
        static $sudah = false;
        if ($sudah) {
            return;
        }
        $sudah = true;
        db()->exec(
            'CREATE TABLE IF NOT EXISTS rate_limits (
                id INT NOT NULL AUTO_INCREMENT,
                kunci VARCHAR(64) NOT NULL,
                ip VARCHAR(45) NOT NULL DEFAULT \'\',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                INDEX idx_kunci_ip_waktu (kunci, ip, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }
}

/**
 * Jumlah percobaan tercatat untuk $kunci dari $ip dalam
 * $windowDetik detik terakhir. Gagal terbuka: kembalikan 0.
 */
if (!function_exists('rate_limit_count')) {
    function rate_limit_count($kunci, $ip, $windowDetik): int
    {
        try {
            rate_limit_ensure();
            $detik = max(0, (int) $windowDetik);
            $stmt = db()->prepare(
                'SELECT COUNT(*) FROM rate_limits
                 WHERE kunci = :k AND ip = :ip
                   AND created_at >= DATE_SUB(NOW(), INTERVAL ' . $detik . ' SECOND)'
            );
            $stmt->execute([':k' => (string) $kunci, ':ip' => (string) $ip]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $ex) {
            return 0;
        }
    }
}

/**
 * Catat satu percobaan, sekalian bersihkan catatan kunci ini
 * yang lebih tua dari 1 hari. Gagal terbuka: abaikan error.
 */
if (!function_exists('rate_limit_record')) {
    function rate_limit_record($kunci, $ip): void
    {
        try {
            rate_limit_ensure();
            $stmt = db()->prepare(
                'INSERT INTO rate_limits (kunci, ip, created_at) VALUES (:k, :ip, NOW())'
            );
            $stmt->execute([':k' => (string) $kunci, ':ip' => (string) $ip]);
            $del = db()->prepare(
                'DELETE FROM rate_limits
                 WHERE kunci = :k AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)'
            );
            $del->execute([':k' => (string) $kunci]);
        } catch (Throwable $ex) {
            // Abaikan: pencatatan tidak boleh mengganggu alur utama.
        }
    }
}

/**
 * Hapus semua catatan percobaan untuk $kunci dari $ip
 * (mis. setelah login berhasil). Gagal terbuka: abaikan error.
 */
if (!function_exists('rate_limit_clear')) {
    function rate_limit_clear($kunci, $ip): void
    {
        try {
            rate_limit_ensure();
            $stmt = db()->prepare('DELETE FROM rate_limits WHERE kunci = :k AND ip = :ip');
            $stmt->execute([':k' => (string) $kunci, ':ip' => (string) $ip]);
        } catch (Throwable $ex) {
            // Abaikan: pembersihan tidak boleh mengganggu alur utama.
        }
    }
}

// ============================================================
// LISENSI / AKTIVASI APLIKASI
// ============================================================
// Aplikasi hanya bisa dipakai bila pengaturan lisensi_aktif = '1',
// atau selama masa uji coba berjalan (lihat di bawah). Bila belum
// aktif, landing page tetap terbuka (tombol daftar nonaktif),
// formulir pendaftaran menampilkan pemberitahuan sopan, dan halaman
// admin diarahkan ke admin/aktivasi.php untuk memasukkan kode
// aktivasi dari pengembang. Sidik jari (SHA-256) kode aktivasi
// disimpan di pengaturan lisensi_hash — kode aslinya TIDAK ada di
// kode program maupun database. Data pendaftar tidak disentuh sama
// sekali oleh kunci ini.
//
// Kode uji coba (trial) terpisah dari kode aktivasi penuh: sidik
// jarinya di pengaturan lisensi_trial_hash. Sekali dimasukkan,
// waktu mulainya dicatat di lisensi_trial_mulai dan aplikasi
// terbuka selama lisensi_trial_hari hari (bawaan 7) dihitung sejak
// aktivasi uji coba itu, lalu terkunci kembali dengan sendirinya.
// Kode uji coba hanya bisa dipakai satu kali; aktivasi penuh tetap
// bisa dilakukan kapan pun, termasuk selama masa uji coba.

/**
 * Kapan masa uji coba berakhir (timestamp Unix)? 0 bila uji coba
 * belum pernah diaktifkan.
 */
if (!function_exists('lisensi_trial_berakhir')) {
    function lisensi_trial_berakhir(): int
    {
        $mulai = (int) setting('lisensi_trial_mulai', '0');
        if ($mulai <= 0) {
            return 0;
        }
        $hari = (int) setting('lisensi_trial_hari', '7');
        if ($hari <= 0) {
            $hari = 7;
        }
        return $mulai + $hari * 86400;
    }
}

/**
 * Apakah aplikasi sudah diaktifkan (penuh atau masa uji coba masih
 * berjalan)? Pengaturan yang belum ada dianggap belum aktif (gagal
 * tertutup / fail-closed).
 */
if (!function_exists('lisensi_aktif')) {
    function lisensi_aktif(): bool
    {
        if (setting('lisensi_aktif', '0') === '1') {
            return true;
        }
        $berakhir = lisensi_trial_berakhir();
        return $berakhir > 0 && time() < $berakhir;
    }
}

/**
 * Halaman pemberitahuan untuk pengunjung publik bila aplikasi
 * belum diaktifkan. Sopan dan netral untuk pengunjung umum.
 * Dipanggil dari formulir pendaftaran (daftar.php); landing page
 * tetap terbuka dengan tombol daftar nonaktif.
 */
if (!function_exists('lisensi_halaman_kunci')) {
    function lisensi_halaman_kunci(): void
    {
        http_response_code(503);
        $nama    = setting('nama_madrasah', 'MA Subhanah Subah');
        $logo    = setting('logo');
        $telepon = setting('telepon');
        ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pendaftaran Online Belum Diaktifkan — PPDB <?php echo e($nama); ?></title>
<link rel="stylesheet" href="assets/style.css?v=20261206e">
</head>
<body>
<main class="section">
  <div class="container">
    <div class="card login-card">
      <?php if ($logo !== ''): ?>
      <p class="text-center"><img src="assets/<?php echo e($logo); ?>" alt="Logo <?php echo e($nama); ?>" style="max-height:72px;"></p>
      <?php endif; ?>
      <h2 class="text-center">Pendaftaran Online Belum Diaktifkan</h2>
      <p class="text-center muted"><?php echo e($nama); ?></p>
      <p class="text-center">Mohon maaf, aplikasi pendaftaran online PPDB <?php echo e($nama); ?> saat ini belum diaktifkan. Silakan hubungi panitia PPDB untuk informasi lebih lanjut.</p>
      <?php if ($telepon !== ''): ?>
      <p class="text-center">Kontak panitia: <?php echo e($telepon); ?></p>
      <?php endif; ?>
      <p class="text-center mt-3"><a href="admin/aktivasi.php">Aktivasi</a></p>
    </div>
  </div>
</main>
</body>
</html>
        <?php
        exit;
    }
}

/**
 * Penjaga halaman publik: tampilkan halaman kunci bila aplikasi
 * belum diaktifkan.
 */
if (!function_exists('lisensi_jaga_publik')) {
    function lisensi_jaga_publik(): void
    {
        if (!lisensi_aktif()) {
            lisensi_halaman_kunci();
        }
    }
}

/**
 * Penjaga halaman admin: arahkan ke halaman aktivasi bila aplikasi
 * belum diaktifkan. Hanya dipanggil dari file di folder admin/.
 */
if (!function_exists('lisensi_jaga_admin')) {
    function lisensi_jaga_admin(): void
    {
        if (!lisensi_aktif()) {
            header('Location: aktivasi.php');
            exit;
        }
    }
}
