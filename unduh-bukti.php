<?php
/**
 * PPDB MA Subhanah Subah — Unduh Bukti Pendaftaran (PDF).
 *
 * Dijaga token sesi: hanya browser yang baru saja menyelesaikan pendaftaran
 * (halaman sukses di daftar.php) yang bisa mengunduh, dan hanya untuk nomor
 * pendaftarannya sendiri. Token dibuat saat submit, berlaku 1 jam, dan
 * dicocokkan timing-safe dengan nomor yang diminta. Tanpa token sesi yang
 * cocok, endpoint ini mengembalikan 403 tanpa membocorkan data apa pun —
 * nomor pendaftaran tidak bisa ditebak/dienumerasi dari luar.
 * Isi PDF satu halaman A4: kop madrasah (logo + nama + NPSN + alamat dari
 * Pengaturan), judul, nomor, nama, jalur, peminatan, gelombang, tanggal
 * daftar, dan catatan penyimpanan nomor.
 */
require_once __DIR__ . '/lib/bootstrap.php';

// Aplikasi belum diaktifkan: unduhan bukti tidak tersedia.
if (!lisensi_aktif()) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Aplikasi PPDB belum diaktifkan.';
    exit;
}
require __DIR__ . '/lib/fpdf.php';

function bukti_gagal($kode, $pesan): void
{
    http_response_code($kode);
    header('Content-Type: text/plain; charset=utf-8');
    echo $pesan;
    exit;
}

// Validasi token sesi (timing-safe, nomor harus sama dengan sesi).
$no  = isset($_GET['no']) ? (string) $_GET['no'] : '';
$tok = isset($_GET['t']) ? (string) $_GET['t'] : '';
if ($no === '' || $tok === ''
    || !isset($_SESSION['bukti_no'], $_SESSION['bukti_token'], $_SESSION['bukti_exp'])
    || !hash_equals((string) $_SESSION['bukti_token'], $tok)
    || !hash_equals((string) $_SESSION['bukti_no'], $no)
    || time() > (int) $_SESSION['bukti_exp']) {
    bukti_gagal(403, 'Tautan unduh tidak valid atau sudah kedaluwarsa. Silakan hubungi panitia PPDB.');
}

// Ambil data pendaftar berdasarkan nomor (prepared statement).
try {
    $stmt = db()->prepare(
        'SELECT no_pendaftaran, nama_lengkap, jalur, peminatan, created_at
         FROM pendaftar WHERE no_pendaftaran = :no LIMIT 1'
    );
    $stmt->execute([':no' => $no]);
    $r = $stmt->fetch();
} catch (Throwable $ex) {
    $r = false;
}
if ($r === false) {
    bukti_gagal(404, 'Data pendaftaran tidak ditemukan.');
}

/** FPDF memakai Windows-1252; konversi dari UTF-8. */
function pdf_txt($s): string
{
    $c = @iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $s);
    return $c === false ? (string) $s : $c;
}

// Gelombang dari nomor (PPDB-2027-G1-0001 -> nama gelombang dari Pengaturan).
$gel_nama = '-';
if (preg_match('/-G([12])-/', $r['no_pendaftaran'], $m) === 1) {
    $gel_nama = setting($m[1] === '1' ? 'gelombang1_nama' : 'gelombang2_nama',
        $m[1] === '1' ? 'Gelombang I' : 'Gelombang II');
}

$nama_madrasah = setting('nama_madrasah', 'MA Subhanah Subah');
$alamat = setting('alamat', 'Jl. Delima No. 1 Kauman, Desa Subah, Kec. Subah, Kab. Batang, Jawa Tengah');
$kodepos = setting('kode_pos', '51272');
$npsn = setting('npsn', '20364938');
$tahun_ajaran = setting('tahun_ajaran', '2027/2028');
$logo = setting('logo');

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetMargins(20, 14, 20);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();

// Kop: logo (bila ada dan terbaca) + nama + alamat + NPSN.
if ($logo !== '') {
    $logo_path = __DIR__ . '/assets/' . $logo;
    $ok_logo = is_file($logo_path) && @getimagesize($logo_path) !== false;
    if ($ok_logo) {
        try {
            $pdf->Image($logo_path, ($pdf->GetPageWidth() - 22) / 2, 12, 0, 22);
            $pdf->Ln(26);
        } catch (Throwable $ex) {
            $pdf->Ln(2); // logo rusak: lanjut tanpa logo
        }
    }
}
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->Cell(0, 7, pdf_txt($nama_madrasah), 0, 1, 'C');
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 5, pdf_txt($alamat . ' ' . $kodepos), 0, 1, 'C');
$pdf->Cell(0, 5, pdf_txt('NPSN ' . $npsn), 0, 1, 'C');
$pdf->Ln(2);
$pdf->SetDrawColor(46, 168, 138);
$pdf->SetLineWidth(0.6);
$pdf->Line(20, $pdf->GetY(), $pdf->GetPageWidth() - 20, $pdf->GetY());
$pdf->Ln(5);

// Judul.
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->Cell(0, 8, 'BUKTI PENDAFTARAN', 0, 1, 'C');
$pdf->SetFont('Helvetica', '', 11);
$pdf->Cell(0, 6, pdf_txt('Penerimaan Peserta Didik Baru - Tahun Ajaran ' . $tahun_ajaran), 0, 1, 'C');
$pdf->Ln(6);

// Rincian pendaftar.
$rows = [
    ['Nomor Pendaftaran', $r['no_pendaftaran'], true],
    ['Nama Lengkap', $r['nama_lengkap'], false],
    ['Jalur Pendaftaran', $r['jalur'], false],
    ['Program Peminatan', $r['peminatan'], false],
    ['Gelombang', $gel_nama, false],
    ['Tanggal Daftar', date('d/m/Y H:i', strtotime($r['created_at'])) . ' WIB', false],
];
foreach ($rows as $row) {
    [$label, $nilai, $tebal] = $row;
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->Cell(48, 8, pdf_txt($label), 0, 0, 'L');
    $pdf->Cell(4, 8, ':', 0, 0, 'C');
    $pdf->SetFont('Helvetica', $tebal ? 'B' : '', $tebal ? 12 : 11);
    $pdf->Cell(0, 8, pdf_txt($nilai), 0, 1, 'L');
}
$pdf->Ln(6);

// Catatan.
$pdf->SetFont('Helvetica', '', 10);
$pdf->SetFillColor(240, 247, 244);
$pdf->MultiCell(0, 6, pdf_txt(
    'Simpan nomor pendaftaran ini. Nomor tersebut dipakai untuk mengecek status pendaftaran ke panitia PPDB. ' .
    'Bukti ini dicetak pada ' . date('d/m/Y H:i') . ' WIB.'
), 1, 'L', true);
$pdf->Ln(8);
$pdf->SetFont('Helvetica', 'I', 8);
$pdf->Cell(0, 5, pdf_txt('Dokumen ini dicetak otomatis dari sistem PPDB ' . $nama_madrasah . '.'), 0, 1, 'C');

$nama_file = 'Bukti-Pendaftaran-' . preg_replace('/[^A-Za-z0-9-]/', '', $r['no_pendaftaran']) . '.pdf';
if (ob_get_level() > 0) {
    ob_end_clean();
}
$pdf->Output('D', $nama_file);
