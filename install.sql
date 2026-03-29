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
    if (!mkdir($uploadDir, 0755, true)) {
        die("Gagal membuat direktori upload: $uploadDir");
    }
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

// Debug: Cek data yang diterima
error_log("Nomor surat diterima: " . $nomor);
error_log("File upload error code: " . ($_FILES['file_permohonan']['error'] ?? 'No file'));

// =================================================================
// 2. Gabungkan Data Nama Pemohon (JSON) - SESUAIKAN DENGAN SKEMA SQL
// =================================================================
$namaArr = $_POST['nama'] ?? [];
$npmArr  = $_POST['npm'] ?? [];
$pengenalTypeArr = $_POST['pengenal_type'] ?? [];

$list_nama = [];
$count = min(count($namaArr), count($npmArr), count($pengenalTypeArr));

for ($i = 0; $i < $count; $i++) {
    $nama_item = trim(filter_var($namaArr[$i], FILTER_SANITIZE_SPECIAL_CHARS));
    $npm_item  = trim(filter_var($npmArr[$i], FILTER_SANITIZE_SPECIAL_CHARS));
    $pengenal_type_item = trim(filter_var($pengenalTypeArr[$i], FILTER_SANITIZE_SPECIAL_CHARS));

    if (!empty($nama_item)) {
        $list_nama[] = [
            'nama' => $nama_item,
            'npm'  => $npm_item,
            'pengenal_type' => $pengenal_type_item
        ];
    }
}

// Validasi: minimal harus ada 1 nama
if (empty($list_nama)) {
    $error_upload = true;
    $pesan = ['judul' => 'Gagal!', 'teks' => 'Harap isi setidaknya satu Nama Pemohon.', 'ikon' => 'warning'];
}

$nama_json = json_encode($list_nama, JSON_UNESCAPED_UNICODE);

// =================================================================
// 3. Penanganan Upload File (PDF ≤ 2MB) - SURAT PENGANTAR
// =================================================================
if (!$error_upload && isset($_FILES['file_permohonan']) && $_FILES['file_permohonan']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath   = $_FILES['file_permohonan']['tmp_name'];
    $fileName      = $_FILES['file_permohonan']['name'];
    $fileSize      = $_FILES['file_permohonan']['size'];
    $fileMimeType  = mime_content_type($fileTmpPath);
    $fileNameCmps  = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));

    $allowedfileExtensions = ['pdf'];
    $allowedMimeTypes      = ['application/pdf'];
    $maxFileSize           = 2 * 1024 * 1024; // 2MB

    // Debug info
    error_log("File upload attempt: $fileName, Size: $fileSize, Type: $fileMimeType, Extension: $fileExtension");

    if (!in_array($fileExtension, $allowedfileExtensions) || !in_array($fileMimeType, $allowedMimeTypes)) {
        $error_upload = true;
        $pesan = ['judul' => 'Gagal Upload!', 'teks' => 'Hanya file PDF yang diizinkan. Jenis file Anda: ' . $fileMimeType, 'ikon' => 'error'];
    } elseif ($fileSize > $maxFileSize) {
        $error_upload = true;
        $pesan = ['judul' => 'Gagal Upload!', 'teks' => 'Ukuran file terlalu besar. Maksimal 2MB. Ukuran Anda: ' . round($fileSize/1024/1024, 2) . 'MB', 'ikon' => 'error'];
    } else {
        // Generate nama file yang aman dan unik berdasarkan nomor surat
        $file_safe_nomor = preg_replace('/[^A-Za-z0-9]/', '-', $nomor);
        $timestamp = time();
        $newFileName = 'SURAT-PENGANTAR-' . $file_safe_nomor . '-' . $timestamp . '.' . $fileExtension;
        $destPath = $uploadDir . $newFileName;

        // Pastikan direktori writable
        if (!is_writable($uploadDir)) {
            $error_upload = true;
            $pesan = ['judul' => 'Gagal Upload!', 'teks' => 'Direktori upload tidak dapat ditulisi. Hubungi administrator.', 'ikon' => 'error'];
        } elseif (move_uploaded_file($fileTmpPath, $destPath)) {
            $nama_file_permohonan = $newFileName;
            error_log("File berhasil diupload ke: $destPath");
            
            // Set permission file
            chmod($destPath, 0644);
        } else {
            $error_upload = true;
            $pesan = ['judul' => 'Gagal Upload!', 'teks' => 'Gagal memindahkan file ke server.', 'ikon' => 'error'];
        }
    }
} elseif (!$error_upload) {
    $error_upload = true;
    $upload_error_code = $_FILES['file_permohonan']['error'] ?? 'Unknown';
    $error_messages = [
        UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi batas php.ini)',
        UPLOAD_ERR_FORM_SIZE => 'File terlalu besar (melebihi batas form)',
        UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
        UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
        UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
        UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP'
    ];
    
    $pesan = ['judul' => 'Gagal Upload!', 'teks' => 'File surat pengantar wajib diunggah. ' . ($error_messages[$upload_error_code] ?? 'Error code: ' . $upload_error_code), 'ikon' => 'warning'];
}

// =================================================================
// 4. Simpan ke Database - SESUAIKAN DENGAN SKEMA SQL BARU
// =================================================================
if (!$error_upload && $nama_file_permohonan) {
    $status_default = 'PENDING';
    $file_balasan_path = NULL; 
    $admin_id_process = NULL; 
    
    // **PERUBAHAN UTAMA DI SINI:**
    // Sesuaikan query dengan struktur tabel yang benar berdasarkan kode sebelumnya
    $sql = "INSERT INTO permohonan (
        nomor, 
        berdasarkan_surat_dari, 
        nomor_surat_dari, 
        perihal_surat_dari,
        file_permohonan, 
        nama, 
        telepon, 
        pekerjaan, 
        alamat, 
        peserta, 
        keperluan, 
        lokasi, 
        lembaga,
        tanggal_berlaku, 
        tanggal_dibuat,
        status, 
        file_balasan_path, 
        admin_id_process,
        admin_id
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; // 19 parameter

    $stmt = $mysqli->prepare($sql);

    if (!$stmt) {
        // Hapus file jika prepare gagal
        if (isset($destPath) && file_exists($destPath)) {
            @unlink($destPath);
        }
        $pesan = ['judul' => 'Gagal!', 'teks' => 'Prepare gagal: ' . $mysqli->error, 'ikon' => 'error'];
        error_log("Prepare statement gagal: " . $mysqli->error);
    } else {
        // **PERUBAHAN PARAMETER BIND:**
        // Perhatikan urutan parameter sesuai dengan skema SQL dan kolom yang ada
        // Disesuaikan berdasarkan kode yang berjalan di berkas.php dan index_1.php
        
        // Set admin_id ke NULL karena ini dari user side
        $admin_id = NULL;
        
        $stmt->bind_param(
            "sssssssssssssssssii", // 19 parameter: 17 string, 2 integer
            $nomor, 
            $berdasarkan_surat_dari, 
            $nomor_surat_dari, 
            $perihal_surat_dari,
            $nama_file_permohonan, 
            $nama_json, 
            $telepon, 
            $pekerjaan, 
            $alamat, 
            $peserta, 
            $keperluan, 
            $lokasi,
            $lembaga, 
            $tanggal_berlaku, 
            $tanggal_dibuat,
            $status_default, 
            $file_balasan_path, 
            $admin_id_process,
            $admin_id
        );

        if ($stmt->execute()) {
            $insert_id = $stmt->insert_id;
            
            // **PERUBAHAN: Log aktivitas ke tabel permohonan_log**
            // Buat log entry untuk status awal
            $log_sql = "INSERT INTO permohonan_log (permohonan_id, status, keterangan) VALUES (?, ?, ?)";
            $log_stmt = $mysqli->prepare($log_sql);
            if ($log_stmt) {
                $keterangan = "Permohonan diajukan dengan nomor: " . $nomor;
                $log_stmt->bind_param("iss", $insert_id, $status_default, $keterangan);
                $log_stmt->execute();
                $log_stmt->close();
            }
            
            $pesan = ['judul' => 'Sukses! 🚀', 'teks' => 'Permohonan berhasil disimpan dengan nomor: ' . $nomor . ' (ID: ' . $insert_id . ')', 'ikon' => 'success'];
            error_log("Data berhasil disimpan ke database. ID: " . $insert_id . ", Nomor: " . $nomor);
        } else {
            // Hapus file jika execute gagal
            if (isset($destPath) && file_exists($destPath)) {
                @unlink($destPath);
            }
            
            // Cek error khusus untuk nomor duplikat
            if ($stmt->errno == 1062) { // Error code for duplicate entry
                $pesan = ['judul' => 'Gagal!', 'teks' => 'Nomor surat ' . $nomor . ' sudah digunakan. Silakan refresh halaman untuk mendapatkan nomor baru.', 'ikon' => 'error'];
            } else {
                // **PERUBAHAN: Tampilkan error detail untuk debugging**
                $error_detail = $stmt->error;
                $error_no = $stmt->errno;
                $pesan = ['judul' => 'Gagal! ❌', 'teks' => 'Gagal menyimpan data ke database. Error: ' . $error_detail . ' (Code: ' . $error_no . ')', 'ikon' => 'error'];
                error_log("Execute statement gagal: " . $error_detail . " (Error No: " . $error_no . ")");
                
                // **PERUBAHAN TAMBAHAN: Cek struktur tabel untuk debugging**
                error_log("Checking table structure...");
                $check_table = $mysqli->query("DESCRIBE permohonan");
                if ($check_table) {
                    $columns = [];
                    while ($row = $check_table->fetch_assoc()) {
                        $columns[] = $row['Field'] . ' (' . $row['Type'] . ')';
                    }
                    error_log("Table columns: " . implode(', ', $columns));
                }
            }
        }

        $stmt->close();
    }
} elseif (!$error_upload && !$nama_file_permohonan) {
    $pesan = ['judul' => 'Gagal!', 'teks' => 'File surat pengantar harus diunggah.', 'ikon' => 'warning'];
}

// Debug: Tampilkan pesan error
if (isset($pesan) && $pesan['ikon'] === 'error') {
    error_log("Error message: " . $pesan['teks']);
}

// Jika tidak ada pesan yang ditetapkan (seharusnya tidak terjadi)
if (!isset($pesan)) {
    $pesan = ['judul' => 'Gagal!', 'teks' => 'Terjadi kesalahan yang tidak diketahui.', 'ikon' => 'error'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Status Permohonan</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { 
            opacity: 0; 
            transition: opacity 0.5s;
            background: linear-gradient(135deg, #004080, #002d5a);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
    </style>
</head>
<body>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.body.style.opacity = 1; 
        
        Swal.fire({
            title: '<?= addslashes($pesan['judul']); ?>',
            text: '<?= addslashes($pesan['teks']); ?>',
            icon: '<?= $pesan['ikon']; ?>',
            confirmButtonText: 'OK',
            allowOutsideClick: false,
            customClass: {
                popup: 'border-radius-10'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect berdasarkan status
                if ('<?= $pesan['ikon']; ?>' === 'success') {
                    // **PERUBAHAN: Redirect ke halaman status permohonan dengan nomor**
                    window.location.href = 'status_permohonan.php?nomor=<?= urlencode($nomor); ?>';
                } else {
                    // Jika error, kembali ke form dengan data yang diisi
                    // **PERUBAHAN: Kirim data form kembali via session/localStorage**
                    window.location.href = 'pengisian_surat.php?error=1';
                }
            }
        });
    });
</script>
</body>
</html>