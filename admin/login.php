<?php
/**
 * PPDB MA Subhanah Subah — Login admin
 */
require_once __DIR__ . '/../lib/bootstrap.php';
// Aplikasi belum diaktifkan: login diarahkan ke halaman aktivasi.
lisensi_jaga_admin();

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        $error = 'Sesi login tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (rate_limit_count('login', client_ip(), 900) >= 5) {
        // Terlalu banyak percobaan gagal dari IP ini: jangan periksa
        // password sama sekali dan jangan catat percobaan baru.
        $error = 'Terlalu banyak percobaan login. Coba lagi 15 menit lagi.';
    } else {
        $username = isset($_POST['username']) ? trim((string) $_POST['username']) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            try {
                $stmt = db()->prepare('SELECT id, username, password_hash FROM admin WHERE username = :u LIMIT 1');
                $stmt->execute([':u' => $username]);
                $row = $stmt->fetch();
                if ($row && password_verify($password, $row['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int) $row['id'];
                    $_SESSION['admin_username'] = $row['username'];
                    $_SESSION['admin_last'] = time();
                    rate_limit_clear('login', client_ip());
                    log_admin('Login', 'Login berhasil.');
                    header('Location: index.php');
                    exit;
                }
                rate_limit_record('login', client_ip());
                log_admin('Gagal Login', 'Username: ' . $username);
                $error = 'Username atau password salah.';
            } catch (PDOException $ex) {
                $error = 'Tidak dapat terhubung ke database. Periksa config.php.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login Admin — PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>
<main class="section">
  <div class="container">
    <div class="card login-card">
      <h2 class="text-center">Login Admin PPDB</h2>
      <p class="text-center muted">MA Subhanah Subah</p>
      <?php if (isset($_GET['aktivasi']) && $_GET['aktivasi'] === 'sukses'): ?>
      <div class="alert alert-success">Aplikasi berhasil diaktifkan. Silakan login.</div>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?php echo e($error); ?></div>
      <?php endif; ?>
      <form method="post" action="login.php">
        <?php echo csrf_field(); ?>
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required autocomplete="username" value="<?php echo isset($_POST['username']) ? e($_POST['username']) : ''; ?>">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn" style="width:100%;">Masuk</button>
      </form>
      <p class="text-center mt-3"><a href="../index.php">&larr; Kembali ke situs PPDB</a></p>
    </div>
  </div>
</main>
</body>
</html>
