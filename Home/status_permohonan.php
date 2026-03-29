<?php
// File: Home/status_permohonan.php
require_once __DIR__ . '/db.php';

// Ambil ID dari parameter
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$nomor = isset($_GET['nomor']) ? $_GET['nomor'] : '';

if ($id === 0 && empty($nomor)) {
    header('Location: index.php');
    exit;
}

// Query untuk mencari permohonan
if ($id > 0) {
    $query = "SELECT * FROM permohonan WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $id);
} else {
    $query = "SELECT * FROM permohonan WHERE nomor LIKE ?";
    $stmt = $mysqli->prepare($query);
    $search_nomor = "%" . $nomor . "%";
    $stmt->bind_param("s", $search_nomor);
}

$stmt->execute();
$result = $stmt->get_result();
$permohonan = $result->fetch_assoc();
$stmt->close();

if (!$permohonan) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Permohonan Tidak Ditemukan - Sikesbang</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    </head>
    <body class="bg-light">
        <div class="container py-5">
            <div class="card shadow">
                <div class="card-header bg-danger text-white">
                    <h4 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i> Permohonan Tidak Ditemukan</h4>
                </div>
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-search fa-3x text-muted"></i>
                    </div>
                    <h5 class="mb-3">Permohonan dengan ID/Nomor tersebut tidak ditemukan</h5>
                    <p class="text-muted">Pastikan Anda memasukkan nomor permohonan yang benar.</p>
                    <a href="index.php" class="btn btn-primary">Kembali ke Beranda</a>
                    <a href="pengisian_surat.php" class="btn btn-outline-primary ms-2">Ajukan Permohonan Baru</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Decode nama pemohon - DIPERBAIKI untuk struktur baru
$list_nama = [];
if (!empty($permohonan['nama'])) {
    $decoded = json_decode($permohonan['nama'], true);
    
    if (is_array($decoded) && !empty($decoded)) {
        $list_nama = $decoded;
    } else if (is_string($permohonan['nama'])) {
        // Fallback untuk data lama
        $list_nama[] = [
            'nama' => $permohonan['nama'],
            'npm' => '',
            'pengenal_type' => 'NPM'
        ];
    }
}

// Tentukan judul halaman berdasarkan status permohonan
$status_text = '';
switch($permohonan['status']) {
    case 'PENDING': 
        $status_text = 'Menunggu Diproses';
        break;
    case 'PROCESSED': 
        $status_text = 'Sedang Diproses';
        break;
    case 'COMPLETED': 
        $status_text = 'Selesai';
        break;
    case 'REJECTED': 
        $status_text = 'Ditolak';
        break;
    default:
        $status_text = 'Status Permohonan';
}
$page_title = "Status: $status_text - " . htmlspecialchars($permohonan['nomor']) . " - Sikesbang";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { 
            background-color: #f8f9fa; 
            font-family: 'Inter', sans-serif; 
            background: url('../assets/background tampilan.png') no-repeat center center fixed;
            background-size: cover;
        }
        .status-card { 
            border-radius: 10px; 
            margin-bottom: 20px; 
        }
        .status-pending { background-color: #fff3cd; border-color: #ffc107; }
        .status-processed { background-color: #d1ecf1; border-color: #17a2b8; }
        .status-completed { background-color: #d4edda; border-color: #28a745; }
        .status-rejected { background-color: #f8d7da; border-color: #dc3545; }
        .file-download { 
            border: 1px solid #dee2e6; 
            border-radius: 5px; 
            padding: 15px; 
            margin-bottom: 10px; 
            background-color: white;
        }
        .card {
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: none;
        }
        .pengenal-info {
            font-size: 0.85rem;
            color: #6c757d;
            background-color: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
            border-left: 3px solid #007bff;
        }
        /* Gaya khusus untuk tampilan data pemohon seperti di foto */
        .pemohon-list {
            list-style-type: decimal;
            padding-left: 1.5rem;
            margin-bottom: 0;
        }
        .pemohon-list li {
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #eee;
        }
        .pemohon-list li:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        .pemohon-nama {
            font-weight: bold;
            display: block;
        }
        .pemohon-pengenal {
            font-size: 0.9em;
            color: #555;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><i class="fas fa-file-alt me-2"></i> Status Permohonan Surat Keterangan</h4>
                    <div class="d-flex align-items-center">
                        <span class="badge bg-white text-primary me-3">ID: <?= $permohonan['id'] ?></span>
                        <button onclick="window.print()" class="btn btn-light btn-sm">
                            <i class="fas fa-print me-1"></i> Cetak
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <!-- Status Indicator -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <?php
                                $status_color = '';
                                $status_icon = '';
                                
                                switch($permohonan['status']) {
                                    case 'PENDING': 
                                        $status_color = 'warning';
                                        $status_icon = 'clock';
                                        break;
                                    case 'PROCESSED': 
                                        $status_color = 'info';
                                        $status_icon = 'cogs';
                                        break;
                                    case 'COMPLETED': 
                                        $status_color = 'success';
                                        $status_icon = 'check-circle';
                                        break;
                                    case 'REJECTED': 
                                        $status_color = 'danger';
                                        $status_icon = 'times-circle';
                                        break;
                                }
                                ?>
                                <h5 class="mb-2">
                                    <span class="badge bg-<?= $status_color ?> p-2">
                                        <i class="fas fa-<?= $status_icon ?> me-2"></i>
                                        <?= $status_text ?>
                                    </span>
                                </h5>
                            </div>
                            <div class="text-end">
                                <div class="text-muted small">Nomor Surat</div>
                                <div class="fw-bold"><?= htmlspecialchars($permohonan['nomor']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Info Permohonan -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i> Informasi Permohonan</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <th width="45%">Tanggal Pengajuan</th>
                                        <td><?= date('d F Y H:i', strtotime($permohonan['tanggal_dibuat'])) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Berdasarkan Surat</th>
                                        <td><?= htmlspecialchars($permohonan['berdasarkan_surat_dari']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Nomor Surat</th>
                                        <td><?= htmlspecialchars($permohonan['nomor_surat_dari']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Perihal</th>
                                        <td><?= htmlspecialchars($permohonan['perihal_surat_dari']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Masa Berlaku</th>
                                        <td><?= date('d F Y', strtotime($permohonan['tanggal_berlaku'])) ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-users me-2"></i> Data Pemohon</h6>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($list_nama)): ?>
                                    <div class="mb-3">
                                        <h6 class="mb-2">Nama Pemohon:</h6>
                                        <ol class="pemohon-list">
                                            <?php foreach($list_nama as $index => $nama): ?>
                                                <li>
                                                    <span class="pemohon-nama"><?= htmlspecialchars($nama['nama']) ?></span>
                                                    <?php 
                                                    // Tampilkan pengenal jika ada
                                                    $pengenal_text = '';
                                                    if (!empty($nama['nomor_pengenal'])) {
                                                        // Gunakan 'npm' sebagai default jika 'pengenal_type' tidak ada
                                                        $pengenal_type = isset($nama['pengenal_type']) ? $nama['pengenal_type'] : 'NPM';
                                                        $pengenal_text = $pengenal_type . ': ' . htmlspecialchars($nama['nomor_pengenal']);
                                                    } elseif (!empty($nama['npm'])) {
                                                        // Fallback untuk data lama yang masih menggunakan 'npm'
                                                        $pengenal_text = 'NPM: ' . htmlspecialchars($nama['npm']);
                                                    }
                                                    
                                                    if (!empty($pengenal_text)): ?>
                                                        <span class="pemohon-pengenal"><?= $pengenal_text ?></span>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ol>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="row mt-3">
                                    <div class="col-12">
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <th width="40%">Telepon/Email</th>
                                                <td><?= htmlspecialchars($permohonan['telepon']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Pekerjaan</th>
                                                <td><?= htmlspecialchars($permohonan['pekerjaan']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Alamat</th>
                                                <td><?= nl2br(htmlspecialchars($permohonan['alamat'])) ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- File Downloads -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-paper-plane me-2"></i> Surat Pengantar</h6>
                            </div>
                            <div class="card-body">
                                <p class="small text-muted mb-3">
                                    <i class="fas fa-info-circle me-1"></i> File yang Anda upload saat pengajuan
                                </p>
                                <?php if (!empty($permohonan['file_permohonan'])): ?>
                                    <div class="d-flex gap-2">
                                        <!-- Menggunakan view_surat.php untuk melihat file -->
                                        <a href="view_surat.php?id=<?= $permohonan['id'] ?>&type=permohonan" 
                                           target="_blank" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i> Lihat File
                                        </a>
                                        <!-- Menggunakan download_surat.php untuk mengunduh file -->
                                        <a href="download_surat.php?id=<?= $permohonan['id'] ?>&type=permohonan" 
                                           class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-download me-1"></i> Unduh
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning p-2">
                                        <i class="fas fa-exclamation-triangle me-2"></i> File tidak tersedia
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-reply me-2"></i> Surat Balasan</h6>
                            </div>
                            <div class="card-body">
                                <p class="small text-muted mb-3">
                                    <i class="fas fa-info-circle me-1"></i> Surat balasan dari Bakesbangpol
                                </p>
                                <?php if (!empty($permohonan['file_balasan_path'])): ?>
                                    <div class="d-flex gap-2">
                                        <!-- Menggunakan view_surat.php untuk melihat file -->
                                        <a href="view_surat.php?id=<?= $permohonan['id'] ?>&type=balasan" 
                                           target="_blank" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i> Lihat File
                                        </a>
                                        <!-- Menggunakan download_surat.php untuk mengunduh file -->
                                        <a href="download_surat.php?id=<?= $permohonan['id'] ?>&type=balasan" 
                                           class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-download me-1"></i> Unduh
                                        </a>
                                    </div>
                                <?php elseif($permohonan['status'] === 'COMPLETED'): ?>
                                    <div class="alert alert-info p-2">
                                        <i class="fas fa-clock me-2"></i> Surat balasan sedang dipersiapkan
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-secondary p-2">
                                        <i class="fas fa-info-circle me-2"></i> Menunggu proses selesai
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detail Kegiatan -->
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-tasks me-2"></i> Detail Kegiatan</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <strong>Peserta:</strong><br>
                                    <span class="text-primary"><?= htmlspecialchars($permohonan['peserta']) ?></span>
                                </div>
                                <div class="mb-3">
                                    <strong>Lokasi Kegiatan:</strong><br>
                                    <?= htmlspecialchars($permohonan['lokasi']) ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <strong>Untuk Keperluan:</strong><br>
                                    <?= nl2br(htmlspecialchars($permohonan['keperluan'])) ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <strong>Lembaga/Instansi:</strong><br>
                                    <span class="text-success"><?= htmlspecialchars($permohonan['lembaga']) ?></span>
                                </div>
                                <div>
                                    <strong>Pekerjaan:</strong><br>
                                    <?= htmlspecialchars($permohonan['pekerjaan']) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Catatan Admin -->
                <?php if (!empty($permohonan['catatan_admin'])): ?>
                <div class="alert alert-info">
                    <h6 class="mb-2"><i class="fas fa-sticky-note me-2"></i> Catatan dari Admin</h6>
                    <div class="bg-white p-3 rounded">
                        <?= nl2br(htmlspecialchars($permohonan['catatan_admin'])) ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Actions -->
                <div class="text-center mt-4 pt-3 border-top">
                    <a href="index.php" class="btn btn-primary px-4">
                        <i class="fas fa-home me-2"></i> Kembali ke Beranda
                    </a>
                    <a href="pengisian_surat.php" class="btn btn-outline-primary ms-2 px-4">
                        <i class="fas fa-plus me-2"></i> Ajukan Permohonan Baru
                    </a>
                </div>
            </div>
            <div class="card-footer text-muted text-center">
                <small>Terakhir diperbarui: <?= date('d/m/Y H:i', strtotime($permohonan['tanggal_dibuat'])) ?></small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi untuk print
        function printPage() {
            window.print();
        }
        
        // Update waktu real-time
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { year: 'numeric', month: 'long', day: 'numeric' };
            const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
            const dateString = now.toLocaleDateString('id-ID', dateOptions);
            const timeString = now.toLocaleTimeString('id-ID', timeOptions);
            
            const datetimeElement = document.getElementById('live-datetime');
            if (datetimeElement) {
                datetimeElement.innerHTML = `${dateString} ${timeString} WIB`;
            }
        }
        
        // Update waktu setiap detik
        setInterval(updateDateTime, 1000);
        updateDateTime();
    </script>
</body>
</html>