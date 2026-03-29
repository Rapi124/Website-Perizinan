<?php
// Pastikan path ke db.php sudah benar
require_once __DIR__ . '/../Home/db.php'; 
session_start();

// Cek apakah user adalah admin (sesuaikan dengan logika autentikasi Anda)
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

if (!isset($_GET['id'])) {
    die("Data tidak ditemukan.");
}

$id = intval($_GET['id']);

// Debug: Cek apakah koneksi database berhasil
if (!$mysqli) {
    die("Koneksi database gagal: " . $mysqli->connect_error);
}

// Handle upload surat balasan
$upload_success = null;
$upload_message = '';

if ($is_admin && isset($_POST['upload_balasan'])) {
    if (isset($_FILES['file_balasan']) && $_FILES['file_balasan']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['file_balasan'];
        
        // Validasi file
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $upload_message = '<div class="alert alert-danger">Format file tidak didukung. Hanya PDF dan DOC/DOCX yang diperbolehkan.</div>';
        } elseif ($file['size'] > $max_size) {
            $upload_message = '<div class="alert alert-danger">Ukuran file terlalu besar. Maksimal 5MB.</div>';
        } else {
            // Generate nama file unik
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_filename = 'balasan_' . time() . '_' . $id . '.' . $file_extension;
            $upload_dir = __DIR__ . '/../uploads/balasan/';
            
            // Buat direktori jika belum ada
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $target_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                // Update database
                $stmt = $mysqli->prepare("UPDATE permohonan SET file_balasan_path = ?, status = 'COMPLETED' WHERE id = ?");
                $relative_path = 'uploads/balasan/' . $new_filename;
                $stmt->bind_param("si", $relative_path, $id);
                
                if ($stmt->execute()) {
                    $upload_success = true;
                    $upload_message = '<div class="alert alert-success">Surat balasan berhasil diupload!</div>';
                    
                    // Refresh data
                    $stmt->close();
                } else {
                    $upload_message = '<div class="alert alert-danger">Gagal menyimpan informasi ke database.</div>';
                }
            } else {
                $upload_message = '<div class="alert alert-danger">Gagal mengupload file.</div>';
            }
        }
    } else {
        $upload_message = '<div class="alert alert-danger">Silakan pilih file yang akan diupload.</div>';
    }
}

// Handle update status tanpa file
if ($is_admin && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $stmt = $mysqli->prepare("UPDATE permohonan SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $id);
    
    if ($stmt->execute()) {
        $upload_message = '<div class="alert alert-success">Status berhasil diperbarui!</div>';
    }
    $stmt->close();
}

// Ambil data permohonan dengan error handling
$stmt = $mysqli->prepare("SELECT * FROM permohonan WHERE id = ?");
if (!$stmt) {
    die("Error prepare statement: " . $mysqli->error);
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    die("Error getting result: " . $stmt->error);
}

if ($result->num_rows == 0) {
    die("Data tidak ditemukan di database untuk ID: $id");
}

$data = $result->fetch_assoc();
$stmt->close();

$berdasarkan_surat_dari = $data['berdasarkan_surat_dari'] ?? '';
$nomor_surat_dari = $data['nomor_surat_dari'] ?? '';
$perihal_surat_dari = $data['perihal_surat_dari'] ?? '';

$list_nama_data = [];
if (!empty($data['nama'])) {
    // Mencoba mendekode data 'nama' sebagai JSON.
    $decoded_nama = json_decode($data['nama'], true);
    
    // Pastikan hasil decode adalah array dan tidak kosong.
    if (is_array($decoded_nama) && !empty($decoded_nama)) {
        $list_nama_data = $decoded_nama;
    } else {
        // Fallback untuk data lama yang masih string atau format berbeda
        if (is_string($data['nama'])) {
            $list_nama_data[] = [
                'nama' => htmlspecialchars($data['nama']), 
                'npm' => $data['npm'] ?? '',
                'pengenal_type' => 'NPM', // Default untuk data lama
                'pengenal_number' => $data['npm'] ?? ''
            ];
        }
    }
}

// Fungsi untuk mendapatkan label identitas yang benar
function getPengenalLabel($type) {
    $labels = [
        'NPM' => 'NPM',
        'NIK' => 'NIK',
        'NISN' => 'NISN',
        'NIM' => 'NIM',
        'NO_KTP' => 'No. KTP',
        'NO_PASSPORT' => 'No. Passport',
        'LAINNYA' => 'No. Identitas'
    ];
    
    return $labels[$type] ?? 'No. Identitas';
}

// Fungsi untuk mendapatkan nilai identitas yang benar
function getPengenalValue($item) {
    // Prioritaskan pengenal_number jika ada, fallback ke npm untuk kompatibilitas
    if (!empty($item['pengenal_number'])) {
        return $item['pengenal_number'];
    } elseif (!empty($item['npm'])) {
        return $item['npm'];
    }
    return '';
}

// Menentukan apakah penomoran (list <ol>) perlu digunakan.
$use_numbering = count($list_nama_data) > 1;

$current_status = htmlspecialchars($data['status'] ?? 'PENDING');
$status_class = match ($current_status) {
    'COMPLETED' => 'success',
    'PROCESSED' => 'warning',
    'REJECTED' => 'danger',
    default => 'info',
};

$status_text = match ($current_status) {
    'COMPLETED' => 'Surat telah selesai diproses.',
    'PROCESSED' => 'Surat sedang dalam proses peninjauan/perbaikan oleh admin.',
    'REJECTED' => 'Permohonan ditolak oleh admin.',
    default => 'Surat masih menunggu antrian (PENDING).',
};

// Path gambar logo - perbaiki path yang benar
$logo_path = '../assets/Logo.jpeg';
// Cek apakah file logo ada
$logo_exists = file_exists(__DIR__ . '/' . $logo_path);
if (!$logo_exists) {
    // Coba path alternatif
    $logo_path = 'assets/Logo.jpeg';
    $logo_exists = file_exists(__DIR__ . '/' . $logo_path);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keterangan - <?= htmlspecialchars($data['nama'] ?? '...'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        /* --- Gaya Tampilan di Layar (Screen) --- */
        body { 
            font-family: 'Times New Roman', serif; 
            background: url('../assets/background tampilan.png') no-repeat center center fixed;
            background-size: cover;
            padding: 40px 0;
            font-size: 13px !important; /* DIPERKECIL dari 16px */
            color: #000;
            line-height: 1.3 !important;
        }

        .container-surat {
            max-width: 850px !important; /* DIPERKECIL dari 900px */
            margin: auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 30px 40px !important; /* DIPERKECIL dari 40px 50px */
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.3);
            position: relative;
            font-size: 13px !important;
        }

        /* Tombol aksi */
        .no-print { 
            position: fixed;
            top: 15px;
            right: 15px;
            z-index: 1000;
        }
        
        .btn-action {
            padding: 6px 12px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
            border-radius: 4px;
        }
        
        /* Kop surat */
        .kop-surat {
            display: flex;
            align-items: center;
            margin-bottom: 15px !important; /* DIPERKECIL dari 25px */
            text-align: center;
            padding-bottom: 10px;
        }
        
        .kop-logo img {
            height: 85px !important; /* DIPERKECIL dari 110px */
            width: auto;
            margin-right: 12px;
        }
        
        .kop-text {
            flex-grow: 1;
            margin-left: 15px;
        }
        
        .kop-text h5 {
            font-size: 14px !important; /* DIPERKECIL dari 18px */
            font-weight: bold;
            margin: 1px 0;
            line-height: 1.1;
        }
        
        .kop-text div {
            font-size: 11px !important; /* DIPERKECIL dari 14px */
            margin-top: 1px;
            color: #555;
        }
        
        hr {
            border-top: 2px solid #000; /* DIPERKECIL dari 3px */
            opacity: 1;
            margin: 5px 0;
        }
        
        /* Judul Surat */
        .judul-surat h5 {
            font-size: 14px !important; /* DIPERKECIL dari 18px */
            font-weight: bold;
            text-decoration: underline;
            margin: 5px 0 3px 0;
        }
        
        /* Gaya Tabel Umum */
        table { 
            border-collapse: collapse; 
            width: 100%; 
            margin-bottom: 5px; /* DIPERKECIL dari 10px */
        }
        table td { 
            padding: 2px 4px !important; /* DIPERKECIL dari 3px 5px */
            font-size: 13px !important; /* DIPERKECIL dari 16px */
            vertical-align: top;
            line-height: 1.2;
        }
        table td:first-child { 
            width: 35%; 
            font-weight: 600;
        } 
        table td:nth-child(2) { 
            width: 1%; 
            text-align: center; 
            padding: 2px 8px !important; /* DIPERKECIL */
        } 
        
        /* Gaya List Nama dengan identitas */
        .nama-list { 
            margin: 0; 
            padding-left: 0; 
            list-style-type: decimal; 
            list-style-position: inside; 
        }
        .nama-list li { 
            display: flex; 
            align-items: baseline; 
            width: 100%; 
            margin-bottom: 1px; /* DIPERKECIL dari 2px */
            font-size: 13px !important;
            line-height: 1.2;
        }
        .nama-kolom { 
            width: 60%; 
            flex-shrink: 0; 
            padding-right: 4px; 
        }
        .identitas-kolom { 
            flex-grow: 1; 
            color: #666;
            font-size: 12px !important;
        }
        
        /* Daftar penutup */
        .closure-list {
            margin: 8px 0 8px 15px !important; /* DIPERKECIL dari 15px 0 15px 20px */
            padding-left: 0;
            font-size: 13px !important;
            line-height: 1.2;
        }
        
        .closure-list li {
            margin-bottom: 4px !important; /* DIPERKECIL dari 8px */
            text-align: justify;
        }
        
        /* ============ BAGIAN TTD - TIDAK DIUBAH ============ */
        .ttd {
            margin-top: 30px !important; /* TETAP 30px */
            display: flex;
            justify-content: flex-end;
        }
        
        .ttd-container {
            text-align: center;
            width: 45%; /* TETAP 45% */
        }
        
        .ttd-container p {
            margin-bottom: 2px !important;
            line-height: 1.3;
            font-size: 16px !important; /* TETAP 16px */
        }
        
        /* Status badge */
        .status-badge {
            font-size: 11px;
            padding: 4px 10px;
            border-radius: 15px;
        }
        
        /* Upload section */
        .upload-section, .status-section { 
            background:#f8f9fa; 
            padding:15px; 
            border-radius:8px; 
            margin-top:20px; 
            border: 1px solid #dee2e6;
        }
        
        /* Loading overlay */
        #pdfLoadingOverlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 99999;
            color: white;
            font-size: 16px;
            flex-direction: column;
        }
        
        #pdfLoadingOverlay .spinner-border {
            width: 2rem;
            height: 2rem;
        }

        /* ============ KOREKSI SPASI ============ */
        /* Perkecil semua margin dan padding kecuali TTD */
        .container-surat > *:not(.ttd) {
            margin-bottom: 8px !important;
        }
        
        p:not(.ttd-container p), table, ol {
            margin-bottom: 8px !important;
        }
        
        br {
            display: block;
            margin: 2px 0 !important;
            line-height: 1px;
        }
        
        /* ============ STYLE UNTUK CETAK DAN PDF ============ */
        @media print {
            /* Reset total untuk print */
            * {
                margin: 0 !important;
                padding: 0 !important;
                box-sizing: border-box !important;
            }
            
            body {
                background: none !important;
                font-size: 10pt !important; /* LEBIH KECIL dari 12pt */
                line-height: 1.2 !important;
                font-family: 'Times New Roman', serif !important;
                color: #000 !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 210mm;
                height: 297mm;
            }

            .container-surat {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 10mm 15mm !important; /* DIPERKECIL dari 15mm 20mm */
                box-shadow: none !important;
                border-radius: 0 !important;
                background: white !important;
                page-break-after: avoid;
                page-break-inside: avoid;
                min-height: 277mm;
                font-size: 10pt !important;
            }

            /* Semua font diperkecil untuk print kecuali TTD */
            .container-surat,
            .container-surat *:not(.ttd-container p) {
                font-size: 10pt !important;
                line-height: 1.2 !important;
            }
            
            /* Perkecil font header */
            .kop-surat h5 {
                font-size: 11pt !important; /* DIPERKECIL */
                margin-bottom: 2pt !important;
                line-height: 1.1 !important;
            }
            
            .kop-surat div {
                font-size: 8pt !important; /* DIPERKECIL */
                margin-bottom: 1pt !important;
                line-height: 1.1 !important;
            }
            
            .judul-surat h5 {
                font-size: 12pt !important; /* DIPERKECIL */
                margin: 4mm 0 2mm 0 !important;
            }
            
            .judul-surat p {
                font-size: 9pt !important;
                margin: 1mm 0 !important;
            }

            /* Perkecil logo */
            .kop-surat img {
                height: 65px !important; /* DIPERKECIL */
                margin-right: 8px !important;
            }
            
            /* Perkecil HR */
            hr {
                border-top: 2px solid #000 !important;
                margin: 3mm 0 !important;
            }

            /* Atur tabel untuk print */
            table {
                margin-bottom: 4pt !important;
            }
            
            table td {
                font-size: 10pt !important;
                padding: 1px 3px !important;
                line-height: 1.15 !important;
            }
            
            table td:first-child {
                width: 35% !important;
            }

            /* Atur list nama untuk print */
            .nama-list {
                margin: 0 !important;
                padding-left: 0 !important;
            }
            
            .nama-list li {
                margin-bottom: 1pt !important;
                font-size: 10pt !important;
                line-height: 1.15 !important;
            }
            
            .nama-kolom {
                width: 60% !important;
            }
            
            .identitas-kolom {
                font-size: 9pt !important;
            }

            /* Hide tombol cetak */
            .no-print { 
                display: none !important; 
            }

            /* Atur list penutup */
            .closure-list {
                margin: 4pt 0 4pt 15pt !important;
                font-size: 10pt !important;
                line-height: 1.15 !important;
            }
            
            .closure-list li {
                margin-bottom: 3pt !important;
                font-size: 10pt !important;
                line-height: 1.15 !important;
            }

            /* ============ TTD TETAP UKURAN NORMAL ============ */
            .ttd {
                margin-top: 20mm !important; /* Dikurangi sedikit tapi masih proporsional */
            }
            
            .ttd-container {
                width: 45% !important;
            }
            
            .ttd-container p { 
                margin-bottom: 2pt !important;
                line-height: 1.3 !important;
                font-size: 12pt !important; /* TETAP 12pt untuk print */
            }
            
            /* Jarak untuk tanda tangan tetap normal */
            .ttd-container p:nth-child(3) { 
                margin-bottom: 20pt !important; /* Tetap normal */
            }
            
            /* Spasi untuk tanda tangan */
            .ttd-container br {
                display: block !important;
                margin: 10pt 0 !important;
            }
            
            /* Tanda tangan tetap normal */
            .ttd-container p:nth-child(5) {
                margin-top: 40pt !important; /* Tetap normal */
                padding-top: 20pt !important; /* Tetap normal */
                display: inline-block;
                font-size: 12pt !important; /* TETAP 12pt */
            }
            
            /* Hindari page break di elemen penting */
            table, .closure-list, .ttd {
                page-break-inside: avoid !important;
            }
            
            /* Hapus semua background dan warna */
            .container-surat, body {
                background: white !important;
            }
        }
        
        /* ============ STYLE UNTUK DOWNLOAD PDF ============ */
        @media screen and (min-width: 768px) {
            .container-surat {
                max-width: 800px !important;
            }
        }
    </style>
</head>
<body>

<!-- ACTION BUTTONS -->
<div class="no-print" style="text-align: right; margin-bottom: 5px; padding: 0 15px;">
    <button onclick="window.print()" class="btn btn-primary btn-sm">
        <i class="fas fa-print"></i> Cetak
    </button>
    <button onclick="downloadSurat()" class="btn btn-success btn-sm" id="downloadBtn">
        <i class="fas fa-download"></i> Unduh PDF
    </button>
    <a href="index_1.php" class="btn btn-secondary btn-sm">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
    
    <!-- Status indicator -->
    <div style="display: inline-block; margin-left: 15px;">
        <span class="badge bg-<?= $status_class ?> status-badge">
            <i class="fas fa-circle"></i> <?= $current_status ?>
        </span>
    </div>
</div>

<?php if (!empty($upload_message)): ?>
    <div class="container mt-3 no-print" style="max-width: 900px;">
        <?= $upload_message; ?>
    </div>
<?php endif; ?>

<div class="container-surat">
    <!-- PERBAIKAN: Hanya menampilkan "Bakesbangpol" satu kali -->
    <div style="text-align: right; margin-bottom: 8px; font-size: 12px;">
    </div>

    <div class="kop-surat">
        <div class="kop-logo">
            <?php if ($logo_exists): ?>
                <img src="<?= $logo_path ?>" alt="Logo" onerror="this.style.display='none'">
            <?php else: ?>
                <div style="width: 85px; height: 85px; background: #ddd; display: flex; align-items: center; justify-content: center; border: 1px solid #999;">
                    <span style="font-size: 9px;">LOGO</span>
                </div>
            <?php endif; ?>
        </div>
        <div class="kop-text">
            <h5 class="fw-bold">PEMERINTAH DAERAH KOTA BOGOR</h5>
            <h5 class="fw-bold">BADAN KESATUAN BANGSA DAN POLITIK</h5>
            <div style="font-size: 11px;">Jalan R.M Tirto Adhi Soerjo Nomor 2 - Telp/Fax. (0251)8332775 Bogor 16161</div>
        </div>
    </div>

    <hr>

    <div class="judul-surat">
        <h5 class="text-center fw-bold">SURAT KETERANGAN</h5>
        <p class="text-center" style="font-size: 13px; margin-top: 2px;">Nomor : <?= htmlspecialchars($data['nomor']); ?></p>
    </div>

    <p style="text-align: justify; margin-bottom: 10px; font-size: 13px;">
        Yang bertanda tangan di bawah ini kepada Badan Kesatuan Bangsa dan Politik Kota Bogor menyampaikan bahwa:
    </p>

    <table>
        <tr>
            <td>Berdasarkan Surat Dari</td>
            <td>:</td>
            <td><?= htmlspecialchars($berdasarkan_surat_dari); ?></td>
        </tr>
        <tr>
            <td>Nomor Surat Dari</td>
            <td>:</td>
            <td><?= htmlspecialchars($nomor_surat_dari); ?></td>
        </tr>
        <tr>
            <td>Perihal Surat Dari</td>
            <td>:</td>
            <td><?= htmlspecialchars($perihal_surat_dari); ?></td>
        </tr>
    </table>

    <table style="margin-top: 5px;">
        <tr>
            <td><b>Menerangkan bahwa</b></td>
            <td>:</td>
            <td></td>
        </tr>  
    <tr>
    <td>a. Nama</td><td>:</td>
    <td>
        <?php if ($use_numbering): ?>
            <ol class="nama-list">
                <?php foreach ($list_nama_data as $ln): ?>
                    <li>
                        <span class="nama-kolom"><?= htmlspecialchars($ln['nama']); ?></span>
                        <?php if (!empty($ln['nomor_pengenal'])): ?>
                            <span class="npm-kolom">
                                (<?= htmlspecialchars($ln['pengenal_type'] ?? 'NPM'); ?>: 
                                <?= htmlspecialchars($ln['nomor_pengenal']); ?>)
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php else: ?>
            <?php $ln = reset($list_nama_data); if ($ln): ?>
                <div class="single-nama" style="display:flex; align-items:baseline;">
                    <span class="nama-kolom"><?= htmlspecialchars($ln['nama']); ?></span>
                    <?php if (!empty($ln['nomor_pengenal'])): ?>
                        <span class="npm-kolom">
                            (<?= htmlspecialchars($ln['pengenal_type'] ?? 'NPM'); ?>: 
                            <?= htmlspecialchars($ln['nomor_pengenal']); ?>)
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </td>
</tr>

        <tr>
            <td>b. Telepon/E-Mail</td>
            <td>:</td>
            <td><?= htmlspecialchars($data['telepon'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td>c. Pekerjaan</td>
            <td>:</td>
            <td><?= htmlspecialchars($data['pekerjaan'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td>d. Alamat</td>
            <td>:</td>
            <td><?= htmlspecialchars($data['alamat'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td>e. Peserta</td>
            <td>:</td>
            <td><?= htmlspecialchars($data['peserta'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td>f. Untuk Keperluan</td>
            <td>:</td>
            <td><?= htmlspecialchars($data['keperluan'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td>g. Lokasi</td>
            <td>:</td>
            <td><?= htmlspecialchars($data['lokasi'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td>h. Lembaga/Instansi yang Dituju</td>
            <td>:</td>
            <td><?= htmlspecialchars($data['lembaga'] ?? '-'); ?></td>
        </tr>
    </table>

    <ol class="closure-list" start="1">
        <li>Sehubungan dengan maksud tersebut, diharapkan agar pihak terkait dapat memberikan bantuan/fasilitas yang diperlukan;</li>
        <li>Mohon instansi terkait dapat mengawasi / memonitor pelaksanaan kegiatan tersebut;</li>
        <li>Dosen/Guru Pembimbing bertanggung jawab dalam pengawasan dan pembinaan.</li>
        <li>Demikian Surat Keterangan ini dibuat untuk dipergunakan sebagaimana mestinya dan berlaku sampai dengan tanggal <?= date('d F Y', strtotime($data['tanggal_berlaku'])); ?>.</li>
    </ol>

    <!-- ============ BAGIAN TTD - TIDAK DIUBAH ============ -->
    <div class="ttd">
        <div class="ttd-container">
            <p>Bogor, <?= !empty($data['tanggal_dibuat']) ? date('d F Y', strtotime($data['tanggal_dibuat'])) : date('d F Y'); ?></p>
            <p>a.n Kepala</p>
            <p><b>Plt. Kasubag Umum dan Kepegawaian</b></p>
            <br><br><br>
            <p><b><u>ILHAM, SE</u></b></p>
            <p>NIP. 19710220199612100</p>
        </div>
    </div>
</div>

<?php if ($is_admin): ?>
<div class="container mt-4 upload-section no-print" style="max-width: 900px;">
    <div class="card">
        <div class="card-header bg-primary text-white py-2">
            <h5 class="mb-0" style="font-size: 14px;"><i class="fas fa-upload me-2"></i>Upload Surat Balasan (Admin Only)</h5>
        </div>
        <div class="card-body py-3">
            <form method="POST" enctype="multipart/form-data" class="mb-3">
                <div class="mb-2">
                    <label class="form-label" style="font-size: 13px;">Pilih File Surat Balasan (PDF/DOC/DOCX, max 5MB):</label>
                    <input type="file" class="form-control form-control-sm" name="file_balasan" accept=".pdf,.doc,.docx" required>
                    <div class="form-text" style="font-size: 11px;">Upload surat balasan yang sudah ditandatangani.</div>
                </div>
                
                <button type="submit" name="upload_balasan" class="btn btn-primary btn-sm">
                    <i class="fas fa-upload me-1"></i>Upload Surat Balasan
                </button>
            </form>

            <hr class="my-2">

            <form method="POST" class="mt-2">
                <div class="mb-2">
                    <label class="form-label" style="font-size: 13px;">Update Status Tanpa File:</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="PENDING" <?= $current_status === 'PENDING' ? 'selected' : '' ?>>PENDING</option>
                        <option value="PROCESSED" <?= $current_status === 'PROCESSED' ? 'selected' : '' ?>>PROCESSED</option>
                        <option value="COMPLETED" <?= $current_status === 'COMPLETED' ? 'selected' : '' ?>>COMPLETED</option>
                        <option value="REJECTED" <?= $current_status === 'REJECTED' ? 'selected' : '' ?>>REJECTED</option>
                    </select>
                </div>
                
                <button type="submit" name="update_status" class="btn btn-warning btn-sm">
                    <i class="fas fa-sync me-1"></i>Update Status Saja
                </button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Fungsi untuk mengunduh surat sebagai PDF
function downloadSurat() {
    const element = document.querySelector('.container-surat');
    const downloadBtn = document.getElementById('downloadBtn');
    
    // Simpan teks asli button
    const originalText = downloadBtn.innerHTML;
    const originalDisabled = downloadBtn.disabled;
    
    // Update button state
    downloadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membuat PDF...';
    downloadBtn.disabled = true;
    
    // Tambahkan loading overlay
    const loadingOverlay = document.createElement('div');
    loadingOverlay.id = 'pdfLoadingOverlay';
    loadingOverlay.innerHTML = `
        <div class="spinner-border text-light mb-2" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <div style="font-size: 14px;">Sedang membuat PDF, harap tunggu...</div>
    `;
    document.body.appendChild(loadingOverlay);
    
    // Konfigurasi untuk PDF dengan skala lebih kecil
    const options = {
        margin: [8, 8, 8, 8], // Margin diperkecil
        filename: 'Surat_Keterangan_' + '<?= htmlspecialchars($data['nomor'] ?? 'surat'); ?>'.replace(/[^a-zA-Z0-9]/g, '_') + '.pdf',
        image: { 
            type: 'jpeg', 
            quality: 0.85 // Quality dikurangi
        },
        html2canvas: { 
            scale: 1.6, // Scale dikurangi dari 1.8
            useCORS: true,
            logging: false,
            backgroundColor: '#ffffff',
            scrollX: 0,
            scrollY: 0,
            windowHeight: element.scrollHeight + 30
        },
        jsPDF: { 
            unit: 'mm', 
            format: 'a4',
            orientation: 'portrait',
            compress: true
        },
        pagebreak: { 
            mode: ['avoid-all', 'css', 'legacy']
        }
    };
    
    // Generate PDF
    html2pdf().set(options).from(element).save().then(() => {
        // Reset button state
        downloadBtn.innerHTML = originalText;
        downloadBtn.disabled = originalDisabled;
        
        // Hapus loading overlay
        document.getElementById('pdfLoadingOverlay')?.remove();
        
        // Tampilkan notifikasi sukses
        showNotification('✅ PDF berhasil diunduh!', 'success');
        
    }).catch(error => {
        console.error('Error generating PDF:', error);
        
        // Reset button state
        downloadBtn.innerHTML = originalText;
        downloadBtn.disabled = originalDisabled;
        
        // Hapus loading overlay
        document.getElementById('pdfLoadingOverlay')?.remove();
        
        // Tampilkan notifikasi error
        showNotification('❌ Gagal membuat PDF. Silakan coba lagi atau gunakan fitur cetak.', 'error');
    });
}

// Fungsi Notifikasi
function showNotification(message, type = 'info') {
    const existingNotification = document.querySelector('.custom-notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    const bgColor = type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#17a2b8';
    
    const notification = document.createElement('div');
    notification.className = 'custom-notification';
    notification.innerHTML = `
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 10px; border-radius: 4px;">
            <span style="color: white; font-weight: 500; font-size: 12px;">${message}</span>
            <button type="button" style="background: none; border: none; color: white; font-size: 12px; cursor: pointer;" onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 10px;
        right: 10px;
        z-index: 9999;
        min-width: 200px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease;
        background: ${bgColor};
        border-radius: 4px;
        font-size: 12px;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentElement) {
            notification.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }
    }, 3000);
}

// Tambahkan style untuk animasi
if (!document.querySelector('#pdf-optimization-styles')) {
    const style = document.createElement('style');
    style.id = 'pdf-optimization-styles';
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        /* Optimasi untuk cetak */
        @media print {
            .custom-notification {
                display: none !important;
            }
        }
    `;
    document.head.appendChild(style);
}

// Auto-hide success message after 5 seconds
setTimeout(function() {
    var messages = document.querySelectorAll('.alert');
    messages.forEach(function(message) {
        if (message.classList.contains('alert-success')) {
            message.style.transition = 'opacity 0.5s';
            message.style.opacity = '0';
            setTimeout(function() {
                message.remove();
            }, 500);
        }
    });
}, 5000);
</script>

</body>
</html>