<?php
/**
 * PPDB MA Subhanah Subah — Admin: Pengaturan
 * Tahun pelajaran, identitas madrasah, kontak & media sosial, logo.
 * Semua tersimpan di tabel settings; dipakai landing page, formulir,
 * dan kop cetakan. Di balik login (auth.php).
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

$pesan = '';
$galat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? '')) {
        $galat = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        // --- Logo: hapus / upload baru (PNG/JPG, maks 2 MB) ---
        $logo_lama = setting('logo');
        $logo_baru = $logo_lama;

        if (!empty($_POST['hapus_logo'])) {
            if ($logo_lama !== '' && is_file(__DIR__ . '/../assets/' . $logo_lama)) {
                @unlink(__DIR__ . '/../assets/' . $logo_lama);
            }
            $logo_baru = '';
        } elseif (!empty($_FILES['logo']['name'])) {
            $f = $_FILES['logo'];
            $ok_mime = false;
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if ($f['error'] === UPLOAD_ERR_OK && $f['size'] > 0 && $f['size'] <= 2 * 1024 * 1024
                && in_array($ext, ['png', 'jpg', 'jpeg'], true)
            ) {
                $info = @getimagesize($f['tmp_name']);
                if ($info !== false && in_array($info['mime'], ['image/png', 'image/jpeg'], true)) {
                    $ok_mime = true;
                }
            }
            if (!$ok_mime) {
                $galat = 'Logo gagal diunggah: pakai file PNG atau JPG, ukuran maks 2 MB.';
            } else {
                $nama_file = 'logo.' . ($ext === 'jpeg' ? 'jpg' : $ext);
                $tujuan = __DIR__ . '/../assets/' . $nama_file;
                if (move_uploaded_file($f['tmp_name'], $tujuan)) {
                    @chmod($tujuan, 0644);
                    if ($logo_lama !== '' && $logo_lama !== $nama_file
                        && is_file(__DIR__ . '/../assets/' . $logo_lama)
                    ) {
                        @unlink(__DIR__ . '/../assets/' . $logo_lama);
                    }
                    $logo_baru = $nama_file;
                } else {
                    $galat = 'Logo gagal disimpan (folder assets tidak bisa ditulis).';
                }
            }
        }

        if ($galat === '') {
            // --- Kumpulkan nilai dari form ---
            $nilai = [
                'tahun_ajaran'      => trim($_POST['tahun_ajaran'] ?? ''),
                'gelombang1_nama'   => trim($_POST['gelombang1_nama'] ?? ''),
                'gelombang1_mulai'  => trim($_POST['gelombang1_mulai'] ?? ''),
                'gelombang1_selesai' => trim($_POST['gelombang1_selesai'] ?? ''),
                'gelombang2_nama'   => trim($_POST['gelombang2_nama'] ?? ''),
                'gelombang2_mulai'  => trim($_POST['gelombang2_mulai'] ?? ''),
                'gelombang2_selesai' => trim($_POST['gelombang2_selesai'] ?? ''),
                'nama_madrasah'     => trim($_POST['nama_madrasah'] ?? ''),
                'npsn'              => trim($_POST['npsn'] ?? ''),
                'alamat'            => trim($_POST['alamat'] ?? ''),
                'kode_pos'          => trim($_POST['kode_pos'] ?? ''),
                'telepon'           => trim($_POST['telepon'] ?? ''),
                'wa_link'           => trim($_POST['wa_link'] ?? ''),
                'email'             => trim($_POST['email'] ?? ''),
                'kepala_madrasah'   => trim($_POST['kepala_madrasah'] ?? ''),
                'yayasan'           => trim($_POST['yayasan'] ?? ''),
                'instagram'         => trim($_POST['instagram'] ?? ''),
                'facebook'          => trim($_POST['facebook'] ?? ''),
                'youtube'           => trim($_POST['youtube'] ?? ''),
                'tiktok'            => trim($_POST['tiktok'] ?? ''),
                'kuota'             => trim($_POST['kuota'] ?? ''),
                'biaya_pendaftaran' => trim($_POST['biaya_pendaftaran'] ?? ''),
                'info_jadwal'       => trim($_POST['info_jadwal'] ?? ''),
                'logo'              => $logo_baru,
            ];

            // Validasi ringan.
            if ($nilai['tahun_ajaran'] === '' || !preg_match('/^\d{4}\/\d{4}$/', $nilai['tahun_ajaran'])) {
                $galat = 'Tahun Ajaran harus diisi dengan format 2027/2028.';
            } elseif ($nilai['nama_madrasah'] === '') {
                $galat = 'Nama Madrasah wajib diisi.';
            } elseif ($nilai['email'] !== '' && filter_var($nilai['email'], FILTER_VALIDATE_EMAIL) === false) {
                $galat = 'Format email tidak valid.';
            }

            if ($galat === '') {
                try {
                    $stmt = db()->prepare(
                        'INSERT INTO settings (kunci, nilai) VALUES (:k, :v)'
                        . ' ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
                    );
                    foreach ($nilai as $k => $v) {
                        $stmt->execute([':k' => $k, ':v' => $v]);
                    }
                    log_admin('Ubah Pengaturan', 'Pengaturan situs disimpan.');
                    $pesan = 'Pengaturan berhasil disimpan.';
                } catch (PDOException $ex) {
                    $galat = 'Gagal menyimpan pengaturan: ' . $ex->getMessage();
                }
            }
        }
    }
}

$s = settings();
$val = function ($k) use ($s) {
    return isset($s[$k]) ? $s[$k] : '';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengaturan — Admin PPDB <?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?></title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
</head>
<body>

<?php $nav_active = 'pengaturan'; include __DIR__ . '/nav.php'; ?>

<main class="section">
  <div class="container">
    <?php echo judul_halaman('fa-gear', 'Pengaturan', 'Tahun pelajaran, identitas madrasah, kontak, dan logo. Perubahan di sini langsung tampil di landing page, formulir, dan kop cetakan.', [['Dashboard', 'index.php'], ['Pengaturan', null]]); ?>

    <?php if ($pesan !== ''): ?><div class="alert alert-success"><?php echo e($pesan); ?></div><?php endif; ?>
    <?php if ($galat !== ''): ?><div class="alert alert-error"><?php echo e($galat); ?></div><?php endif; ?>

    <form method="post" action="pengaturan.php" enctype="multipart/form-data" class="form-padat">
      <?php echo csrf_field(); ?>

      <div class="cetak-section">
        <h3>1. Tahun Pelajaran</h3>
        <div class="grid grid-4">
          <div class="field">
            <label for="tahun_ajaran">Tahun Ajaran Aktif <span class="req">*</span></label>
            <input id="tahun_ajaran" name="tahun_ajaran" type="text" required
              value="<?php echo e($val('tahun_ajaran')); ?>" placeholder="2027/2028">
          </div>
          <div class="field">
            <label for="kuota">Kuota Pendaftar (siswa)</label>
            <input id="kuota" name="kuota" type="text" inputmode="numeric"
              value="<?php echo e($val('kuota')); ?>" placeholder="90">
          </div>
          <div class="field span-2">
            <label for="gelombang1_nama">Nama Gelombang I</label>
            <input id="gelombang1_nama" name="gelombang1_nama" type="text"
              value="<?php echo e($val('gelombang1_nama')); ?>" placeholder="Gelombang I">
          </div>
          <div class="field">
            <label for="gelombang1_mulai">Gelombang I — Mulai</label>
            <input id="gelombang1_mulai" name="gelombang1_mulai" type="date"
              value="<?php echo e($val('gelombang1_mulai')); ?>">
          </div>
          <div class="field">
            <label for="gelombang1_selesai">Gelombang I — Selesai</label>
            <input id="gelombang1_selesai" name="gelombang1_selesai" type="date"
              value="<?php echo e($val('gelombang1_selesai')); ?>">
          </div>
          <div class="field span-2">
            <label for="gelombang2_nama">Nama Gelombang II</label>
            <input id="gelombang2_nama" name="gelombang2_nama" type="text"
              value="<?php echo e($val('gelombang2_nama')); ?>" placeholder="Gelombang II">
          </div>
          <div class="field">
            <label for="gelombang2_mulai">Gelombang II — Mulai</label>
            <input id="gelombang2_mulai" name="gelombang2_mulai" type="date"
              value="<?php echo e($val('gelombang2_mulai')); ?>">
          </div>
          <div class="field">
            <label for="gelombang2_selesai">Gelombang II — Selesai</label>
            <input id="gelombang2_selesai" name="gelombang2_selesai" type="date"
              value="<?php echo e($val('gelombang2_selesai')); ?>">
          </div>
        <div class="field span-2">
          <label for="biaya_pendaftaran">Biaya Pendaftaran</label>
          <input id="biaya_pendaftaran" name="biaya_pendaftaran" type="text"
            value="<?php echo e($val('biaya_pendaftaran')); ?>"
            placeholder="mis. Rp50.000 — kosongkan bila belum ditentukan">
        </div>
        </div>
        <div class="grid">
          <div class="field">
            <label for="info_jadwal">Info Jadwal Lain (verifikasi / pengumuman / daftar ulang)</label>
          <textarea id="info_jadwal" name="info_jadwal" rows="2"
            placeholder="Kosongkan bila belum ada jadwal"><?php echo e($val('info_jadwal')); ?></textarea>
          </div>
        </div>
      </div>

      <div class="cetak-section">
        <h3>2. Identitas Madrasah</h3>
        <div class="grid grid-4">
          <div class="field span-2">
            <label for="nama_madrasah">Nama Madrasah <span class="req">*</span></label>
            <input id="nama_madrasah" name="nama_madrasah" type="text" required
              value="<?php echo e($val('nama_madrasah')); ?>">
          </div>
          <div class="field">
            <label for="npsn">NPSN</label>
            <input id="npsn" name="npsn" type="text" inputmode="numeric"
              value="<?php echo e($val('npsn')); ?>">
          </div>
          <div class="field span-2">
            <label for="kepala_madrasah">Nama Kepala Madrasah</label>
            <input id="kepala_madrasah" name="kepala_madrasah" type="text"
              value="<?php echo e($val('kepala_madrasah')); ?>" placeholder="Diisi bila sudah diketahui">
          </div>
          <div class="field">
            <label for="kode_pos">Kode Pos</label>
            <input id="kode_pos" name="kode_pos" type="text" inputmode="numeric"
              value="<?php echo e($val('kode_pos')); ?>">
          </div>
        <div class="field span-2">
          <label for="yayasan">Yayasan</label>
          <input id="yayasan" name="yayasan" type="text" value="<?php echo e($val('yayasan')); ?>">
        </div>
        </div>
        <div class="grid">
          <div class="field">
            <label for="alamat">Alamat</label>
            <textarea id="alamat" name="alamat" rows="2"><?php echo e($val('alamat')); ?></textarea>
          </div>
        </div>
      </div>

      <div class="cetak-section">
        <h3>3. Kontak &amp; Media Sosial</h3>
        <div class="grid grid-4">
          <div class="field">
            <label for="telepon">Telepon / WhatsApp Panitia</label>
            <input id="telepon" name="telepon" type="text" value="<?php echo e($val('telepon')); ?>"
              placeholder="0812 2522 5427">
          </div>
          <div class="field">
            <label for="email">Email Resmi</label>
            <input id="email" name="email" type="email" value="<?php echo e($val('email')); ?>"
              placeholder="Diisi bila sudah ada">
          </div>
          <div class="field">
            <label for="instagram">Instagram</label>
            <input id="instagram" name="instagram" type="text" value="<?php echo e($val('instagram')); ?>"
              placeholder="@subhanah.official">
          </div>
          <div class="field">
            <label for="facebook">Facebook</label>
            <input id="facebook" name="facebook" type="text" value="<?php echo e($val('facebook')); ?>"
              placeholder="@subhanah.official">
          </div>
          <div class="field span-2">
            <label for="wa_link">Tautan WhatsApp (wa.me)</label>
            <input id="wa_link" name="wa_link" type="text" value="<?php echo e($val('wa_link')); ?>"
              placeholder="https://wa.me/6281225225427">
          </div>
          <div class="field">
            <label for="youtube">YouTube</label>
            <input id="youtube" name="youtube" type="text" value="<?php echo e($val('youtube')); ?>"
              placeholder="@subhanah.official">
          </div>
          <div class="field">
            <label for="tiktok">TikTok</label>
            <input id="tiktok" name="tiktok" type="text" value="<?php echo e($val('tiktok')); ?>"
              placeholder="@subhanah.official">
          </div>
        </div>
      </div>

      <div class="cetak-section">
        <h3>4. Logo</h3>
        <?php if ($val('logo') !== ''): ?>
          <p>Logo saat ini:<br>
            <img src="../assets/<?php echo e($val('logo')); ?>" alt="Logo madrasah" style="max-height:90px; border:1px solid var(--line); border-radius:8px; padding:6px; background:#fff;">
          </p>
          <label class="check">
            <input type="checkbox" name="hapus_logo" value="1"> Hapus logo (kembali ke placeholder huruf)
          </label>
        <?php else: ?>
          <p class="muted">Belum ada logo — landing page memakai placeholder huruf. Unggah logo di bawah ini.</p>
        <?php endif; ?>
        <div class="field">
          <label for="logo">Unggah Logo Baru (PNG/JPG, maks 2 MB)</label>
          <input id="logo" name="logo" type="file" accept=".png,.jpg,.jpeg">
          <p class="muted">Logo tampil di landing page, halaman admin, dan kop cetakan.</p>
        </div>
      </div>

      <p><button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan</button></p>
    </form>
  </div>
</main>

</body>
</html>
