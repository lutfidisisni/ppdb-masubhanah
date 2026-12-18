<?php
/**
 * PPDB MA Subhanah Subah — Contoh konfigurasi kredensial
 * ============================================================
 * Cara pakai instalasi baru:
 *   1. Salin file ini menjadi config.php
 *      (di folder yang sama).
 *   2. Isi nilai di bawah ini sesuai database MySQL yang dibuat
 *      di cPanel (menu "MySQL Databases" / "MySQL Database Wizard").
 *   3. Import install.sql lewat phpMyAdmin, lalu buat akun admin
 *      pertama (lihat README.md).
 *
 * config.php berisi password database: file itu TIDAK BOLEH
 * masuk Git dan jangan dibagikan ke publik. Kode inti aplikasi
 * ada di lib/bootstrap.php (masuk Git) — file ini hanya kredensial.
 *
 * Kompatibel PHP 7.4 ke atas. Tanpa framework.
 */

declare(strict_types=1);

// --- KREDENSIAL DATABASE (WAJIB DIISI) ---
define('DB_HOST', 'localhost');            // biasanya 'localhost' di cPanel
define('DB_NAME', 'ISI_NAMA_DATABASE');    // contoh: u1701340_ppdb
define('DB_USER', 'ISI_USER_DATABASE');    // contoh: u1701340_ppdb
define('DB_PASS', 'ISI_PASSWORD_DATABASE'); // password user database

// --- PENGATURAN PPDB ---
define('PPDB_TAHUN', '2027'); // dipakai untuk nomor pendaftaran, mis. PPDB-2027-G1-0001
