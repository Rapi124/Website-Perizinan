<?php
// File: Home/db.php
// Memuat konfigurasi database
require_once __DIR__ . '/config.php';

// Buat koneksi MySQL
$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Jika koneksi gagal
if ($mysqli->connect_errno) {
    die('Koneksi ke database gagal. Kode error: ' . $mysqli->connect_errno);
}

// Set karakter UTF-8
$mysqli->set_charset('utf8mb4');


/**
 * Fungsi untuk mendapatkan nomor surat berikutnya.
 * Catatan penting:
 *   - Format disimpan DI DATABASE:   "070 / 0001"
 *   - Format ditampilkan DI HTML:    "070 / 0001 – Bakesbangpol"
 */
if (!function_exists('getNextNomorSurat')) {

    function getNextNomorSurat($mysqli)
    {
        $lastNumber = 0;

        // Cek apakah tabel permohonan ada
        // Menggunakan prepared statement untuk menghindari potensi masalah security, meskipun ini hanya cek tabel.
        // Namun, karena SHOW TABLES tidak bisa di-prepare, kita tetap pakai query biasa tapi lebih aman:
        $check = $mysqli->query("SHOW TABLES LIKE 'permohonan'");
        if (!$check || $check->num_rows === 0) {
            // Jika tabel belum ada, kembalikan nomor awal
            return "070 / 0001";
        }
        
        // --- LOGIKA UTAMA UNTUK MENDAPATKAN NOMOR TERAKHIR SECARA AMAN ---
        // Kita menggunakan MySQL SUBSTRING_INDEX dan CAST untuk mengekstrak dan 
        // mendapatkan nilai angka tertinggi (MAX) dari bagian nomor surat setelah '/'.
        $query = "
            SELECT 
                MAX(CAST(TRIM(SUBSTRING_INDEX(nomor, '/', -1)) AS UNSIGNED)) AS max_number 
            FROM permohonan
            WHERE nomor LIKE '070 / %'
        ";
        
        $result = $mysqli->query($query);

        if ($result && $row = $result->fetch_assoc()) {
            // Ambil angka maksimum yang ditemukan. Jika null/0, biarkan 0.
            $lastNumber = intval($row['max_number']);
        }
        // --- END LOGIKA UTAMA ---

        // Tambah 1
        $newNumber = $lastNumber + 1;

        // Format 4 digit
        return sprintf("070 / %04d", $newNumber);
    }
}
?>