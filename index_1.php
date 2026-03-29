<?php
// File: admin/index_1.php
session_start();
require_once __DIR__ . '/../Home/db.php';

if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

// Fungsi helper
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

// --- LOGIKA NOTIFIKASI SWEETALERT (BARU) ---
$alert_script = '';
if (isset($_SESSION['alert'])) {
    $alert = $_SESSION['alert'];
    $alert_script = "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: '" . addslashes($alert['judul']) . "',
                    text: '" . addslashes($alert['teks']) . "',
                    icon: '" . addslashes($alert['ikon']) . "',
                    confirmButtonText: 'OK'
                });
            });
        </script>
    ";
    unset($_SESSION['alert']);
}
// ------------------------------------

// ========== PROSES UPLOAD FILE BALASAN DARI DASHBOARD ==========
if (isset($_POST['action']) && $_POST['action'] === 'upload_balasan_dashboard' && isset($_POST['id'])) {
    $id = filter_input(INPUT_POST, 'id', FILTER_SANITIZE_NUMBER_INT);
    $admin_id = $_SESSION['admin']['id'];
    
    // Cek apakah permohonan ada
    $query_check = "SELECT id, nomor FROM permohonan WHERE id = ?";
    $stmt_check = $mysqli->prepare($query_check);
    $stmt_check->bind_param("i", $id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows === 0) {
        $_SESSION['alert'] = [
            'judul' => 'Error',
            'teks' => "Permohonan tidak ditemukan.",
            'ikon' => 'error'
        ];
        header('Location: index_1.php');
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
            $_SESSION['alert'] = [
                'judul' => 'Error',
                'teks' => "File harus berupa PDF.",
                'ikon' => 'error'
            ];
            header('Location: index_1.php');
            exit;
        }
        
        // Validasi ukuran file (max 10MB)
        if ($file['size'] > 10 * 1024 * 1024) {
            $_SESSION['alert'] = [
                'judul' => 'Error',
                'teks' => "Ukuran file maksimal 10MB.",
                'ikon' => 'error'
            ];
            header('Location: index_1.php');
            exit;
        }
        
        // Generate nama file unik
        $nomor_surat_clean = preg_replace('/[^a-zA-Z0-9]/', '_', $permohonan['nomor']);
        $timestamp = time();
        $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $file_name = "balasan_{$nomor_surat_clean}_{$timestamp}.pdf";
        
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
                $_SESSION['alert'] = [
                    'judul' => 'Berhasil',
                    'teks' => "Surat balasan berhasil diupload dan status diperbarui.",
                    'ikon' => 'success'
                ];
            } else {
                // Hapus file jika database gagal update
                if (file_exists($file_path_home)) unlink($file_path_home);
                if (file_exists($file_path_admin)) unlink($file_path_admin);
                
                $_SESSION['alert'] = [
                    'judul' => 'Error',
                    'teks' => "Gagal memperbarui database: " . $stmt_update->error,
                    'ikon' => 'error'
                ];
            }
            $stmt_update->close();
        } else {
            $_SESSION['alert'] = [
                'judul' => 'Error',
                'teks' => "Gagal menyimpan file.",
                'ikon' => 'error'
            ];
        }
    } else {
        $_SESSION['alert'] = [
            'judul' => 'Error',
            'teks' => "Silakan pilih file PDF terlebih dahulu.",
            'ikon' => 'error'
        ];
    }
    
    header('Location: index_1.php');
    exit;
}

// Ambil kata kunci pencarian (jika ada)
$keyword = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

// --- LOGIKA TAMBAHAN: MENGHITUNG SURAT BARU HARI INI ---
$today = date('Y-m-d');
$stmt_new = $mysqli->prepare("SELECT COUNT(*) AS total_new FROM permohonan WHERE DATE(tanggal_dibuat) = ?");
$stmt_new->bind_param("s", $today);
$stmt_new->execute();
$new_count_result = $stmt_new->get_result()->fetch_assoc();
$new_surat_count = $new_count_result['total_new'] ?? 0;
$stmt_new->close();
// --------------------------------------------------------

// --- LOGIKA FITUR BARU: MENGHITUNG RINGKASAN STATUS SURAT ---
$status_counts = [
    'PENDING' => 0,
    'PROCESSED' => 0,
    'COMPLETED' => 0,
    'REJECTED' => 0,
    'TOTAL' => 0
];

$query_status = "SELECT status, COUNT(*) AS count_status FROM permohonan GROUP BY status";
$result_status = $mysqli->query($query_status);
$total_count = 0;

if ($result_status) {
    while ($row = $result_status->fetch_assoc()) {
        $status_key = strtoupper($row['status']);
        if (isset($status_counts[$status_key])) {
            $status_counts[$status_key] = (int)$row['count_status'];
        }
        $total_count += (int)$row['count_status'];
    }
}
$status_counts['TOTAL'] = $total_count;
// ----------------------------------------------------------

// --- LOGIKA PENCARIAN & QUERY UTAMA ---
$query = "SELECT * FROM permohonan";
$where_clauses = [];
$bind_params = '';
$bind_values = [];

if (!empty($keyword)) {
    // Cari di nomor, nama, lembaga, keperluan
    $search_term = "%{$keyword}%";
    $where_clauses[] = "(nomor LIKE ? OR nama LIKE ? OR lembaga LIKE ? OR keperluan LIKE ?)";
    $bind_params .= 'ssss';
    $bind_values = array_merge($bind_values, [$search_term, $search_term, $search_term, $search_term]);
}

if (!empty($status_filter) && in_array($status_filter, ['PENDING', 'PROCESSED', 'COMPLETED', 'REJECTED'])) {
    $where_clauses[] = "status = ?";
    $bind_params .= 's';
    $bind_values[] = $status_filter;
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

// Selalu urutkan berdasarkan yang terbaru
$query .= " ORDER BY tanggal_dibuat DESC";

$stmt = $mysqli->prepare($query);

if (!$stmt) {
    die("Query preparation failed: " . $mysqli->error);
}

if (!empty($bind_params)) {
    // Memanggil bind_param dengan nilai yang di-unpack
    $stmt->bind_param($bind_params, ...$bind_values);
}

$stmt->execute();
$result = $stmt->get_result();

// Data untuk ditampilkan di tabel
$data_list = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Admin Dashboard – Sikesbang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> 

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f0f2f5; }
        .sidebar { height: 100vh; background-color: #004080; color: #fff; position: fixed; width: 250px; padding-top: 20px; }
        .sidebar .nav-link { color: #ccc; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { color: #fff; background-color: #002d5a; }
        .content { margin-left: 250px; padding: 20px; }
        .card-stats { border-left: 4px solid; }
        .card-stats.new { border-left-color: #dc3545; }
        .card-stats.pending { border-left-color: #ffc107; }
        .card-stats.processed { border-left-color: #17a2b8; }
        .card-stats.completed { border-left-color: #28a745; }
        .card-stats.total { border-left-color: #004080; }
        .table-custom th, .table-custom td { vertical-align: middle; }
        .new-badge { 
            animation: pulse 1.5s infinite; 
            display: inline-block !important;
            padding: 0.25em 0.4em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.375rem;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(220, 53, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
        }
        .status-badge-pending { background-color: #ffc107; color: #000; }
        .status-badge-processed { background-color: #17a2b8; color: #fff; }
        .status-badge-completed { background-color: #28a745; color: #fff; }
        .status-badge-rejected { background-color: #dc3545; color: #fff; }
        .status-filter .btn { margin: 2px; }
        .action-buttons { display: flex; gap: 5px; flex-wrap: wrap; }
    </style>
</head>
<body>

<div class="sidebar d-flex flex-column">
    <h3 class="text-center mb-4 text-warning"><i class="fas fa-landmark me-2"></i> BAKESBANGPOL</h3>
    <p class="text-center text-light mb-4">Selamat Datang, <?= htmlspecialchars($_SESSION['admin']['name'] ?? 'Admin'); ?></p>
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item">
            <a href="index_1.php" class="nav-link active" aria-current="page">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="berkas.php" class="nav-link">
                <i class="fas fa-folder-open me-2"></i> Berkas Unggahan
            </a>
        <li>
            <a href="logout.php" class="nav-link text-danger">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </li>
    </ul>
    <div class="mt-auto p-3 text-center">
        <small class="text-muted">© Bakesbangpol <?= date('Y'); ?></small>
    </div>
</div>

<div class="content">
    <!-- Statistik Ringkas -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card card-stats new shadow-sm p-3">
                <div class="card-body">
                    <h5 class="card-title text-danger"><i class="fas fa-bell me-2"></i> BARU HARI INI</h5>
                    <p class="card-text fs-3 fw-bold"><?= $new_surat_count; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats pending shadow-sm p-3">
                <div class="card-body">
                    <h5 class="card-title text-warning"><i class="fas fa-hourglass-half me-2"></i> MENUNGGU</h5>
                    <p class="card-text fs-3 fw-bold"><?= $status_counts['PENDING']; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats processed shadow-sm p-3">
                <div class="card-body">
                    <h5 class="card-title text-info"><i class="fas fa-cogs me-2"></i> DIPROSES</h5>
                    <p class="card-text fs-3 fw-bold"><?= $status_counts['PROCESSED']; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats completed shadow-sm p-3">
                <div class="card-body">
                    <h5 class="card-title text-success"><i class="fas fa-check-circle me-2"></i> SELESAI</h5>
                    <p class="card-text fs-3 fw-bold"><?= $status_counts['COMPLETED']; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Status -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h6 class="card-title"><i class="fas fa-filter me-2"></i> Filter Berdasarkan Status</h6>
            <div class="status-filter btn-group" role="group">
                <a href="index_1.php" class="btn btn-outline-primary <?= empty($status_filter) ? 'active' : ''; ?>">
                    Semua (<?= $status_counts['TOTAL']; ?>)
                </a>
                <a href="index_1.php?status=PENDING" class="btn btn-outline-warning <?= ($status_filter === 'PENDING') ? 'active' : ''; ?>">
                    <i class="fas fa-clock me-1"></i> Pending (<?= $status_counts['PENDING']; ?>)
                </a>
                <a href="index_1.php?status=PROCESSED" class="btn btn-outline-info <?= ($status_filter === 'PROCESSED') ? 'active' : ''; ?>">
                    <i class="fas fa-cogs me-1"></i> Diproses (<?= $status_counts['PROCESSED']; ?>)
                </a>
                <a href="index_1.php?status=COMPLETED" class="btn btn-outline-success <?= ($status_filter === 'COMPLETED') ? 'active' : ''; ?>">
                    <i class="fas fa-check me-1"></i> Selesai (<?= $status_counts['COMPLETED']; ?>)
                </a>
                <a href="index_1.php?status=REJECTED" class="btn btn-outline-danger <?= ($status_filter === 'REJECTED') ? 'active' : ''; ?>">
                    <i class="fas fa-times me-1"></i> Ditolak (<?= $status_counts['REJECTED']; ?>)
                </a>
            </div>
        </div>
    </div>
    
    <!-- Daftar Permohonan Surat -->
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i> Daftar Permohonan Surat</h5>
            <form method="get" class="d-flex" action="index_1.php">
                <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter); ?>">
                <input type="text" name="search" class="form-control form-control-sm me-2" placeholder="Cari..." value="<?= htmlspecialchars($keyword); ?>">
                <button class="btn btn-sm btn-outline-primary" type="submit"><i class="fas fa-search"></i></button>
                <a href="index_1.php" class="btn btn-sm btn-outline-secondary ms-1"><i class="fas fa-redo"></i></a>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover table-custom">
                    <thead>
                        <tr>
                            <th style="width: 5%;">ID</th>
                            <th style="width: 15%;">Nomor Surat</th>
                            <th style="width: 20%;">Pemohon</th>
                            <th style="width: 15%;">Instansi/Lembaga</th>
                            <th style="width: 10%;">Status</th>
                            <th style="width: 10%;">Tgl. Dibuat</th>
                            <th style="width: 25%;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                        if (count($data_list) > 0):
                            foreach ($data_list as $row): 
                                $is_new = date('Y-m-d', strtotime($row['tanggal_dibuat'])) === $today;

                                // Decode JSON untuk list nama
                                $list_nama = json_decode($row['nama'] ?? '[]', true);
                                $display_name = 'N/A';
                                if (is_array($list_nama) && !empty($list_nama)) {
                                    $first_name = htmlspecialchars($list_nama[0]['nama'] ?? 'Nama Tidak Ada');
                                    $npm = !empty($list_nama[0]['npm']) ? ' (' . htmlspecialchars($list_nama[0]['npm']) . ')' : '';
                                    $display_name = $first_name . $npm;

                                    if (count($list_nama) > 1) {
                                        $display_name .= ' <span class="badge bg-secondary ms-1">+'. (count($list_nama) - 1) . '</span>';
                                    }
                                }

                                $status_badge_class = match ($row['status']) {
                                    'COMPLETED' => 'success',
                                    'PROCESSED' => 'info',
                                    'REJECTED' => 'danger',
                                    default => 'warning text-dark',
                                };
                    ?>
                    <tr class="<?= $is_new ? 'table-danger' : ''; ?>">
                        <td><?= $row['id']; ?></td>
                        <td><?= htmlspecialchars($row['nomor'] ?: '-'); ?></td>
                        <td><?= $display_name; ?></td>
                        <td><?= htmlspecialchars($row['lembaga']); ?></td>
                        <td>
                            <span class="badge bg-<?= $status_badge_class; ?>">
                                <?= htmlspecialchars($row['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?= htmlspecialchars(date('d-m-Y', strtotime($row['tanggal_dibuat']))); ?>
                            <?php if ($is_new): ?>
                                <span class="badge bg-danger new-badge d-block mt-1">NEW!</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="action-buttons">
                                <a href="view.php?id=<?= $row['id']; ?>" class="btn btn-info btn-sm text-white">
                                    <i class="fas fa-eye me-1"></i> Lihat
                                </a>
                                
                                <!-- Tombol Upload Balasan -->
                                <?php if ($row['status'] === 'PROCESSED' || $row['status'] === 'PENDING'): ?>
                                    <button type="button" 
                                            class="btn btn-success btn-sm"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#uploadBalasanModal"
                                            data-id="<?= $row['id']; ?>"
                                            data-nomor="<?= htmlspecialchars($row['nomor']); ?>">
                                        <i class="fas fa-upload me-1"></i> Upload
                                    </button>
                                <?php endif; ?>
                                
                                <!-- Tombol Edit -->
                                <a href="edit.php?id=<?= $row['id']; ?>" class="btn btn-warning btn-sm text-dark">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </a>
                                
                                <!-- Tombol Hapus -->
                                <a href="delete.php?id=<?= $row['id']; ?>" 
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Apakah Anda yakin ingin menghapus surat ini?')">
                                    <i class="fas fa-trash-alt me-1"></i> Hapus
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php 
                    endforeach;
                else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="fas fa-box-open me-2"></i> Tidak ada data ditemukan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Upload Balasan -->
<div class="modal fade" id="uploadBalasanModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="index_1.php" enctype="multipart/form-data">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-upload me-2"></i> Upload Surat Balasan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="upload_balasan_dashboard">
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Modal Upload Balasan
    const uploadModal = document.getElementById('uploadBalasanModal');
    if (uploadModal) {
        uploadModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            document.getElementById('upload_id').value = button.getAttribute('data-id');
            document.getElementById('upload_nomor').textContent = button.getAttribute('data-nomor');
        });
    }
});
</script>
<?= $alert_script; ?> 
</body>
</html>