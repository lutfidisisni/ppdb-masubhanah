# PPDB MA Subhanah Subah — Website Pendaftaran

Website sederhana Penerimaan Peserta Didik Baru (PPDB) MA Subhanah Subah,
Subah, Batang — Tahun Ajaran **2027/2028**.

Isi paket:

- `index.php` — landing page (hero, tentang, keunggulan, 4 pilar, peminatan,
  alur, jadwal, poster, kontak).
- `daftar.php` — formulir pendaftaran **multi-step 7 langkah** + halaman sukses
  dengan nomor pendaftaran (format `PPDB-2027-G1-0001` untuk Gelombang I, `PPDB-2027-G2-0001` untuk Gelombang II — nomor urut per gelombang adalah nomor terbesar yang ada + 1, jadi celah nomor di tengah tidak diisi ulang). Dilengkapi anti-spam: honeypot, jebakan waktu, dan batas pendaftaran per IP.
  Halaman sukses menyediakan tombol **Unduh Bukti Pendaftaran (PDF)**.
- `unduh-bukti.php` — endpoint unduh bukti PDF (satu halaman A4: kop + nomor +
  nama + jalur + peminatan + gelombang + tanggal daftar). Dijaga token sesi
  1 jam yang dibuat saat submit — hanya browser pendaftar itu, hanya untuk
  nomornya sendiri; tanpa token cocok mengembalikan 403.
- `lib/fpdf.php` (+ `lib/font/*.json`) — pustaka FPDF 1.9 (Setasign) untuk
  pembuatan PDF, tanpa dependensi Composer.
- `lib/bootstrap.php` — **kode inti aplikasi** (koneksi database, CSRF,
  pengaturan, kop cetak, session yang diperkeras, pembatasan percobaan).
  Semua halaman memuat file ini. Ikut masuk Git.
- `cek-nik.php` — endpoint AJAX untuk cek NIK saat mengetik (POST +
  batas permintaan per IP, agar NIK tidak tercatat di log server).
- `config.php` — kredensial database saja. **Tidak masuk Git** (ada
  password produksi). Contohnya: `config.example.php` (masuk Git).
- `install.sql` — skema tabel `pendaftar` + `admin` + `settings` + `admin_logs`
  + `backup_history` + `rate_limits`, beserta nilai awal pengaturan (tahun ajaran, jadwal,
  identitas, kontak).
- `assets/style.css` — stylesheet (CSS murni).
- `assets/ppdb.js` — logika multi-step, field kondisional, alamat otomatis,
  wilayah Indonesia, cek NIK, ringkasan konfirmasi.
- `assets/poster-ppdb.png` — poster resmi PPDB (ditampilkan di landing page).
- `admin/` — panel admin: login, daftar pendaftar, detail, ubah status,
  hapus, export Excel, setup akun pertama (`setup.php`), **pengaturan
  (`pengaturan.php`), backup (`backup.php`), log aktivitas (`logs.php`)**.

Teknologi: **PHP 7.4+ (tanpa framework), MySQL via PDO + prepared statement**.
Semua teks Bahasa Indonesia. Semua output di-escape (`htmlspecialchars`).

---

## 1. Cara deploy ke cPanel

1. **Buat database MySQL** di cPanel (menu *MySQL Databases*):
   - Buat database, misal `u1701340_ppdb`.
   - Buat user database + password, lalu tambahkan user ke database
     (beri semua hak/*All Privileges*).
2. **Import `install.sql`** lewat phpMyAdmin (pilih database → tab *Import*).
3. **Buat `config.php`**: salin `config.example.php` menjadi `config.php`,
   lalu isi `DB_NAME`, `DB_USER`, `DB_PASS`
   (dan `DB_HOST`, biasanya `localhost`).
   `config.php` tidak boleh masuk Git — file itu berisi password database.
4. **Upload semua file** ke folder PPDB di hosting (misal folder
   `ppdb.masubhanah.com/` atau folder yang ditunjuk subdomain
   `ppdb.masubhanahsubah.com`).
5. **Buat akun admin pertama**: buka `https://ppdb.masubhanahsubah.com/admin/setup.php`,
   isi username + password (minimal 8 karakter), lalu **HAPUS file
   `admin/setup.php`** dari server.
6. **Isi Pengaturan**: login admin → menu **Pengaturan** — periksa tahun
   ajaran & jadwal gelombang, isi email resmi / nama kepala madrasah /
   biaya pendaftaran bila sudah ada, dan unggah logo madrasah
   (PNG/JPG, maks 2 MB).
7. **Uji**: buka landing page, isi satu pendaftaran percobaan, cek masuk
   di admin, lalu hapus data percobaan itu.
8. **Arahkan subdomain** `ppdb.masubhanahsubah.com` ke folder PPDB
   (cPanel → *Domains* → *Subdomains*/*Redirects*) dan hapus aturan
   redirect lama bila masih ada.

**Pemulihan bila server hilang:** kode inti seluruhnya ada di repo ini
(termasuk `lib/bootstrap.php`), jadi situs bisa dipasang ulang dari nol
dengan tiga bahan: repo ini + `config.php` (kredensial, disimpan
terpisah dari Git) + backup database. Langkahnya sama seperti deploy
baru di atas: buat database, import backup (atau `install.sql` untuk
mulai kosong), salin `config.example.php` menjadi `config.php` dan
isi kredensialnya, upload semua file, lalu buat akun admin pertama
bila tabel `admin` masih kosong.

## 2. Placeholder yang HARUS diisi sekolah sebelum tayang

Placeholder di bawah **diisi lewat halaman admin Pengaturan**
(`admin/pengaturan.php`), tanpa mengedit file. Sampai diisi, landing
page menampilkan teks placeholder "[ ... — diisi sekolah ]".

| Placeholder | Lokasi | Keterangan |
|---|---|---|
| Biaya pendaftaran | Pengaturan → Tahun Pelajaran | Biaya per gelombang / gratis |
| Jadwal verifikasi, pengumuman, daftar ulang | Pengaturan → Tahun Pelajaran | Tanggal menyusul panitia |
| Email resmi | Pengaturan → Kontak | Email madrasah |
| Nama kepala madrasah | Pengaturan → Identitas | Bila ingin ditampilkan di landing page |
| Teks visi-misi resmi | — | Bila ingin ditampilkan di landing page |

Sudah terisi dari sumber resmi (poster/banner PPDB):

- Jadwal: **Gelombang I 5 Jan – 5 Apr 2027; Gelombang II 6 Apr – 6 Jul 2027**.
- Kontak: **Mr. Ali — 0812 2522 5427** (`https://wa.me/6281225225427`).
- Media sosial: Instagram, TikTok, YouTube, Facebook — **@subhanah.official**.
- Yayasan: **YSS SUBAH**, **LP Ma'arif NU**. Pondok Pesantren Putra & Putri tersedia.
- 4 pilar: Prestasi Akademik, Prestasi Non Akademik, Pendidikan
  Berkualitas, Lingkungan Islami. Beasiswa: Prestasi dan Sosial
  (Akademik & Non Akademik). One Day Service.
- **Kode pos 51272** (terverifikasi dari poster SPMB).
- **Kuota 90 siswa** — sesuai poster tahun ajaran 2026/2027,
  konfirmasi bila berubah.
- Persyaratan: FC Ijazah SMP/MTs; Akta Lahir (ASLI); FC KK & KTP
  Orang Tua; Pas Foto 3x4 (2 lembar); Kartu PIP & PKH (jika ada);
  dimasukkan ke stopmap (Putra: Kuning, Putri: Merah).
- Ekstrakurikuler: Olahraga, Marching Band, Pramuka, PMR, Theater Tangga.
- Life Skill: Bahasa Inggris & Jepang, Jahit, Pertanian.

## 3. Formulir pendaftaran (7 langkah)

1. **Informasi Pendaftaran** — Jalur (Reguler/Prestasi/Afirmasi),
   Jenis Prestasi + Nama Lomba/Event & Tingkat (hanya bila jalur Prestasi),
   Program Peminatan (MIPA/IPS).
2. **Data Diri Siswa** — Nama lengkap sesuai ijazah, NIK (16 digit, unik),
   Jenis Kelamin (default Laki-laki), Tempat Lahir, Tanggal Lahir
   (format `HH/BB/TTTT`, bukan date picker), Tempat-Tanggal Lahir otomatis,
   Nomor HP Siswa.
3. **Alamat Siswa** — Tinggal Bersama (default Bersama Orang tua),
   Dukuh/Jalan, Provinsi → Kabupaten/Kota → Kecamatan → Desa/Kelurahan
   (dropdown searchable, berurutan), RT/RW angka, Alamat Lengkap otomatis.
4. **Data Orang Tua** — Nama, Pendidikan, Pekerjaan ayah & ibu;
   Alamat Orang Tua (default sama dengan alamat siswa, checkbox bisa
   dilepas untuk mengedit); Nomor HP Ayah/Ibu (salah satu wajib);
   "Punya saudara kandung di MA Subhanah Subah?" (default Tidak Punya).
5. **Data Wali** — hanya muncul bila Tinggal Bersama = Bersama Wali /
   Lainnya. Nama Wali, Hubungan, Pendidikan, Pekerjaan, Alamat Wali
   (default sama dengan alamat siswa), Nomor HP Wali.
6. **Data Sekolah Asal** — Nama SMP/MTs Asal (isian text biasa, wajib;
   pengguna mengetik langsung nama sekolahnya, tanpa daftar pilihan),
   Alamat Sekolah Asal, NISN (opsional), Motivasi Mendaftar.
7. **Konfirmasi** — ringkasan seluruh data sebelum kirim.

Catatan penting:

- **NIK unik**: dicek via AJAX saat mengetik (`cek-nik.php`) dan dicek
  ulang di server saat submit; kolom `nik` juga `UNIQUE` di database,
  jadi duplikat tidak mungkin lolos.
- **Wilayah Indonesia** memakai API publik
  `emsifa.com/api-wilayah-indonesia` (provinsi → kabupaten → kecamatan →
  desa). **Bila API gagal/tidak ada internet, semua field wilayah berubah
  menjadi input teks biasa** — pendaftaran tidak macet.
- **Desa/Kelurahan dan Nama SMP/MTs Asal boleh diketik bebas** bila
  namanya tidak ada di daftar.
- Semua validasi diulang di server: format tanggal, NIK 16 digit,
  nomor HP 10–15 digit, field wajib, dan logika kondisional
  (prestasi/wali). Validasi JavaScript hanya untuk kenyamanan.

## 4. Daftar pilihan (untuk dikoreksi sekolah)

**Pendidikan Terakhir** (ayah/ibu/wali): SD/MI Sederajat, SLTP Sederajat,
SLTA Sederajat, D1, D2, D3, S1/D4, S2, S3, Tidak Sekolah, Belum Sekolah.

**Pekerjaan** (ayah/ibu/wali) — 18 pilihan, mengacu daftar standar Dapodik:

1. Tidak Bekerja, 2. Pensiunan, 3. PNS, 4. TNI/Polisi, 5. Guru/Dosen,
6. Pegawai Swasta, 7. Wiraswasta, 8. Pedagang, 9. Petani/Peternak,
10. Buruh, 11. Nelayan, 12. Sopir, 13. Karyawan BUMN/BUMD,
14. Tenaga Kesehatan, 15. Pegawai Honorer, 16. Ibu Rumah Tangga,
17. Pelajar/Mahasiswa, 18. Lainnya.

Bila ada pilihan yang kurang/tepat, ubah daftar `$pekerjaan_list` di
`daftar.php` (bagian atas file) dan kolom `pekerjaan_*` tetap menampung
teks hingga 40 karakter.

## 5. Panel admin

Semua halaman admin berada di balik login (session) dan memakai menu
navigasi yang sama: Dashboard, Laporan Pendaftaran, Pendaftar Hari Ini,
Per Sekolah, Rekap, Pengaturan, Backup, Log.

- **Login**: `admin/login.php` (session, `password_hash`, CSRF).
- **Dashboard** (`admin/index.php`): kartu statistik — total pendaftar,
  pendaftar hari ini, per status (Baru/Diverifikasi/Diterima/Ditolak),
  per jalur, per peminatan, dan tren pendaftar harian 7 hari terakhir
  (tabel + grafik batang CSS, tanpa library).
- **Laporan Pendaftaran** (`admin/laporan.php`): tabel lengkap semua
  pendaftar; pencarian nama/NIK/NISN/no. pendaftaran; filter
  peminatan/jalur/status/rentang tanggal/sekolah; pagination 20/baris;
  ubah status; hapus; export Excel; cetak.
- **Pendaftar Hari Ini** (`admin/hari-ini.php`): pendaftar yang mendaftar
  hari ini saja (tanggal server); export Excel; cetak.
- **Per Sekolah** (`admin/sekolah.php`): rekap per SMP/MTs asal
  (jumlah pendaftar + rincian MIPA/IPS); klik nama sekolah untuk melihat
  daftar pendaftarnya; export Excel; cetak.
- **Rekap** (`admin/rekap.php`): per jalur, per peminatan, per jenis
  kelamin, per status, per tanggal (harian, 30 hari terakhir),
  per kabupaten/kota, per kecamatan (20 teratas), dan rekap jalur
  Prestasi (jenis prestasi + nama lomba); masing-masing bisa di-export
  Excel; seluruh halaman bisa dicetak.
- **Detail** (`admin/detail.php`): seluruh data pendaftar per kelompok;
  ubah status (Baru / Diverifikasi / Diterima / Ditolak); hapus
  (konfirmasi dulu); tombol **Cetak Formulir**.
- **Export Excel** (`admin/export.php`): mode `laporan`, `hari-ini`,
  `sekolah`, dan `rekap&jenis=...`; delimiter `;`, UTF-8 + BOM agar
  rapi dibuka di Excel; mengikuti filter yang sedang aktif.
- **Pengaturan** (`admin/pengaturan.php`): lihat § 6 di bawah.
- **Backup** (`admin/backup.php`): lihat § 7 di bawah.
- **Log** (`admin/logs.php`): lihat § 8 di bawah.

## 6. Pengaturan (admin/pengaturan.php)

Semua pengaturan tersimpan di tabel `settings` dan bisa diubah lewat
form — tanpa mengedit file. Yang diubah di sini langsung tampil di
landing page, formulir, dan kop cetakan.

- **Tahun Pelajaran**: tahun ajaran aktif (mis. `2027/2028`),
  Gelombang I dan II (nama + tanggal mulai/selesai), kuota pendaftar,
  biaya pendaftaran, dan info jadwal lain (verifikasi/pengumuman/
  daftar ulang). Dipakai di landing page, formulir, dan kop cetakan.
- **Identitas Madrasah**: nama madrasah, NPSN, alamat, kode pos,
  nama kepala madrasah, yayasan.
- **Kontak & Media Sosial**: telepon/WA panitia, tautan wa.me, email,
  Instagram, Facebook, YouTube, TikTok.
- **Logo**: upload PNG/JPG maks 2 MB (disimpan sebagai
  `assets/logo.png` atau `assets/logo.jpg`); tampil di landing page,
  halaman admin, dan kop cetakan. Bila belum ada logo, dipakai
  placeholder huruf. Logo lama bisa dihapus lewat checkbox.
- **Kop cetakan**: semua kop (laporan & formulir per siswa) mengambil
  logo + identitas + alamat dari pengaturan ini — bukan hardcode.
  Jadi bila nama/alamat/logo berubah, semua cetakan ikut berubah.

## 7. Backup Database (admin/backup.php)

- Tombol **Unduh Backup (.sql)** menghasilkan dump SQL seluruh tabel
  aplikasi (pendaftar, admin, settings, admin_logs, backup_history)
  — dibuat murni dengan PHP, tanpa `mysqldump`.
- File bernama `ppdb-backup-YYYYMMDD-HHMMSS.sql`; cara restore:
  import lewat phpMyAdmin (tab Import) atau `mysql` CLI.
- Riwayat backup (tanggal + ukuran + admin) tersimpan di tabel
  `backup_history` dan ditampilkan di halaman yang sama (20 terakhir).
- Catatan: ini hanya tabel aplikasi PPDB. Backup penuh akun hosting
  (semua file + database) tetap lewat menu Backup di cPanel.

## 8. Log Aktivitas Admin (admin/logs.php)

Setiap aktivitas admin dicatat ke tabel `admin_logs` (waktu, nama
admin, aksi, detail, IP):

- Login (berhasil/gagal), Logout
- Lihat Pendaftar (halaman detail), Pendaftar Baru (formulir publik),
  Ubah Status, Hapus Pendaftar
- Export Excel, Backup Database, Ubah Pengaturan

Halaman Log menampilkan catatan terbaru dulu, dengan filter tanggal
(dari/sampai) dan aksi, pagination 30/baris. Catatan log tidak
dihapus otomatis; bila tabel membesar, admin bisa mengosongkannya
manual lewat phpMyAdmin (`TRUNCATE TABLE admin_logs;`) — lakukan
hanya bila sudah tidak dibutuhkan.

## 9. Cetak (kertas F4 210 mm × 330 mm)

- Setiap halaman laporan (Laporan Pendaftaran, Pendaftar Hari Ini,
  Per Sekolah, semua Rekap) memiliki tombol **Cetak**: versi ramah-cetak
  hanya menampilkan isi laporan + kop MA Subhanah Subah + tanggal cetak
  (menu/navigasi disembunyikan), lalu memanggil `window.print()`.
  Pengaturan kertas ada di `@page` pada `assets/style.css`:
  `@page { size: 210mm 330mm; margin: 15mm; }`.
- **Cetak Formulir** (`admin/cetak-formulir.php`, dari halaman detail):
  formulir pendaftaran lengkap yang sudah terisi data siswa —
  informasi pendaftaran, data diri, alamat, orang tua, wali (bila ada),
  sekolah asal, pernyataan — dengan kop sekolah (MA Subhanah Subah,
  Jl. Delima No. 1 Kauman Subah, NPSN 20364938), nomor pendaftaran,
  tanggal daftar, dan kolom tanda tangan (Siswa, Orang Tua/Wali,
  Panitia). Halaman otomatis membuka dialog cetak saat dibuka.
  Tata letak memakai kertas F4; setiap bagian dijaga tidak terpotong
  (`break-inside: avoid`).

## 10. Ganti password admin

Bila lupa / ingin mengganti password admin:

1. Buka Terminal di cPanel, jalankan:
   `php -r "echo password_hash('PASSWORD-BARU', PASSWORD_DEFAULT), PHP_EOL;"`
   (ganti `PASSWORD-BARU` dengan password yang diinginkan, minimal 8 karakter).
2. Salin hash yang dihasilkan.
3. Di phpMyAdmin, buka tabel `admin`, tab SQL, jalankan:
   `UPDATE admin SET password_hash = 'HASH-YANG-DISALIN' WHERE username = 'nama-admin';`
4. Jangan pernah menyimpan password plaintext di file mana pun.

## 11. Keamanan

- Semua query memakai PDO prepared statement.
- Token CSRF di semua form (pendaftaran + admin).
- Semua output di-escape dengan `htmlspecialchars`.
- NIK unik di database (`UNIQUE KEY`).
- Tidak ada upload file di formulir ini (tidak ada foto).
- Upload logo (admin Pengaturan) hanya menerima PNG/JPG (diperiksa
  ekstensi, ukuran maks 2 MB, dan MIME lewat `getimagesize`), disimpan
  dengan nama tetap `assets/logo.png` / `assets/logo.jpg`.
- `config.php` berisi password database — jangan dibagikan dan jangan
  diletakkan di folder yang bisa diunduh publik.
- Setelah setup, hapus `admin/setup.php` dari server.

## 12. Fakta sekolah yang dipakai

MA Subhanah Subah (MA SUBHANAH), madrasah aliyah swasta naungan
Kemenag RI. NPSN 20364938. Alamat: Jl. Delima No. 1 Kauman, Desa Subah,
Kec. Subah, Kab. Batang, Jawa Tengah 51272. Berdiri 10 Feb 2003.
Akreditasi B (nilai 81). Peminatan: MIPA dan IPS. Jumlah siswa ±92.
Kuota PPDB 90 siswa (sesuai poster 2026/2027, konfirmasi bila berubah).
Yayasan YSS SUBAH, LP Ma'arif NU.
Instagram/TikTok/YouTube/Facebook: @subhanah.official.

## 13. Lisensi / Aktivasi

Aplikasi hanya bisa dipakai bila pengaturan `lisensi_aktif` di tabel
`settings` bernilai `'1'`. Instalasi baru langsung aktif (di-seed oleh
`install.sql`).

- **Mengunci deployment:** isi `lisensi_hash` dengan SHA-256 dari kode
  aktivasi yang dinormalisasi (huruf besar, hanya A-Z dan 0-9, tanda
  hubung/spasi dibuang), lalu ubah `lisensi_aktif` menjadi `'0'`.
  Selama terkunci, landing page tetap terbuka dengan tombol daftar
  nonaktif ("Pendaftaran Belum Dibuka"), formulir pendaftaran
  menampilkan pemberitahuan "Pendaftaran Online Belum Diaktifkan",
  cek NIK dan unduh bukti mengembalikan 503, dan semua halaman admin
  diarahkan ke `admin/aktivasi.php`. Data pendaftar tidak diubah
  sama sekali.
- **Membuka kunci:** buka `admin/aktivasi.php` (tidak perlu login
  admin) dan masukkan kode aktivasi dari pengembang. Kode
  dinormalisasi lalu sidik jari SHA-256-nya dicocokkan timing-safe
  dengan `lisensi_hash`; percobaan dibatasi 5 kali per 15 menit per
  IP. Berhasil → `lisensi_aktif` menjadi `'1'` dan aplikasi normal
  lagi.
- **Kode uji coba (trial):** terpisah dari kode aktivasi penuh.
  Isi `lisensi_trial_hash` dengan SHA-256 kode uji coba yang
  dinormalisasi dan `lisensi_trial_hari` dengan lama masa coba
  (bawaan 7). Kode dimasukkan di `admin/aktivasi.php` yang sama;
  sekali berhasil, waktu mulai dicatat di `lisensi_trial_mulai` dan
  aplikasi terbuka penuh selama masa coba dihitung sejak aktivasi
  itu, lalu terkunci kembali dengan sendirinya. Kode uji coba hanya
  bisa dipakai satu kali — sesudah masa cobanya berakhir, kode yang
  sama ditolak. Aktivasi penuh tetap bisa dilakukan kapan pun,
  termasuk selama masa uji coba. Mengosongkan `lisensi_trial_mulai`
  membuat kode uji coba segar lagi (untuk pengujian pengembang).
- **Jalan keluar pengembang:** bila kode hilang, ubah langsung
  `lisensi_aktif` menjadi `'1'` di tabel `settings` lewat
  phpMyAdmin/Terminal.

Kode aktivasi dan kode uji coba aslinya tidak disimpan di kode
program maupun database — yang tersimpan hanya sidik jari
SHA-256-nya di `lisensi_hash` dan `lisensi_trial_hash`.
