<?php
/**
 * PPDB MA Subhanah Subah — Admin: Cetak Formulir per siswa
 * Formulir pendaftaran lengkap yang sudah terisi data siswa:
 * informasi pendaftaran, data diri, alamat, orang tua, wali (bila ada),
 * sekolah asal, pernyataan — siap cetak kertas F4 (210mm x 330mm),
 * lengkap dengan nomor pendaftaran, tanggal daftar, dan kolom
 * tanda tangan (siswa, orang tua/wali, panitia).
 * Halaman ini otomatis memanggil window.print() saat dibuka.
 */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../lib/bootstrap.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

try {
    $stmt = db()->prepare('SELECT * FROM pendaftar WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $r = $stmt->fetch();
} catch (PDOException $ex) {
    $r = false;
}

if ($r === false) {
    echo 'Pendaftar tidak ditemukan. <a href="laporan.php">Kembali ke Laporan</a>';
    exit;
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
<title>Formulir <?php echo e($r['no_pendaftaran']); ?> — PPDB MA Subhanah Subah</title>
<link rel="stylesheet" href="../assets/style.css?v=20261206e">
<style>
  @media screen {
    .cetak-wrap { max-width: 800px; margin: 0 auto; }
  }
</style>
</head>
<body>

<div class="no-print" style="background:#f6f8f7; padding:12px 0; margin-bottom:16px;">
  <div class="container">
    <button type="button" class="btn" onclick="window.print()">Cetak Formulir</button>
    <a class="btn btn-outline" href="detail.php?id=<?php echo (int) $r['id']; ?>">Kembali ke Detail</a>
  </div>
</div>

<main class="section" style="padding-top:0;">
  <div class="container cetak-wrap">
    <?php
    $kop_extra = '<p>Nomor Pendaftaran: <strong>' . e($r['no_pendaftaran']) . '</strong>'
        . ' &middot; Tanggal Daftar: ' . e(date('d/m/Y H:i', strtotime($r['created_at']))) . ' WIB'
        . ' &middot; Status: ' . e($r['status']) . '</p>';
    echo kop_cetak(
        'FORMULIR PENDAFTARAN PESERTA DIDIK BARU',
        'Tahun Ajaran ' . setting('tahun_ajaran', '2027/2028'),
        $kop_extra,
        true
    );
    ?>

    <div class="cetak-section">
      <h3>1. Informasi Pendaftaran</h3>
      <dl class="detail">
        <div><dt>Jalur Pendaftaran</dt><dd><?php echo show($r['jalur']); ?></dd></div>
        <div><dt>Jenis Prestasi</dt><dd><?php echo show($r['jenis_prestasi']); ?></dd></div>
        <div><dt>Nama Lomba/Event &amp; Tingkat</dt><dd><?php echo show($r['nama_lomba']); ?></dd></div>
        <div><dt>Program Peminatan</dt><dd><?php echo show($r['peminatan']); ?></dd></div>
      </dl>
    </div>

    <div class="cetak-section">
      <h3>2. Data Diri Siswa</h3>
      <dl class="detail">
        <div><dt>Nama Lengkap</dt><dd><?php echo show($r['nama_lengkap']); ?></dd></div>
        <div><dt>NIK</dt><dd><?php echo show($r['nik']); ?></dd></div>
        <div><dt>Jenis Kelamin</dt><dd><?php echo e(jk_label($r['jenis_kelamin'])); ?></dd></div>
        <div><dt>Tempat, Tanggal Lahir</dt><dd><?php echo e($r['tempat_lahir']); ?>, <?php echo e(tgl_id($r['tanggal_lahir'])); ?></dd></div>
        <div><dt>Nomor HP Siswa</dt><dd><?php echo show($r['no_hp_siswa']); ?></dd></div>
      </dl>
    </div>

    <div class="cetak-section">
      <h3>3. Alamat Siswa</h3>
      <dl class="detail">
        <div><dt>Tinggal Bersama</dt><dd><?php echo show($r['tinggal_bersama']); ?></dd></div>
        <div><dt>Dukuh/Jalan</dt><dd><?php echo show($r['dukuh_jalan']); ?></dd></div>
        <div><dt>Provinsi</dt><dd><?php echo show($r['provinsi']); ?></dd></div>
        <div><dt>Kabupaten/Kota</dt><dd><?php echo show($r['kabupaten']); ?></dd></div>
        <div><dt>Kecamatan</dt><dd><?php echo show($r['kecamatan']); ?></dd></div>
        <div><dt>Desa/Kelurahan</dt><dd><?php echo show($r['desa']); ?></dd></div>
        <div><dt>RT / RW</dt><dd><?php echo e($r['rt']); ?> / <?php echo e($r['rw']); ?></dd></div>
        <div class="span-2"><dt>Alamat Lengkap</dt><dd><?php echo show($r['alamat_lengkap']); ?></dd></div>
      </dl>
    </div>

    <div class="cetak-section">
      <h3>4. Data Orang Tua</h3>
      <dl class="detail">
        <div><dt>Nama Ayah</dt><dd><?php echo show($r['nama_ayah']); ?></dd></div>
        <div><dt>Pendidikan Ayah</dt><dd><?php echo show($r['pendidikan_ayah']); ?></dd></div>
        <div><dt>Pekerjaan Ayah</dt><dd><?php echo show($r['pekerjaan_ayah']); ?></dd></div>
        <div><dt>Nama Ibu</dt><dd><?php echo show($r['nama_ibu']); ?></dd></div>
        <div><dt>Pendidikan Ibu</dt><dd><?php echo show($r['pendidikan_ibu']); ?></dd></div>
        <div><dt>Pekerjaan Ibu</dt><dd><?php echo show($r['pekerjaan_ibu']); ?></dd></div>
        <div class="span-2"><dt>Alamat Orang Tua</dt><dd><?php echo show($r['alamat_ortu']); ?></dd></div>
        <div><dt>Nomor HP Ayah</dt><dd><?php echo show($r['no_hp_ayah']); ?></dd></div>
        <div><dt>Nomor HP Ibu</dt><dd><?php echo show($r['no_hp_ibu']); ?></dd></div>
        <div><dt>Saudara Kandung di MA Subhanah Subah</dt><dd><?php echo show($r['saudara_kandung']); ?></dd></div>
      </dl>
    </div>

    <?php if ($r['nama_wali'] !== null && $r['nama_wali'] !== ''): ?>
    <div class="cetak-section">
      <h3>5. Data Wali</h3>
      <dl class="detail">
        <div><dt>Nama Wali</dt><dd><?php echo show($r['nama_wali']); ?></dd></div>
        <div><dt>Hubungan dengan Wali</dt><dd><?php echo show($r['hubungan_wali']); ?></dd></div>
        <div><dt>Pendidikan Wali</dt><dd><?php echo show($r['pendidikan_wali']); ?></dd></div>
        <div><dt>Pekerjaan Wali</dt><dd><?php echo show($r['pekerjaan_wali']); ?></dd></div>
        <div class="span-2"><dt>Alamat Wali</dt><dd><?php echo show($r['alamat_wali']); ?></dd></div>
        <div><dt>Nomor HP Wali</dt><dd><?php echo show($r['no_hp_wali']); ?></dd></div>
      </dl>
    </div>
    <?php endif; ?>

    <div class="cetak-section">
      <h3><?php echo ($r['nama_wali'] !== null && $r['nama_wali'] !== '') ? '6' : '5'; ?>. Data Sekolah Asal</h3>
      <dl class="detail">
        <div><dt>Nama SMP/MTs Asal</dt><dd><?php echo show($r['asal_sekolah']); ?></dd></div>
        <div class="span-2"><dt>Alamat Sekolah Asal</dt><dd><?php echo show($r['alamat_sekolah']); ?></dd></div>
        <div><dt>NISN</dt><dd><?php echo show($r['nisn']); ?></dd></div>
        <div class="span-2"><dt>Motivasi Mendaftar</dt><dd><?php echo nl2br(e($r['motivasi'])); ?></dd></div>
      </dl>
    </div>

    <div class="cetak-section">
      <h3>Pernyataan</h3>
      <p>Saya menyatakan bahwa data yang saya isi dalam formulir ini adalah benar.
        Apabila di kemudian hari terbukti tidak benar, saya bersedia menerima
        sanksi sesuai ketentuan yang berlaku di MA Subhanah Subah.</p>
      <div class="ttd-grid">
        <div class="ttd-box">
          <div>Subah, ___________________</div>
          <div class="ttd-line"><?php echo e($r['nama_lengkap']); ?><br>(Siswa)</div>
        </div>
        <div class="ttd-box">
          <div>Subah, ___________________</div>
          <div class="ttd-line"><?php echo e($r['nama_ayah'] !== '' ? $r['nama_ayah'] : 'Orang Tua/Wali'); ?><br>(Orang Tua/Wali)</div>
        </div>
        <div class="ttd-box">
          <div>Subah, ___________________</div>
          <div class="ttd-line">Panitia PPDB<br>(Panitia)</div>
        </div>
      </div>
    </div>
  </div>
</main>

<script>
  window.addEventListener('load', function () { window.print(); });
</script>
</body>
</html>
