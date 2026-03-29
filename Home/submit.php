<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Pastikan path ke db.php sudah benar
require_once __DIR__ . '/db.php'; 

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// =================================================================
// 0. PENGATURAN DIREKTORI DAN INISIALISASI
// =================================================================
$uploadDir = __DIR__ . '/uploads/permohonan/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true); 
}

$nama_file_permohonan = null;
$error_upload = false;
$pesan = [];

// =================================================================
// 1. Pengambilan dan Sanitasi Data Formulir
// =================================================================
$nomor                  = filter_input(INPUT_POST, 'nomor', FILTER_SANITIZE_SPECIAL_CHARS);
$berdasarkan_surat_dari = filter_input(INPUT_POST, 'berdasarkan_surat_dari', FILTER_SANITIZE_SPECIAL_CHARS);
$nomor_surat_dari       = filter_input(INPUT_POST, 'nomor_surat_dari', FILTER_SANITIZE_SPECIAL_CHARS);
$perihal_surat_dari     = filter_input(INPUT_POST, 'perihal_surat_dari', FILTER_SANITIZE_SPECIAL_CHARS);

$telepon                = filter_input(INPUT_POST, 'telepon', FILTER_SANITIZE_SPECIAL_CHARS);
$pekerjaan              = filter_input(INPUT_POST, 'pekerjaan', FILTER_SANITIZE_SPECIAL_CHARS);
$alamat                 = filter_input(INPUT_POST, 'alamat', FILTER_SANITIZE_SPECIAL_CHARS);
$peserta                = filter_input(INPUT_POST, 'peserta', FILTER_SANITIZE_SPECIAL_CHARS); 
$keperluan              = filter_input(INPUT_POST, 'keperluan', FILTER_SANITIZE_SPECIAL_CHARS);
$lokasi                 = filter_input(INPUT_POST, 'lokasi', FILTER_SANITIZE_SPECIAL_CHARS);
$lembaga                = filter_input(INPUT_POST, 'lembaga', FILTER_SANITIZE_SPECIAL_CHARS);
$tanggal_berlaku        = filter_input(INPUT_POST, 'tanggal_berlaku', FILTER_SANITIZE_SPECIAL_CHARS);
$tanggal_dibuat         = date('Y-m-d H:i:s'); 

// =================================================================
// 2. Gabungkan Data Nama Pemohon dengan Tipe Pengenal (JSON)
// =================================================================
$namaArr = $_POST['nama'] ?? [];
$pengenalTypeArr = $_POST['pengenal_type'] ?? [];
$nomorPengenalArr  = $_POST['nomor_pengenal'] ?? [];

$list_nama = [];

// Cari jumlah maksimum dari ketiga array
$max_count = max(count($namaArr), count($pengenalTypeArr), count($nomorPengenalArr));

for ($i = 0; $i < $max_count; $i++) {
    $nama_item = isset($namaArr[$i]) ? trim(filter_var($namaArr[$i], FILTER_SANITIZE_SPECIAL_CHARS)) : '';
    $pengenal_type_item = isset($pengenalTypeArr[$i]) ? trim(filter_var($pengenalTypeArr[$i], FILTER_SANITIZE_SPECIAL_CHARS)) : 'NPM';
    $nomor_pengenal_item = isset($nomorPengenalArr[$i]) ? trim(filter_var($nomorPengenalArr[$i], FILTER_SANITIZE_SPECIAL_CHARS)) : '';

    if (!empty($nama_item)) {
        $list_nama[] = [
            'nama' => $nama_item,
            'pengenal_type' => $pengenal_type_item,
            'nomor_pengenal' => $nomor_pengenal_item
        ];
    }
}

$nama_json = json_encode($list_nama, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

// =================================================================
// 3. Penanganan Upload File Surat Pengantar (PDF ≤ 2MB)
// =================================================================
if (isset($_FILES['file_permohonan']) && $_FILES['file_permohonan']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath   = $_FILES['file_permohonan']['tmp_name'];
    $fileName      = $_FILES['file_permohonan']['name'];
    $fileSize      = $_FILES['file_permohonan']['size'];
    
    // Validasi ekstensi file
    $allowedfileExtensions = ['pdf'];
    $fileNameCmps  = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));
    
    // Validasi tipe MIME dengan finfo (lebih akurat)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $fileMimeType = finfo_file($finfo, $fileTmpPath);
    finfo_close($finfo);
    
    $allowedMimeTypes      = ['application/pdf'];
    $maxFileSize           = 2 * 1024 * 1024; // 2MB

    // Validasi format file
    if (!in_array($fileExtension, $allowedfileExtensions) || !in_array($fileMimeType, $allowedMimeTypes)) {
        $error_upload = true;
        $pesan = ['judul' => 'Gagal Upload!', 'teks' => 'Hanya file PDF yang diizinkan.', 'ikon' => 'error'];
    } elseif ($fileSize > $maxFileSize) {
        $error_upload = true;
        $pesan = ['judul' => 'Gagal Upload!', 'teks' => 'Ukuran file terlalu besar. Maksimal 2MB.', 'ikon' => 'error'];
    } else {
        // Generate nama file yang lebih informatif
        $nama_pemohon_file = 'Surat_Pengantar';
        if (!empty($list_nama)) {
            $first_name = $list_nama[0]['nama'];
            $first_name_clean = preg_replace('/[^A-Za-z0-9]/', '_', $first_name);
            $nama_pemohon_file = $first_name_clean;
        }
        
        // Bersihkan nomor surat untuk nama file
        $nomor_surat_clean = preg_replace('/[^A-Za-z0-9\-\/]/', '', $nomor);
        $nomor_surat_clean = str_replace(['/', ' ', '–', '—', 'Bakesbangpol'], '-', $nomor_surat_clean);
        
        // Format nama file
        $timestamp = time();
        $newFileName = "Surat_Pengantar_{$nomor_surat_clean}_{$nama_pemohon_file}_{$timestamp}.pdf";
        
        $destPath = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destPath)) {
            $nama_file_permohonan = $newFileName;
            
            // Juga simpan salinan di folder admin
            $adminUploadDir = __DIR__ . '/../admin/uploads/permohonan/';
            if (!is_dir($adminUploadDir)) {
                mkdir($adminUploadDir, 0755, true);
            }
            $adminDestPath = $adminUploadDir . $newFileName;
            copy($destPath, $adminDestPath);
            
        } else {
            $error_upload = true;
            $pesan = ['judul' => 'Gagal Upload!', 'teks' => 'Gagal memindahkan file ke server. Periksa izin folder.', 'ikon' => 'error'];
        }
    }
} else {
    $error_upload = true;
    $error_code = $_FILES['file_permohonan']['error'] ?? 'Tidak diketahui';
    
    $error_messages = [
        UPLOAD_ERR_INI_SIZE => 'Ukuran file melebihi batas server.',
        UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas form.',
        UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian.',
        UPLOAD_ERR_NO_FILE => 'Tidak ada file yang dipilih.',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan.',
        UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk.',
        UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.'
    ];
    
    $error_text = $error_messages[$error_code] ?? "Kesalahan upload dengan kode: {$error_code}";
    $pesan = ['judul' => 'Gagal Upload!', 'teks' => $error_text, 'ikon' => 'error'];
}

// =================================================================
// 4. Validasi Data Tambahan
// =================================================================
// Validasi tanggal berlaku tidak boleh lebih awal dari hari ini
if (!$error_upload && !empty($tanggal_berlaku)) {
    $today = date('Y-m-d');
    if ($tanggal_berlaku < $today) {
        $error_upload = true;
        $pesan = ['judul' => 'Gagal!', 'teks' => 'Tanggal berlaku tidak boleh lebih awal dari hari ini.', 'ikon' => 'warning'];
    }
}

// Validasi minimal satu nama pemohon
if (!$error_upload && empty($list_nama)) { 
    $error_upload = true;
    $pesan = ['judul' => 'Gagal!', 'teks' => 'Harap isi setidaknya satu Nama Pemohon.', 'ikon' => 'warning'];
}

// Validasi telepon/email
if (!$error_upload && empty($telepon)) {
    $error_upload = true;
    $pesan = ['judul' => 'Gagal!', 'teks' => 'Nomor telepon atau email wajib diisi.', 'ikon' => 'warning'];
}

// =================================================================
// 5. Simpan ke Database dengan Handling Duplicate Entry
// =================================================================
if ($error_upload) {
    // Pesan sudah di set
} elseif (!$nama_file_permohonan) {
    $pesan = ['judul' => 'Gagal!', 'teks' => 'File surat pengantar harus diunggah.', 'ikon' => 'warning'];
} else {
    $status_default = 'PENDING';
    $file_balasan_path = NULL; 
    $admin_id_process = NULL; 
    
    // Hapus suffix " – Bakesbangpol" dari nomor sebelum disimpan ke database
    $nomor_base = str_replace(' – Bakesbangpol', '', $nomor);
    
    // Nomor final untuk disimpan (tanpa ID)
    $nomor_final = $nomor_base . ' – Bakesbangpol';
    
    $sql = "INSERT INTO permohonan (
        nomor, berdasarkan_surat_dari, nomor_surat_dari, perihal_surat_dari,
        file_permohonan, 
        nama, telepon, pekerjaan, alamat, peserta, keperluan, lokasi, lembaga,
        tanggal_berlaku, tanggal_dibuat,
        status, file_balasan_path, admin_id_process 
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $mysqli->prepare($sql);

    if (!$stmt) {
        // Hapus file yang sudah diupload jika gagal prepare
        if (isset($destPath) && file_exists($destPath)) unlink($destPath);
        if (isset($adminDestPath) && file_exists($adminDestPath)) unlink($adminDestPath);
        
        $pesan = ['judul' => 'Gagal!', 'teks' => 'Prepare gagal: ' . $mysqli->error, 'ikon' => 'error'];
    } else {
        $stmt->bind_param(
            "sssssssssssssssssi",
            $nomor_final,
            $berdasarkan_surat_dari, $nomor_surat_dari, $perihal_surat_dari,
            $nama_file_permohonan, 
            $nama_json, 
            $telepon, $pekerjaan, $alamat, 
            $peserta, 
            $keperluan, $lokasi,
            $lembaga, $tanggal_berlaku, $tanggal_dibuat,
            $status_default, $file_balasan_path, 
            $admin_id_process
        );

        // Coba execute, jika gagal karena duplicate entry, coba lagi dengan nomor baru
        $max_attempts = 5;
        $attempt = 0;
        $insert_success = false;
        $final_nomor_display = $nomor_final;
        
        while ($attempt < $max_attempts && !$insert_success) {
            $attempt++;
            
            try {
                if ($stmt->execute()) {
                    $insert_success = true;
                    $new_id = $mysqli->insert_id;
                }
            } catch (mysqli_sql_exception $e) {
                // Cek jika error karena duplicate entry
                if ($e->getCode() == 1062) { // 1062 adalah error code untuk duplicate entry
                    error_log("Duplicate entry detected for nomor: " . $nomor_final . ". Attempt: " . $attempt);
                    
                    // Jika ini bukan attempt terakhir, generate nomor baru
                    if ($attempt < $max_attempts) {
                        // Generate nomor baru dengan timestamp atau increment
                        $timestamp = date('His');
                        $nomor_final = $nomor_base . " - " . $timestamp . ' – Bakesbangpol';
                        $final_nomor_display = $nomor_final;
                        
                        // Bind parameter baru
                        $stmt->bind_param(
                            "sssssssssssssssssi",
                            $nomor_final,
                            $berdasarkan_surat_dari, $nomor_surat_dari, $perihal_surat_dari,
                            $nama_file_permohonan, 
                            $nama_json, 
                            $telepon, $pekerjaan, $alamat, 
                            $peserta, 
                            $keperluan, $lokasi,
                            $lembaga, $tanggal_berlaku, $tanggal_dibuat,
                            $status_default, $file_balasan_path, 
                            $admin_id_process
                        );
                    } else {
                        // Jika sudah maksimal attempt, set error
                        $error_upload = true;
                        $pesan = ['judul' => 'Gagal!', 'teks' => 'Terjadi kesalahan sistem. Silakan coba lagi atau hubungi admin.', 'ikon' => 'error'];
                        
                        // Hapus file yang sudah diupload
                        if (isset($destPath) && file_exists($destPath)) unlink($destPath);
                        if (isset($adminDestPath) && file_exists($adminDestPath)) unlink($adminDestPath);
                        
                        break;
                    }
                } else {
                    // Error lain
                    $error_upload = true;
                    $pesan = ['judul' => 'Gagal!', 'teks' => 'Gagal menyimpan data: ' . $e->getMessage(), 'ikon' => 'error'];
                    
                    // Hapus file yang sudah diupload
                    if (isset($destPath) && file_exists($destPath)) unlink($destPath);
                    if (isset($adminDestPath) && file_exists($adminDestPath)) unlink($adminDestPath);
                    
                    break;
                }
            }
        }

        if ($insert_success) {
            $nomor = $final_nomor_display;
            
            $pesan = [
                'judul' => 'Berhasil! ✅', 
                'teks' => 'Permohonan surat keterangan telah berhasil diajukan.<br><br>'
                         . '<div class="text-center mb-3">'
                         . '<div class="fw-bold fs-5 text-primary">' . htmlspecialchars($nomor) . '</div>'
                         . '<small class="text-muted">Nomor Permohonan</small>'
                         . '</div>'
                         . '<div class="alert alert-info mt-2 mb-3">'
                         . '<i class="fas fa-info-circle me-2"></i>'
                         . '<strong>Status:</strong> Menunggu Verifikasi<br>'
                         . '<strong>Waktu Proses:</strong> 1-3 hari kerja'
                         . '</div>'
                         . '<div class="alert alert-warning mt-2">'
                         . '<i class="fas fa-exclamation-triangle me-2"></i>'
                         . 'Catat atau screenshot nomor permohonan di atas untuk melacak status.'
                         . '</div>', 
                'ikon' => 'success'
            ];
        }

        $stmt->close();
    }
}

// =================================================================
// 6. Tampilkan Status dengan SweetAlert
// =================================================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Status Permohonan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { 
            opacity: 0; 
            transition: opacity 0.5s;
            background-color: #004080;
            font-family: 'Inter', sans-serif;
            background: url('../assets/background tampilan.png') center/cover no-repeat fixed;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        .overlay-bg {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0, 64, 128, 0.8); 
            backdrop-filter: blur(5px); 
            z-index: 1;
        }
        .loading {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            color: white;
            z-index: 10;
        }
        .spinner {
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-top: 4px solid #FFC107;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="overlay-bg"></div>
    <div class="loading" id="loading">
        <div class="spinner"></div>
        <p>Memproses permohonan Anda...</p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.body.style.opacity = 1;
            
            // Tampilkan loading terlebih dahulu
            setTimeout(function() {
                Swal.fire({
                    title: '<?= addslashes($pesan['judul']); ?>',
                    html: `<?= $pesan['teks']; ?>`,
                    icon: '<?= $pesan['ikon']; ?>',
                    confirmButtonText: 'Lanjutkan',
                    allowOutsideClick: false,
                    confirmButtonColor: '#004080',
                    backdrop: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        if ('<?= $pesan['ikon']; ?>' === 'success') {
                            // Redirect ke halaman utama
                            window.location.href = 'index.php?status=success';
                        } else {
                            // Kembali ke form pengisian jika error
                            window.location.href = 'pengisian_surat.php';
                        }
                    }
                });
                
                // Sembunyikan loading
                document.getElementById('loading').style.display = 'none';
            }, 1000);
        });
    </script>
</body>
</html>