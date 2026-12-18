<?php
/**
 * PPDB MA Subhanah Subah — Formulir pendaftaran multi-step
 * Langkah: 1 Informasi Pendaftaran, 2 Data Diri, 3 Alamat,
 *          4 Data Orang Tua, 5 Data Wali (kondisional),
 *          6 Data Sekolah Asal, 7 Konfirmasi.
 * Semua validasi sisi server, token CSRF, PDO prepared statement.
 * NIK dicek unik saat submit (dan via AJAX di cek-nik.php).
 */
require_once __DIR__ . '/lib/bootstrap.php';
lisensi_jaga_publik();

// Jebakan waktu anti-spam: catat kapan formulir dibuka (GET).
// Submit yang datang < 3 detik setelahnya ditolak di bawah.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['form_mulai'] = time();
}

$pendidikan_list = ['SD/MI Sederajat','SLTP Sederajat','SLTA Sederajat','D1','D2','D3','S1/D4','S2','S3','Tidak Sekolah','Belum Sekolah'];
$pekerjaan_list  = ['Tidak Bekerja','Pensiunan','PNS','TNI/Polisi','Guru/Dosen','Pegawai Swasta',
    'Wiraswasta','Pedagang','Petani/Peternak','Buruh','Nelayan','Sopir','Karyawan BUMN/BUMD',
    'Tenaga Kesehatan','Pegawai Honorer','Ibu Rumah Tangga','Pelajar/Mahasiswa','Lainnya'];
$tinggal_list    = ['Bersama Orang tua','Bersama Wali','Bersama Kakak','Tinggal Sendiri','Lainnya'];

$errors  = [];
$old     = [];
$success = null;

/** Normalisasi nomor HP: buang spasi/strip/titik, +62 -> 0. */
function norm_hp($v): string
{
    $v = preg_replace('/[^0-9+]/', '', (string) $v);
    if (strpos($v, '+62') === 0) {
        $v = '0' . substr($v, 3);
    } elseif (strpos($v, '62') === 0 && strlen($v) > 10) {
        $v = '0' . substr($v, 2);
    }
    return $v;
}

/** Validasi nomor HP: 10–15 digit angka. */
function hp_valid($v): bool
{
    return $v !== '' && ctype_digit($v) && strlen($v) >= 10 && strlen($v) <= 15;
}

/** Parse tanggal format HH/BB/TTTT -> YYYY-MM-DD, false bila tidak valid. */
function parse_tgl_id($s)
{
    if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', trim((string) $s), $m)) {
        return false;
    }
    $d = (int) $m[1];
    $mo = (int) $m[2];
    $y = (int) $m[3];
    if (!checkdate($mo, $d, $y)) {
        return false;
    }
    return sprintf('%04d-%02d-%02d', $y, $mo, $d);
}

/** Susun alamat lengkap dari komponen alamat siswa. */
function alamat_lengkap(array $d): string
{
    $parts = [];
    if ($d['dukuh_jalan'] !== '') {
        $parts[] = $d['dukuh_jalan'];
    }
    $parts[] = 'RT ' . $d['rt'] . '/RW ' . $d['rw'];
    if ($d['desa'] !== '') {
        $parts[] = $d['desa'];
    }
    if ($d['kecamatan'] !== '') {
        $parts[] = 'Kec. ' . $d['kecamatan'];
    }
    if ($d['kabupaten'] !== '') {
        $parts[] = $d['kabupaten'];
    }
    if ($d['provinsi'] !== '') {
        $parts[] = $d['provinsi'];
    }
    return implode(', ', $parts);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        $errors['_csrf'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu isi kembali.';
    }

    // --- Anti-spam: honeypot, jebakan waktu, batas per IP ---
    // Semua penolakan memakai pesan umum yang sama agar sebabnya
    // tidak terbaca oleh pengirim spam.
    $spam = false;
    if (isset($_POST['alamat_web']) && trim((string) $_POST['alamat_web']) !== '') {
        $spam = true; // field jebakan terisi: hampir pasti bot
    }
    if (isset($_SESSION['form_mulai']) && (time() - (int) $_SESSION['form_mulai']) < 3) {
        $spam = true; // formulir 7 langkah tidak mungkin diisi < 3 detik
    }
    if (!$spam && rate_limit_count('daftar', client_ip(), 3600) >= 30) {
        $spam = true; // terlalu banyak pendaftaran berhasil dari IP ini
    }
    if ($spam) {
        $errors['_db'] = 'Pendaftaran gagal disimpan. Silakan coba lagi atau hubungi panitia.';
    }

    $fields = ['jalur','jenis_prestasi','nama_lomba','peminatan',
        'nama_lengkap','nik','jenis_kelamin','tempat_lahir','tanggal_lahir','no_hp_siswa',
        'tinggal_bersama','dukuh_jalan','provinsi','kabupaten','kecamatan','desa','rt','rw',
        'nama_ayah','pendidikan_ayah','pekerjaan_ayah','nama_ibu','pendidikan_ibu','pekerjaan_ibu',
        'alamat_ortu','no_hp_ayah','no_hp_ibu','saudara_kandung',
        'nama_wali','hubungan_wali','pendidikan_wali','pekerjaan_wali','alamat_wali','no_hp_wali',
        'asal_sekolah','alamat_sekolah','nisn','motivasi'];
    foreach ($fields as $f) {
        $old[$f] = isset($_POST[$f]) ? trim((string) $_POST[$f]) : '';
    }
    $old['no_hp_siswa'] = norm_hp($old['no_hp_siswa']);
    $old['no_hp_ayah']  = norm_hp($old['no_hp_ayah']);
    $old['no_hp_ibu']   = norm_hp($old['no_hp_ibu']);
    $old['no_hp_wali']  = norm_hp($old['no_hp_wali']);
    $ortu_sama = isset($_POST['alamat_ortu_sama']) && $_POST['alamat_ortu_sama'] === '1';
    $wali_sama = isset($_POST['alamat_wali_sama']) && $_POST['alamat_wali_sama'] === '1';
    $pakai_wali = in_array($old['tinggal_bersama'], ['Bersama Wali', 'Lainnya'], true);

    // --- 1. Informasi pendaftaran ---
    if (!in_array($old['jalur'], ['Reguler', 'Prestasi', 'Afirmasi'], true)) {
        $errors['jalur'] = 'Jalur pendaftaran wajib dipilih.';
    }
    if ($old['jalur'] === 'Prestasi') {
        if (!in_array($old['jenis_prestasi'], ['Akademik', 'Non Akademik'], true)) {
            $errors['jenis_prestasi'] = 'Jenis prestasi wajib dipilih untuk jalur Prestasi.';
        }
        if ($old['nama_lomba'] === '') {
            $errors['nama_lomba'] = 'Nama lomba/event & tingkat wajib diisi untuk jalur Prestasi.';
        }
    }
    if (!in_array($old['peminatan'], ['MIPA', 'IPS'], true)) {
        $errors['peminatan'] = 'Program peminatan wajib dipilih.';
    }

    // --- 2. Data diri ---
    if ($old['nama_lengkap'] === '') {
        $errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
    }
    if ($old['nik'] === '') {
        $errors['nik'] = 'NIK wajib diisi.';
    } elseif (!preg_match('/^[0-9]{16}$/', $old['nik'])) {
        $errors['nik'] = 'NIK harus tepat 16 digit angka.';
    }
    if (!in_array($old['jenis_kelamin'], ['L', 'P'], true)) {
        $errors['jenis_kelamin'] = 'Jenis kelamin wajib dipilih.';
    }
    if ($old['tempat_lahir'] === '') {
        $errors['tempat_lahir'] = 'Tempat lahir wajib diisi.';
    }
    $tgl_db = false;
    if ($old['tanggal_lahir'] === '') {
        $errors['tanggal_lahir'] = 'Tanggal lahir wajib diisi.';
    } else {
        $tgl_db = parse_tgl_id($old['tanggal_lahir']);
        if ($tgl_db === false || $tgl_db > date('Y-m-d') || (int) substr($tgl_db, 0, 4) < 1995) {
            $errors['tanggal_lahir'] = 'Tanggal lahir tidak valid. Gunakan format HH/BB/TTTT, contoh: 01/01/2010.';
        }
    }
    if (!hp_valid($old['no_hp_siswa'])) {
        $errors['no_hp_siswa'] = 'Nomor HP siswa wajib diisi, 10–15 digit angka (contoh: 081234567890).';
    }

    // --- 3. Alamat siswa ---
    if (!in_array($old['tinggal_bersama'], $tinggal_list, true)) {
        $errors['tinggal_bersama'] = 'Tinggal bersama wajib dipilih.';
    }
    if ($old['dukuh_jalan'] === '') {
        $errors['dukuh_jalan'] = 'Dukuh/jalan wajib diisi.';
    }
    foreach (['provinsi' => 'Provinsi', 'kabupaten' => 'Kabupaten/kota', 'kecamatan' => 'Kecamatan', 'desa' => 'Desa/kelurahan'] as $f => $label) {
        if ($old[$f] === '') {
            $errors[$f] = $label . ' wajib diisi.';
        }
    }
    if ($old['rt'] === '' || !ctype_digit($old['rt'])) {
        $errors['rt'] = 'RT wajib diisi angka.';
    }
    if ($old['rw'] === '' || !ctype_digit($old['rw'])) {
        $errors['rw'] = 'RW wajib diisi angka.';
    }
    $alamat_siswa = alamat_lengkap($old);

    // --- 4. Data orang tua ---
    if ($old['nama_ayah'] === '') {
        $errors['nama_ayah'] = 'Nama ayah wajib diisi.';
    }
    if (!in_array($old['pendidikan_ayah'], $pendidikan_list, true)) {
        $errors['pendidikan_ayah'] = 'Pendidikan terakhir ayah wajib dipilih.';
    }
    if (!in_array($old['pekerjaan_ayah'], $pekerjaan_list, true)) {
        $errors['pekerjaan_ayah'] = 'Pekerjaan ayah wajib dipilih.';
    }
    if ($old['nama_ibu'] === '') {
        $errors['nama_ibu'] = 'Nama ibu wajib diisi.';
    }
    if (!in_array($old['pendidikan_ibu'], $pendidikan_list, true)) {
        $errors['pendidikan_ibu'] = 'Pendidikan terakhir ibu wajib dipilih.';
    }
    if (!in_array($old['pekerjaan_ibu'], $pekerjaan_list, true)) {
        $errors['pekerjaan_ibu'] = 'Pekerjaan ibu wajib dipilih.';
    }
    if ($ortu_sama) {
        $old['alamat_ortu'] = $alamat_siswa;
    } elseif ($old['alamat_ortu'] === '') {
        $errors['alamat_ortu'] = 'Alamat orang tua wajib diisi.';
    }
    if ($old['no_hp_ayah'] === '' && $old['no_hp_ibu'] === '') {
        $errors['no_hp_ayah'] = 'Nomor HP ayah atau ibu wajib diisi salah satu.';
        $errors['no_hp_ibu'] = 'Nomor HP ayah atau ibu wajib diisi salah satu.';
    } else {
        if ($old['no_hp_ayah'] !== '' && !hp_valid($old['no_hp_ayah'])) {
            $errors['no_hp_ayah'] = 'Nomor HP ayah harus 10–15 digit angka.';
        }
        if ($old['no_hp_ibu'] !== '' && !hp_valid($old['no_hp_ibu'])) {
            $errors['no_hp_ibu'] = 'Nomor HP ibu harus 10–15 digit angka.';
        }
    }
    if (!in_array($old['saudara_kandung'], ['Punya', 'Tidak Punya'], true)) {
        $errors['saudara_kandung'] = 'Jawaban saudara kandung wajib dipilih.';
    }

    // --- 5. Data wali (hanya bila tinggal bersama wali / lainnya) ---
    if ($pakai_wali) {
        if ($old['nama_wali'] === '') {
            $errors['nama_wali'] = 'Nama wali wajib diisi.';
        }
        if (!in_array($old['pendidikan_wali'], $pendidikan_list, true)) {
            $errors['pendidikan_wali'] = 'Pendidikan terakhir wali wajib dipilih.';
        }
        if ($old['pekerjaan_wali'] !== '' && !in_array($old['pekerjaan_wali'], $pekerjaan_list, true)) {
            $errors['pekerjaan_wali'] = 'Pekerjaan wali tidak valid.';
        }
        if ($wali_sama) {
            $old['alamat_wali'] = $alamat_siswa;
        }
        if ($old['no_hp_wali'] !== '' && !hp_valid($old['no_hp_wali'])) {
            $errors['no_hp_wali'] = 'Nomor HP wali harus 10–15 digit angka.';
        }
    }

    // --- 6. Data sekolah asal ---
    if ($old['asal_sekolah'] === '') {
        $errors['asal_sekolah'] = 'Nama SMP/MTs asal wajib diisi.';
    }
    if ($old['alamat_sekolah'] === '') {
        $errors['alamat_sekolah'] = 'Alamat sekolah asal wajib diisi.';
    }
    if ($old['nisn'] !== '' && !preg_match('/^[0-9]{10}$/', $old['nisn'])) {
        $errors['nisn'] = 'NISN harus 10 digit angka (kosongkan bila tidak ada).';
    }
    if ($old['motivasi'] === '') {
        $errors['motivasi'] = 'Motivasi mendaftar wajib diisi.';
    }

    // --- Cek NIK unik ---
    if (!isset($errors['nik'])) {
        try {
            $cek = db()->prepare('SELECT COUNT(*) FROM pendaftar WHERE nik = :nik');
            $cek->execute([':nik' => $old['nik']]);
            if ((int) $cek->fetchColumn() > 0) {
                $errors['nik'] = 'NIK ini sudah terdaftar. Bila Anda sudah mendaftar sebelumnya, hubungi panitia PPDB.';
            }
        } catch (PDOException $ex) {
            $errors['_db'] = 'Tidak dapat terhubung ke database. Periksa config.php.';
        }
    }

    // --- Simpan ---
    if (empty($errors)) {
        $pdo = null;
        $terkunci = false;
        try {
            $pdo = db();
            // Nomor dibedakan per gelombang: PPDB-2027-G1-0001 / PPDB-2027-G2-0001.
            // Gelombang dilihat dari tanggal daftar (CURDATE, sama dengan
            // created_at) vs tanggal selesai Gelombang I di Pengaturan.
            $hari_ini = (string) $pdo->query('SELECT CURDATE()')->fetchColumn();
            $g1_selesai = setting('gelombang1_selesai', '');
            $gel = ($g1_selesai === '' || $hari_ini <= $g1_selesai) ? 'G1' : 'G2';
            // Kunci penomoran agar dua pendaftaran bersamaan tidak berebut
            // nomor yang sama. Kunci dilepas di blok finally di bawah.
            $lock = $pdo->query("SELECT GET_LOCK('ppdb_nomor', 10)")->fetchColumn();
            if ((int) $lock !== 1) {
                throw new RuntimeException('Gagal mengambil kunci penomoran.');
            }
            $terkunci = true;
            $pdo->beginTransaction();
            // Nomor urut = nomor terbesar yang ada di gelombang ini + 1.
            // Celah di tengah (nomor yang dihapus admin) TIDAK diisi ulang;
            // hanya bila nomor terakhir yang dihapus, pendaftar berikutnya
            // mengisi nomor terakhir itu. Data kosong mulai dari 0001.
            $mx = $pdo->prepare(
                "SELECT MAX(CAST(SUBSTRING_INDEX(no_pendaftaran, '-', -1) AS UNSIGNED))
                 FROM pendaftar WHERE no_pendaftaran LIKE :prefix"
            );
            $mx->execute([':prefix' => 'PPDB-' . PPDB_TAHUN . '-' . $gel . '-%']);
            $maks = $mx->fetchColumn();
            $urut = ($maks === false || $maks === null) ? 1 : ((int) $maks + 1);
            $no = 'PPDB-' . PPDB_TAHUN . '-' . $gel . '-' . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare(
                'INSERT INTO pendaftar
                 (no_pendaftaran, jalur, jenis_prestasi, nama_lomba, peminatan,
                  nama_lengkap, nik, jenis_kelamin, tempat_lahir, tanggal_lahir, no_hp_siswa,
                  tinggal_bersama, dukuh_jalan, provinsi, kabupaten, kecamatan, desa, rt, rw, alamat_lengkap,
                  nama_ayah, pendidikan_ayah, pekerjaan_ayah, nama_ibu, pendidikan_ibu, pekerjaan_ibu,
                  alamat_ortu, no_hp_ayah, no_hp_ibu, saudara_kandung,
                  nama_wali, hubungan_wali, pendidikan_wali, pekerjaan_wali, alamat_wali, no_hp_wali,
                  asal_sekolah, alamat_sekolah, nisn, motivasi)
                 VALUES
                 (:no_pendaftaran, :jalur, :jenis_prestasi, :nama_lomba, :peminatan,
                  :nama_lengkap, :nik, :jenis_kelamin, :tempat_lahir, :tanggal_lahir, :no_hp_siswa,
                  :tinggal_bersama, :dukuh_jalan, :provinsi, :kabupaten, :kecamatan, :desa, :rt, :rw, :alamat_lengkap,
                  :nama_ayah, :pendidikan_ayah, :pekerjaan_ayah, :nama_ibu, :pendidikan_ibu, :pekerjaan_ibu,
                  :alamat_ortu, :no_hp_ayah, :no_hp_ibu, :saudara_kandung,
                  :nama_wali, :hubungan_wali, :pendidikan_wali, :pekerjaan_wali, :alamat_wali, :no_hp_wali,
                  :asal_sekolah, :alamat_sekolah, :nisn, :motivasi)'
            );
            $stmt->execute([
                ':no_pendaftaran'  => $no,
                ':jalur'           => $old['jalur'],
                ':jenis_prestasi'  => $old['jalur'] === 'Prestasi' ? $old['jenis_prestasi'] : null,
                ':nama_lomba'      => $old['jalur'] === 'Prestasi' ? $old['nama_lomba'] : null,
                ':peminatan'       => $old['peminatan'],
                ':nama_lengkap'    => $old['nama_lengkap'],
                ':nik'             => $old['nik'],
                ':jenis_kelamin'   => $old['jenis_kelamin'],
                ':tempat_lahir'    => $old['tempat_lahir'],
                ':tanggal_lahir'   => $tgl_db,
                ':no_hp_siswa'     => $old['no_hp_siswa'],
                ':tinggal_bersama' => $old['tinggal_bersama'],
                ':dukuh_jalan'     => $old['dukuh_jalan'],
                ':provinsi'        => $old['provinsi'],
                ':kabupaten'       => $old['kabupaten'],
                ':kecamatan'       => $old['kecamatan'],
                ':desa'            => $old['desa'],
                ':rt'              => $old['rt'],
                ':rw'              => $old['rw'],
                ':alamat_lengkap'  => $alamat_siswa,
                ':nama_ayah'       => $old['nama_ayah'],
                ':pendidikan_ayah' => $old['pendidikan_ayah'],
                ':pekerjaan_ayah'  => $old['pekerjaan_ayah'],
                ':nama_ibu'        => $old['nama_ibu'],
                ':pendidikan_ibu'  => $old['pendidikan_ibu'],
                ':pekerjaan_ibu'   => $old['pekerjaan_ibu'],
                ':alamat_ortu'     => $old['alamat_ortu'],
                ':no_hp_ayah'      => $old['no_hp_ayah'] !== '' ? $old['no_hp_ayah'] : null,
                ':no_hp_ibu'       => $old['no_hp_ibu'] !== '' ? $old['no_hp_ibu'] : null,
                ':saudara_kandung' => $old['saudara_kandung'],
                ':nama_wali'       => $pakai_wali && $old['nama_wali'] !== '' ? $old['nama_wali'] : null,
                ':hubungan_wali'   => $pakai_wali && $old['hubungan_wali'] !== '' ? $old['hubungan_wali'] : null,
                ':pendidikan_wali' => $pakai_wali ? $old['pendidikan_wali'] : null,
                ':pekerjaan_wali'  => $pakai_wali && $old['pekerjaan_wali'] !== '' ? $old['pekerjaan_wali'] : null,
                ':alamat_wali'     => $pakai_wali ? $old['alamat_wali'] : null,
                ':no_hp_wali'      => $pakai_wali && $old['no_hp_wali'] !== '' ? $old['no_hp_wali'] : null,
                ':asal_sekolah'    => $old['asal_sekolah'],
                ':alamat_sekolah'  => $old['alamat_sekolah'],
                ':nisn'            => $old['nisn'] !== '' ? $old['nisn'] : null,
                ':motivasi'        => $old['motivasi'],
            ]);
            $pdo->commit();
            rate_limit_record('daftar', client_ip());
            log_admin('Pendaftar Baru', $no . ' — ' . $old['nama_lengkap'] . ' (' . $old['jalur'] . ' / ' . $old['peminatan'] . ').');
            $success = [
                'no'        => $no,
                'nama'      => $old['nama_lengkap'],
                'peminatan' => $old['peminatan'],
                'jalur'     => $old['jalur'],
            ];
            // Token unduh bukti (sesi): hanya browser ini, hanya nomor ini, 1 jam.
            $_SESSION['bukti_no'] = $no;
            $_SESSION['bukti_token'] = bin2hex(random_bytes(16));
            $_SESSION['bukti_exp'] = time() + 3600;
            $success['token'] = $_SESSION['bukti_token'];
        } catch (PDOException $ex) {
            if ($pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($ex->getCode() === '23000') {
                // Bentrok unik bisa karena NIK, bisa juga karena nomor
                // pendaftaran. Pesan "NIK sudah terdaftar" hanya bila
                // NIK itu memang sudah ada di database.
                $nikAda = false;
                try {
                    $cek = db()->prepare('SELECT COUNT(*) FROM pendaftar WHERE nik = :nik');
                    $cek->execute([':nik' => $old['nik']]);
                    $nikAda = (int) $cek->fetchColumn() > 0;
                } catch (Throwable $ex2) {
                    $nikAda = false;
                }
                if ($nikAda) {
                    $errors['nik'] = 'NIK ini sudah terdaftar. Bila Anda sudah mendaftar sebelumnya, hubungi panitia PPDB.';
                } else {
                    $errors['_db'] = 'Pendaftaran gagal disimpan. Silakan coba lagi atau hubungi panitia.';
                }
            } else {
                $errors['_db'] = 'Pendaftaran gagal disimpan. Silakan coba lagi atau hubungi panitia.';
            }
        } catch (Throwable $ex) {
            if ($pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['_db'] = 'Pendaftaran gagal disimpan. Silakan coba lagi atau hubungi panitia.';
        } finally {
            if ($terkunci && $pdo !== null) {
                try {
                    $pdo->query("SELECT RELEASE_LOCK('ppdb_nomor')");
                } catch (Throwable $ex) {
                    // Kunci juga lepas sendiri saat koneksi ditutup.
                }
            }
        }
    }
}

/** Helper: nilai lama untuk sticky form. */
function old($k): string
{
    global $old;
    return isset($old[$k]) ? e($old[$k]) : '';
}
/** Helper: pesan error per field. */
function err($k): string
{
    global $errors;
    return isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : '';
}
/** Helper: class invalid untuk field. */
function inv($k): string
{
    global $errors;
    return isset($errors[$k]) ? ' invalid' : '';
}
/** Helper: selected untuk <option>. */
function sel($k, $v): string
{
    global $old;
    return (isset($old[$k]) && $old[$k] === $v) ? ' selected' : '';
}
/** Helper: checked untuk radio/checkbox. */
function chk($k, $v): string
{
    global $old;
    return (isset($old[$k]) && $old[$k] === $v) ? ' checked' : '';
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Formulir Pendaftaran — PPDB MA Subhanah Subah</title>
<meta name="description" content="Formulir pendaftaran peserta didik baru MA Subhanah Subah, Subah, Batang.">
<link rel="stylesheet" href="assets/tailwind.css?v=20261206f">
<link rel="stylesheet" href="assets/fontawesome/css/all.min.css?v=20261206d">
</head>
<body>

<header class="sticky top-0 z-50 border-b border-line/70 bg-white/85 shadow-[0_8px_28px_-12px_rgba(12,43,51,0.22)] backdrop-blur-xl">
  <div class="mx-auto flex w-full max-w-[1080px] items-center justify-between gap-3 px-4 py-3">
    <a class="flex items-center gap-2.5" href="index.php">
      <span class="flex h-[42px] w-[42px] items-center justify-center rounded-xl bg-gradient-to-br from-brand-2 to-sky text-xl font-extrabold text-white shadow-brand">S</span>
      <span class="text-[17px] font-bold leading-tight text-ink"><?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?><small class="block text-[12px] font-normal text-muted">PPDB Tahun Ajaran <?php echo e(setting('tahun_ajaran', '2027/2028')); ?></small></span>
    </a>
    <nav class="flex items-center gap-5 text-[15px] font-medium">
      <a class="hidden text-ink/80 transition hover:text-brand md:inline" href="index.php">Beranda</a>
      <a class="hidden text-ink/80 transition hover:text-brand md:inline" href="index.php#alur">Alur</a>
      <a class="hidden text-ink/80 transition hover:text-brand md:inline" href="index.php#kontak">Kontak</a>
    </nav>
  </div>
</header>

<main class="py-11">
  <div class="mx-auto w-full max-w-[1080px] px-4">

<?php if ($success !== null): ?>
    <div class="card mx-auto max-w-[780px]">
      <div class="alert alert-success">Pendaftaran berhasil disimpan. Terima kasih!</div>
      <div class="mb-4 text-center text-[56px] leading-none text-brand"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></div>
      <h2 class="sec-h2 text-center">Nomor Pendaftaran Anda</h2>
      <div class="reg-number"><?php echo e($success['no']); ?></div>
      <p class="text-center">
        <strong><?php echo e($success['nama']); ?></strong><br>
        Peminatan: <?php echo e($success['peminatan']); ?> &middot;
        Jalur: <?php echo e($success['jalur']); ?>
      </p>
      <p class="mt-3"><strong>Simpan nomor pendaftaran ini.</strong> Nomor tersebut dipakai
        untuk mengecek status pendaftaran ke panitia PPDB.</p>
      <p class="mt-4 text-center">
        <a class="btn" href="unduh-bukti.php?no=<?php echo urlencode($success['no']); ?>&amp;t=<?php echo e($success['token']); ?>"><i class="fa-solid fa-download" aria-hidden="true"></i> Unduh Bukti Pendaftaran (PDF)</a>
        <a class="btn btn-outline" href="index.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Beranda</a>
      </p>
    </div>

<?php else: ?>
    <div class="mx-auto max-w-[780px]">
      <h2 class="sec-h2">Formulir Pendaftaran</h2>
      <p class="sec-sub">Penerimaan Peserta Didik Baru <?php echo e(setting('nama_madrasah', 'MA Subhanah Subah')); ?>, Tahun Ajaran <?php echo e(setting('tahun_ajaran', '2027/2028')); ?>.
        Tanda <span class="req">*</span> wajib diisi.</p>

      <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <strong>Mohon periksa kembali isian Anda:</strong>
        <ul>
          <?php foreach ($errors as $msg): ?>
          <li><?php echo e($msg); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <ol class="steps" id="step-indicator">
        <li data-step="1" class="active"><span class="s-num">1</span><span class="s-label hidden sm:inline">Pendaftaran</span></li>
        <li data-step="2"><span class="s-num">2</span><span class="s-label hidden sm:inline">Data Diri</span></li>
        <li data-step="3"><span class="s-num">3</span><span class="s-label hidden sm:inline">Alamat</span></li>
        <li data-step="4"><span class="s-num">4</span><span class="s-label hidden sm:inline">Orang Tua</span></li>
        <li data-step="5" id="ind-wali"><span class="s-num">5</span><span class="s-label hidden sm:inline">Wali</span></li>
        <li data-step="6"><span class="s-num">6</span><span class="s-label hidden sm:inline">Sekolah Asal</span></li>
        <li data-step="7"><span class="s-num">7</span><span class="s-label hidden sm:inline">Konfirmasi</span></li>
      </ol>

      <form method="post" action="daftar.php" id="form-ppdb" novalidate>
        <?php echo csrf_field(); ?>
        <!-- Honeypot anti-spam: field jebakan, tidak terlihat manusia.
             Bila terisi, pendaftaran ditolak. Jangan dihapus. -->
        <div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
          <label for="alamat_web">Alamat Website</label>
          <input type="text" id="alamat_web" name="alamat_web" tabindex="-1" autocomplete="off">
        </div>

        <!-- LANGKAH 1: INFORMASI PENDAFTARAN -->
        <fieldset class="form-step active" data-step="1">
          <legend>Langkah 1 — Informasi Pendaftaran</legend>
          <div class="field<?php echo inv('jalur'); ?>">
            <label for="jalur">Jalur Pendaftaran <span class="req">*</span></label>
            <select id="jalur" name="jalur" required>
              <option value="">-- Pilih --</option>
              <option value="Reguler"<?php echo sel('jalur', 'Reguler'); ?>>Reguler</option>
              <option value="Prestasi"<?php echo sel('jalur', 'Prestasi'); ?>>Prestasi</option>
              <option value="Afirmasi"<?php echo sel('jalur', 'Afirmasi'); ?>>Afirmasi</option>
            </select>
            <?php echo err('jalur'); ?>
          </div>
          <div id="wrap-prestasi" style="display:<?php echo (isset($old['jalur']) && $old['jalur'] === 'Prestasi') ? 'block' : 'none'; ?>;">
            <div class="field<?php echo inv('jenis_prestasi'); ?>">
              <label for="jenis_prestasi">Jenis Prestasi <span class="req">*</span></label>
              <select id="jenis_prestasi" name="jenis_prestasi">
                <option value="">-- Pilih --</option>
                <option value="Akademik"<?php echo sel('jenis_prestasi', 'Akademik'); ?>>Akademik</option>
                <option value="Non Akademik"<?php echo sel('jenis_prestasi', 'Non Akademik'); ?>>Non Akademik</option>
              </select>
              <?php echo err('jenis_prestasi'); ?>
            </div>
            <div class="field<?php echo inv('nama_lomba'); ?>">
              <label for="nama_lomba">Nama Lomba/Event &amp; Tingkat <span class="req">*</span></label>
              <input type="text" id="nama_lomba" name="nama_lomba" maxlength="150" class="input" value="<?php echo old('nama_lomba'); ?>" placeholder="Contoh: Olimpiade Matematika — Tingkat Kabupaten">
              <?php echo err('nama_lomba'); ?>
            </div>
          </div>
          <div class="field<?php echo inv('peminatan'); ?>">
            <label for="peminatan">Program Peminatan <span class="req">*</span></label>
            <select id="peminatan" name="peminatan" required>
              <option value="">-- Pilih --</option>
              <option value="MIPA"<?php echo sel('peminatan', 'MIPA'); ?>>MIPA</option>
              <option value="IPS"<?php echo sel('peminatan', 'IPS'); ?>>IPS</option>
            </select>
            <?php echo err('peminatan'); ?>
          </div>
        </fieldset>

        <!-- LANGKAH 2: DATA DIRI -->
        <fieldset class="form-step" data-step="2">
          <legend>Langkah 2 — Data Diri Siswa</legend>
          <div class="field<?php echo inv('nama_lengkap'); ?>">
            <label for="nama_lengkap">Nama Lengkap sesuai Ijazah <span class="req">*</span></label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="100" required class="input" value="<?php echo old('nama_lengkap'); ?>">
            <?php echo err('nama_lengkap'); ?>
          </div>
          <div class="field<?php echo inv('nik'); ?>">
            <label for="nik">NIK <span class="req">*</span></label>
            <input type="text" id="nik" name="nik" maxlength="16" inputmode="numeric" required class="input" value="<?php echo old('nik'); ?>" placeholder="16 digit angka sesuai KK">
            <div class="hint" id="nik-hint">NIK harus tepat 16 digit angka dan belum pernah terdaftar.</div>
            <?php echo err('nik'); ?>
          </div>
          <div class="field-row">
            <div class="field<?php echo inv('jenis_kelamin'); ?>">
              <label for="jenis_kelamin">Jenis Kelamin <span class="req">*</span></label>
              <select id="jenis_kelamin" name="jenis_kelamin" required>
                <option value="L"<?php echo (!isset($old['jenis_kelamin']) || $old['jenis_kelamin'] === 'L') ? ' selected' : ''; ?>>Laki-laki</option>
                <option value="P"<?php echo sel('jenis_kelamin', 'P'); ?>>Perempuan</option>
              </select>
              <?php echo err('jenis_kelamin'); ?>
            </div>
            <div class="field<?php echo inv('tempat_lahir'); ?>">
              <label for="tempat_lahir">Tempat Lahir <span class="req">*</span></label>
              <input type="text" id="tempat_lahir" name="tempat_lahir" maxlength="60" required class="input" value="<?php echo old('tempat_lahir'); ?>">
              <?php echo err('tempat_lahir'); ?>
            </div>
          </div>
          <div class="field-row">
            <div class="field<?php echo inv('tanggal_lahir'); ?>">
              <label for="tanggal_lahir">Tanggal Lahir <span class="req">*</span></label>
              <input type="text" id="tanggal_lahir" name="tanggal_lahir" maxlength="10" inputmode="numeric" required class="input" value="<?php echo old('tanggal_lahir'); ?>" placeholder="HH/BB/TTTT — contoh: 01/01/2010">
              <div class="hint">Ketik angka saja, garis miring (/) terisi otomatis. Contoh: 01/01/2010.</div>
              <?php echo err('tanggal_lahir'); ?>
            </div>
            <div class="field">
              <label for="ttl_otomatis">Tempat, Tanggal Lahir</label>
              <input type="text" id="ttl_otomatis" readonly class="input" value="">
              <div class="hint">Terisi otomatis dari tempat &amp; tanggal lahir.</div>
            </div>
          </div>
          <div class="field<?php echo inv('no_hp_siswa'); ?>">
            <label for="no_hp_siswa">Nomor HP Siswa <span class="req">*</span></label>
            <input type="tel" id="no_hp_siswa" name="no_hp_siswa" maxlength="15" inputmode="tel" required class="input" value="<?php echo old('no_hp_siswa'); ?>" placeholder="Contoh: 081234567890">
            <?php echo err('no_hp_siswa'); ?>
          </div>
        </fieldset>

        <!-- LANGKAH 3: ALAMAT -->
        <fieldset class="form-step" data-step="3">
          <legend>Langkah 3 — Alamat Siswa</legend>
          <div class="field<?php echo inv('tinggal_bersama'); ?>">
            <label for="tinggal_bersama">Tinggal Bersama <span class="req">*</span></label>
            <select id="tinggal_bersama" name="tinggal_bersama" required>
              <?php foreach ($tinggal_list as $t): ?>
              <option value="<?php echo e($t); ?>"<?php echo (!isset($old['tinggal_bersama']) && $t === 'Bersama Orang tua') || sel('tinggal_bersama', $t) ? ' selected' : ''; ?>><?php echo e($t); ?></option>
              <?php endforeach; ?>
            </select>
            <?php echo err('tinggal_bersama'); ?>
          </div>
          <div class="field<?php echo inv('dukuh_jalan'); ?>">
            <label for="dukuh_jalan">Dukuh/Jalan <span class="req">*</span></label>
            <input type="text" id="dukuh_jalan" name="dukuh_jalan" maxlength="150" required class="input" value="<?php echo old('dukuh_jalan'); ?>" placeholder="Contoh: Dukuh Kauman / Jl. Delima No. 1">
            <?php echo err('dukuh_jalan'); ?>
          </div>
          <div class="field<?php echo inv('provinsi'); ?>">
            <label for="provinsi">Provinsi <span class="req">*</span></label>
            <input type="text" id="provinsi" name="provinsi" required class="input" value="<?php echo old('provinsi'); ?>" placeholder="Ketik untuk mencari provinsi…" autocomplete="off">
            <div class="combo-list" id="list-provinsi" role="listbox" hidden></div>
            <?php echo err('provinsi'); ?>
          </div>
          <div class="field<?php echo inv('kabupaten'); ?>">
            <label for="kabupaten">Kabupaten/Kota <span class="req">*</span></label>
            <input type="text" id="kabupaten" name="kabupaten" required class="input" value="<?php echo old('kabupaten'); ?>" placeholder="Pilih provinsi dulu…" autocomplete="off">
            <div class="combo-list" id="list-kabupaten" role="listbox" hidden></div>
            <?php echo err('kabupaten'); ?>
          </div>
          <div class="field<?php echo inv('kecamatan'); ?>">
            <label for="kecamatan">Kecamatan <span class="req">*</span></label>
            <input type="text" id="kecamatan" name="kecamatan" required class="input" value="<?php echo old('kecamatan'); ?>" placeholder="Pilih kabupaten/kota dulu…" autocomplete="off">
            <div class="combo-list" id="list-kecamatan" role="listbox" hidden></div>
            <?php echo err('kecamatan'); ?>
          </div>
          <div class="field<?php echo inv('desa'); ?>">
            <label for="desa">Desa/Kelurahan <span class="req">*</span></label>
            <input type="text" id="desa" name="desa" required class="input" value="<?php echo old('desa'); ?>" placeholder="Pilih kecamatan dulu… (boleh ketik nama baru bila tidak ada di daftar)" autocomplete="off">
            <div class="combo-list" id="list-desa" role="listbox" hidden></div>
            <?php echo err('desa'); ?>
          </div>
          <div class="field-row">
            <div class="field<?php echo inv('rt'); ?>">
              <label for="rt">RT <span class="req">*</span></label>
              <input type="text" id="rt" name="rt" maxlength="5" inputmode="numeric" required class="input" value="<?php echo old('rt'); ?>" placeholder="Contoh: 001">
              <?php echo err('rt'); ?>
            </div>
            <div class="field<?php echo inv('rw'); ?>">
              <label for="rw">RW <span class="req">*</span></label>
              <input type="text" id="rw" name="rw" maxlength="5" inputmode="numeric" required class="input" value="<?php echo old('rw'); ?>" placeholder="Contoh: 002">
              <?php echo err('rw'); ?>
            </div>
          </div>
          <div class="field">
            <label for="alamat_lengkap_otomatis">Alamat Lengkap</label>
            <input type="text" id="alamat_lengkap_otomatis" readonly class="input" value="">
            <div class="hint">Terisi otomatis dari dukuh/jalan, desa, kecamatan, kabupaten, provinsi, RT/RW.</div>
          </div>
        </fieldset>

        <!-- LANGKAH 4: DATA ORANG TUA -->
        <fieldset class="form-step" data-step="4">
          <legend>Langkah 4 — Data Orang Tua</legend>
          <div class="field-row">
            <div class="field<?php echo inv('nama_ayah'); ?>">
              <label for="nama_ayah">Nama Ayah <span class="req">*</span></label>
              <input type="text" id="nama_ayah" name="nama_ayah" maxlength="100" required class="input" value="<?php echo old('nama_ayah'); ?>">
              <?php echo err('nama_ayah'); ?>
            </div>
            <div class="field<?php echo inv('pendidikan_ayah'); ?>">
              <label for="pendidikan_ayah">Pendidikan Terakhir Ayah <span class="req">*</span></label>
              <select id="pendidikan_ayah" name="pendidikan_ayah" required>
                <option value="">-- Pilih --</option>
                <?php foreach ($pendidikan_list as $p): ?>
                <option value="<?php echo e($p); ?>"<?php echo sel('pendidikan_ayah', $p); ?>><?php echo e($p); ?></option>
                <?php endforeach; ?>
              </select>
              <?php echo err('pendidikan_ayah'); ?>
            </div>
          </div>
          <div class="field<?php echo inv('pekerjaan_ayah'); ?>">
            <label for="pekerjaan_ayah">Pekerjaan Ayah <span class="req">*</span></label>
            <select id="pekerjaan_ayah" name="pekerjaan_ayah" required>
              <option value="">-- Pilih --</option>
              <?php foreach ($pekerjaan_list as $p): ?>
              <option value="<?php echo e($p); ?>"<?php echo sel('pekerjaan_ayah', $p); ?>><?php echo e($p); ?></option>
              <?php endforeach; ?>
            </select>
            <?php echo err('pekerjaan_ayah'); ?>
          </div>
          <div class="field-row">
            <div class="field<?php echo inv('nama_ibu'); ?>">
              <label for="nama_ibu">Nama Ibu <span class="req">*</span></label>
              <input type="text" id="nama_ibu" name="nama_ibu" maxlength="100" required class="input" value="<?php echo old('nama_ibu'); ?>">
              <?php echo err('nama_ibu'); ?>
            </div>
            <div class="field<?php echo inv('pendidikan_ibu'); ?>">
              <label for="pendidikan_ibu">Pendidikan Terakhir Ibu <span class="req">*</span></label>
              <select id="pendidikan_ibu" name="pendidikan_ibu" required>
                <option value="">-- Pilih --</option>
                <?php foreach ($pendidikan_list as $p): ?>
                <option value="<?php echo e($p); ?>"<?php echo sel('pendidikan_ibu', $p); ?>><?php echo e($p); ?></option>
                <?php endforeach; ?>
              </select>
              <?php echo err('pendidikan_ibu'); ?>
            </div>
          </div>
          <div class="field<?php echo inv('pekerjaan_ibu'); ?>">
            <label for="pekerjaan_ibu">Pekerjaan Ibu <span class="req">*</span></label>
            <select id="pekerjaan_ibu" name="pekerjaan_ibu" required>
              <option value="">-- Pilih --</option>
              <?php foreach ($pekerjaan_list as $p): ?>
              <option value="<?php echo e($p); ?>"<?php echo sel('pekerjaan_ibu', $p); ?>><?php echo e($p); ?></option>
              <?php endforeach; ?>
            </select>
            <?php echo err('pekerjaan_ibu'); ?>
          </div>
          <div class="field<?php echo inv('alamat_ortu'); ?>">
            <label for="alamat_ortu">Alamat Orang Tua <span class="req">*</span></label>
            <textarea id="alamat_ortu" name="alamat_ortu" rows="3" required class="input"><?php echo old('alamat_ortu'); ?></textarea>
            <?php echo err('alamat_ortu'); ?>
          </div>
          <div class="field">
            <label class="checkbox">
              <input type="checkbox" id="alamat_ortu_sama" name="alamat_ortu_sama" value="1"<?php echo (!isset($_POST['alamat_ortu_sama']) || $_POST['alamat_ortu_sama'] === '1') ? ' checked' : ''; ?>>
              <span>Alamat Orang Tua sama dengan alamat siswa</span>
            </label>
          </div>
          <div class="field-row">
            <div class="field<?php echo inv('no_hp_ayah'); ?>">
              <label for="no_hp_ayah">Nomor HP Ayah</label>
              <input type="tel" id="no_hp_ayah" name="no_hp_ayah" maxlength="15" inputmode="tel" class="input" value="<?php echo old('no_hp_ayah'); ?>" placeholder="Contoh: 081234567890">
              <?php echo err('no_hp_ayah'); ?>
            </div>
            <div class="field<?php echo inv('no_hp_ibu'); ?>">
              <label for="no_hp_ibu">Nomor HP Ibu</label>
              <input type="tel" id="no_hp_ibu" name="no_hp_ibu" maxlength="15" inputmode="tel" class="input" value="<?php echo old('no_hp_ibu'); ?>" placeholder="Contoh: 081234567890">
              <?php echo err('no_hp_ibu'); ?>
            </div>
          </div>
          <div class="hint">Nomor HP ayah atau ibu wajib diisi salah satu (10–15 digit angka).</div>
          <div class="field<?php echo inv('saudara_kandung'); ?>">
            <label>Punya saudara kandung di MA Subhanah Subah? <span class="req">*</span></label>
            <label class="checkbox"><input type="radio" name="saudara_kandung" value="Punya"<?php echo chk('saudara_kandung', 'Punya'); ?>> <span>Punya</span></label>
            <label class="checkbox"><input type="radio" name="saudara_kandung" value="Tidak Punya"<?php echo (!isset($old['saudara_kandung']) || $old['saudara_kandung'] === 'Tidak Punya') ? ' checked' : ''; ?>> <span>Tidak Punya</span></label>
            <?php echo err('saudara_kandung'); ?>
          </div>
        </fieldset>

        <!-- LANGKAH 5: DATA WALI (hanya bila tinggal bersama wali / lainnya) -->
        <fieldset class="form-step" data-step="5" id="step-wali">
          <legend>Langkah 5 — Data Wali</legend>
          <p class="mb-3 text-sm text-muted">Bagian ini muncul karena pilihan "Tinggal Bersama" adalah Bersama Wali / Lainnya.</p>
          <div class="field-row">
            <div class="field<?php echo inv('nama_wali'); ?>">
              <label for="nama_wali">Nama Wali <span class="req">*</span></label>
              <input type="text" id="nama_wali" name="nama_wali" maxlength="100" class="input" value="<?php echo old('nama_wali'); ?>">
              <?php echo err('nama_wali'); ?>
            </div>
            <div class="field">
              <label for="hubungan_wali">Hubungan dengan Wali</label>
              <input type="text" id="hubungan_wali" name="hubungan_wali" maxlength="60" class="input" value="<?php echo old('hubungan_wali'); ?>" placeholder="Contoh: Paman, Kakek">
            </div>
          </div>
          <div class="field-row">
            <div class="field<?php echo inv('pendidikan_wali'); ?>">
              <label for="pendidikan_wali">Pendidikan Terakhir Wali <span class="req">*</span></label>
              <select id="pendidikan_wali" name="pendidikan_wali">
                <option value="">-- Pilih --</option>
                <?php foreach ($pendidikan_list as $p): ?>
                <option value="<?php echo e($p); ?>"<?php echo sel('pendidikan_wali', $p); ?>><?php echo e($p); ?></option>
                <?php endforeach; ?>
              </select>
              <?php echo err('pendidikan_wali'); ?>
            </div>
            <div class="field<?php echo inv('pekerjaan_wali'); ?>">
              <label for="pekerjaan_wali">Pekerjaan Wali</label>
              <select id="pekerjaan_wali" name="pekerjaan_wali">
                <option value="">-- Pilih --</option>
                <?php foreach ($pekerjaan_list as $p): ?>
                <option value="<?php echo e($p); ?>"<?php echo sel('pekerjaan_wali', $p); ?>><?php echo e($p); ?></option>
                <?php endforeach; ?>
              </select>
              <?php echo err('pekerjaan_wali'); ?>
            </div>
          </div>
          <div class="field">
            <label for="alamat_wali">Alamat Wali</label>
            <textarea id="alamat_wali" name="alamat_wali" rows="3" class="input"><?php echo old('alamat_wali'); ?></textarea>
          </div>
          <div class="field">
            <label class="checkbox">
              <input type="checkbox" id="alamat_wali_sama" name="alamat_wali_sama" value="1"<?php echo (!isset($_POST['alamat_wali_sama']) || $_POST['alamat_wali_sama'] === '1') ? ' checked' : ''; ?>>
              <span>Alamat Wali sama dengan alamat siswa</span>
            </label>
          </div>
          <div class="field<?php echo inv('no_hp_wali'); ?>">
            <label for="no_hp_wali">Nomor HP Wali</label>
            <input type="tel" id="no_hp_wali" name="no_hp_wali" maxlength="15" inputmode="tel" class="input" value="<?php echo old('no_hp_wali'); ?>" placeholder="Contoh: 081234567890">
            <?php echo err('no_hp_wali'); ?>
          </div>
        </fieldset>

        <!-- LANGKAH 6: DATA SEKOLAH ASAL -->
        <fieldset class="form-step" data-step="6">
          <legend>Langkah 6 — Data Sekolah Asal</legend>
          <div class="field<?php echo inv('asal_sekolah'); ?>">
            <label for="asal_sekolah">Nama SMP/MTs Asal <span class="req">*</span></label>
            <input type="text" id="asal_sekolah" name="asal_sekolah" maxlength="150" required class="input" value="<?php echo old('asal_sekolah'); ?>" placeholder="Ketik nama SMP/MTs asal..." autocomplete="off">
            <?php echo err('asal_sekolah'); ?>
          </div>
          <div class="field<?php echo inv('alamat_sekolah'); ?>">
            <label for="alamat_sekolah">Alamat Sekolah Asal <span class="req">*</span></label>
            <textarea id="alamat_sekolah" name="alamat_sekolah" rows="3" required class="input"><?php echo old('alamat_sekolah'); ?></textarea>
            <?php echo err('alamat_sekolah'); ?>
          </div>
          <div class="field<?php echo inv('nisn'); ?>">
            <label for="nisn">NISN</label>
            <input type="text" id="nisn" name="nisn" maxlength="10" inputmode="numeric" class="input" value="<?php echo old('nisn'); ?>">
            <div class="hint">10 digit angka. Kosongkan bila tidak ada.</div>
            <?php echo err('nisn'); ?>
          </div>
          <div class="field<?php echo inv('motivasi'); ?>">
            <label for="motivasi">Motivasi Mendaftar <span class="req">*</span></label>
            <textarea id="motivasi" name="motivasi" rows="4" required class="input" placeholder="Tuliskan alasan Anda memilih MA Subhanah Subah…"><?php echo old('motivasi'); ?></textarea>
            <?php echo err('motivasi'); ?>
          </div>
        </fieldset>

        <!-- LANGKAH 7: KONFIRMASI -->
        <fieldset class="form-step" data-step="7">
          <legend>Langkah 7 — Konfirmasi</legend>
          <p class="mb-3">Periksa kembali seluruh data di bawah ini sebelum mengirim. Bila ada yang
            salah, kembali ke langkah sebelumnya untuk memperbaiki.</p>
          <div id="ringkasan"></div>
        </fieldset>

        <div class="mt-7 flex items-center justify-between gap-2.5">
          <button type="button" class="btn btn-outline" id="btn-prev" style="display:none;"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Sebelumnya</button>
          <span></span>
          <button type="button" class="btn" id="btn-next">Selanjutnya <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
          <button type="submit" class="btn btn-accent" id="btn-submit" style="display:none;"><i class="fa-solid fa-check" aria-hidden="true"></i> Kirim Pendaftaran</button>
        </div>
      </form>
    </div>
<?php endif; ?>

  </div>
</main>

<footer class="site-footer">
  <div class="mx-auto w-full max-w-[1080px] px-4">
    <strong class="text-white">MA Subhanah Subah</strong> &middot; Jl. Delima No. 1 Kauman, Subah, Batang, Jawa Tengah &middot; NPSN 20364938
  </div>
</footer>

<script src="assets/ppdb.js?v=20261218a"></script>
</body>
</html>
