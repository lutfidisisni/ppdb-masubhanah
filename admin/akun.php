<?php
/**
 * PPDB MA Subhanah Subah — Admin: Akun Admin
 * Admin yang sedang login bisa mengubah Nama Admin, Username, dan Password
 * sendiri. Setiap perubahan wajib memasukkan Password Lama yang benar.
 * Password Baru opsional: kosong = tidak berubah.
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

$nav_active = 'akun';
$pesan = '';
$galat = '';
$admin = null;

// Migrasi kecil: tambah kolom `nama` bila belum ada (instalasi lama).
// Cek dulu keberadaan kolomnya; tidak pernah menghapus/mengubah data lain.
try {
    $kol = db()->query("SHOW COLUMNS FROM admin LIKE 'nama'")->fetch();
    if ($kol === false) {
        db()->exec("ALTER TABLE admin ADD COLUMN nama VARCHAR(100) NOT NULL DEFAULT '' AFTER username");
    }
} catch (Throwable $ex) {
    // Abaikan: halaman tetap jalan dengan nama = username.
}

try {
    $stmt = db()->prepare('SELECT id, username, nama, password_hash FROM admin WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $_SESSION['admin_id']]);
    $admin = $stmt->fetch();
} catch (Throwable $ex) {
    $admin = false;
}
if ($admin === false) {
    // Kolom `nama` belum ada (migrasi gagal): baca tanpa kolom itu.
    try {
        $stmt = db()->prepare('SELECT id, username, password_hash FROM admin WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $_SESSION['admin_id']]);
        $admin = $stmt->fetch();
        $admin['nama'] = '';
    } catch (Throwable $ex) {
        $admin = null;
    }
}
if ($admin === null) {
    $galat = 'Tidak dapat membaca data akun. Periksa config.php dan pastikan install.sql sudah di-import.';
}

/** Panjang string (multibyte bila tersedia, fallback byte). */
function akun_strlen($s): int
{
    return function_exists('mb_strlen') ? mb_strlen((string) $s) : strlen((string) $s);
}

$nama_saat_ini = ($admin && $admin['nama'] !== '') ? $admin['nama'] : ($admin ? $admin['username'] : '');
$username_saat_ini = $admin ? $admin['username'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin !== null) {
    if (!csrf_check($_POST['csrf_token'] ?? '')) {
        $galat = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $nama_baru = trim((string) ($_POST['nama'] ?? ''));
        $username_baru = trim((string) ($_POST['username'] ?? ''));
        $pw_lama = (string) ($_POST['password_lama'] ?? '');
        $pw_baru = (string) ($_POST['password_baru'] ?? '');
        $pw_konfirmasi = (string) ($_POST['password_konfirmasi'] ?? '');

        if ($pw_lama === '' || !password_verify($pw_lama, $admin['password_hash'])) {
            $galat = 'Password Lama salah. Perubahan dibatalkan.';
        } elseif ($nama_baru === '') {
            $galat = 'Nama Admin wajib diisi.';
        } elseif (akun_strlen($nama_baru) > 100) {
            $galat = 'Nama Admin terlalu panjang (maks 100 karakter).';
        } elseif ($username_baru === '' || akun_strlen($username_baru) > 50
            || !preg_match('/^[A-Za-z0-9._-]+$/', $username_baru)) {
            $galat = 'Username wajib diisi (maks 50 karakter, huruf/angka/titik/garis bawah/strip).';
        } elseif ($pw_baru !== '' && akun_strlen($pw_baru) < 8) {
            $galat = 'Password Baru minimal 8 karakter.';
        } elseif ($pw_baru !== '' && $pw_baru !== $pw_konfirmasi) {
            $galat = 'Konfirmasi Password Baru tidak cocok.';
        } else {
            try {
                // Username harus tetap unik (kecuali milik sendiri).
                $cek = db()->prepare('SELECT COUNT(*) FROM admin WHERE username = :u AND id <> :id');
                $cek->execute([':u' => $username_baru, ':id' => (int) $admin['id']]);
                if ((int) $cek->fetchColumn() > 0) {
                    $galat = 'Username sudah dipakai admin lain. Pilih username lain.';
                } else {
                    $ganti_pw = $pw_baru !== '';
                    $sql = 'UPDATE admin SET username = :u, nama = :n'
                        . ($ganti_pw ? ', password_hash = :h' : '')
                        . ' WHERE id = :id';
                    $params = [
                        ':u' => $username_baru,
                        ':n' => $nama_baru,
                        ':id' => (int) $admin['id'],
                    ];
                    if ($ganti_pw) {
                        $params[':h'] = password_hash($pw_baru, PASSWORD_DEFAULT);
                    }
                    $upd = db()->prepare($sql);
                    $upd->execute($params);
                    // Session ikut diperbarui supaya tetap login & header berubah.
                    $_SESSION['admin_username'] = $username_baru;
                    $_SESSION['admin_nama'] = $nama_baru;
                    $admin['username'] = $username_baru;
                    $admin['nama'] = $nama_baru;
                    $username_saat_ini = $username_baru;
                    $nama_saat_ini = $nama_baru;
                    log_admin('Ubah Akun Admin', 'Nama/username diubah'
                        . ($ganti_pw ? ' + password diubah' : '') . '.');
                    $pesan = 'Akun admin berhasil diperbarui'
                        . ($ganti_pw ? ' (termasuk password baru)' : '') . '.';
                }
            } catch (PDOException $ex) {
                $galat = 'Tidak dapat menyimpan perubahan. Periksa config.php.';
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
<title>Akun Admin — Admin PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo judul_halaman('fa-user-gear', 'Akun Admin', 'Ubah nama, username, dan password akun admin yang sedang login. Setiap perubahan wajib memasukkan Password Lama.', [['Dashboard', 'index.php'], ['Akun Admin', null]]); ?>

    <?php if ($pesan !== ''): ?><div class="alert alert-success"><?php echo e($pesan); ?></div><?php endif; ?>
    <?php if ($galat !== ''): ?><div class="alert alert-error"><?php echo e($galat); ?></div><?php endif; ?>

    <?php if ($admin !== null): ?>
    <form method="post" action="akun.php" class="form-padat" style="max-width:640px;">
      <?php echo csrf_field(); ?>

      <div class="cetak-section">
        <h3>Data Akun</h3>
        <div class="field">
          <label for="nama">Nama Admin <span class="req">*</span></label>
          <input id="nama" name="nama" type="text" required maxlength="100"
            value="<?php echo e($nama_saat_ini); ?>" placeholder="Nama lengkap admin">
        </div>
        <div class="field">
          <label for="username">Username <span class="req">*</span></label>
          <input id="username" name="username" type="text" required maxlength="50"
            value="<?php echo e($username_saat_ini); ?>" placeholder="Username login">
        </div>
      </div>

      <div class="cetak-section">
        <h3>Password</h3>
        <div class="field">
          <label for="password_lama">Password Lama <span class="req">*</span></label>
          <input id="password_lama" name="password_lama" type="password" required autocomplete="current-password"
            placeholder="Wajib diisi untuk setiap perubahan">
        </div>
        <div class="field">
          <label for="password_baru">Password Baru <span class="muted">(opsional — kosongkan bila tidak berubah)</span></label>
          <input id="password_baru" name="password_baru" type="password" autocomplete="new-password"
            placeholder="Minimal 8 karakter">
        </div>
        <div class="field">
          <label for="password_konfirmasi">Konfirmasi Password Baru</label>
          <input id="password_konfirmasi" name="password_konfirmasi" type="password" autocomplete="new-password"
            placeholder="Ulangi Password Baru">
        </div>
      </div>

      <button type="submit" class="btn">Simpan Perubahan</button>
      <a class="btn btn-outline" href="index.php">Batal</a>
    </form>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
