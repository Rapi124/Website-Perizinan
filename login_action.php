<?php
// File: admin/login_action.php

// 1. Mulai session
session_start();

// 2. Panggil koneksi (Pastikan path ke db.php sudah benar)
require_once __DIR__ . '/../Home/db.php';

// 3. Ambil input dari form login
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Jika kosong, kembalikan ke halaman login dengan pesan error
if ($username === '' || $password === '') {
    header("Location: ../Home/login.php?error=" . urlencode('Username dan password wajib diisi!'));
    exit;
}

// ==== MODE LOGIN OTOMATIS ADMIN (HARAP HAPUS DI PRODUCTION!) ====
if ($username === 'admin' && $password === 'admin123') {
    $_SESSION['admin'] = [
        'id' => 1,
        'username' => 'admin',
        'name' => 'Admin'
    ];
    
    // PENGALIHAN BERHASIL KE HALAMAN INDEX ADMIN
    header("Location: index_1.php");
    exit;
}
// ==== AKHIR LOGIN OTOMATIS ====

// Jika bukan admin default, lanjut cek ke database
$stmt = $mysqli->prepare("SELECT id, username, password, name FROM admins WHERE username = ? LIMIT 1");
if (!$stmt) {
    header("Location: ../Home/login.php?error=" . urlencode('Terjadi kesalahan koneksi database.'));
    exit;
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Jika user tidak ditemukan
if (!$user) {
    header("Location: ../Home/login.php?error=" . urlencode('Username atau password salah!'));
    exit;
}

// Verifikasi password dari database (bcrypt)
if (password_verify($password, $user['password'])) {
    // Hapus password dari array sebelum disimpan ke session (Keamanan)
    unset($user['password']); 
    // Set session 'admin' untuk menandakan user telah login
    $_SESSION['admin'] = $user;
    
    // PENGALIHAN BERHASIL KE HALAMAN INDEX ADMIN
    header("Location: index_1.php");
    exit;
} else {
    // Password salah
    header("Location: ../Home/login.php?error=" . urlencode('Username atau password salah!'));
    exit;
}
?>