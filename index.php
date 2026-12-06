<?php
/**
 * PPDB MA Subhanah Subah — Landing page
 * Data sekolah terverifikasi per 6 Des 2026. Yang belum terverifikasi
 * ditandai placeholder [ ... — diisi sekolah ] dan WAJIB diisi
 * sebelum tayang (lihat README.md). Teks yang tampil diambil dari
 * tabel settings (diubah lewat halaman admin Pengaturan).
 */
require_once __DIR__ . '/config.php';

$ig = ltrim(setting('instagram', '@subhanah.official'), '@');
$fb = ltrim(setting('facebook', '@subhanah.official'), '@');
$yt = ltrim(setting('youtube', '@subhanah.official'), '@');
$tk = ltrim(setting('tiktok', '@subhanah.official'), '@');
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PPDB <?php echo e(setting('tahun_ajaran', '2027/2028')); ?> — <?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?> | Madrasah Aliyah Subah, Batang</title>
<meta name="description" content="Penerimaan Peserta Didik Baru <?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?>, Subah, Batang. Peminatan MIPA dan IPS. Akreditasi B. Beasiswa prestasi dan sosial, asrama putra dan putri.">
<link rel="stylesheet" href="assets/tailwind.css?v=20261206d">
<link rel="stylesheet" href="assets/fontawesome/css/all.min.css?v=20261206d">
</head>
<body>

<header class="sticky top-0 z-50 border-b border-line/70 bg-white/85 shadow-[0_8px_28px_-12px_rgba(12,43,51,0.22)] backdrop-blur-xl">
  <div class="mx-auto flex w-full max-w-[1080px] items-center justify-between gap-3 px-4 py-3">
    <a class="flex items-center gap-2.5" href="index.php">
      <?php if (setting('logo') !== ''): ?>
        <img class="h-[42px] w-[42px] rounded-[10px] bg-white object-contain" src="assets/<?php echo e(setting('logo')); ?>" alt="Logo <?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?>">
      <?php else: ?>
        <span class="flex h-[42px] w-[42px] items-center justify-center rounded-xl bg-gradient-to-br from-brand-2 to-sky text-xl font-extrabold text-white shadow-brand">S</span>
      <?php endif; ?>
      <span class="text-[17px] font-bold leading-tight text-ink"><?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?><small class="block text-[12px] font-normal text-muted">Subah &middot; Batang &middot; Jawa Tengah</small></span>
    </a>
    <nav class="flex items-center gap-5 text-[15px] font-medium">
      <a class="hidden text-ink/80 transition hover:text-brand md:inline" href="#tentang">Tentang</a>
      <a class="hidden text-ink/80 transition hover:text-brand md:inline" href="#keunggulan">Keunggulan</a>
      <a class="hidden text-ink/80 transition hover:text-brand md:inline" href="#peminatan">Peminatan</a>
      <a class="hidden text-ink/80 transition hover:text-brand md:inline" href="#alur">Alur</a>
      <a class="hidden text-ink/80 transition hover:text-brand md:inline" href="#kontak">Kontak</a>
      <a class="btn btn-sm" href="daftar.php">Daftar Sekarang</a>
    </nav>
  </div>
</header>

<section class="hero-bg sec-pad text-white">
  <div class="relative z-[1] mx-auto w-full max-w-[1080px] px-4">
    <div class="grid items-center gap-5 lg:grid-cols-[1.15fr_0.85fr]">
      <div>
        <span class="badge-sky">KUOTA MASIH TERSEDIA</span>
        <span class="badge-glass">PPDB Tahun Ajaran <?php echo e(setting('tahun_ajaran', '2027/2028')); ?></span>
        <h1 class="mb-3 mt-3.5 text-[clamp(1.9rem,4.6vw,2.9rem)] font-extrabold leading-[1.08] tracking-[-0.025em]">Penerimaan Peserta Didik Baru<br><?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?></h1>
        <p class="mb-4 max-w-[640px] text-[15px] leading-relaxed text-sky-50/95">Madrasah Aliyah swasta di bawah naungan Kementerian Agama RI.
          Membina generasi berilmu, berakhlak, dan berprestasi dalam lingkungan Islami.</p>
        <p class="hero-note">
          <strong>Kamu gagal mendaftar di SMA / SMK Negeri?</strong> Tenang, masih ada
          <?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?> yang tidak kalah dengan sejumlah prestasi baik akademik
          maupun non akademik.</p>
        <div class="my-[22px] grid grid-cols-2 gap-3">
          <div class="stat-pill"><b>Akreditasi B</b><span>Nilai 81 &middot; BAN-S/M</span></div>
          <div class="stat-pill"><b><?php echo e(setting('npsn', '20364938')); ?></b><span>NPSN Madrasah</span></div>
          <div class="stat-pill"><b>&plusmn;92 Siswa</b><span>Suasana kekeluargaan</span></div>
          <div class="stat-pill"><b>Kuota <?php echo e(setting('kuota', '90')); ?></b><span>Siswa &middot; TA <?php echo e(setting('tahun_ajaran', '2027/2028')); ?></span></div>
        </div>
        <div class="flex flex-wrap gap-2.5">
          <a class="btn btn-accent" href="daftar.php">Daftar Sekarang <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          <a class="btn btn-outline" href="#alur">Lihat Alur Pendaftaran</a>
        </div>
      </div>
      <div class="hero-img mx-auto w-full max-w-[420px] lg:max-w-none">
        <img src="assets/poster-ppdb.png" alt="Poster PPDB MA Subhanah Subah — Kuota Masih Tersedia">
      </div>
    </div>
  </div>
</section>

<section class="sec-pad" id="tentang">
  <div class="mx-auto w-full max-w-[1080px] px-4">
    <h2 class="sec-h2">Tentang Madrasah</h2>
    <p class="sec-sub"><?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?> — Kauman, Desa Subah, Kecamatan Subah, Kabupaten Batang.</p>
    <div class="grid gap-3 md:grid-cols-2">
      <div class="card">
        <p><?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?> (MA SUBHANAH) adalah Madrasah Aliyah swasta yang
          berdiri pada 10 Februari 2003 dan berada di bawah naungan Kementerian
          Agama Republik Indonesia.</p>
        <p class="mt-3">Dengan jumlah siswa sekitar 92 orang, suasana belajar di madrasah kami
          kekeluargaan: guru mengenal setiap siswa, dan setiap siswa mendapat
          perhatian.</p>
      </div>
      <div class="card">
        <p><strong>Alamat:</strong><br>
          <?php echo e(setting('alamat', 'Jl. Delima No. 1 Kauman, Desa Subah, Kecamatan Subah, Kabupaten Batang, Jawa Tengah')); ?> <?php echo e(setting('kode_pos', '51272')); ?></p>
        <p class="mt-3"><strong>Akreditasi:</strong> B (nilai 81)<br>
          <strong>NPSN:</strong> <?php echo e(setting('npsn', '20364938')); ?><br>
          <strong>Yayasan:</strong> <?php echo e(setting('yayasan', 'YSS SUBAH (Yayasan Subhanah Subah), LP Ma\'arif NU')); ?></p>
      </div>
    </div>
  </div>
</section>

<section class="bg-white sec-pad" id="keunggulan">
  <div class="mx-auto w-full max-w-[1080px] px-4">
    <h2 class="sec-h2">Keunggulan Kami</h2>
    <p class="sec-sub">Alasan orang tua mempercayakan putra-putrinya kepada kami.</p>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      <div class="card">
        <div class="feature-icon"><i class="fa-solid fa-trophy" aria-hidden="true"></i></div>
        <h3 class="mb-1.5 text-[15px] font-bold">Beasiswa Prestasi</h3>
        <p class="text-[15px] text-muted">Beasiswa akademik &amp; non akademik bagi siswa berprestasi.</p>
      </div>
      <div class="card">
        <div class="feature-icon"><i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i></div>
        <h3 class="mb-1.5 text-[15px] font-bold">Beasiswa Sosial</h3>
        <p class="text-[15px] text-muted">Bantuan bagi siswa dari keluarga kurang mampu agar tetap bisa sekolah.</p>
      </div>
      <div class="card">
        <div class="feature-icon"><i class="fa-solid fa-house" aria-hidden="true"></i></div>
        <h3 class="mb-1.5 text-[15px] font-bold">Pondok Pesantren Putra &amp; Putri</h3>
        <p class="text-[15px] text-muted">Tersedia pondok pesantren putra dan putri — tempat tinggal berasrama yang aman dan terbina.</p>
      </div>
      <div class="card">
        <div class="feature-icon"><i class="fa-solid fa-mosque" aria-hidden="true"></i></div>
        <h3 class="mb-1.5 text-[15px] font-bold">Lingkungan Islami</h3>
        <p class="text-[15px] text-muted">Pembinaan akhlak dan ibadah dalam keseharian madrasah.</p>
      </div>
      <div class="card">
        <div class="feature-icon"><i class="fa-solid fa-bolt" aria-hidden="true"></i></div>
        <h3 class="mb-1.5 text-[15px] font-bold">One Day Service</h3>
        <p class="text-[15px] text-muted">Layanan pendaftaran selesai dalam satu hari.</p>
      </div>
    </div>
  </div>
</section>

<section class="sec-pad" id="pilar">
  <div class="mx-auto w-full max-w-[1080px] px-4">
    <h2 class="sec-h2">Empat Pilar Madrasah</h2>
    <p class="sec-sub">Yang kami pegang dalam mendidik setiap siswa.</p>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      <div class="card">
        <div class="feature-icon"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i></div>
        <h3 class="mb-1.5 text-[15px] font-bold">Prestasi Akademik</h3>
        <p class="text-[15px] text-muted">Pembinaan prestasi akademik melalui pembelajaran yang berkualitas.</p>
      </div>
      <div class="card">
        <div class="feature-icon"><i class="fa-solid fa-medal" aria-hidden="true"></i></div>
        <h3 class="mb-1.5 text-[15px] font-bold">Prestasi Non Akademik</h3>
        <p class="text-[15px] text-muted">Pengembangan bakat dan minat di luar kelas — olahraga, seni, dan organisasi.</p>
      </div>
      <div class="card">
        <div class="feature-icon"><i class="fa-solid fa-book-open" aria-hidden="true"></i></div>
        <h3 class="mb-1.5 text-[15px] font-bold">Pendidikan Berkualitas</h3>
        <p class="text-[15px] text-muted">Pendidikan yang bermutu dengan guru yang peduli pada setiap siswa.</p>
      </div>
      <div class="card">
        <div class="feature-icon"><i class="fa-solid fa-mosque" aria-hidden="true"></i></div>
        <h3 class="mb-1.5 text-[15px] font-bold">Lingkungan Islami</h3>
        <p class="text-[15px] text-muted">Akhlak mulia dan ibadah menjadi bagian dari keseharian siswa.</p>
      </div>
    </div>
  </div>
</section>

<section class="sec-pad" id="peminatan">
  <div class="mx-auto w-full max-w-[1080px] px-4">
    <h2 class="sec-h2">Peminatan</h2>
    <p class="sec-sub">Dua peminatan yang dapat dipilih saat mendaftar.</p>
    <div class="grid gap-3 md:grid-cols-2">
      <div class="card">
        <h3 class="mb-1.5 text-[17px] font-bold text-brand-dark">MIPA</h3>
        <p class="text-[15px]">Matematika dan Ilmu Pengetahuan Alam — untuk siswa yang menyukai
          matematika, fisika, kimia, dan biologi, serta bercita-cita melanjutkan
          ke bidang sains, kesehatan, dan teknologi.</p>
        <span class="tag mt-3">Matematika &middot; Fisika &middot; Kimia &middot; Biologi</span>
      </div>
      <div class="card">
        <h3 class="mb-1.5 text-[17px] font-bold text-brand-dark">IPS</h3>
        <p class="text-[15px]">Ilmu Pengetahuan Sosial — untuk siswa yang menyukai ekonomi, sejarah,
          geografi, dan sosiologi, serta bercita-cita di bidang sosial, hukum,
          dan kewirausahaan.</p>
        <span class="tag mt-3">Ekonomi &middot; Sejarah &middot; Geografi &middot; Sosiologi</span>
      </div>
    </div>
  </div>
</section>

<section class="sec-pad" id="syarat">
  <div class="mx-auto w-full max-w-[1080px] px-4">
    <h2 class="sec-h2">Persyaratan Pendaftaran</h2>
    <p class="sec-sub">Siapkan berkas-berkas berikut saat daftar ulang.</p>
    <div class="card">
      <ul class="contact-list">
        <li><i class="fa-solid fa-check mr-2 text-brand" aria-hidden="true"></i>Fotokopi Ijazah SMP/MTs</li>
        <li><i class="fa-solid fa-check mr-2 text-brand" aria-hidden="true"></i>Akta Lahir (ASLI)</li>
        <li><i class="fa-solid fa-check mr-2 text-brand" aria-hidden="true"></i>Fotokopi KK &amp; KTP Orang Tua</li>
        <li><i class="fa-solid fa-check mr-2 text-brand" aria-hidden="true"></i>Pas Foto 3x4 (2 lembar)</li>
        <li><i class="fa-solid fa-check mr-2 text-brand" aria-hidden="true"></i>Kartu PIP &amp; PKH (jika ada)</li>
      </ul>
      <p class="mt-2 text-sm text-muted">Seluruh persyaratan dimasukkan ke dalam stopmap &mdash; Putra: Kuning, Putri: Merah.</p>
    </div>
  </div>
</section>

<section class="bg-white sec-pad" id="ekskul">
  <div class="mx-auto w-full max-w-[1080px] px-4">
    <h2 class="sec-h2">Ekstrakurikuler &amp; Life Skill</h2>
    <p class="sec-sub">Pengembangan bakat, minat, dan keterampilan hidup di luar kelas.</p>
    <div class="grid gap-3 md:grid-cols-2">
      <div class="card">
        <h3 class="mb-1.5 text-[17px] font-bold text-brand-dark">Ekstrakurikuler</h3>
        <ul class="contact-list">
          <li>Olahraga</li>
          <li>Marching Band</li>
          <li>Pramuka</li>
          <li>PMR</li>
          <li>Theater Tangga</li>
        </ul>
      </div>
      <div class="card">
        <h3 class="mb-1.5 text-[17px] font-bold text-brand-dark">Life Skill</h3>
        <ul class="contact-list">
          <li>Bahasa Inggris &amp; Jepang</li>
          <li>Jahit</li>
          <li>Pertanian</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="bg-white sec-pad" id="alur">
  <div class="mx-auto w-full max-w-[1080px] px-4">
    <h2 class="sec-h2">Alur Pendaftaran</h2>
    <p class="sec-sub">Empat langkah mudah menjadi siswa MA Subhanah Subah.</p>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      <div class="card">
        <div class="step-num">1</div>
        <h3 class="mb-1.5 text-[15px] font-bold">Isi Formulir Online</h3>
        <p class="text-[15px] text-muted">Lengkapi data diri, data orang tua, dan pilihan peminatan pada formulir pendaftaran.</p>
      </div>
      <div class="card">
        <div class="step-num">2</div>
        <h3 class="mb-1.5 text-[15px] font-bold">Verifikasi Panitia</h3>
        <p class="text-[15px] text-muted">Panitia PPDB memeriksa kelengkapan dan kebenaran data pendaftar.</p>
      </div>
      <div class="card">
        <div class="step-num">3</div>
        <h3 class="mb-1.5 text-[15px] font-bold">Pengumuman Hasil</h3>
        <p class="text-[15px] text-muted">Hasil seleksi diumumkan oleh panitia dan dapat dicek dengan nomor pendaftaran.</p>
      </div>
      <div class="card">
        <div class="step-num">4</div>
        <h3 class="mb-1.5 text-[15px] font-bold">Daftar Ulang</h3>
        <p class="text-[15px] text-muted">Calon siswa yang diterima melakukan daftar ulang sesuai jadwal yang ditentukan.</p>
      </div>
    </div>
    <div class="card mt-5">
      <h3 class="mb-1.5 text-[17px] font-bold text-brand-dark">Jadwal Pendaftaran</h3>
      <ul class="contact-list">
        <li><strong><?php echo e(setting('gelombang1_nama', 'Gelombang I')); ?></strong> <?php echo e(tgl_panjang(setting('gelombang1_mulai', '2027-01-05'))); ?> &ndash; <?php echo e(tgl_panjang(setting('gelombang1_selesai', '2027-04-05'))); ?></li>
        <li><strong><?php echo e(setting('gelombang2_nama', 'Gelombang II')); ?></strong> <?php echo e(tgl_panjang(setting('gelombang2_mulai', '2027-04-06'))); ?> &ndash; <?php echo e(tgl_panjang(setting('gelombang2_selesai', '2027-07-06'))); ?></li>
        <li><strong>Biaya Pendaftaran</strong> <?php echo setting('biaya_pendaftaran') !== '' ? e(setting('biaya_pendaftaran')) : '[Biaya pendaftaran &mdash; diisi sekolah]'; ?></li>
      </ul>
      <p class="mt-2 text-sm text-muted">Kuota <?php echo e(setting('kuota', '90')); ?> siswa &mdash; sesuai poster tahun ajaran 2026/2027, konfirmasi bila berubah.</p>
      <p class="mt-2 text-sm text-muted"><?php echo setting('info_jadwal') !== '' ? e(setting('info_jadwal')) : 'Jadwal verifikasi, pengumuman, dan daftar ulang menyusul dari panitia. [Jadwal verifikasi/pengumuman/daftar ulang &mdash; diisi sekolah.]'; ?></p>
    </div>
    <p class="mt-4"><a class="btn" href="daftar.php">Isi Formulir Pendaftaran <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></p>
  </div>
</section>

<section class="bg-white sec-pad" id="poster">
  <div class="mx-auto w-full max-w-[1080px] px-4 text-center">
    <h2 class="sec-h2">Poster PPDB 2027</h2>
    <p class="sec-sub">Sebarkan ke calon siswa dan orang tua.</p>
    <img class="poster-img mx-auto" src="assets/poster-ppdb.png" alt="Poster PPDB MA Subhanah Subah — Kuota Masih Tersedia">
    <p class="mt-4 flex flex-wrap justify-center gap-2.5">
      <a class="btn btn-accent" href="daftar.php">Daftar Sekarang <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
      <a class="btn btn-outline" href="<?php echo e(setting('wa_link', 'https://wa.me/6281225225427')); ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Tanya via WhatsApp</a>
    </p>
  </div>
</section>

<section class="contact-band-bg sec-pad text-sky-50" id="kontak">
  <div class="relative z-[1] mx-auto w-full max-w-[1080px] px-4">
    <h2 class="sec-h2 text-white">Kontak &amp; Informasi</h2>
    <p class="sec-sub text-sky-100/70">Ada yang ingin ditanyakan soal pendaftaran? Panitia siap membantu — chat langsung, atau kunjungi madrasah kami.</p>
    <div class="grid gap-3 lg:grid-cols-[1fr_1.15fr]">
      <div class="wa-card">
        <div class="wa-icon">
          <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
        </div>
        <div class="relative z-[1]">
          <h3 class="mb-0.5 text-[19px] font-bold text-white">WhatsApp Panitia</h3>
          <p class="mb-2 text-sm text-sky-100">Mr. Ali &middot; Informasi Pendaftaran</p>
          <a class="wa-number" href="<?php echo e(setting('wa_link', 'https://wa.me/6281225225427')); ?>" target="_blank" rel="noopener"><?php echo e(setting('telepon', '0812 2522 5427')); ?></a>
          <p class="mb-4 text-sm leading-relaxed text-sky-100">Tanya soal jalur pendaftaran, jadwal, biaya, dan berkas — langsung dijawab panitia.</p>
          <a class="btn btn-accent" href="<?php echo e(setting('wa_link', 'https://wa.me/6281225225427')); ?>" target="_blank" rel="noopener">Chat WhatsApp <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
      </div>
      <div class="map-card">
        <iframe title="Peta lokasi MA Subhanah Subah" src="https://www.openstreetmap.org/export/embed.html?bbox=109.86201%2C-6.98289%2C109.88201%2C-6.96289&amp;layer=mapnik&amp;marker=-6.97289%2C109.87201" loading="lazy"></iframe>
        <div class="px-5 py-4">
          <strong class="mb-1 block text-[15px] text-brand-dark">Alamat Madrasah</strong>
          <p class="mb-2 text-sm leading-relaxed text-muted"><?php echo e(setting('alamat', 'Jl. Delima No. 1 Kauman, Desa Subah, Kecamatan Subah, Kabupaten Batang, Jawa Tengah')); ?> <?php echo e(setting('kode_pos', '51272')); ?></p>
          <a class="text-[15px] font-semibold text-brand hover:underline" href="https://www.google.com/maps/search/?api=1&amp;query=-6.97289%2C109.87201" target="_blank" rel="noopener"><i class="fa-solid fa-location-dot mr-1" aria-hidden="true"></i>Buka di Google Maps</a>
        </div>
      </div>
    </div>
    <div class="mt-[18px] grid grid-cols-2 gap-3 md:grid-cols-4">
      <a class="social-tile" href="https://www.instagram.com/<?php echo e($ig); ?>" target="_blank" rel="noopener">
        <span class="social-ic ig"><i class="fa-brands fa-instagram" aria-hidden="true"></i></span>
        <span class="social-name">Instagram</span>
        <b><?php echo e(setting('instagram', '@subhanah.official')); ?></b>
      </a>
      <a class="social-tile" href="https://www.facebook.com/<?php echo e($fb); ?>" target="_blank" rel="noopener">
        <span class="social-ic fb"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></span>
        <span class="social-name">Facebook</span>
        <b><?php echo e(setting('facebook', '@subhanah.official')); ?></b>
      </a>
      <a class="social-tile" href="https://www.youtube.com/@<?php echo e($yt); ?>" target="_blank" rel="noopener">
        <span class="social-ic yt"><i class="fa-brands fa-youtube" aria-hidden="true"></i></span>
        <span class="social-name">YouTube</span>
        <b><?php echo e(setting('youtube', '@subhanah.official')); ?></b>
      </a>
      <a class="social-tile" href="https://www.tiktok.com/@<?php echo e($tk); ?>" target="_blank" rel="noopener">
        <span class="social-ic tt"><i class="fa-brands fa-tiktok" aria-hidden="true"></i></span>
        <span class="social-name">TikTok</span>
        <b><?php echo e(setting('tiktok', '@subhanah.official')); ?></b>
      </a>
      <?php if (setting('email') !== ''): ?>
      <a class="social-tile" href="mailto:<?php echo e(setting('email')); ?>">
        <span class="social-ic mail"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
        <span class="social-name">Email</span>
        <b><?php echo e(setting('email')); ?></b>
      </a>
      <?php endif; ?>
    </div>
    <p class="mt-5 text-center text-sm text-sky-100/70">Pendaftaran dibuka dua gelombang &mdash; Gelombang I 5 Januari&ndash;5 April 2027, Gelombang II 6 April&ndash;6 Juli 2027.</p>
  </div>
</section>

<footer class="site-footer">
  <div class="mx-auto w-full max-w-[1080px] px-4">
    <strong class="text-white"><?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?></strong> &middot; <?php echo e(setting('alamat', 'Jl. Delima No. 1 Kauman, Desa Subah, Kecamatan Subah, Kabupaten Batang, Jawa Tengah')); ?> <?php echo e(setting('kode_pos', '51272')); ?> &middot; NPSN <?php echo e(setting('npsn', '20364938')); ?><br>
    <span class="text-sky-100/60">Madrasah Aliyah swasta &middot; Akreditasi B &middot; Yayasan <?php echo e(setting('yayasan', 'YSS SUBAH (Yayasan Subhanah Subah), LP Ma\'arif NU')); ?> &middot;
      WA: <a href="<?php echo e(setting('wa_link', 'https://wa.me/6281225225427')); ?>" target="_blank" rel="noopener"><?php echo e(setting('telepon', '0812 2522 5427')); ?></a> &middot;
      Instagram / TikTok / YouTube / Facebook:
      <a href="https://www.instagram.com/<?php echo e($ig); ?>" target="_blank" rel="noopener"><?php echo e(setting('instagram', '@subhanah.official')); ?></a></span>
  </div>
</footer>

</body>
</html>
