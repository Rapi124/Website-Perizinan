<?php
// File: admin/berkas.php
session_start();
require_once __DIR__ . '/../Home/db.php';

// Cek login admin
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

// ========== FUNGSI PENOLONG ==========
function formatSizeUnits($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return $bytes . ' byte';
    } else {
        return '0 bytes';
    }
}

function checkFileExists($filename, $isBalasan = false) {
    if (empty($filename)) return false;
    
    $folder = $isBalasan ? 'balasan' : 'permohonan';
    
    $possible_paths = [
        __DIR__ . "/../uploads/{$folder}/{$filename}",
        __DIR__ . "/uploads/{$folder}/{$filename}",
        __DIR__ . "/../Home/uploads/{$folder}/{$filename}",
        $_SERVER['DOCUMENT_ROOT'] . "/uploads/{$folder}/{$filename}",
        $_SERVER['DOCUMENT_ROOT'] . "/{$folder}/{$filename}",
        __DIR__ . "/../Home/uploads/{$folder}/" . basename($filename)
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            return [
                'exists' => true,
                'path' => $path,
                'filename' => basename($path),
                'size' => filesize($path)
            ];
        }
    }
    
    return false;
}

// ========== PROSES UPDATE STATUS ==========
if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id']) && isset($_GET['status'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
    $status = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_SPECIAL_CHARS);
    $admin_id = $_SESSION['admin']['id'];
    
    $allowed_statuses = ['PENDING', 'PROCESSED', 'COMPLETED', 'REJECTED'];
    
    if (!in_array($status, $allowed_statuses)) {
        $_SESSION['error'] = "Status tidak valid.";
        header('Location: berkas.php');
        exit;
    }
    
    // Update query
    $query = "UPDATE permohonan 
              SET status = ?, 
                  admin_id_process = ?
              WHERE id = ?";
    
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        $_SESSION['error'] = "Prepare statement gagal: " . $mysqli->error;
        header('Location: berkas.php');
        exit;
    }
    
    $stmt->bind_param("sii", $status, $admin_id, $id);
    
    if ($stmt->execute()) {
        $status_messages = [
            'PENDING' => 'Permohonan dikembalikan ke status menunggu.',
            'PROCESSED' => 'Permohonan ditandai sedang diproses.',
            'COMPLETED' => 'Permohonan ditandai sebagai selesai.',
            'REJECTED' => 'Permohonan ditolak.'
        ];
        $_SESSION['success'] = $status_messages[$status] ?? "Status berhasil diubah.";
    } else {
        $_SESSION['error'] = "Gagal mengubah status: " . $stmt->error;
    }
    
    $stmt->close();
    header('Location: berkas.php');
    exit;
}

// ========== PROSES UPLOAD FILE BALASAN ==========
if (isset($_POST['action']) && $_POST['action'] === 'upload_balasan' && isset($_POST['id'])) {
    $id = filter_input(INPUT_POST, 'id', FILTER_SANITIZE_NUMBER_INT);
    $admin_id = $_SESSION['admin']['id'];
    
    // Cek apakah permohonan ada
    $query_check = "SELECT id, nomor, nama FROM permohonan WHERE id = ?";
    $stmt_check = $mysqli->prepare($query_check);
    $stmt_check->bind_param("i", $id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows === 0) {
        $_SESSION['error'] = "Permohonan tidak ditemukan.";
        header('Location: berkas.php');
        exit;
    }
    
    $permohonan = $result_check->fetch_assoc();
    $stmt_check->close();
    
    // Proses upload file balasan
    if (isset($_FILES['file_balasan']) && $_FILES['file_balasan']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['file_balasan'];
        
        // Validasi file PDF
        $allowed_types = ['application/pdf'];
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $file_mime = finfo_file($file_info, $file['tmp_name']);
        finfo_close($file_info);
        
        if (!in_array($file_mime, $allowed_types)) {
            $_SESSION['error'] = "File harus berupa PDF.";
            header('Location: berkas.php');
            exit;
        }
        
        // Validasi ukuran file (max 10MB)
        if ($file['size'] > 10 * 1024 * 1024) {
            $_SESSION['error'] = "Ukuran file maksimal 10MB.";
            header('Location: berkas.php');
            exit;
        }
        
        // Generate nama file unik dengan informasi nama pemohon
        $nomor_surat_clean = preg_replace('/[^a-zA-Z0-9]/', '_', $permohonan['nomor']);
        
        // Ambil nama pemohon pertama dari JSON
        $list_nama = json_decode($permohonan['nama'] ?? '[]', true);
        $nama_pemohon = 'Surat_Balasan';
        if (is_array($list_nama) && !empty($list_nama)) {
            $first_name = $list_nama[0]['nama'] ?? 'Surat';
            $nama_pemohon = preg_replace('/[^A-Za-z0-9]/', '_', $first_name);
        }
        
        $timestamp = time();
        $file_name = "balasan_{$nomor_surat_clean}_{$nama_pemohon}_{$timestamp}.pdf";
        
        // Path penyimpanan
        $upload_dir_home = __DIR__ . '/../Home/uploads/balasan/';
        $upload_dir_admin = __DIR__ . '/../uploads/balasan/';
        
        // Pastikan folder ada
        if (!is_dir($upload_dir_home)) {
            mkdir($upload_dir_home, 0755, true);
        }
        
        if (!is_dir($upload_dir_admin)) {
            mkdir($upload_dir_admin, 0755, true);
        }
        
        // Simpan file
        $file_path_home = $upload_dir_home . $file_name;
        $file_path_admin = $upload_dir_admin . $file_name;
        
        if (move_uploaded_file($file['tmp_name'], $file_path_home)) {
            // Copy ke folder admin
            copy($file_path_home, $file_path_admin);
            
            // Update database
            $query_update = "UPDATE permohonan SET 
                            status = 'COMPLETED',
                            file_balasan_path = ?,
                            admin_id_process = ?
                            WHERE id = ?";
            
            $stmt_update = $mysqli->prepare($query_update);
            $stmt_update->bind_param("sii", $file_name, $admin_id, $id);
            
            if ($stmt_update->execute()) {
                $_SESSION['success'] = "Surat balasan berhasil diupload dan status diperbarui.";
            } else {
                // Hapus file jika database gagal update
                if (file_exists($file_path_home)) unlink($file_path_home);
                if (file_exists($file_path_admin)) unlink($file_path_admin);
                
                $_SESSION['error'] = "Gagal memperbarui database: " . $stmt_update->error;
            }
            $stmt_update->close();
        } else {
            $_SESSION['error'] = "Gagal menyimpan file.";
        }
    } else {
        $_SESSION['error'] = "Silakan pilih file PDF terlebih dahulu.";
    }
    
    header('Location: berkas.php');
    exit;
}

// ========== PROSES DELETE FILE ==========
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
    
    // Ambil data file sebelum dihapus
    $query = "SELECT file_permohonan, file_balasan_path FROM permohonan WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    if ($data) {
        // Hapus file fisik jika ada
        if (!empty($data['file_permohonan'])) {
            $possible_paths = [
                __DIR__ . "/../uploads/permohonan/" . $data['file_permohonan'],
                __DIR__ . "/uploads/permohonan/" . $data['file_permohonan'],
                __DIR__ . "/../Home/uploads/permohonan/" . $data['file_permohonan']
            ];
            
            foreach ($possible_paths as $path) {
                if (file_exists($path)) {
                    unlink($path);
                    break;
                }
            }
        }
        
        if (!empty($data['file_balasan_path'])) {
            $balasan_paths = [
                __DIR__ . "/../uploads/balasan/" . $data['file_balasan_path'],
                __DIR__ . "/uploads/balasan/" . $data['file_balasan_path'],
                __DIR__ . "/../Home/uploads/balasan/" . $data['file_balasan_path']
            ];
            
            foreach ($balasan_paths as $balasan_path) {
                if (file_exists($balasan_path)) {
                    unlink($balasan_path);
                    break;
                }
            }
        }
        
        // Hapus dari database
        $delete_query = "DELETE FROM permohonan WHERE id = ?";
        $delete_stmt = $mysqli->prepare($delete_query);
        $delete_stmt->bind_param("i", $id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success'] = "Berkas berhasil dihapus.";
        } else {
            $_SESSION['error'] = "Gagal menghapus data dari database: " . $delete_stmt->error;
        }
        
        $delete_stmt->close();
    } else {
        $_SESSION['error'] = "Data tidak ditemukan.";
    }
    
    header('Location: berkas.php');
    exit;
}

// ========== MENGAMBIL DATA BERKAS DENGAN FILTER ==========
$where_clause = "WHERE p.file_permohonan IS NOT NULL";
$params = [];
$types = "";

if (isset($_GET['status']) && in_array($_GET['status'], ['PENDING', 'PROCESSED', 'COMPLETED', 'REJECTED'])) {
    $where_clause .= " AND p.status = ?";
    $params[] = $_GET['status'];
    $types .= "s";
}

$query = "SELECT 
            p.id,
            p.nomor,
            p.nama,
            p.lembaga,
            p.file_permohonan,
            p.file_balasan_path,
            p.tanggal_dibuat,
            p.status,
            p.keperluan,
            p.peserta,
            p.berdasarkan_surat_dari,
            p.nomor_surat_dari,
            p.perihal_surat_dari,
            p.telepon,
            p.pekerjaan,
            p.alamat,
            p.lokasi,
            p.tanggal_berlaku,
            p.admin_id_process,
            a.name as admin_name
          FROM permohonan p
          LEFT JOIN admins a ON p.admin_id_process = a.id
          {$where_clause}
          ORDER BY p.tanggal_dibuat DESC";

$stmt = $mysqli->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$files = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$stmt->close();

// ========== STATISTIK ==========
$total_berkas = count($files);
$pending_count = 0;
$processed_count = 0;
$completed_count = 0;
$rejected_count = 0;

foreach ($files as $file) {
    switch ($file['status']) {
        case 'PENDING':
            $pending_count++;
            break;
        case 'PROCESSED':
            $processed_count++;
            break;
        case 'COMPLETED':
            $completed_count++;
            break;
        case 'REJECTED':
            $rejected_count++;
            break;
    }
}

// ========== TAMPILKAN NOTIFIKASI ==========
$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manajemen Berkas - Admin Sikesbang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: #f0f2f5; 
        }
        .sidebar { 
            height: 100vh; 
            background-color: #004080; 
            color: #fff; 
            position: fixed; 
            width: 250px; 
            padding-top: 20px; 
            z-index: 1000;
        }
        .sidebar .nav-link { 
            color: #ccc; 
            padding: 10px 15px;
            margin: 2px 10px;
            border-radius: 5px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { 
            color: #fff; 
            background-color: #002d5a; 
        }
        .content { 
            margin-left: 250px; 
            padding: 20px; 
            min-height: 100vh;
        }
        .file-card {
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
            border: none;
            display: flex;
            flex-direction: column;
        }
        .file-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .file-card .card-body {
            flex: 1;
        }
        .file-size {
            font-size: 0.85rem;
            color: #6c757d;
        }
        .file-actions {
            display: flex;
            gap: 5px;
            justify-content: flex-start;
            flex-wrap: wrap;
            margin-top: 10px;
        }
        .file-info {
            background-color: #f8f9fa;
            border-radius: 5px;
            padding: 8px;
            margin: 5px 0;
            font-size: 0.85rem;
        }
        .status-badge-pending { background-color: #ffc107; color: #000; }
        .status-badge-processed { background-color: #17a2b8; color: #fff; }
        .status-badge-completed { background-color: #28a745; color: #fff; }
        .status-badge-rejected { background-color: #dc3545; color: #fff; }
        .status-filter .btn.active {
            font-weight: bold;
            border-width: 2px;
        }
        .modal-xl {
            max-width: 800px;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar d-flex flex-column">
        <h3 class="text-center mb-4 text-warning">
            <i class="fas fa-landmark me-2"></i> BAKESBANGPOL
        </h3>
        <p class="text-center text-light mb-4">
            Selamat Datang, <?= htmlspecialchars($_SESSION['admin']['name'] ?? 'Admin'); ?>
        </p>
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item">
                <a href="index_1.php" class="nav-link">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="berkas.php" class="nav-link active" aria-current="page">
                    <i class="fas fa-folder-open me-2"></i> Berkas Unggahan
                </a>
            </li>
            <li class="nav-item">
                <a href="logout.php" class="nav-link text-danger">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </li>
        </ul>
        <div class="mt-auto p-3 text-center">
            <small class="text-muted">© Bakesbangpol <?= date('Y') ?></small>
        </div>
    </div>

    <div class="content">
        <div class="container-fluid">
            <!-- Notifikasi -->
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-folder-open me-2"></i> Manajemen Berkas</h2>
                <div>
                    <span class="badge bg-primary">Total: <?= $total_berkas; ?> Berkas</span>
                    <a href="index_1.php" class="btn btn-sm btn-outline-secondary ms-2">
                        <i class="fas fa-arrow-left me-1"></i> Kembali ke Dashboard
                    </a>
                </div>
            </div>

            <!-- Filter Status -->
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title"><i class="fas fa-filter me-2"></i> Filter Berdasarkan Status</h6>
                    <div class="status-filter btn-group flex-wrap" role="group">
                        <a href="berkas.php" class="btn btn-outline-primary <?= !isset($_GET['status']) ? 'active' : ''; ?>">
                            Semua (<?= $total_berkas; ?>)
                        </a>
                        <a href="berkas.php?status=PENDING" class="btn btn-outline-warning <?= (isset($_GET['status']) && $_GET['status'] === 'PENDING') ? 'active' : ''; ?>">
                            <i class="fas fa-clock me-1"></i> Pending (<?= $pending_count; ?>)
                        </a>
                        <a href="berkas.php?status=PROCESSED" class="btn btn-outline-info <?= (isset($_GET['status']) && $_GET['status'] === 'PROCESSED') ? 'active' : ''; ?>">
                            <i class="fas fa-cogs me-1"></i> Diproses (<?= $processed_count; ?>)
                        </a>
                        <a href="berkas.php?status=COMPLETED" class="btn btn-outline-success <?= (isset($_GET['status']) && $_GET['status'] === 'COMPLETED') ? 'active' : ''; ?>">
                            <i class="fas fa-check me-1"></i> Selesai (<?= $completed_count; ?>)
                        </a>
                        <a href="berkas.php?status=REJECTED" class="btn btn-outline-danger <?= (isset($_GET['status']) && $_GET['status'] === 'REJECTED') ? 'active' : ''; ?>">
                            <i class="fas fa-times me-1"></i> Ditolak (<?= $rejected_count; ?>)
                        </a>
                    </div>
                </div>
            </div>

            <?php if (empty($files)): ?>
                <div class="alert alert-info text-center py-4">
                    <i class="fas fa-info-circle fa-2x mb-3"></i>
                    <h4>Belum ada berkas</h4>
                    <?php if (isset($_GET['status'])): ?>
                        <p>Tidak ada berkas dengan status <strong><?= htmlspecialchars($_GET['status']); ?></strong>.</p>
                    <?php else: ?>
                        <p>Data akan muncul setelah pemohon mengajukan permohonan surat melalui form pengisian.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($files as $file): 
                        $list_nama = json_decode($file['nama'] ?? '[]', true);
                        $display_name = 'N/A';
                        
                        if (is_array($list_nama) && !empty($list_nama)) {
                            $first_name = htmlspecialchars($list_nama[0]['nama'] ?? 'Nama Tidak Ada');
                            $first_npm = htmlspecialchars($list_nama[0]['npm'] ?? '');
                            $display_name = $first_name;
                            
                            if (!empty($first_npm)) {
                                $display_name .= " ({$first_npm})";
                            }
                            
                            if (count($list_nama) > 1) {
                                $display_name .= ' <span class="badge bg-secondary">+' . (count($list_nama) - 1) . '</span>';
                            }
                        }
                        
                        // Cek file
                        $permohonan_exists = checkFileExists($file['file_permohonan'], false);
                        $balasan_exists = checkFileExists($file['file_balasan_path'], true);
                        
                        // Status colors
                        $status_colors = [
                            'PENDING' => 'warning',
                            'PROCESSED' => 'info',
                            'COMPLETED' => 'success',
                            'REJECTED' => 'danger'
                        ];
                        $status_color = $status_colors[$file['status']] ?? 'secondary';
                    ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card file-card shadow-sm h-100">
                            <div class="card-header bg-<?= $status_color; ?> text-white py-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">
                                            <i class="fas fa-file-alt me-2"></i> 
                                            <?= htmlspecialchars($file['nomor']); ?>
                                        </h6>
                                        <small class="opacity-75">
                                            <?= date('d/m/Y', strtotime($file['tanggal_dibuat'])); ?>
                                        </small>
                                    </div>
                                    <span class="badge bg-white text-<?= $status_color; ?> border border-<?= $status_color; ?>">
                                        <?= htmlspecialchars($file['status']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="fas fa-user me-1"></i> 
                                    <?= $display_name; ?>
                                </h6>
                                
                                <p class="card-text small mb-2">
                                    <i class="fas fa-building me-1"></i> 
                                    <?= htmlspecialchars($file['lembaga']); ?>
                                </p>
                                
                                <?php if ($file['keperluan']): ?>
                                <p class="card-text small text-muted mb-3">
                                    <i class="fas fa-info-circle me-1"></i> 
                                    <?= htmlspecialchars(mb_strimwidth($file['keperluan'], 0, 100, '...')); ?>
                                </p>
                                <?php endif; ?>
                                
                                <!-- Status Saat Ini -->
                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">Status Saat Ini:</small>
                                    <div class="alert alert-<?= $status_color; ?> py-2 mb-0">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong><?= htmlspecialchars($file['status']); ?></strong>
                                        <?php if ($file['admin_id_process']): ?>
                                            <br>
                                            <small>
                                                <i class="fas fa-user-cog me-1"></i>
                                                Diproses oleh: <?= htmlspecialchars($file['admin_name'] ?? 'Admin'); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Quick Status Actions -->
                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">Ubah Status:</small>
                                    <div class="btn-group btn-group-sm w-100">
                                        <a href="berkas.php?action=update_status&id=<?= $file['id']; ?>&status=PENDING" 
                                           class="btn btn-<?= $file['status'] === 'PENDING' ? '' : 'outline-' ?>warning">
                                            <i class="fas fa-clock"></i>
                                        </a>
                                        <a href="berkas.php?action=update_status&id=<?= $file['id']; ?>&status=PROCESSED" 
                                           class="btn btn-<?= $file['status'] === 'PROCESSED' ? '' : 'outline-' ?>info">
                                            <i class="fas fa-cogs"></i>
                                        </a>
                                        <a href="berkas.php?action=update_status&id=<?= $file['id']; ?>&status=COMPLETED" 
                                           class="btn btn-<?= $file['status'] === 'COMPLETED' ? '' : 'outline-' ?>success">
                                            <i class="fas fa-check"></i>
                                        </a>
                                        <a href="berkas.php?action=update_status&id=<?= $file['id']; ?>&status=REJECTED" 
                                           class="btn btn-<?= $file['status'] === 'REJECTED' ? '' : 'outline-' ?>danger">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    </div>
                                </div>
                                
                                <hr class="my-2">
                                
                                <!-- File Actions -->
                                <div class="mb-2">
                                    <small class="text-muted d-block mb-1">File Permohonan:</small>
                                    <?php if ($permohonan_exists): ?>
                                    <div class="file-actions">
                                        <a href="../Home/view_surat.php?id=<?= $file['id']; ?>&type=permohonan" 
                                           target="_blank" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                        <a href="../Home/download_surat.php?id=<?= $file['id']; ?>&type=permohonan" 
                                           class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-download"></i> Unduh
                                        </a>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-danger small">
                                        <i class="fas fa-exclamation-circle"></i> File tidak ditemukan
                                    </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted d-block mb-1">File Balasan:</small>
                                    <?php if ($balasan_exists): ?>
                                    <div class="file-actions">
                                        <a href="../Home/view_surat.php?id=<?= $file['id']; ?>&type=balasan" 
                                           target="_blank" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                        <a href="../Home/download_surat.php?id=<?= $file['id']; ?>&type=balasan" 
                                           class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-download"></i> Unduh
                                        </a>
                                    </div>
                                    <?php elseif ($file['status'] === 'COMPLETED'): ?>
                                    <div class="file-actions">
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-warning"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#uploadBalasanModal"
                                                data-id="<?= $file['id']; ?>"
                                                data-nomor="<?= htmlspecialchars($file['nomor']); ?>">
                                            <i class="fas fa-upload"></i> Upload Balasan
                                        </button>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted small">
                                        <i class="fas fa-info-circle"></i> Tunggu status selesai
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="card-footer bg-white">
                                <div class="d-flex justify-content-between">
                                    <button type="button" 
                                            class="btn btn-sm btn-info"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#detailModal"
                                            data-id="<?= $file['id']; ?>">
                                        <i class="fas fa-info-circle me-1"></i> Detail
                                    </button>
                                    
                                    <button type="button" 
                                            class="btn btn-sm btn-danger"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteModal"
                                            data-id="<?= $file['id']; ?>"
                                            data-nomor="<?= htmlspecialchars($file['nomor']); ?>">
                                        <i class="fas fa-trash me-1"></i> Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Detail -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-info-circle me-2"></i> Detail Permohonan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailModalBody">
                    <!-- Detail akan dimuat via AJAX -->
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Memuat detail permohonan...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Upload Balasan -->
    <div class="modal fade" id="uploadBalasanModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="berkas.php" enctype="multipart/form-data">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title">
                            <i class="fas fa-upload me-2"></i> Upload Surat Balasan
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="upload_balasan">
                        <input type="hidden" name="id" id="upload_id">
                        <p>Upload surat balasan untuk:</p>
                        <p class="fw-bold" id="upload_nomor"></p>
                        <div class="mb-3">
                            <label for="file_balasan" class="form-label">File Surat Balasan (PDF)</label>
                            <input class="form-control" type="file" id="file_balasan" name="file_balasan" accept=".pdf" required>
                            <div class="form-text">Ukuran maksimal 10MB. Format harus PDF.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">Upload & Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Delete -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle me-2"></i> Konfirmasi Hapus
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Hapus berkas:</p>
                    <p class="fw-bold" id="delete_modal_nomor"></p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <strong>Peringatan:</strong> Tindakan ini akan menghapus:
                        <ul class="mt-2 mb-2">
                            <li>File surat pengantar</li>
                            <li>File surat balasan (jika ada)</li>
                            <li>Data permohonan dari database</li>
                        </ul>
                        Tindakan ini tidak dapat dibatalkan!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <a href="#" id="delete_confirm_link" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i> Hapus
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Modal Delete
            const deleteModal = document.getElementById('deleteModal');
            if (deleteModal) {
                deleteModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    document.getElementById('delete_modal_nomor').textContent = button.getAttribute('data-nomor');
                    document.getElementById('delete_confirm_link').href = 'berkas.php?action=delete&id=' + button.getAttribute('data-id');
                });
            }
            
            // Modal Upload Balasan
            const uploadModal = document.getElementById('uploadBalasanModal');
            if (uploadModal) {
                uploadModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    document.getElementById('upload_id').value = button.getAttribute('data-id');
                    document.getElementById('upload_nomor').textContent = button.getAttribute('data-nomor');
                });
            }
            
            // Modal Detail (AJAX)
            const detailModal = document.getElementById('detailModal');
            if (detailModal) {
                detailModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    const id = button.getAttribute('data-id');
                    
                    // Load detail via AJAX
                    fetch('get_detail.php?id=' + id)
                        .then(response => response.text())
                        .then(data => {
                            document.getElementById('detailModalBody').innerHTML = data;
                        })
                        .catch(error => {
                            document.getElementById('detailModalBody').innerHTML = 
                                '<div class="alert alert-danger">Gagal memuat detail: ' + error + '</div>';
                        });
                });
            }
            
            // Confirm status change
            document.querySelectorAll('.btn-group a[href*="update_status"]').forEach(link => {
                link.addEventListener('click', function(e) {
                    const url = new URL(this.href);
                    const status = url.searchParams.get('status');
                    
                    if (!confirm(`Ubah status menjadi ${status}?`)) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>