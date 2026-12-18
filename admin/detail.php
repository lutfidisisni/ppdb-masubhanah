<?php
/**
 * PPDB MA Subhanah Subah — Admin: detail pendaftar
 * Menampilkan seluruh data pendaftar + ubah status + hapus.
 * Semua output di-escape.
 */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        $error = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
        try {
            if ($aksi === 'status') {
                $st = isset($_POST['status']) ? $_POST['status'] : '';
                if (in_array($st, ['Baru', 'Diverifikasi', 'Diterima', 'Ditolak'], true)) {
                    $s = db()->prepare('UPDATE pendaftar SET status = :st WHERE id = :id');
                    $s->execute([':st' => $st, ':id' => $id]);
                    log_admin('Ubah Status', 'Pendaftar #' . $id . ' -> ' . $st . '.');
                    $pesan = 'Status diubah menjadi ' . $st . '.';
                }
            } elseif ($aksi === 'hapus') {
                $s = db()->prepare('DELETE FROM pendaftar WHERE id = :id');
                $s->execute([':id' => $id]);
                log_admin('Hapus Pendaftar', 'Pendaftar #' . $id . ' dihapus.');
                header('Location: laporan.php');
                exit;
            }
        } catch (PDOException $ex) {
            $error = 'Aksi gagal. Periksa database.';
        }
    }
}

if (isset($_GET['disimpan']) && $_GET['disimpan'] === '1' && $pesan === '') {
    $pesan = 'Data pendaftar berhasil diperbarui.';
}

try {
    $stmt = db()->prepare('SELECT * FROM pendaftar WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $r = $stmt->fetch();
} catch (PDOException $ex) {
    $r = false;
    $error = 'Tidak dapat membaca data. Periksa config.php.';
}

if ($r === false && $error === '') {
    $error = 'Pendaftar tidak ditemukan.';
}

if ($r !== false) {
    log_admin('Lihat Pendaftar', $r['no_pendaftaran'] . ' — ' . $r['nama_lengkap'] . '.');
}

function tgl_id($date): string
{
    if ($date === '' || $date === null) {
        return '-';
    }
    $t = strtotime((string) $date);
    return $t === false ? '-' : date('d/m/Y', $t);
}
function jk_label($v): string
{
    if ($v === 'L') {
        return 'Laki-laki';
    }
    if ($v === 'P') {
        return 'Perempuan';
    }
    return '-';
}
function show($v): string
{
    return ($v === null || $v === '') ? '-' : e($v);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Detail Pendaftar — Admin PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>

<?php $nav_active = 'laporan'; include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo judul_halaman('fa-id-card', 'Detail Pendaftar', '', [['Dashboard', 'index.php'], ['Laporan Pendaftaran', 'laporan.php'], ['Detail Pendaftar', null]]); ?>

    <?php if ($pesan !== ''): ?>
    <div class="alert alert-success"><?php echo e($pesan); ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <?php if ($r !== false): ?>
    <div class="card">
      <div class="detail-head">
        <span class="avatar avatar-lg <?php echo avatar_warna($r['nama_lengkap']); ?>"><?php echo e(inisial_nama($r['nama_lengkap'])); ?></span>
        <div>
          <h2><?php echo e($r['nama_lengkap']); ?>
            <span class="status status-<?php echo e($r['status']); ?>"><?php echo e($r['status']); ?></span></h2>
          <p class="muted">No. Pendaftaran: <strong><?php echo e($r['no_pendaftaran']); ?></strong>
            &middot; Terdaftar: <?php echo e(date('d/m/Y H:i', strtotime($r['created_at']))); ?></p>
        </div>
      </div>

      <h3>Informasi Pendaftaran</h3>
      <dl class="detail">
        <div><dt>Jalur Pendaftaran</dt><dd><?php echo show($r['jalur']); ?></dd></div>
        <div><dt>Jenis Prestasi</dt><dd><?php echo show($r['jenis_prestasi']); ?></dd></div>
        <div><dt>Nama Lomba/Event &amp; Tingkat</dt><dd><?php echo show($r['nama_lomba']); ?></dd></div>
        <div><dt>Program Peminatan</dt><dd><?php echo show($r['peminatan']); ?></dd></div>
      </dl>

      <h3>Data Diri Siswa</h3>
      <dl class="detail">
        <div><dt>Nama Lengkap</dt><dd><?php echo show($r['nama_lengkap']); ?></dd></div>
        <div><dt>NIK</dt><dd><?php echo show($r['nik']); ?></dd></div>
        <div><dt>Jenis Kelamin</dt><dd><?php echo e(jk_label($r['jenis_kelamin'])); ?></dd></div>
        <div><dt>Tempat, Tanggal Lahir</dt><dd><?php echo e($r['tempat_lahir']); ?>, <?php echo e(tgl_id($r['tanggal_lahir'])); ?></dd></div>
        <div><dt>Nomor HP Siswa</dt><dd><?php echo show($r['no_hp_siswa']); ?></dd></div>
      </dl>

      <h3>Alamat Siswa</h3>
      <dl class="detail">
        <div><dt>Tinggal Bersama</dt><dd><?php echo show($r['tinggal_bersama']); ?></dd></div>
        <div><dt>Dukuh/Jalan</dt><dd><?php echo show($r['dukuh_jalan']); ?></dd></div>
        <div><dt>Provinsi</dt><dd><?php echo show($r['provinsi']); ?></dd></div>
        <div><dt>Kabupaten/Kota</dt><dd><?php echo show($r['kabupaten']); ?></dd></div>
        <div><dt>Kecamatan</dt><dd><?php echo show($r['kecamatan']); ?></dd></div>
        <div><dt>Desa/Kelurahan</dt><dd><?php echo show($r['desa']); ?></dd></div>
        <div><dt>RT / RW</dt><dd><?php echo e($r['rt']); ?> / <?php echo e($r['rw']); ?></dd></div>
        <div><dt>Alamat Lengkap</dt><dd><?php echo show($r['alamat_lengkap']); ?></dd></div>
      </dl>

      <h3>Data Orang Tua</h3>
      <dl class="detail">
        <div><dt>Nama Ayah</dt><dd><?php echo show($r['nama_ayah']); ?></dd></div>
        <div><dt>Pendidikan Ayah</dt><dd><?php echo show($r['pendidikan_ayah']); ?></dd></div>
        <div><dt>Pekerjaan Ayah</dt><dd><?php echo show($r['pekerjaan_ayah']); ?></dd></div>
        <div><dt>Nama Ibu</dt><dd><?php echo show($r['nama_ibu']); ?></dd></div>
        <div><dt>Pendidikan Ibu</dt><dd><?php echo show($r['pendidikan_ibu']); ?></dd></div>
        <div><dt>Pekerjaan Ibu</dt><dd><?php echo show($r['pekerjaan_ibu']); ?></dd></div>
        <div><dt>Alamat Orang Tua</dt><dd><?php echo show($r['alamat_ortu']); ?></dd></div>
        <div><dt>Nomor HP Ayah</dt><dd><?php echo show($r['no_hp_ayah']); ?></dd></div>
        <div><dt>Nomor HP Ibu</dt><dd><?php echo show($r['no_hp_ibu']); ?></dd></div>
        <div><dt>Saudara Kandung di MA Subhanah Subah</dt><dd><?php echo show($r['saudara_kandung']); ?></dd></div>
      </dl>

      <?php if ($r['nama_wali'] !== null && $r['nama_wali'] !== ''): ?>
      <h3>Data Wali</h3>
      <dl class="detail">
        <div><dt>Nama Wali</dt><dd><?php echo show($r['nama_wali']); ?></dd></div>
        <div><dt>Hubungan dengan Wali</dt><dd><?php echo show($r['hubungan_wali']); ?></dd></div>
        <div><dt>Pendidikan Wali</dt><dd><?php echo show($r['pendidikan_wali']); ?></dd></div>
        <div><dt>Pekerjaan Wali</dt><dd><?php echo show($r['pekerjaan_wali']); ?></dd></div>
        <div><dt>Alamat Wali</dt><dd><?php echo show($r['alamat_wali']); ?></dd></div>
        <div><dt>Nomor HP Wali</dt><dd><?php echo show($r['no_hp_wali']); ?></dd></div>
      </dl>
      <?php endif; ?>

      <h3>Data Sekolah Asal</h3>
      <dl class="detail">
        <div><dt>Nama SMP/MTs Asal</dt><dd><?php echo show($r['asal_sekolah']); ?></dd></div>
        <div><dt>Alamat Sekolah Asal</dt><dd><?php echo show($r['alamat_sekolah']); ?></dd></div>
        <div><dt>NISN</dt><dd><?php echo show($r['nisn']); ?></dd></div>
        <div><dt>Motivasi Mendaftar</dt><dd><?php echo nl2br(e($r['motivasi'])); ?></dd></div>
      </dl>

      <hr>
      <p>
        <a class="btn" href="cetak-formulir.php?id=<?php echo (int) $r['id']; ?>" target="_blank"><i class="fa-solid fa-print"></i> Cetak Formulir</a>
        <a class="btn btn-outline" href="edit.php?id=<?php echo (int) $r['id']; ?>"><i class="fa-solid fa-pen-to-square"></i> Edit Data</a>
      </p>
      <form method="post" action="detail.php?id=<?php echo (int) $r['id']; ?>" class="toolbar" onsubmit="return confirm('Ubah status pendaftar ini?');">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="aksi" value="status">
        <div class="field">
          <label for="status">Ubah Status</label>
          <select id="status" name="status">
            <?php foreach (['Baru', 'Diverifikasi', 'Diterima', 'Ditolak'] as $st): ?>
            <option value="<?php echo e($st); ?>"<?php echo $r['status'] === $st ? ' selected' : ''; ?>><?php echo e($st); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-sm">Simpan Status</button>
      </form>
      <form method="post" action="detail.php?id=<?php echo (int) $r['id']; ?>" class="mt-3" onsubmit="return confirm('Hapus pendaftar ini secara permanen? Tindakan ini tidak bisa dibatalkan.');">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="aksi" value="hapus">
        <button type="submit" class="btn btn-danger btn-sm">Hapus Pendaftar</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
