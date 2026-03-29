<?php
require_once __DIR__ . '/../Home/db.php';
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? 0;
$id = intval($id);

// --- UPDATE DATA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- NAMA/NPM (Array ke JSON) ---
    $namaArr = $_POST['nama'] ?? [];
    $npmArr = $_POST['npm'] ?? [];

    $gabungan = []; 
    $count = count($namaArr); 

    for ($i = 0; $i < $count; $i++) {
        $nama_item = trim($namaArr[$i]);
        $npm_item = trim($npmArr[$i] ?? '');
        
        if ($nama_item !== '') {
            $gabungan[] = [
                'nama' => $nama_item, 
                'npm' => $npm_item
            ];
        }
    }
    
    // Jika tidak ada nama yang valid, buat array kosong
    $nama_json = !empty($gabungan) ? json_encode($gabungan) : json_encode([['nama' => '', 'npm' => '']]);
    // ---------------------------------------------
    
    // --- UPLOAD FILE BALASAN ---
    $file_balasan_path = $_POST['file_balasan_current'] ?? ''; 

    if (isset($_FILES['file_balasan']) && $_FILES['file_balasan']['error'] == 0) {
        $uploadDir = '../uploads/balasan/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // Validasi file type
        $allowedTypes = ['application/pdf'];
        $fileType = mime_content_type($_FILES['file_balasan']['tmp_name']);
        
        if (in_array($fileType, $allowedTypes)) {
            $fileName = preg_replace('/[^a-zA-Z0-9\._-]/', '_', $_FILES['file_balasan']['name']);
            $fileName = $id . '_' . time() . '_' . $fileName;
            $uploadPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['file_balasan']['tmp_name'], $uploadPath)) {
                // Hapus file lama jika ada
                if (!empty($file_balasan_path) && $file_balasan_path != $fileName) {
                    $oldFile = $uploadDir . $file_balasan_path;
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }
                $file_balasan_path = $fileName;
            }
        }
    }

    // Ambil status dari form
    $new_status = $_POST['status'] ?? 'PENDING';
    
    // Data lainnya dari form sesuai dengan struktur view.php
    $nomor = trim($_POST['nomor'] ?? '');
    $berdasarkan_surat_dari = trim($_POST['berdasarkan_surat_dari'] ?? '');
    $nomor_surat_dari = trim($_POST['nomor_surat_dari'] ?? '');
    $perihal_surat_dari = trim($_POST['perihal_surat_dari'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $pekerjaan = trim($_POST['pekerjaan'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $peserta = trim($_POST['peserta'] ?? '');
    $keperluan = trim($_POST['keperluan'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $lembaga = trim($_POST['lembaga'] ?? '');
    $tanggal_berlaku = trim($_POST['tanggal_berlaku'] ?? '');
    
    // Prepared Statement sesuai struktur database
    $query = "UPDATE permohonan SET 
                nomor = ?, 
                berdasarkan_surat_dari = ?, 
                nomor_surat_dari = ?, 
                perihal_surat_dari = ?,
                nama = ?, 
                telepon = ?, 
                pekerjaan = ?, 
                alamat = ?, 
                peserta = ?, 
                keperluan = ?, 
                lokasi = ?, 
                lembaga = ?, 
                tanggal_berlaku = ?, 
                status = ?, 
                file_balasan_path = ?
              WHERE id = ?";
    
    $stmt = $mysqli->prepare($query);
    
    if (!$stmt) {
        die("Error preparing statement: " . $mysqli->error);
    }
    
    // Bind parameter
    $stmt->bind_param(
        "sssssssssssssssi",
        $nomor, 
        $berdasarkan_surat_dari, 
        $nomor_surat_dari, 
        $perihal_surat_dari,
        $nama_json,
        $telepon, 
        $pekerjaan, 
        $alamat,
        $peserta, 
        $keperluan, 
        $lokasi, 
        $lembaga,
        $tanggal_berlaku, 
        $new_status,
        $file_balasan_path,
        $id
    );

    if ($stmt->execute()) {
        $_SESSION['alert'] = [
            'judul' => 'Berhasil',
            'teks' => 'Data berhasil diperbarui!',
            'ikon' => 'success'
        ];
        header("Location: view.php?id=$id");
        exit;
    } else {
        $error_msg = addslashes($stmt->error);
        echo "<script>
            alert('Gagal memperbarui data: $error_msg');
        </script>";
    }
    $stmt->close();
}

// --- GET DATA (FIXED VERSION) ---
function getPermohonanData($mysqli, $id) {
    $query = "SELECT * FROM permohonan WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            return null;
        }
        $data = $result->fetch_assoc();
        $stmt->close();
        return $data;
    } else {
        // Fallback untuk versi lama
        $stmt->store_result();
        
        if ($stmt->num_rows === 0) {
            $stmt->close();
            return null;
        }
        
        $meta = $stmt->result_metadata();
        $fields = [];
        while ($field = $meta->fetch_field()) {
            $fields[] = $field->name;
        }
        $meta->free_result();
        
        $params = [];
        foreach ($fields as $field) {
            $params[] = &$$field;
        }
        
        call_user_func_array([$stmt, 'bind_result'], $params);
        
        $stmt->fetch();
        $stmt->close();
        
        $data = [];
        foreach ($fields as $field) {
            $data[$field] = $$field;
        }
        
        return $data;
    }
}

// Ambil data
$data = getPermohonanData($mysqli, $id);

if (!$data) {
    die("Data tidak ditemukan.");
}

// --- DECODE DATA NAMA ---
$list_nama_data = [];
if (!empty($data['nama'])) {
    $decoded_nama = json_decode($data['nama'], true);
    
    if (is_array($decoded_nama) && !empty($decoded_nama) && isset($decoded_nama[0]['nama'])) {
        $list_nama_data = $decoded_nama;
    } else if (is_string($data['nama']) && trim($data['nama']) !== '') {
        $list_nama_data[] = ['nama' => trim($data['nama']), 'npm' => ''];
    }
}

if (empty($list_nama_data)) {
    $list_nama_data[] = ['nama' => '', 'npm' => ''];
}

// Simpan current status untuk form
$current_status = $data['status'] ?? 'PENDING';
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sikesbang – Edit Permohonan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            background: url('../assets/background tampilan.png') center/cover no-repeat fixed;
            min-height: 100vh;
            overflow-y: auto;
        }
        .overlay-bg {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0, 64, 128, 0.8);
            backdrop-filter: blur(5px);
            z-index: 1;
        }
        .header-top {
            background-color: #004080;
            padding: 10px 80px;
            display: flex;
            align-items: center;
            justify-content: space-between;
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
            justify-content: center;
            background-color: rgba(0, 0, 0, 0.4);
            position: relative;
            z-index: 10;
        }
        .navbar-kesbang a {
            color: #fff;
            padding: 8px 20px;
            text-decoration: none;
            font-weight: 500;
            margin: 0 5px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .navbar-kesbang a:hover {
            color: #FFC107;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .navbar-kesbang a.active {
            color: #004080;
            background-color: #FFC107;
            font-weight: 700;
        }
        .content-area {
            position: relative;
            z-index: 5;
            padding: 50px 0;
            min-height: calc(100vh - 200px);
        }
        .form-wrapper {
            background-color: #ffffff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            color: #333;
        }
        .form-control:focus, .form-select:focus {
            border-color: #004080;
            box-shadow: 0 0 0 0.15rem rgba(0, 64, 128, 0.4);
        }
        .kop-section {
            border-bottom: 2px solid #004080;
            margin-bottom: 20px;
            padding-bottom: 15px;
        }
        .kop-section h2 {
            color: #004080;
            font-weight: 700;
        }
        .nama-item {
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 5px;
            background-color: #f9f9f9;
            margin-bottom: 10px;
        }
        .btn-submit {
            background-color: #28a745;
            border-color: #28a745;
            padding: 10px 30px;
            font-weight: 600;
        }
        .btn-submit:hover {
            background-color: #1e7e34;
            border-color: #1c7430;
        }
        .status-field {
            border-left: 4px solid #004080;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        .section-header {
            background-color: #e9ecef;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 20px 0 15px 0;
            border-left: 4px solid #004080;
        }
        .form-text-custom {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
    </style>
</head>
<body>

<div class="overlay-bg"></div>

<div class="header-top">
    <div class="d-flex align-items-center">
        <img src="../assets/Kesbang.png" alt="Logo Kesbangpol">
        <h4 class="text-white mb-0">BADAN KESATUAN BANGSA DAN POLITIK KOTA BOGOR <small class="fw-light d-block" style="font-size: 0.7em;">(Sistem Informasi Surat Keterangan Badan Kesbangpol Kota Bogor)</small></h4>
    </div>
    <div class="text-end text-white">
        <div id="live-clock" style="font-size: 0.9em;"></div>
    </div>
</div>

<nav class="navbar-kesbang">
    <a href="#" class="active"><i class="fas fa-edit me-1"></i> EDIT PERMOHONAN</a>
    <a href="index_1.php"><i class="fas fa-arrow-left me-1"></i> KEMBALI</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> LOGOUT</a>
</nav>

<div class="content-area">
    <div class="container">
        <div class="form-wrapper">
            <div class="kop-section text-center">
                <h2>EDIT PERMOHONAN SURAT BALASAN</h2>
                <p class="text-muted mb-0">ID: <?= $data['id'] ?> | Nomor Surat: <?= htmlspecialchars($data['nomor'] ?? 'N/A') ?> | Dibuat: <?= date('d-m-Y', strtotime($data['tanggal_dibuat'])) ?></p>
            </div>

            <form method="post" action="edit.php?id=<?= $data['id'] ?>" enctype="multipart/form-data" class="mt-4" onsubmit="return validateForm()">
                
                <!-- FIELD STATUS -->
                <div class="status-field mb-4">
                    <div class="row">
                        <label class="col-md-3 col-form-label fw-bold">Status Permohonan <span class="text-danger">*</span></label>
                        <div class="col-md-9">
                            <select class="form-select" name="status" required>
                                <option value="PENDING" <?= $current_status === 'PENDING' ? 'selected' : '' ?>>PENDING - Menunggu</option>
                                <option value="PROCESSED" <?= $current_status === 'PROCESSED' ? 'selected' : '' ?>>PROCESSED - Sedang Diproses</option>
                                <option value="COMPLETED" <?= $current_status === 'COMPLETED' ? 'selected' : '' ?>>COMPLETED - Selesai</option>
                                <option value="REJECTED" <?= $current_status === 'REJECTED' ? 'selected' : '' ?>>REJECTED - Ditolak</option>
                            </select>
                            <div class="form-text-custom">Ubah status permohonan sesuai kondisi terkini.</div>
                        </div>
                    </div>
                </div>

                <!-- Input hidden untuk file balasan current -->
                <input type="hidden" name="file_balasan_current" value="<?= htmlspecialchars($data['file_balasan_path'] ?? '') ?>">

                <!-- DATA UTAMA SURAT -->
                <div class="section-header">
                    <h5 class="mb-0"><i class="fas fa-file-contract me-2"></i> Data Utama Surat</h5>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label fw-bold">Nomor Surat <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="nomor" value="<?= htmlspecialchars($data['nomor'] ?? '') ?>" required>
                        <div class="form-text-custom">Contoh: 070/123/KSB/X/2024</div>
                    </div>
                </div>

                <!-- DASAR PERMOHONAN -->
                <div class="section-header">
                    <h5 class="mb-0"><i class="fas fa-file-invoice me-2"></i> Dasar Permohonan</h5>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Berdasarkan Surat Dari</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="berdasarkan_surat_dari" value="<?= htmlspecialchars($data['berdasarkan_surat_dari'] ?? '') ?>">
                        <div class="form-text-custom">Nama instansi/lembaga pengirim surat</div>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Nomor Surat Dari</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="nomor_surat_dari" value="<?= htmlspecialchars($data['nomor_surat_dari'] ?? '') ?>">
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Perihal Surat Dari</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="perihal_surat_dari" value="<?= htmlspecialchars($data['perihal_surat_dari'] ?? '') ?>">
                    </div>
                </div>

                <!-- DATA NAMA PEMOHON -->
                <div class="section-header">
                    <h5 class="mb-0"><i class="fas fa-users me-2"></i> Data Nama Pemohon</h5>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold mb-3">Nama Pemohon <span class="text-danger">*</span></label>
                    <div id="namaContainer">
                        <?php foreach ($list_nama_data as $index => $item): ?>
                        <div class="nama-item d-flex align-items-center mb-2">
                            <span class="nomor me-2 fw-bold"><?= ($index + 1) ?>.</span>
                            <input type="text" class="form-control me-2" name="nama[]" 
                                   value="<?= htmlspecialchars($item['nama']) ?>" 
                                   placeholder="Nama Lengkap" 
                                   required 
                                   style="max-width: 250px;">
                            <input type="text" class="form-control me-2" name="npm[]" 
                                   value="<?= htmlspecialchars($item['npm']) ?>" 
                                   placeholder="NPM/NIP/NIK (Opsional)" 
                                   style="max-width: 200px;">
                            <button type="button" class="btn btn-danger btn-sm removeNamaBtn" 
                                    <?= count($list_nama_data) <= 1 ? 'disabled' : '' ?>>
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" id="addNamaBtn" class="btn btn-outline-primary btn-sm mt-2">
                        <i class="fas fa-plus me-1"></i> Tambah Nama
                    </button>
                    <div class="form-text-custom">Klik tombol di atas untuk menambah pemohon jika lebih dari satu.</div>
                </div>

                <!-- DATA KONTAK DAN IDENTITAS -->
                <div class="section-header">
                    <h5 class="mb-0"><i class="fas fa-id-card me-2"></i> Data Kontak dan Identitas</h5>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Telepon/E-Mail <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="telepon" 
                               value="<?= htmlspecialchars($data['telepon'] ?? '') ?>" 
                               required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Pekerjaan <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="pekerjaan" 
                               value="<?= htmlspecialchars($data['pekerjaan'] ?? '') ?>" 
                               required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Alamat <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <textarea class="form-control" name="alamat" rows="2" required><?= htmlspecialchars($data['alamat'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- DATA PERMOHONAN -->
                <div class="section-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i> Data Permohonan</h5>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Peserta <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="peserta" 
                               value="<?= htmlspecialchars($data['peserta'] ?? '') ?>" 
                               required>
                        <div class="form-text-custom">Jumlah atau keterangan peserta</div>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Untuk Keperluan <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="keperluan" 
                               value="<?= htmlspecialchars($data['keperluan'] ?? '') ?>" 
                               required>
                        <div class="form-text-custom">Tujuan permohonan surat keterangan</div>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Lokasi <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="lokasi" 
                               value="<?= htmlspecialchars($data['lokasi'] ?? '') ?>" 
                               required>
                        <div class="form-text-custom">Tempat/lokasi kegiatan</div>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Lembaga/Instansi yang Dituju <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="lembaga" 
                               value="<?= htmlspecialchars($data['lembaga'] ?? '') ?>" 
                               required>
                        <div class="form-text-custom">Instansi tujuan surat keterangan</div>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Tanggal Berlaku <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <input type="date" class="form-control" name="tanggal_berlaku" 
                               value="<?= htmlspecialchars($data['tanggal_berlaku'] ?? '') ?>" 
                               required>
                        <div class="form-text-custom">Tanggal hingga surat berlaku</div>
                    </div>
                </div>
                <!-- TOMBOL AKSI -->
                <div class="d-grid gap-2 d-md-flex justify-content-md-end border-top pt-4 mt-4">
                    <a href="view.php?id=<?= $data['id'] ?>" class="btn btn-secondary me-md-2 px-4">
                        <i class="fas fa-times me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-submit text-white px-4">
                        <i class="fas fa-save me-2"></i> SIMPAN PERUBAHAN
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="p-3 text-center" style="background-color: #002d5a; color: #ccc; position: relative; z-index: 5;">
    <small>© 2025 Sikesbang. All Rights Reserved. Badan Kesatuan Bangsa dan Politik Kota Bogor.</small>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Script untuk jam live
    function updateClock() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit',
            hour12: false 
        };
        document.getElementById('live-clock').textContent = now.toLocaleDateString('id-ID', options);
    }
    setInterval(updateClock, 1000);
    updateClock();

    // Script tambah/hapus nama
    const container = document.getElementById("namaContainer");
    const addBtn = document.getElementById("addNamaBtn");
    
    function updateNomor() {
        const children = container.children;
        const isSingle = children.length <= 1;

        Array.from(children).forEach((el, i) => {
            const nomorSpan = el.querySelector(".nomor");
            if (nomorSpan) {
                nomorSpan.textContent = (i + 1) + ".";
            }
            const removeBtn = el.querySelector('.removeNamaBtn');
            if (removeBtn) {
                removeBtn.disabled = isSingle;
            }
        });
    }

    addBtn.onclick = () => {
        let div = document.createElement("div");
        div.className = "nama-item d-flex align-items-center mb-2";
        div.innerHTML = `
            <span class="nomor me-2 fw-bold"></span>
            <input class="form-control me-2" name="nama[]" placeholder="Nama Lengkap" required style="max-width:250px;">
            <input class="form-control me-2" name="npm[]" placeholder="NPM/NIP/NIK (Opsional)" style="max-width:200px;">
            <button type="button" class="btn btn-danger btn-sm removeNamaBtn"><i class="fas fa-trash"></i></button>
        `;
        container.appendChild(div);
        updateNomor();
    };

    document.addEventListener("click", e => {
        if (e.target.classList.contains("removeNamaBtn") || e.target.closest(".removeNamaBtn")) {
            const btn = e.target.classList.contains("removeNamaBtn") ? e.target : e.target.closest(".removeNamaBtn");
            if (container.children.length > 1) {
                btn.closest(".nama-item").remove();
                updateNomor();
            }
        }
    });

    function validateForm() {
        // Validasi minimal satu nama diisi
        const namaInputs = document.querySelectorAll('input[name="nama[]"]');
        let hasValidName = false;
        
        namaInputs.forEach(input => {
            if (input.value.trim() !== '') {
                hasValidName = true;
            }
        });
        
        if (!hasValidName) {
            alert('Harap isi minimal satu nama pemohon!');
            return false;
        }
        
        // Validasi file PDF
        const fileInput = document.getElementById('file_balasan');
        if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            if (file.size > 10 * 1024 * 1024) { // 10MB
                alert('Ukuran file terlalu besar. Maksimal 10MB.');
                return false;
            }
            if (!file.name.toLowerCase().endsWith('.pdf')) {
                alert('Hanya file PDF yang diizinkan.');
                return false;
            }
        }
        
        // Validasi tanggal berlaku
        const tanggalInput = document.querySelector('input[name="tanggal_berlaku"]');
        if (tanggalInput.value) {
            const selectedDate = new Date(tanggalInput.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (selectedDate < today) {
                if (!confirm('Tanggal berlaku yang dipilih sudah lewat. Apakah Anda yakin?')) {
                    return false;
                }
            }
        }
        
        return true;
    }

    updateNomor();
</script>
</body>
</html>