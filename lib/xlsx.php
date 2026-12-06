<?php
/**
 * PPDB MA Subhanah Subah — Writer XLSX minimal (tanpa Composer, tanpa ZipArchive).
 *
 * Membuat file .xlsx asli: arsip ZIP berisi XML SpreadsheetML. Semua sel
 * ditulis sebagai string (inlineStr) supaya isinya persis seperti CSV dulu
 * — NIK 16 digit, nomor HP berawalan 0, dan tanggal tidak berubah bentuk
 * di Excel. Entri ZIP ditulis tanpa kompresi (stored) sehingga tidak butuh
 * ekstensi apa pun selain fungsi inti PHP (crc32, pack).
 * Dipakai admin/export.php untuk semua mode ekspor.
 */

/** Huruf kolom spreadsheet dari nomor kolom (1=A, 27=AA). */
function xlsx_kolom($n): string
{
    $s = '';
    while ($n > 0) {
        $n--;
        $s = chr(65 + ($n % 26)) . $s;
        $n = (int) ($n / 26);
    }
    return $s;
}

/** Escape untuk isi XML (buang karakter kontrol tak valid di XML 1.0). */
function xlsx_xml($s): string
{
    $s = (string) $s;
    if (function_exists('mb_check_encoding') && !mb_check_encoding($s, 'UTF-8')) {
        $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    }
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
    return htmlspecialchars($s, ENT_XML1 | ENT_COMPAT, 'UTF-8');
}

/**
 * Rakit arsip ZIP (stored, tanpa kompresi) dari [nama file => isi].
 * Nama memakai slash (/) seperti layaknya isi .xlsx.
 */
function xlsx_zip(array $files): string
{
    $t = time();
    $dos_waktu = ((int) date('H', $t) << 11) | ((int) date('i', $t) << 5) | ((int) (date('s', $t) / 2));
    $dos_tanggal = (((int) date('Y', $t) - 1980) << 9) | ((int) date('m', $t) << 5) | (int) date('d', $t);
    $out = '';
    $central = '';
    $offset = 0;
    foreach ($files as $nama => $isi) {
        $crc = crc32($isi);
        $len = strlen($isi);
        $out .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $dos_waktu, $dos_tanggal,
                $crc, $len, $len, strlen($nama), 0) . $nama . $isi;
        $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $dos_waktu, $dos_tanggal,
                $crc, $len, $len, strlen($nama), 0, 0, 0, 0, 0, $offset) . $nama;
        $offset += 30 + strlen($nama) + $len;
    }
    $out .= $central;
    $out .= pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files),
        strlen($central), $offset, 0);
    return $out;
}

/**
 * Bangun isi file .xlsx dari header + baris. $judul_sheet jadi nama sheet.
 * Mengembalikan biner .xlsx siap dikirim/disimpan.
 */
function xlsx_bangun($judul_sheet, $header, $rows): string
{
    $sheet = preg_replace('/[\\[\\]:*?\/\\\\]/', '', (string) $judul_sheet);
    if ($sheet === '') {
        $sheet = 'Data';
    }
    $sheet = function_exists('mb_substr') ? mb_substr($sheet, 0, 31) : substr($sheet, 0, 31);

    $baris_xml = '';
    $semua = array_merge([$header], $rows);
    foreach ($semua as $i => $baris) {
        $no_baris = $i + 1;
        $gaya = $i === 0 ? ' s="1"' : '';
        $baris_xml .= '<row r="' . $no_baris . '">';
        foreach ($header as $j => $h) {
            $kol = xlsx_kolom($j + 1);
            $nilai = isset($baris[$j]) ? (string) $baris[$j] : '';
            $baris_xml .= '<c r="' . $kol . $no_baris . '"' . $gaya . ' t="inlineStr"><is><t>'
                . xlsx_xml($nilai) . '</t></is></c>';
        }
        $baris_xml .= '</row>';
    }

    $files = [];
    $files['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';
    $files['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';
    $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . xlsx_xml($sheet) . '" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';
    $files['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';
    $files['xl/worksheets/sheet1.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetData>' . $baris_xml . '</sheetData></worksheet>';
    $files['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts><font><name val="Calibri"/><sz val="11"/></font>'
        . '<font><b/><name val="Calibri"/><sz val="11"/></font></fonts>'
        . '<fills><fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill></fills>'
        . '<borders><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/></cellXfs>'
        . '<cellStyles><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';
    return xlsx_zip($files);
}

/** Kirim file .xlsx ke browser sebagai unduhan, lalu berhenti. */
function xlsx_kirim($filename, $header, $rows, $judul_sheet = 'Data'): void
{
    $bin = xlsx_bangun($judul_sheet, $header, $rows);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($bin));
    header('Pragma: no-cache');
    header('Expires: 0');
    echo $bin;
    exit;
}
