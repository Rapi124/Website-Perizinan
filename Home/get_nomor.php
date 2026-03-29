<?php
// File: Home/get_nomor.php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

// Panggil fungsi getNextNomorSurat (tanpa parameter)
if (function_exists('getNextNomorSurat')) {
    $nomor_base = getNextNomorSurat($mysqli);
} else {
    $nomor_base = '070 / 0001/' . date('Y');
}

// Tambahkan suffix untuk display
if (!defined('ORG_SUFFIX')) {
    define('ORG_SUFFIX', ' – Bakesbangpol');
}

echo json_encode([
    'success' => true,
    'nomor_base' => $nomor_base,
    'nomor_display' => $nomor_base . ORG_SUFFIX,
    'tahun' => date('Y')
]);

$mysqli->close();
?>