<?php
// File: Home/index.php
require_once __DIR__ . '/db.php'; 

// --- LOGIKA UNTUK MENAMPILKAN DAFTAR SURAT ---
$surat_completed = [];
$download_list = null;

// Ambil parameter pencarian jika ada
$search_query = $_GET['search'] ?? '';
$search_term = '%' . trim($search_query) . '%';

// Ambil filter status jika ada
$status_filter = $_GET['status'] ?? '';

// Query dengan filter pencarian dan status
$where_conditions = [];
$bind_params = '';
$bind_values = [];

// Tambahkan kondisi untuk file_permohonan IS NOT NULL
$where_conditions[] = "file_permohonan IS NOT NULL";

if (!empty($search_query)) {
    $where_conditions[] = "(nomor LIKE ? OR nama LIKE ? OR berdasarkan_surat_dari LIKE ? OR lembaga LIKE ? OR keperluan LIKE ?)";
    $bind_params .= 'sssss';
    $bind_values = array_merge($bind_values, 
        [$search_term, $search_term, $search_term, $search_term, $search_term]
    );
}

// Filter berdasarkan status jika dipilih
if (!empty($status_filter) && in_array($status_filter, ['PENDING', 'PROCESSED', 'COMPLETED', 'REJECTED'])) {
    $where_conditions[] = "status = ?";
    $bind_params .= 's';
    $bind_values[] = $status_filter;
}

// Query dasar
$query = "SELECT id, nomor, file_balasan_path, tanggal_dibuat, nama, berdasarkan_surat_dari, lembaga, keperluan, status 
          FROM permohonan";

// Tambahkan kondisi WHERE jika ada
if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}

// Urutkan berdasarkan: COMPLETED dulu, lalu tanggal terbaru
if (empty($status_filter) && empty($search_query)) {
    $query .= " ORDER BY 
                CASE 
                    WHEN status = 'COMPLETED' THEN 1
                    WHEN status = 'PROCESSED' THEN 2
                    WHEN status = 'PENDING' THEN 3
                    WHEN status = 'REJECTED' THEN 4
                    ELSE 5
                END,
                tanggal_dibuat DESC";
} else {
    $query .= " ORDER BY tanggal_dibuat DESC";
}

// Limit hasil
$limit = empty($search_query) && empty($status_filter) ? 10 : 20;
$query .= " LIMIT ?";
$bind_params .= 'i';
$bind_values[] = $limit;

// Persiapkan dan eksekusi query
$stmt_completed = $mysqli->prepare($query);
if (!$stmt_completed) {
    die("Query preparation failed: " . $mysqli->error);
}

// Bind parameter jika ada
if (!empty($bind_params)) {
    $stmt_completed->bind_param($bind_params, ...$bind_values);
}

$stmt_completed->execute();
$result_completed = $stmt_completed->get_result();
$total_surat = $result_completed->num_rows;

// Fungsi untuk cek file dengan path yang lebih komprehensif
function checkFileExists($filename) {
    if (empty($filename)) return false;
    
    $folder = 'balasan';
    $base_filename = basename($filename);
    
    $possible_paths = [
        __DIR__ . "/uploads/{$folder}/" . $base_filename,
        __DIR__ . "/../uploads/{$folder}/" . $base_filename,
        __DIR__ . "/../admin/uploads/{$folder}/" . $base_filename,
        __DIR__ . "/../Home/uploads/{$folder}/" . $base_filename,
        $_SERVER['DOCUMENT_ROOT'] . "/uploads/{$folder}/" . $base_filename,
        $_SERVER['DOCUMENT_ROOT'] . "/Home/uploads/{$folder}/" . $base_filename
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path) && is_file($path)) {
            return true;
        }
    }
    return false;
}

// Fungsi untuk mendapatkan badge status
function getStatusBadge($status) {
    $badges = [
        'PENDING' => ['class' => 'warning', 'icon' => 'clock', 'text' => 'Menunggu'],
        'PROCESSED' => ['class' => 'info', 'icon' => 'cogs', 'text' => 'Diproses'],
        'COMPLETED' => ['class' => 'success', 'icon' => 'check-circle', 'text' => 'Selesai'],
        'REJECTED' => ['class' => 'danger', 'icon' => 'times-circle', 'text' => 'Ditolak']
    ];
    
    $status_data = $badges[$status] ?? ['class' => 'secondary', 'icon' => 'question-circle', 'text' => $status];
    
    return '<span class="badge bg-' . $status_data['class'] . '">
                <i class="fas fa-' . $status_data['icon'] . ' me-1"></i>
                ' . $status_data['text'] . '
            </span>';
}

// FUNGSI DIUBAH: untuk mendapatkan link berdasarkan status
function getLinkByStatus($row_id, $status, $file_balasan_path, $nomor) {
    $base_url = '';
    
    // Link untuk status detail selalu tersedia
    $status_link = $base_url . 'status_permohonan.php?nomor=' . urlencode($nomor);
    
    // Link view dan download
    $view_link = '#';
    $download_link = '#';
    
    // MENYESUAIKAN DENGAN download_surat.php dan view_surat.php
    if ($status === 'COMPLETED' && !empty($file_balasan_path)) {
        // Untuk status COMPLETED, gunakan file balasan
        $view_link = $base_url . 'view_surat.php?id=' . $row_id . '&type=balasan';
        $download_link = $base_url . 'download_surat.php?id=' . $row_id . '&type=balasan';
    } else {
        // Untuk status lainnya (PENDING, PROCESSED, REJECTED), gunakan file permohonan
        $view_link = $base_url . 'view_surat.php?id=' . $row_id . '&type=permohonan';
        $download_link = $base_url . 'download_surat.php?id=' . $row_id . '&type=permohonan';
    }
    
    return [
        'view' => $view_link,
        'download' => $download_link,
        'status' => $status_link
    ];
}

if ($result_completed->num_rows > 0) {
    while ($row = $result_completed->fetch_assoc()) {
        // Decode JSON nama untuk menampilkan nama pemohon
        $list_nama = json_decode($row['nama'] ?? '[]', true);
        $nama_pemohon = 'N/A';
        $nama_untuk_tampil = '';
        
        if (is_array($list_nama) && !empty($list_nama)) {
            $first_name = $list_nama[0]['nama'] ?? 'Tidak Ada Nama';
            $npm = !empty($list_nama[0]['npm']) ? ' (' . $list_nama[0]['npm'] . ')' : '';
            $nama_untuk_tampil = $first_name . $npm;
            
            $nama_pemohon = htmlspecialchars($nama_untuk_tampil);
            
            if (count($list_nama) > 1) {
                $nama_pemohon .= ' <span class="badge bg-secondary ms-1" style="font-size: 0.6rem;">+'. (count($list_nama) - 1) . '</span>';
            }
        }
        
        // Cek apakah file balasan ada di server (untuk status COMPLETED)
        $file_exists = !empty($row['file_balasan_path']) ? checkFileExists($row['file_balasan_path']) : false;
        
        // Dapatkan link berdasarkan status - MENYESUAIKAN DENGAN PARAMETER BARU
        $links = getLinkByStatus($row['id'], $row['status'], $row['file_balasan_path'], $row['nomor']);
        
        $surat_completed[] = [
            'id' => $row['id'],
            'nomor' => htmlspecialchars($row['nomor']),
            'nama_tampil' => $nama_pemohon,
            'nama_tampil_plain' => $nama_untuk_tampil,
            'berdasarkan_surat_dari' => htmlspecialchars($row['berdasarkan_surat_dari']),
            'lembaga' => htmlspecialchars($row['lembaga']),
            'keperluan' => htmlspecialchars($row['keperluan']),
            'status' => $row['status'],
            'status_badge' => getStatusBadge($row['status']),
            'file_path' => $row['file_balasan_path'],
            'file_name' => !empty($row['file_balasan_path']) ? basename($row['file_balasan_path']) : '',
            'file_exists' => $file_exists,
            'view_link' => $links['view'],
            'download_link' => $links['download'],
            'status_link' => $links['status'],
            'tanggal' => date('d F Y', strtotime($row['tanggal_dibuat']))
        ];
    }
}
$stmt_completed->close();

// Filter tambahan jika ada pencarian dalam JSON (untuk nama)
if (!empty($search_query) && !empty($surat_completed)) {
    $filtered_surat = [];
    foreach ($surat_completed as $surat) {
        $include = false;
        
        // Cek di field teks biasa
        if (stripos($surat['nomor'], $search_query) !== false ||
            stripos($surat['berdasarkan_surat_dari'], $search_query) !== false ||
            stripos($surat['lembaga'], $search_query) !== false ||
            stripos($surat['keperluan'], $search_query) !== false ||
            stripos($surat['nama_tampil_plain'], $search_query) !== false) {
            $include = true;
        }
        
        if ($include) {
            $filtered_surat[] = $surat;
        }
    }
    $surat_completed = $filtered_surat;
    $total_surat = count($surat_completed);
}

// Hitung statistik status untuk tampilan
$status_counts = [
    'COMPLETED' => 0,
    'PROCESSED' => 0,
    'PENDING' => 0,
    'REJECTED' => 0
];
foreach ($surat_completed as $surat) {
    if (isset($status_counts[$surat['status']])) {
        $status_counts[$surat['status']]++;
    }
}

// Buat HTML untuk daftar surat
if (!empty($surat_completed)) {
    $download_list = '<div class="mt-3">';
    
    // Header berdasarkan kondisi
    if (!empty($search_query)) {
        $download_list .= '<h6 class="text-center mb-3 text-warning">
                            <i class="fas fa-search me-2"></i>Hasil Pencarian: "' . htmlspecialchars($search_query) . '"
                          </h6>';
    } elseif (!empty($status_filter)) {
        $status_texts = [
            'PENDING' => 'Menunggu',
            'PROCESSED' => 'Diproses',
            'COMPLETED' => 'Selesai',
            'REJECTED' => 'Ditolak'
        ];
        $download_list .= '<h6 class="text-center mb-3 text-info">
                            <i class="fas fa-filter me-2"></i>Filter Status: ' . 
                            getStatusBadge($status_filter) . '
                          </h6>';
    } else {
        $download_list .= '<h6 class="text-center mb-2"><i class="fas fa-file-download me-2"></i>Arsip Surat</h6>';
    }
    
    // Summary status jika ada pencarian atau semua status
    if (!empty($search_query) || empty($status_filter)) {
        $download_list .= '<div class="status-summary mb-3">';
        $download_list .= '<div class="row g-2 text-center">';
        foreach ($status_counts as $status => $count) {
            if ($count > 0) {
                $download_list .= '<div class="col-3">
                                    <small class="text-light d-block">' . getStatusBadge($status) . '</small>
                                    <small class="text-light fw-bold">' . $count . '</small>
                                   </div>';
            }
        }
        $download_list .= '</div></div>';
        $download_list .= '<p class="text-center small text-light mb-3">Ditemukan ' . $total_surat . ' surat</p>';
    }
    
    $download_list .= '<div class="list-group">';
    
    foreach ($surat_completed as $surat) {
        $highlighted_nomor = $surat['nomor'];
        $highlighted_nama = $surat['nama_tampil'];
        $highlighted_surat_dari = $surat['berdasarkan_surat_dari'];
        $highlighted_lembaga = $surat['lembaga'];
        
        // Highlight untuk pencarian
        if (!empty($search_query)) {
            $highlighted_nomor = preg_replace(
                '/(' . preg_quote($search_query, '/') . ')/i',
                '<mark class="bg-warning text-dark">$1</mark>',
                $surat['nomor']
            );
            
            $highlighted_nama = preg_replace(
                '/(' . preg_quote($search_query, '/') . ')/i',
                '<mark class="bg-warning text-dark">$1</mark>',
                $surat['nama_tampil']
            );
            
            $highlighted_surat_dari = preg_replace(
                '/(' . preg_quote($search_query, '/') . ')/i',
                '<mark class="bg-warning text-dark">$1</mark>',
                $surat['berdasarkan_surat_dari']
            );
            
            $highlighted_lembaga = preg_replace(
                '/(' . preg_quote($search_query, '/') . ')/i',
                '<mark class="bg-warning text-dark">$1</mark>',
                $surat['lembaga']
            );
        }
        
        $download_list .= '<div class="list-group-item p-3 mb-2" style="background-color: rgba(255, 255, 255, 0.95); border: 1px solid rgba(0, 0, 0, 0.1); border-radius: 8px; border-left: 4px solid #' . getStatusColor($surat['status']) . ';">';
        
        // Header dengan nomor dan status
        $download_list .= '<div class="d-flex justify-content-between align-items-start mb-2">';
        $download_list .= '<div>';
        $download_list .= '<i class="fas fa-file-alt text-primary me-2"></i>';
        $download_list .= '<strong class="small text-dark d-block">' . $highlighted_nomor . '</strong>';
        $download_list .= '</div>';
        $download_list .= '<div class="text-end">';
        $download_list .= $surat['status_badge'];
        $download_list .= '</div>';
        $download_list .= '</div>';
        
        // Informasi pemohon
        $download_list .= '<div class="mb-2">';
        $download_list .= '<small class="text-muted d-block mb-1">';
        $download_list .= '<i class="fas fa-user me-1"></i> ' . $highlighted_nama;
        $download_list .= '</small>';
        $download_list .= '<small class="text-muted d-block">';
        $download_list .= '<i class="fas fa-building me-1"></i> ' . $highlighted_lembaga;
        $download_list .= '</small>';
        $download_list .= '</div>';
        
        // Informasi tambahan
        $download_list .= '<div class="mb-3">';
        $download_list .= '<small class="text-muted d-block">';
        $download_list .= '<i class="fas fa-envelope me-1"></i> Dari: ' . $highlighted_surat_dari;
        $download_list .= '</small>';
        $download_list .= '<small class="text-muted d-block">';
        $download_list .= '<i class="fas fa-calendar me-1"></i> ' . $surat['tanggal'];
        $download_list .= '</small>';
        $download_list .= '</div>';
        
        // Tombol aksi
        $download_list .= '<div class="d-flex justify-content-between align-items-center">';
        $download_list .= '<div class="btn-action-group">';
        
        // Link status detail
        $download_list .= '<a href="' . $surat['status_link'] . '" class="btn btn-sm btn-outline-info me-1" title="Lihat Detail Status" target="_blank">';
        $download_list .= '<i class="fas fa-info-circle"></i>';
        $download_list .= '</a>';
        
        // PERUBAHAN: Tombol View dan Download sekarang menyesuaikan dengan status
        if ($surat['status'] === 'COMPLETED' && $surat['file_exists']) {
            // Untuk status COMPLETED: tampilkan tombol view/download file balasan
            $download_list .= '<a href="' . $surat['view_link'] . '" target="_blank" class="btn btn-sm btn-outline-primary me-1" title="Lihat PDF Balasan">';
            $download_list .= '<i class="fas fa-eye"></i>';
            $download_list .= '</a>';
            
            $download_list .= '<a href="' . $surat['download_link'] . '" class="btn btn-sm btn-outline-success" title="Unduh PDF Balasan" onclick="return confirmDownload(\'' . addslashes($surat['nomor']) . '\')">';
            $download_list .= '<i class="fas fa-download"></i>';
            $download_list .= '</a>';
        } elseif ($surat['status'] === 'COMPLETED' && !$surat['file_exists']) {
            $download_list .= '<small class="text-warning">';
            $download_list .= '<i class="fas fa-exclamation-triangle me-1"></i> File balasan belum tersedia';
            $download_list .= '</small>';
        } elseif (in_array($surat['status'], ['PENDING', 'PROCESSED', 'REJECTED'])) {
            // Untuk status lainnya: tampilkan tombol view/download file permohonan
            $download_list .= '<a href="' . $surat['view_link'] . '" target="_blank" class="btn btn-sm btn-outline-primary me-1" title="Lihat PDF Permohonan">';
            $download_list .= '<i class="fas fa-eye"></i>';
            $download_list .= '</a>';
            
            $download_list .= '<a href="' . $surat['download_link'] . '" class="btn btn-sm btn-outline-success" title="Unduh PDF Permohonan" onclick="return confirmDownload(\'' . addslashes($surat['nomor']) . '\')">';
            $download_list .= '<i class="fas fa-download"></i>';
            $download_list .= '</a>';
        }
        
        $download_list .= '</div>';
        
        // Indikator file
        if ($surat['status'] === 'COMPLETED') {
            $download_list .= '<div>';
            $download_list .= '<small class="' . ($surat['file_exists'] ? 'text-success' : 'text-warning') . '">';
            $download_list .= '<i class="fas fa-' . ($surat['file_exists'] ? 'check-circle' : 'exclamation-triangle') . ' me-1"></i>';
            $download_list .= $surat['file_exists'] ? 'Balasan tersedia' : 'Balasan belum diupload';
            $download_list .= '</small>';
            $download_list .= '</div>';
        } else {
            $download_list .= '<div>';
            $download_list .= '<small class="text-info">';
            $download_list .= '<i class="fas fa-file-alt me-1"></i>';
            $download_list .= 'File permohonan tersedia';
            $download_list .= '</small>';
            $download_list .= '</div>';
        }
        
        $download_list .= '</div>';
        $download_list .= '</div>';
    }
    
    $download_list .= '</div>';
    
    // Footer sidebar
    if (empty($search_query) && empty($status_filter)) {
        $download_list .= '<p class="text-center small text-muted mt-2 mb-0">' . count($surat_completed) . ' surat tersedia</p>';
    } else {
        $download_list .= '<div class="text-center mt-3">';
        $download_list .= '<a href="index.php" class="btn btn-sm btn-outline-light me-2">';
        $download_list .= '<i class="fas fa-redo me-1"></i> Tampilkan Semua';
        $download_list .= '</a>';
        $download_list .= '<a href="status_permohonan.php" class="btn btn-sm btn-outline-info">';
        $download_list .= '<i class="fas fa-search me-1"></i> Cek Status Detail';
        $download_list .= '</a>';
        $download_list .= '</div>';
    }
    
    $download_list .= '</div>';
} else {
    $download_list = '<div class="alert alert-info small p-2" style="background-color: rgba(23, 162, 184, 0.2); border-color: #17a2b8;">';
    if (!empty($search_query)) {
        $download_list .= '<i class="fas fa-search me-1"></i> Tidak ditemukan surat dengan kata kunci "' . htmlspecialchars($search_query) . '".';
        $download_list .= '<br><small class="mt-1">Coba dengan nomor surat, nama pemohon, atau instansi pengirim.</small>';
    } elseif (!empty($status_filter)) {
        $download_list .= '<i class="fas fa-filter me-1"></i> Tidak ada surat dengan status ini.';
    } else {
        $download_list .= '<i class="fas fa-info-circle me-1"></i> Belum ada surat yang tersedia.';
        $download_list .= '<br><small class="mt-1">Surat akan muncul di sini setelah pengajuan permohonan.</small>';
    }
    
    $download_list .= '<div class="text-center mt-2">';
    $download_list .= '<a href="index.php" class="btn btn-sm btn-outline-warning me-2">';
    $download_list .= '<i class="fas fa-redo me-1"></i> Tampilkan Semua';
    $download_list .= '</a>';
    $download_list .= '<a href="status_permohonan.php" class="btn btn-sm btn-outline-info">';
    $download_list .= '<i class="fas fa-search me-1"></i> Cek Status Permohonan';
    $download_list .= '</a>';
    $download_list .= '</div>';
    $download_list .= '</div>';
}

// Fungsi helper untuk warna border berdasarkan status
function getStatusColor($status) {
    $colors = [
        'PENDING' => 'ffc107',    // Kuning
        'PROCESSED' => '17a2b8',  // Biru
        'COMPLETED' => '28a745',  // Hijau
        'REJECTED' => 'dc3545'    // Merah
    ];
    return $colors[$status] ?? '6c757d'; // Abu-abu default
}

// Hitung jumlah surat COMPLETED untuk tampilan awal
$query_seasal = "SELECT COUNT(*) as total_seasal FROM permohonan WHERE status = 'COMPLETED' AND file_permohonan IS NOT NULL";
$result_seasal = $mysqli->query($query_seasal);
$row_seasal = $result_seasal->fetch_assoc();
$jumlah_surat_seasal = $row_seasal['total_seasal'] ?? 0;
?>

<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>HALAMAN MASUK – Badan Kesbangpol</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"> 
<script>
// Fungsi konfirmasi download
function confirmDownload(nomorSurat) {
    return confirm(`Anda akan mengunduh surat:\n${nomorSurat}\n\nKlik OK untuk melanjutkan.`);
}
</script>
<style>
/* === FONT RESET & BODY SETUP === */
body {
  margin: 0;
  padding: 0;
  font-family: 'Inter', sans-serif;
  color: #ffffff; 
  background: url('../assets/background tampilan.png') center/cover no-repeat fixed;
  opacity: 0; 
  transition: opacity 0.5s ease-out; 
}
body.fade-out {
  opacity: 0 !important; 
  transition: opacity 0.4s ease-in; 
}

/* OVERLAY BIRU GELAP */
.overlay-bg {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0, 64, 128, 0.8); /* Deep Blue: #004080 */
  backdrop-filter: blur(5px); 
  z-index: 0;
}

/* === HEADER & NAVBAR === */
.header-top {
  width: 100%;
  background: #004080; 
  padding: 16px 80px; 
  color: #fff; 
  font-size: 20px;
  font-weight: 600;
  display: flex; 
  align-items: center;
  z-index: 10;
  position: relative;
}
.header-top img {
    height: 40px; 
    margin-right: 15px;
}

.navbar-kesbang {
  padding: 15px 80px;
  display: flex;
  gap: 30px;
  background: #ffffff; 
  box-shadow: 0 0 4px rgba(0, 0, 0, 0.1); 
  z-index: 10;
  position: relative;
}
.navbar-kesbang a {
  color: #004080;
  font-weight: 500;
  text-decoration: none;
  font-size: 16px;
  padding: 5px 0;
  position: relative;
  transition: color 0.3s ease;
}

.navbar-kesbang a::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 0;
    width: 100%;
    height: 3px;
    background-color: #FFC300; 
    transform: scaleX(0); 
    transition: transform 0.3s ease-out;
}

.navbar-kesbang a:hover {
    color: #FFC300 !important;
}

.navbar-kesbang a:hover::after {
    transform: scaleX(1); 
}

.navbar-kesbang a[href="#"],
.navbar-kesbang a[href="index.php"] {
    font-weight: 700 !important;
    color: #FFC300 !important;
}
.navbar-kesbang a[href="#"]::after,
.navbar-kesbang a[href="index.php"]::after {
    transform: scaleX(1);
}
/* END CSS NAVBAR */

/* TAMBAHAN: Status Summary */
.status-summary {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    padding: 10px;
    border: 1px solid rgba(255, 255, 255, 0.2);
}
.status-summary .badge {
    font-size: 0.7rem;
    padding: 4px 8px;
    margin-bottom: 5px;
}

/* WELCOME CONTAINER */
.welcome-container {
  position: relative;
  text-align: center;
  z-index: 5;
  color: #fff;
  min-height: calc(100vh - 200px); 
  padding-top: 15vh; 
  padding-bottom: 50px;
  width: 100%;
  transition: all 0.3s ease-in-out;
}

.welcome-container.with-sidebar {
  margin-left: 400px; /* Geser konten saat sidebar terbuka */
  width: calc(100% - 400px);
}

.welcome-container h1 {
  font-size: 60px; 
  font-weight: 800; 
  margin-bottom: 15px;
  color: #fff;
  text-shadow: 0 4px 10px rgba(0,0,0,0.5);
}

.welcome-container h2 {
  font-size: 40px;
  color: #FFC300; 
  font-weight: 700;
  text-shadow: 0 4px 10px rgba(0,0,0,0.5);
}

/* STYLE UNTUK ARSIP INFO (SEPERTI DI FOTO) */
.arsip-info-box {
  background-color: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 195, 0, 0.3);
  border-radius: 15px;
  padding: 30px;
  margin-top: 30px;
  max-width: 800px;
  margin-left: auto;
  margin-right: auto;
}

.arsip-title {
  color: #FFC300;
  font-weight: 700;
  margin-bottom: 20px;
  font-size: 24px;
  border-bottom: 2px solid rgba(255, 195, 0, 0.5);
  padding-bottom: 10px;
}

.arsip-description {
  color: #ffffff;
  font-size: 16px;
  line-height: 1.6;
  margin-bottom: 25px;
}

.checklist-container {
  background-color: rgba(0, 64, 128, 0.3);
  border-radius: 10px;
  padding: 20px;
  margin-bottom: 25px;
  border-left: 4px solid #FFC300;
}

.checklist-item {
  display: flex;
  align-items: center;
  margin-bottom: 10px;
  font-size: 16px;
}

.checklist-item input[type="checkbox"] {
  margin-right: 10px;
  transform: scale(1.3);
}

.btn-arsip-main {
  background-color: #FFC300;
  color: #004080;
  border: none;
  padding: 12px 30px;
  font-size: 18px;
  font-weight: 600;
  border-radius: 8px;
  transition: all 0.3s ease;
  margin-bottom: 20px;
}

.btn-arsip-main:hover {
  background-color: #ffb300;
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(255, 195, 0, 0.4);
}

.tip-box {
  background-color: rgba(23, 162, 184, 0.2);
  border: 1px solid rgba(23, 162, 184, 0.5);
  border-radius: 8px;
  padding: 15px;
  margin-top: 20px;
  font-size: 14px;
}

.tip-box i {
  color: #17a2b8;
  margin-right: 10px;
}

/* ======================================================= */
/* CSS Sidebar untuk Daftar Surat - DIKIRI */
/* ======================================================= */
.download-sidebar {
    position: fixed;
    top: 150px;
    left: 0; 
    width: 400px; 
    height: auto;
    max-height: 75vh; /* Maksimal 75% tinggi viewport */
    
    /* Efek Glassmorphism */
    background-color: rgba(0, 64, 128, 0.95);
    color: #fff; 
    backdrop-filter: blur(15px);
    box-shadow: 4px 0 20px rgba(0, 0, 0, 0.5);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-right: 3px solid #FFC300;

    padding: 20px;
    border-radius: 0 15px 15px 0;
    z-index: 10;
    transform: translateX(-400px); /* Sembunyikan ke kiri secara default */
    transition: transform 0.3s ease-in-out;
    
    /* TAMBAHKAN UNTUK SCROLL */
    overflow-y: auto; /* Aktifkan scroll vertikal */
    overflow-x: hidden; /* Nonaktifkan scroll horizontal */
}

/* ========== STYLING SCROLLBAR CUSTOM ========== */
.download-sidebar::-webkit-scrollbar {
    width: 8px; /* Lebar scrollbar */
}

.download-sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1); /* Warna track */
    border-radius: 10px;
    margin: 5px 0;
}

.download-sidebar::-webkit-scrollbar-thumb {
    background: #FFC300; /* Warna scroll thumb */
    border-radius: 10px;
    border: 2px solid rgba(0, 64, 128, 0.3); /* Border untuk kontras */
}

.download-sidebar::-webkit-scrollbar-thumb:hover {
    background: #ffb300; /* Warna saat hover */
    cursor: pointer;
}

/* Untuk Firefox */
.download-sidebar {
    scrollbar-width: thin; /* Ukuran scrollbar */
    scrollbar-color: #FFC300 rgba(255, 255, 255, 0.1); /* thumb track */
}

/* Header sidebar tetap di atas */
.sidebar-header {
    position: sticky;
    top: 0;
    background: linear-gradient(to bottom, 
        rgba(0, 64, 128, 1) 0%, 
        rgba(0, 64, 128, 0.95) 90%, 
        rgba(0, 64, 128, 0) 100%);
    padding-bottom: 15px;
    margin-bottom: 10px;
    z-index: 2;
}

/* Konten sidebar yang discroll */
.sidebar-content {
    flex: 1;
    overflow-y: auto;
    padding-right: 5px;
    max-height: calc(100% - 150px);
}

/* Footer sidebar tetap di bawah */
.sidebar-footer {
    position: sticky;
    bottom: 0;
    background: linear-gradient(to top, 
        rgba(0, 64, 128, 1) 0%, 
        rgba(0, 64, 128, 0.95) 90%, 
        rgba(0, 64, 128, 0) 100%);
    padding-top: 15px;
    margin-top: 10px;
    z-index: 2;
}

/* Pastikan list group di dalam konten tidak terlalu tinggi */
.sidebar-content .list-group {
    max-height: none !important; /* Hapus max-height sebelumnya */
    overflow-y: visible;
}

/* Perbaiki scroll untuk list group */
.sidebar-content .list-group::-webkit-scrollbar {
    width: 6px;
}

.sidebar-content .list-group::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
}

.sidebar-content .list-group::-webkit-scrollbar-thumb {
    background: rgba(255, 195, 0, 0.5);
    border-radius: 10px;
}

/* Style untuk judul sidebar */
.download-sidebar h5 {
    color: #FFC300; 
    font-weight: 700;
    border-bottom: 2px solid rgba(255, 195, 0, 0.3);
    padding-bottom: 10px;
    margin-bottom: 15px;
}

/* Form pencarian dan filter */
.search-filter-form {
    background: rgba(255, 255, 255, 0.15);
    border-radius: 8px;
    padding: 10px;
    margin-bottom: 15px;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.search-filter-form .input-group {
    background: transparent;
}

.search-filter-form .form-control {
    background: rgba(255, 255, 255, 0.95);
    border: 1px solid rgba(0, 0, 0, 0.1);
    color: #004080;
    font-size: 0.9rem;
    padding: 8px 12px;
}

.search-filter-form .form-control:focus {
    background: white;
    border-color: #FFC300;
    box-shadow: 0 0 0 0.2rem rgba(255, 195, 0, 0.25);
}

.search-filter-form .btn {
    background: #FFC300;
    border-color: #FFC300;
    color: #004080;
    font-weight: 600;
    padding: 8px 15px;
}

.search-filter-form .btn:hover {
    background: #ffb300;
    border-color: #ffb300;
}

/* Filter status */
.filter-status-group {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 10px;
}

.filter-status-group .btn {
    padding: 4px 10px;
    font-size: 0.75rem;
    border-radius: 4px;
    flex: 1;
}

.filter-status-group .btn.active {
    font-weight: bold;
    box-shadow: 0 0 0 2px rgba(255, 195, 0, 0.5);
}

/* Tombol reset pencarian/filter */
.btn-reset {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.3);
    color: #fff;
    font-size: 0.8rem;
    padding: 5px 10px;
    margin-top: 8px;
    text-decoration: none;
    border-radius: 4px;
    display: inline-block;
    transition: all 0.2s;
}

.btn-reset:hover {
    background: rgba(255, 255, 255, 0.2);
    color: #FFC300;
    text-decoration: none;
}

/* Style untuk list group */
.download-sidebar .list-group {
    border-radius: 8px;
    overflow: hidden;
}

.download-sidebar .list-group-item {
    background-color: rgba(255, 255, 255, 0.95);
    border: 1px solid rgba(0, 0, 0, 0.1);
    transition: all 0.2s ease;
    border-radius: 5px !important;
    margin-bottom: 8px;
    padding: 10px 12px;
}

.download-sidebar .list-group-item:hover {
    background-color: #e8f5e9;
    transform: translateX(5px);
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
}

/* Tombol action untuk lihat dan download */
.btn-action-group {
    display: flex;
    gap: 5px;
    margin-top: 5px;
}

.btn-action-group .btn {
    padding: 2px 8px;
    font-size: 0.8rem;
}

/* Informasi surat dalam list */
.list-group-item .surat-info {
    font-size: 0.85rem;
    line-height: 1.4;
}

.list-group-item .surat-nomor {
    font-weight: 600;
    color: #004080;
    font-size: 0.9rem;
}

.list-group-item .surat-pemohon {
    color: #666;
    margin-top: 2px;
}

.list-group-item .surat-dari {
    color: #888;
    font-size: 0.8rem;
    margin-top: 2px;
    font-style: italic;
}

.list-group-item .surat-tanggal {
    color: #999;
    font-size: 0.75rem;
}

/* Warning untuk file tidak ditemukan */
.file-warning {
    color: #dc3545;
    font-size: 0.75rem;
    margin-top: 5px;
}

/* Highlight untuk hasil pencarian */
mark.bg-warning {
    padding: 1px 3px;
    border-radius: 2px;
    font-weight: bold;
}

/* Scrollbar styling */
.download-sidebar .list-group::-webkit-scrollbar {
    width: 6px;
}

.download-sidebar .list-group::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 10px;
}

.download-sidebar .list-group::-webkit-scrollbar-thumb {
    background: #FFC300;
    border-radius: 10px;
}

.download-sidebar .list-group::-webkit-scrollbar-thumb:hover {
    background: #ffb300;
}

.download-sidebar.open {
    transform: translateX(0); /* Tampilkan */
}
.download-sidebar.collapsed {
    transform: translateX(-400px); /* Sembunyikan ke kiri */
}

/* TOMBOL GESER SIDEBAR - DIKANAN SIDEBAR */
.sidebar-toggler {
    position: absolute;
    top: 50%;
    right: -45px; /* Tombol di kanan sidebar */
    transform: translateY(-50%);
    background: #004080;
    color: #fff;
    border: none;
    padding: 15px 10px 15px 15px;
    border-radius: 0 8px 8px 0;
    cursor: pointer;
    font-size: 1.2rem;
    line-height: 1;
    z-index: 11;
    box-shadow: 2px 0 5px rgba(0, 0, 0, 0.2);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 60px;
}

.sidebar-toggler:hover {
    background: #003366;
    padding-left: 18px;
    padding-right: 12px;
}

.sidebar-toggler i {
    transition: transform 0.3s ease;
}

/* Efek saat sidebar terbuka */
.download-sidebar.open .sidebar-toggler i {
    transform: rotate(180deg);
}

/* ======================================================= */

/* === STYLE UNTUK CONTACT INFO & FOOTER === */
.footer-container {
    padding: 20px;
    background-color: rgba(0, 0, 0, 0.75); 
    position: relative;
    z-index: 5;
    width: 100%;
    transition: all 0.3s ease-in-out;
}

.footer-container.with-sidebar {
    margin-left: 400px;
    width: calc(100% - 400px);
}

.contact-info-footer p {
    margin-bottom: 5px;
    font-size: 0.95rem;
}
/* ======================================================= */

/* Responsive adjustments */
@media (max-width: 1200px) {
    .download-sidebar {
        width: 350px;
        transform: translateX(-350px);
    }
    .download-sidebar.collapsed {
        transform: translateX(-350px);
    }
    .welcome-container.with-sidebar {
        margin-left: 350px;
        width: calc(100% - 350px);
    }
    .footer-container.with-sidebar {
        margin-left: 350px;
        width: calc(100% - 350px);
    }
}

@media (max-width: 992px) {
    .header-top, .navbar-kesbang {
        padding-left: 30px;
        padding-right: 30px;
    }
    .welcome-container {
        padding-top: 100px;
    }
    .welcome-container h1 {
        font-size: 40px;
    }
    .welcome-container h2 {
        font-size: 28px;
    }
    .download-sidebar {
        width: 320px;
        transform: translateX(-320px);
    }
    .download-sidebar.collapsed {
        transform: translateX(-320px);
    }
    .sidebar-toggler {
        right: -40px;
        padding: 12px 8px 12px 12px;
    }
    .sidebar-content {
        max-height: calc(100% - 140px);
    }
    .welcome-container.with-sidebar {
        margin-left: 320px;
        width: calc(100% - 320px);
    }
    .footer-container.with-sidebar {
        margin-left: 320px;
        width: calc(100% - 320px);
    }
    .arsip-info-box {
        padding: 20px;
        margin: 20px;
    }
}

@media (max-width: 768px) {
    .download-sidebar {
        width: 90%;
        max-width: 320px;
        top: 150px;
        height: 80vh; /* 80% tinggi viewport di mobile */
        max-height: 80vh;
        border-radius: 0 15px 15px 0;
        left: 0;
        transform: translateX(-100%);
        transition: transform 0.3s ease-in-out;
    }
    .sidebar-content {
        height: calc(100% - 150px);
        max-height: calc(100% - 150px);
    }
    .download-sidebar.open {
        transform: translateX(0);
    }
    .download-sidebar.collapsed {
        transform: translateX(-100%);
    }
    .sidebar-toggler {
        top: 50%;
        right: -38px;
        border-radius: 0 8px 8px 0;
    }
    .welcome-container.with-sidebar,
    .footer-container.with-sidebar {
        margin-left: 0;
        width: 100%;
    }
    .welcome-container h1 {
        font-size: 32px;
    }
    .welcome-container h2 {
        font-size: 24px;
    }
    .arsip-title {
        font-size: 20px;
    }
    .btn-arsip-main {
        padding: 10px 20px;
        font-size: 16px;
    }
}

@media (max-width: 480px) {
    .download-sidebar {
        width: 95%;
        padding: 15px;
    }
    .search-filter-form {
        padding: 8px;
    }
    .sidebar-toggler {
        padding: 10px 6px 10px 10px;
        font-size: 1rem;
    }
    .sidebar-header,
    .sidebar-footer {
        padding: 10px 0;
    }
    .sidebar-content {
        height: calc(100% - 130px);
    }
}
</style>
</head>

<body>

<div class="overlay-bg"></div>

<div class="header-top">
    <img src="../assets/Kesbang.png" alt="Logo Kesbangpol">
    BADAN KESATUAN BANGSA DAN POLITIK KOTA BOGOR
</div>

<div class="navbar-kesbang">
    <a href="index.php">HOME</a>
    <a href="profil.php">PROFIL</a>
    <a href="pengisian_surat.php">PENGISIAN SURAT</a>
    <a href="contoh_gambaran_surat.php">CONTOH GAMBARAN SURAT</a>
    <a href="login.php">LOGIN</a>
</div>

<!-- Sidebar untuk Daftar Surat - DIKIRI -->
<!-- Sidebar akan disembunyikan secara default dan hanya akan muncul saat tombol "Buka Arsip Surat" diklik -->
<div class="download-sidebar collapsed" id="downloadSidebar">
    <button class="sidebar-toggler" id="sidebarToggle" title="Buka/Tutup Daftar Surat">
        <i class="fas fa-chevron-right"></i>
    </button>

  <!-- HEADER SIDEBAR - TETAP DI ATAS -->
<div class="sidebar-header">
    <h5 class="mb-2"><i class="fas fa-file-archive me-2"></i> Arsip & Status Surat</h5>
    
    <?php 
    if (!empty($search_query)) {
        echo '<p class="text-light small mb-2" style="opacity: 0.9;">';
        echo 'Hasil pencarian untuk: <strong>"' . htmlspecialchars($search_query) . '"</strong><br>';
        echo 'Menampilkan semua status permohonan.';
        echo '</p>';
    } elseif (!empty($status_filter)) {
        echo '<p class="text-light small mb-2" style="opacity: 0.9;">';
        echo 'Filter status: <strong>' . getStatusBadge($status_filter) . '</strong><br>';
        echo 'Hanya menampilkan surat dengan status ini.';
        echo '</p>';
    } else {
        echo '<p class="text-light small mb-2" style="opacity: 0.9;">';
        echo 'Menampilkan arsip surat dengan status <strong>COMPLETED</strong> terlebih dahulu.<br>';
        echo 'Gunakan Logo " i " yang ada di bawah untuk lihat detail status surat permohonan Anda.';
        echo '</p>';
    }
    ?>
        
        <!-- Form Pencarian dan Filter -->
        <form method="get" action="" class="search-filter-form mb-3">
            <div class="input-group">
                <input type="text" 
                       name="search" 
                       class="form-control" 
                       placeholder="Cari nomor, nama, atau instansi..." 
                       value="<?= htmlspecialchars($search_query); ?>"
                       aria-label="Cari surat">
                <button class="btn btn-warning" type="submit">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </form>
    </div>
    
    <!-- KONTEN UTAMA - DAPAT DISCROLL -->
    <div class="sidebar-content">
        <?php if ($download_list): ?>
            <?= $download_list; ?>
        <?php else: ?>
            <div class="alert alert-warning small p-3" style="background-color: rgba(255, 254, 253, 0.9);"> 
                <?php if (!empty($search_query)): ?>
                    Tidak ditemukan surat dengan kata kunci "<?= htmlspecialchars($search_query); ?>"
                <?php elseif (!empty($status_filter)): ?>
                    Tidak ada surat dengan status "<?= $status_filter; ?>"
                <?php else: ?>
                    Belum ada surat yang tersedia untuk saat ini.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- FOOTER SIDEBAR - TETAP DI BAWAH -->
    <div class="sidebar-footer border-top border-light" 
         style="border-color: rgba(209, 50, 50, 0.2) !important;">
        <p class="text-center small text-light mb-2">
            <?php if (!empty($search_query)): ?>
                Menampilkan semua status permohonan berdasarkan pencarian
            <?php elseif (!empty($status_filter)): ?>
                Hanya menampilkan surat dengan status "<?= $status_filter; ?>"
            <?php endif; ?>
    </div>
</div>

<div class="welcome-container" id="welcomeContainer">
    <div class="container">
        <h1>Selamat Datang</h1>
        <h2>Layanan Surat Izin Penelitian, Riset dan Magang</h2>
        
        <div class="row justify-content-center mt-5">
            <div class="col-md-10">
                <div class="arsip-info-box">
                    <!-- Judul Arsip -->
                    <h3 class="arsip-title">
                        <i class="fas fa-archive me-2"></i>Arsip Surat Balasan
                    </h3>
                    
                    <!-- Informasi Arsip -->
                    <div class="arsip-description">
                        <p>Sistem akan menampilkan arsip surat balasan yang telah diupload oleh admin.<br>
                           Surat dengan status <span class="badge bg-success">SELESAI</span> akan muncul di halaman utama.</p>
                    </div>
                    
                    <!-- Checklist -->
                    <div class="checklist-container">
                        <div class="checklist-item">
                            <input type="checkbox" id="surat1" <?php echo $jumlah_surat_seasal > 0 ? 'checked' : ''; ?> disabled>
                            <label for="surat1" class="text-light"><?php echo $jumlah_surat_seasal; ?> surat tersedia dalam arsip</label>
                        </div>
                        <div class="checklist-item">
                            <input type="checkbox" id="surat2" checked disabled>
                            <label for="surat2" class="text-light">Buka Arsip Surat</label>
                        </div>
                    </div>
                    
                    <!-- Tombol Buka Arsip -->
                    <div class="text-center">
                        <button onclick="toggleArsipSurat()" class="btn btn-arsip-main" id="btnArsipSurat">
                            <i class="fas fa-folder-open me-2"></i> Buka Arsip Surat
                        </button>
                    </div>
                    
                    <!-- Tip Box -->
                    <div class="tip-box text-center">
                        <i class="fas fa-lightbulb"></i>
                        <span class="text-light">Tip: Gunakan kolom pencarian Arsip & Status Surat untuk melacak permohonan Anda </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Jika ada pencarian atau filter, tampilkan info tambahan -->
        <?php if (!empty($search_query) || !empty($status_filter)): ?>
            <div class="row justify-content-center mt-4">
                <div class="col-md-8 col-lg-6">
                    <div class="alert alert-info bg-transparent border-info text-center">
                        <h5 class="text-warning">
                            <i class="fas fa-filter me-2"></i>
                            <?php if (!empty($search_query) && !empty($status_filter)): ?>
                                Filter Aktif: Pencarian & Status
                            <?php elseif (!empty($search_query)): ?>
                                Hasil Pencarian
                            <?php else: ?>
                                Filter Status Aktif
                            <?php endif; ?>
                        </h5>
                        <?php if (!empty($search_query)): ?>
                            <p class="mb-1">Kata kunci: <strong>"<?= htmlspecialchars($search_query); ?>"</strong></p>
                        <?php endif; ?>
                        <?php if (!empty($status_filter)): ?>
                            <p class="mb-1">Status: <?= getStatusBadge($status_filter); ?></p>
                        <?php endif; ?>
                        <p class="mb-0">Ditemukan: <span class="badge bg-warning text-dark"><?= $total_surat; ?> permohonan</span></p>
                        <div class="mt-2">
                            <a href="index.php" class="btn btn-sm btn-outline-warning me-2">
                                <i class="fas fa-redo me-1"></i> Tampilkan Semua
                            </a>
                            <a href="status_permohonan.php" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-search me-1"></i> Cek Status Detail
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="footer-container" id="footerContainer">
    <div class="container">
        <?php 
        require_once __DIR__ . '/contact_info_html.php'; 
        ?> 
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Fade-in saat halaman dimuat
    document.body.style.opacity = 1;
    
    // =======================================================
    // Logika Toggle Sidebar Daftar Surat - DIKIRI
    // =======================================================
    const sidebar = document.getElementById('downloadSidebar');
    const toggler = document.getElementById('sidebarToggle');
    const welcomeContainer = document.getElementById('welcomeContainer');
    const footerContainer = document.getElementById('footerContainer');
    const btnArsipSurat = document.getElementById('btnArsipSurat');

    // SIDEBAR DIBUAT TERTUTUP SECARA DEFAULT
    if (sidebar && toggler && btnArsipSurat) {
        
        function updateUIState() {
            const is_open = !sidebar.classList.contains('collapsed');
            const icon = toggler.querySelector('i');
            const sidebarIcon = btnArsipSurat.querySelector('i');
            
            // Update icon tombol sidebar
            if (icon) {
                icon.className = is_open ? 'fas fa-chevron-right' : 'fas fa-chevron-left';
            }
            toggler.title = is_open ? 'Tutup Daftar Surat' : 'Buka Daftar Surat';
            
            // Update tombol "Buka Arsip Surat"
            if (sidebarIcon) {
                sidebarIcon.className = is_open ? 'fas fa-times me-2' : 'fas fa-folder-open me-2';
            }
            btnArsipSurat.innerHTML = is_open ? 
                '<i class="fas fa-times me-2"></i> Tutup Arsip Surat' : 
                '<i class="fas fa-folder-open me-2"></i> Buka Arsip Surat';
            
            // Update kelas untuk konten utama
            if (welcomeContainer) {
                if (is_open && window.innerWidth >= 768) {
                    welcomeContainer.classList.add('with-sidebar');
                    if (footerContainer) {
                        footerContainer.classList.add('with-sidebar');
                    }
                } else {
                    welcomeContainer.classList.remove('with-sidebar');
                    if (footerContainer) {
                        footerContainer.classList.remove('with-sidebar');
                    }
                }
            }
        }
        
        // SIDEBAR DIBUAT TERTUTUP SECARA DEFAULT
        // Hanya buka jika ada parameter pencarian atau filter
        const hasSearchQuery = "<?= !empty($search_query) ? 'true' : 'false'; ?>" === 'true';
        const hasStatusFilter = "<?= !empty($status_filter) ? 'true' : 'false'; ?>" === 'true';
        
        if (hasSearchQuery || hasStatusFilter) {
            // Jika ada pencarian atau filter, buka sidebar
            sidebar.classList.remove('collapsed');
            sidebar.classList.add('open');
        } else {
            // Default: sidebar tertutup
            sidebar.classList.add('collapsed');
            sidebar.classList.remove('open');
        }
        updateUIState();

        // Toggle sidebar saat tombol toggler diklik
        toggler.addEventListener('click', function() {
            if (sidebar.classList.contains('collapsed')) {
                sidebar.classList.remove('collapsed');
                sidebar.classList.add('open');
            } else {
                sidebar.classList.add('collapsed');
                sidebar.classList.remove('open');
            }
            updateUIState();
        });
        
        // Auto-scroll ke atas saat sidebar dibuka
        const sidebarContent = document.querySelector('.sidebar-content');
        if (sidebarContent) {
            toggler.addEventListener('click', function() {
                if (!sidebar.classList.contains('collapsed')) {
                    // Scroll ke atas saat sidebar dibuka
                    setTimeout(() => {
                        sidebarContent.scrollTop = 0;
                    }, 300);
                }
            });
        }
    }
    
    // 2. Tangani klik pada tautan untuk fade-out
    document.querySelectorAll('.navbar-kesbang a').forEach(link => {
        link.addEventListener('click', function(e) {
            if (this.href !== '#' && this.href.indexOf(window.location.pathname) === -1) { 
                e.preventDefault();
                document.body.classList.add('fade-out');
                
                setTimeout(() => {
                    window.location.href = this.href;
                }, 400);
            }
        });
    });

    // 3. Auto-focus pada field pencarian jika ada query
    <?php if (!empty($search_query)): ?>
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.focus();
            searchInput.select();
        }
    <?php endif; ?>

    // 4. Auto-hide pesan hasil pencarian setelah 5 detik
    <?php if (!empty($search_query) || !empty($status_filter)): ?>
        setTimeout(() => {
            const searchAlert = document.querySelector('.alert.alert-info.bg-transparent');
            if (searchAlert) {
                searchAlert.style.opacity = '0';
                searchAlert.style.transition = 'opacity 1s ease';
                setTimeout(() => {
                    if (searchAlert.parentNode) {
                        searchAlert.parentNode.removeChild(searchAlert);
                    }
                }, 1000);
            }
        }, 5000);
    <?php endif; ?>
    
    // 5. Toggle sidebar dengan tombol keyboard (Alt + A)
    document.addEventListener('keydown', function(e) {
        if (e.altKey && e.key === 'a' || e.altKey && e.key === 'A') {
            const sidebar = document.getElementById('downloadSidebar');
            const toggler = document.getElementById('sidebarToggle');
            if (sidebar && toggler) {
                toggler.click();
                e.preventDefault();
            }
        }
        
        // Tutup sidebar dengan tombol ESC
        if (e.key === 'Escape') {
            const sidebar = document.getElementById('downloadSidebar');
            const toggler = document.getElementById('sidebarToggle');
            if (sidebar && toggler && !sidebar.classList.contains('collapsed')) {
                toggler.click();
            }
        }
    });
    
    // 6. Refresh otomatis setiap 30 detik jika ada pencarian aktif
    <?php if (!empty($search_query) || !empty($status_filter)): ?>
        setTimeout(() => {
            location.reload();
        }, 30000);
    <?php endif; ?>
    
    // 7. Tooltip untuk tombol info
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // 8. Tutup sidebar saat klik di luar (untuk mobile)
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('downloadSidebar');
        const toggler = document.getElementById('sidebarToggle');
        
        if (sidebar && !sidebar.classList.contains('collapsed') && 
            window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && e.target !== toggler) {
                toggler.click();
            }
        }
    });
});

// Fungsi untuk toggle arsip surat (dipanggil dari tombol di halaman utama)
function toggleArsipSurat() {
    const sidebar = document.getElementById('downloadSidebar');
    const toggler = document.getElementById('sidebarToggle');
    
    if (sidebar && toggler) {
        // Trigger klik pada toggler sidebar
        toggler.click();
    }
}

// Fungsi untuk toggle sidebar (untuk kompatibilitas dengan kode lama)
window.toggleSidebar = function() {
    toggleArsipSurat();
};
</script>
</body>
</html>