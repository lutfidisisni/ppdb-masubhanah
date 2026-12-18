-- ============================================================
-- PPDB MA Subhanah Subah — Skema database
-- ============================================================
-- Cara pakai: buat database MySQL di cPanel, lalu import file
-- ini lewat phpMyAdmin (tab "Import"). Jalankan sekali saja.
-- Kompatibel MySQL 5.7 / MariaDB 10.x.
--
-- Skema ini menampung SEMUA field formulir multi-step:
--  1. Informasi pendaftaran (jalur, prestasi, peminatan)
--  2. Data diri siswa (termasuk NIK unik)
--  3. Alamat siswa (wilayah + alamat lengkap otomatis)
--  4. Data orang tua
--  5. Data wali (hanya bila tinggal bersama wali / lainnya)
--  6. Data sekolah asal (termasuk motivasi)
-- ============================================================

CREATE TABLE IF NOT EXISTS `pendaftar` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_pendaftaran`     VARCHAR(20)  DEFAULT NULL,

  -- 1. Informasi pendaftaran
  `jalur`              ENUM('Reguler','Prestasi','Afirmasi') NOT NULL,
  `jenis_prestasi`     ENUM('Akademik','Non Akademik') DEFAULT NULL,
  `nama_lomba`         VARCHAR(150) DEFAULT NULL,
  `peminatan`          ENUM('MIPA','IPS') NOT NULL,

  -- 2. Data diri siswa
  `nama_lengkap`       VARCHAR(100) NOT NULL,
  `nik`                CHAR(16)     NOT NULL,
  `jenis_kelamin`      ENUM('L','P') NOT NULL,
  `tempat_lahir`       VARCHAR(60)  NOT NULL,
  `tanggal_lahir`      DATE         NOT NULL,
  `no_hp_siswa`        VARCHAR(15)  NOT NULL,

  -- 3. Alamat siswa
  `tinggal_bersama`    VARCHAR(30)  NOT NULL,
  `dukuh_jalan`        VARCHAR(150) NOT NULL,
  `provinsi`           VARCHAR(60)  NOT NULL,
  `kabupaten`          VARCHAR(60)  NOT NULL,
  `kecamatan`          VARCHAR(60)  NOT NULL,
  `desa`               VARCHAR(60)  NOT NULL,
  `rt`                 VARCHAR(5)   NOT NULL,
  `rw`                 VARCHAR(5)   NOT NULL,
  `alamat_lengkap`     VARCHAR(500) NOT NULL,

  -- 4. Data orang tua
  `nama_ayah`          VARCHAR(100) NOT NULL,
  `pendidikan_ayah`    VARCHAR(30)  NOT NULL,
  `pekerjaan_ayah`     VARCHAR(40)  NOT NULL,
  `nama_ibu`           VARCHAR(100) NOT NULL,
  `pendidikan_ibu`     VARCHAR(30)  NOT NULL,
  `pekerjaan_ibu`      VARCHAR(40)  NOT NULL,
  `alamat_ortu`        VARCHAR(500) NOT NULL,
  `no_hp_ayah`         VARCHAR(15)  DEFAULT NULL,
  `no_hp_ibu`          VARCHAR(15)  DEFAULT NULL,
  `saudara_kandung`    ENUM('Punya','Tidak Punya') NOT NULL DEFAULT 'Tidak Punya',

  -- 5. Data wali (hanya bila tinggal bersama wali / lainnya)
  `nama_wali`          VARCHAR(100) DEFAULT NULL,
  `hubungan_wali`      VARCHAR(60)  DEFAULT NULL,
  `pendidikan_wali`    VARCHAR(30)  DEFAULT NULL,
  `pekerjaan_wali`     VARCHAR(40)  DEFAULT NULL,
  `alamat_wali`        VARCHAR(500) DEFAULT NULL,
  `no_hp_wali`         VARCHAR(15)  DEFAULT NULL,

  -- 6. Data sekolah asal
  `asal_sekolah`       VARCHAR(150) NOT NULL,
  `alamat_sekolah`     VARCHAR(500) NOT NULL,
  `nisn`               VARCHAR(10)  DEFAULT NULL,
  `motivasi`           TEXT         NOT NULL,

  -- Status & waktu
  `status`             ENUM('Baru','Diverifikasi','Diterima','Ditolak') NOT NULL DEFAULT 'Baru',
  `created_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_no_pendaftaran` (`no_pendaftaran`),
  UNIQUE KEY `uk_nik` (`nik`),
  KEY `idx_nama` (`nama_lengkap`),
  KEY `idx_status` (`status`),
  KEY `idx_peminatan` (`peminatan`),
  KEY `idx_jalur` (`jalur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `admin` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)  NOT NULL,
  `nama`          VARCHAR(100) NOT NULL DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pengaturan situs (diubah lewat halaman admin Pengaturan, bukan edit file)
CREATE TABLE IF NOT EXISTS `settings` (
  `kunci` VARCHAR(100) NOT NULL,
  `nilai` TEXT NULL,
  PRIMARY KEY (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Lisensi/aktivasi: instalasi baru langsung aktif. Untuk mengunci
-- sebuah deployment, isi lisensi_hash dengan SHA-256 dari kode
-- aktivasi yang dinormalisasi (huruf besar, hanya A-Z dan 0-9,
-- tanpa tanda hubung) lalu ubah lisensi_aktif menjadi '0' di tabel
-- settings. Aplikasi dibuka lagi lewat admin/aktivasi.php dengan
-- memasukkan kode aktivasinya (lihat README bagian Lisensi).
INSERT IGNORE INTO settings (kunci, nilai) VALUES ('lisensi_aktif', '1');

-- Riwayat backup database (dari halaman admin Backup)
CREATE TABLE IF NOT EXISTS `backup_history` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `filename`       VARCHAR(255) NOT NULL,
  `ukuran`         INT UNSIGNED NOT NULL DEFAULT 0,
  `admin_username` VARCHAR(50)  NOT NULL DEFAULT '',
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Log aktivitas admin (dari halaman admin Log)
CREATE TABLE IF NOT EXISTS `admin_logs` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_username` VARCHAR(50)  NOT NULL DEFAULT '',
  `aksi`           VARCHAR(100) NOT NULL,
  `detail`         TEXT NULL,
  `ip`             VARCHAR(45)  NOT NULL DEFAULT '',
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_aksi` (`aksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pembatasan percobaan (rate limit login, formulir, cek NIK).
-- Dibuat otomatis oleh lib/bootstrap.php saat pertama dipakai;
-- dicantumkan di sini agar instalasi baru langsung lengkap.
CREATE TABLE IF NOT EXISTS `rate_limits` (
  `id`         INT NOT NULL AUTO_INCREMENT,
  `kunci`      VARCHAR(64) NOT NULL,
  `ip`         VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_kunci_ip_waktu` (`kunci`, `ip`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Nilai awal pengaturan (sesuai poster/banner resmi PPDB; bisa diubah di admin Pengaturan)
INSERT IGNORE INTO `settings` (`kunci`, `nilai`) VALUES
  ('tahun_ajaran', '2027/2028'),
  ('gelombang1_nama', 'Gelombang I'),
  ('gelombang1_mulai', '2027-01-05'),
  ('gelombang1_selesai', '2027-04-05'),
  ('gelombang2_nama', 'Gelombang II'),
  ('gelombang2_mulai', '2027-04-06'),
  ('gelombang2_selesai', '2027-07-06'),
  ('nama_madrasah', 'MA Subhanah Subah'),
  ('npsn', '20364938'),
  ('alamat', 'Jl. Delima No. 1 Kauman, Desa Subah, Kec. Subah, Kab. Batang, Jawa Tengah'),
  ('kode_pos', '51272'),
  ('telepon', '0812 2522 5427'),
  ('wa_link', 'https://wa.me/6281225225427'),
  ('email', ''),
  ('kepala_madrasah', ''),
  ('yayasan', 'YSS SUBAH (Yayasan Subhanah Subah), LP Ma''arif NU'),
  ('instagram', '@subhanah.official'),
  ('facebook', '@subhanah.official'),
  ('youtube', '@subhanah.official'),
  ('tiktok', '@subhanah.official'),
  ('kuota', '90'),
  ('biaya_pendaftaran', ''),
  ('info_jadwal', ''),
  ('logo', '');
