<?php
// File: Home/download_surat.php
require_once __DIR__ . '/db.php';

// Jika dari admin, cek session
$isAdmin = false;
if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], '/admin/') !== false) {
    session_start();
    if (!isset($_SESSION['admin'])) {
        header('Location: ../admin/login.php');
        exit;
    }
    $isAdmin = true;
}

if (!isset($_GET['id']) || !isset($_GET['type'])) {
    header('Location: index.php');
    exit;
}

$id = intval($_GET['id']);
$type = $_GET['type'];

// Validasi type
$valid_types = ['permohonan', 'balasan'];
if (!in_array($type, $valid_types)) {
    die("Tipe file tidak valid.");
}

// Ambil nama file dari database
$query = "SELECT file_permohonan, file_balasan_path FROM permohonan WHERE id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

if (!$data) {
    die("Data tidak ditemukan.");
}

// Tentukan file berdasarkan tipe
if ($type === 'balasan') {
    $filename = $data['file_balasan_path'];
    $folder = 'balasan';
} else {
    $filename = $data['file_permohonan'];
    $folder = 'permohonan';
}

if (empty($filename) || $filename === 'NULL') {
    die("File belum tersedia.");
}

// Cari file di berbagai lokasi
$possible_paths = [
    __DIR__ . "/uploads/{$folder}/{$filename}",
    __DIR__ . "/../admin/uploads/{$folder}/{$filename}",
    __DIR__ . "/../uploads/{$folder}/{$filename}",
    "uploads/{$folder}/{$filename}",
    "../uploads/{$folder}/{$filename}",
    "admin/uploads/{$folder}/{$filename}",
    "Home/uploads/{$folder}/{$filename}"
];

$file_path = null;
foreach ($possible_paths as $path) {
    if (file_exists($path)) {
        $file_path = $path;
        break;
    }
}

if (!$file_path || !file_exists($file_path)) {
    die("File tidak ditemukan di server.");
}

// Set header untuk download
header('Content-Description: File Transfer');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Expires: 0');

// Clear output buffer
flush();
readfile($file_path);
exit;
?>