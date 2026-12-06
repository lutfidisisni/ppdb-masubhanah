<?php
/**
 * PPDB MA Subhanah Subah — Admin: export CSV
 * Mode:
 *   laporan  — daftar pendaftar lengkap (filter q/peminatan/jalur/status/
 *              dari/sampai/sekolah, sama seperti laporan.php)
 *   hari-ini — pendaftar hari ini saja
 *   sekolah  — rekap per SMP/MTs asal
 *   rekap&jenis=jalur|peminatan|jk|status|tanggal|kabupaten|kecamatan|prestasi
 */
require __DIR__ . '/auth.php';
require __DIR__ . '/../config.php';

$mode = isset($_GET['mode']) ? (string) $_GET['mode'] : 'laporan';

function csv_kirim($filename, $header, $rows)
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membuka UTF-8 dengan benar
    fputcsv($out, $header, ';');
    foreach ($rows as $row) {
        $line = [];
        foreach ($header as $i => $h) {
            $line[] = isset($row[$i]) ? $row[$i] : '';
        }
        fputcsv($out, $line, ';');
    }
    fclose($out);
    exit;
}

function csv_gagal($msg)
{
    http_response_code(500);
    echo $msg;
    exit;
}

try {
    $pdo = db();

    if ($mode === 'sekolah') {
        $stmt = $pdo->query(
            'SELECT asal_sekolah, COUNT(*) total,
                    SUM(CASE WHEN peminatan = \'MIPA\' THEN 1 ELSE 0 END) mipa,
                    SUM(CASE WHEN peminatan = \'IPS\' THEN 1 ELSE 0 END) ips
             FROM pendaftar GROUP BY asal_sekolah ORDER BY total DESC, asal_sekolah ASC'
        );
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [$r['asal_sekolah'], $r['total'], $r['mipa'], $r['ips']];
        }
        log_admin('Export CSV', 'Rekap per sekolah.');
        csv_kirim('ppdb-per-sekolah-' . date('Ymd-Hi') . '.csv',
            ['SMP/MTs Asal', 'Jumlah Pendaftar', 'MIPA', 'IPS'], $rows);
    }

    if ($mode === 'rekap') {
        $jenis = isset($_GET['jenis']) ? (string) $_GET['jenis'] : '';
        $map = [
            'jalur'     => ['SELECT jalur, COUNT(*) c FROM pendaftar GROUP BY jalur ORDER BY c DESC',
                            ['Jalur', 'Jumlah'], 'jalur'],
            'peminatan' => ['SELECT peminatan, COUNT(*) c FROM pendaftar GROUP BY peminatan ORDER BY c DESC',
                            ['Peminatan', 'Jumlah'], 'peminatan'],
            'jk'        => ['SELECT jenis_kelamin, COUNT(*) c FROM pendaftar GROUP BY jenis_kelamin ORDER BY c DESC',
                            ['Jenis Kelamin', 'Jumlah'], 'jk'],
            'status'    => ['SELECT status, COUNT(*) c FROM pendaftar GROUP BY status ORDER BY c DESC',
                            ['Status', 'Jumlah'], 'status'],
            'tanggal'   => ['SELECT DATE(created_at) d, COUNT(*) c FROM pendaftar WHERE created_at >= CURDATE() - INTERVAL 29 DAY GROUP BY DATE(created_at) ORDER BY d DESC',
                            ['Tanggal', 'Jumlah'], 'tanggal'],
            'kabupaten' => ['SELECT kabupaten, COUNT(*) c FROM pendaftar GROUP BY kabupaten ORDER BY c DESC',
                            ['Kabupaten/Kota', 'Jumlah'], 'kabupaten'],
            'kecamatan' => ['SELECT kecamatan, kabupaten, COUNT(*) c FROM pendaftar GROUP BY kecamatan, kabupaten ORDER BY c DESC LIMIT 20',
                            ['Kecamatan', 'Kabupaten/Kota', 'Jumlah'], 'kecamatan'],
            'prestasi'  => ["SELECT jenis_prestasi, nama_lomba, COUNT(*) c FROM pendaftar WHERE jalur = 'Prestasi' GROUP BY jenis_prestasi, nama_lomba ORDER BY c DESC",
                            ['Jenis Prestasi', 'Nama Lomba/Event & Tingkat', 'Jumlah'], 'prestasi'],
        ];
        if (!isset($map[$jenis])) {
            csv_gagal('Jenis rekap tidak valid.');
        }
        list($sql, $header, $slug) = $map[$jenis];
        $stmt = $pdo->query($sql);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_NUM) as $r) {
            if ($jenis === 'jk') {
                $r[0] = $r[0] === 'L' ? 'Laki-laki' : ($r[0] === 'P' ? 'Perempuan' : $r[0]);
            }
            $rows[] = $r;
        }
        log_admin('Export CSV', 'Rekap: ' . $jenis . '.');
        csv_kirim('ppdb-rekap-' . $slug . '-' . date('Ymd-Hi') . '.csv', $header, $rows);
    }

    // --- Mode laporan & hari-ini: daftar pendaftar lengkap ---
    $columns = ['no_pendaftaran', 'jalur', 'jenis_prestasi', 'nama_lomba', 'peminatan',
        'nama_lengkap', 'nik', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'no_hp_siswa',
        'tinggal_bersama', 'dukuh_jalan', 'provinsi', 'kabupaten', 'kecamatan', 'desa', 'rt', 'rw',
        'alamat_lengkap', 'nama_ayah', 'pendidikan_ayah', 'pekerjaan_ayah', 'nama_ibu',
        'pendidikan_ibu', 'pekerjaan_ibu', 'alamat_ortu', 'no_hp_ayah', 'no_hp_ibu', 'saudara_kandung',
        'nama_wali', 'hubungan_wali', 'pendidikan_wali', 'pekerjaan_wali', 'alamat_wali', 'no_hp_wali',
        'asal_sekolah', 'alamat_sekolah', 'nisn', 'motivasi', 'status', 'created_at'];

    $where  = [];
    $params = [];
    if ($mode === 'hari-ini') {
        $where[] = 'DATE(created_at) = CURDATE()';
        $filename = 'ppdb-hari-ini-' . date('Ymd-Hi') . '.csv';
    } else {
        $q         = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        $peminatan = isset($_GET['peminatan']) ? (string) $_GET['peminatan'] : '';
        $jalur     = isset($_GET['jalur']) ? (string) $_GET['jalur'] : '';
        $status    = isset($_GET['status']) ? (string) $_GET['status'] : '';
        $sekolah   = isset($_GET['sekolah']) ? trim((string) $_GET['sekolah']) : '';
        $dari      = isset($_GET['dari']) ? (string) $_GET['dari'] : '';
        $sampai    = isset($_GET['sampai']) ? (string) $_GET['sampai'] : '';
        if ($q !== '') {
            $where[] = '(nama_lengkap LIKE :q OR nik LIKE :q OR nisn LIKE :q OR no_pendaftaran LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if (in_array($peminatan, ['MIPA', 'IPS'], true)) {
            $where[] = 'peminatan = :peminatan';
            $params[':peminatan'] = $peminatan;
        }
        if (in_array($jalur, ['Reguler', 'Prestasi', 'Afirmasi'], true)) {
            $where[] = 'jalur = :jalur';
            $params[':jalur'] = $jalur;
        }
        if (in_array($status, ['Baru', 'Diverifikasi', 'Diterima', 'Ditolak'], true)) {
            $where[] = 'status = :status';
            $params[':status'] = $status;
        }
        if ($sekolah !== '') {
            $where[] = 'asal_sekolah = :sekolah';
            $params[':sekolah'] = $sekolah;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
            $where[] = 'DATE(created_at) >= :dari';
            $params[':dari'] = $dari;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
            $where[] = 'DATE(created_at) <= :sampai';
            $params[':sampai'] = $sampai;
        }
        $filename = 'ppdb-pendaftar-' . date('Ymd-Hi') . '.csv';
    }
    $sql_where = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $stmt = $pdo->prepare('SELECT ' . implode(', ', $columns) . ' FROM pendaftar ' . $sql_where . ' ORDER BY id DESC');
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $line = [];
        foreach ($columns as $c) {
            $line[] = isset($row[$c]) ? $row[$c] : '';
        }
        $rows[] = $line;
    }
    log_admin('Export CSV', 'Daftar pendaftar (' . $mode . '), ' . count($rows) . ' baris.');
    csv_kirim($filename, $columns, $rows);
} catch (PDOException $ex) {
    csv_gagal('Tidak dapat membaca data.');
}
