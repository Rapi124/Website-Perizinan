<?php
// File: Home/pengisian_surat.php
require_once __DIR__ . '/db.php'; 

// Asumsi fungsi getNextNomorSurat($mysqli) sudah didefinisikan di db.php
if (function_exists('getNextNomorSurat')) {
    // Ambil nomor dasar dari DB (Contoh: '070 / 0001')
    $autoNomorBase = getNextNomorSurat($mysqli); 
} else {
    // Default jika fungsi tidak ada
    $autoNomorBase = '070 / 0001'; 
}

// Variabel lengkap yang akan ditampilkan dan disubmit (Contoh: '070 / 0001 – Bakesbangpol')
// Asumsi ORG_SUFFIX didefinisikan di config.php
if (!defined('ORG_SUFFIX')) {
    define('ORG_SUFFIX', ' – Bakesbangpol'); 
}
$autoNomorFull = $autoNomorBase . ORG_SUFFIX; 

// Untuk menandai link aktif di navigasi
$current_page = basename($_SERVER['PHP_SELF']); 
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sikesbang – Pengisian Surat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"> 

    <style>
        /* === FONT RESET & BODY SETUP (Diambil dari index.php) === */
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif; 
            color: #E0E0E0; /* Warna teks utama putih/terang */
            background: url('../assets/background tampilan.png') center/cover no-repeat fixed;
            min-height: 100vh;
            overflow-y: auto;
            opacity: 0; 
            transition: opacity 0.5s ease-out; 
        }
        body.fade-out {
            opacity: 0 !important; 
            transition: opacity 0.4s ease-in; 
        }

        /* OVERLAY BIRU GELAP (Konsisten) */
        .overlay-bg {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0, 64, 128, 0.8); 
            backdrop-filter: blur(5px); 
            z-index: 1;
        }

        /* HEADER & NAVIGATION (Konsisten) */
        .header-top {
            background-color: #004080; /* Deep Blue */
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
            background-color: #FFC107; /* Kuning terang untuk link aktif */
            font-weight: 700;
        }

        /* CONTENT AREA (Untuk Form) */
        .content-area {
            position: relative;
            z-index: 5;
            padding: 50px 0;
            min-height: calc(100vh - 200px); /* Sesuaikan tinggi agar tidak menempel footer */
        }
        .form-wrapper {
            background-color: #ffffff; /* Latar belakang form putih */
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            color: #333; /* Warna teks di dalam form */
        }
        .form-control:focus, .form-select:focus, .form-control:valid, .form-select:valid {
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
        }
        .btn-submit {
            background-color: #28a745;
            border-color: #28a745;
        }
        .btn-submit:hover {
            background-color: #1e7e34;
            border-color: #1c7430;
        }
        .note-list li {
            font-size: 0.9rem;
            color: #555;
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
    <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>"><i class="fas fa-home me-1"></i> HOME</a>
    <a href="profil.php" class="<?= $current_page === 'profil.php' ? 'active' : '' ?>"><i class="fas fa-info-circle me-1"></i> PROFIL</a>
    <a href="pengisian_surat.php" class="<?= $current_page === 'pengisian_surat.php' ? 'active' : '' ?>"><i class="fas fa-file-alt me-1"></i> PENGISIANSURAT</a>
    <a href="contoh_gambaran_surat.php" class="<?= $current_page === 'contoh_gambaran_surat.php' ? 'active' : '' ?>"><i class="fas fa-eye me-1"></i> CONTOH GAMBARAN SURAT</a>
    <a href="login.php" class="<?= $current_page === 'login.php' ? 'active' : '' ?>"><i class="fas fa-lock me-1"></i> LOGIN</a>
</nav>

<div class="content-area">
    <div class="container">
        <div class="form-wrapper">
            <div class="kop-section text-center">
                <h2>FORMULIR PERMOHONAN SURAT KETERANGAN</h2>
                <p class="text-muted mb-0">Badan Kesatuan Bangsa dan Politik Kota Bogor</p>
            </div>
            
            <?php 
            // Cek apakah ada pesan sukses/error dari submit.php (via GET, meskipun idealnya POST ke submit.php)
            // Jika Anda menggunakan redirect dari submit.php, ini akan menangkap pesan:
            if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
                <div class="alert alert-success text-center mt-3">
                    <i class="fas fa-check-circle me-2"></i> Permohonan berhasil diajukan!
                </div>
            <?php endif; ?>

            <form method="post" action="submit.php" enctype="multipart/form-data" class="mt-4">
                
                <div class="row mb-3">
                    <label class="col-md-3 col-form-label fw-bold">Nomor Surat (Otomatis)</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" name="nomor" value="<?= htmlspecialchars($autoNomorFull); ?>" readonly>
                        <small class="text-danger">Nomor ini akan menjadi nomor surat resmi jika disetujui.</small>
                    </div>
                </div>

                <hr class="my-4">
                <h5 class="mb-3 fw-bold text-primary"><i class="fas fa-file-invoice me-2"></i> Dasar Permohonan</h5>

                <div class="row mb-3">
                    <label for="berdasarkan_surat_dari" class="col-md-3 col-form-label">Berdasarkan Surat dari</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" id="berdasarkan_surat_dari" name="berdasarkan_surat_dari" placeholder="Contoh: Dekan Fakultas Ilmu Sosial dan Ilmu Politik UNPAK" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="nomor_surat_dari" class="col-md-3 col-form-label">Nomor Surat dari</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" id="nomor_surat_dari" name="nomor_surat_dari" placeholder="Contoh: 123/A/FISIP/VII/2025" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="perihal_surat_dari" class="col-md-3 col-form-label">Perihal Surat dari</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" id="perihal_surat_dari" name="perihal_surat_dari" placeholder="Contoh: Permohonan Izin Penelitian" required>
                    </div>
                </div>

                <hr class="my-4">
                <h5 class="mb-3 fw-bold text-primary"><i class="fas fa-user me-2"></i> Data Pemohon</h5>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Nama Lengkap & Pengenal <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <div id="namaContainer">
                            <div class="nama-item mb-2 d-flex align-items-center">
                                <span class="nomor me-2">1.</span>
                                <input type="text" class="form-control me-2" name="nama[]" placeholder="Nama Lengkap" required style="max-width:250px;">
                                
                                <select class="form-select me-2 pengenal-type" name="pengenal_type[]" style="max-width:100px;">
                                    <option value="NPM">NPM</option>
                                    <option value="NIK">NIK</option>
                                    <option value="NIM">NIM</option>
                                    <option value="NIS">NIS</option>
                                </select>
                                
                                <input type="text" class="form-control me-2 nomor-pengenal" name="nomor_pengenal[]" placeholder="Nomor Pengenal (Opsional)" style="max-width:200px;">
                                <button type="button" class="btn btn-danger btn-sm removeNamaBtn" disabled>
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <button type="button" id="addNamaBtn" class="btn btn-sm btn-outline-primary mt-2">
                            <i class="fas fa-plus me-1"></i> Tambah Pemohon
                        </button>
                        <small class="form-text text-muted d-block mt-1">Maksimal 4 pemohon</small>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="telepon" class="col-md-3 col-form-label">Telepon/E-mail</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" id="telepon" name="telepon" placeholder="Nomor Telepon atau Alamat E-mail (Salah satu wajib diisi)" required>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="pekerjaan" class="col-md-3 col-form-label">Pekerjaan</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" id="pekerjaan" name="pekerjaan" placeholder="Contoh: Mahasiswa/Pegawai Swasta/Dosen" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="alamat" class="col-md-3 col-form-label">Alamat Lengkap</label>
                    <div class="col-md-9">
                        <textarea class="form-control" id="alamat" name="alamat" rows="3" placeholder="Alamat lengkap, termasuk Kelurahan/Desa dan Kecamatan" required></textarea>
                    </div>
                </div>

                <hr class="my-4">
                <h5 class="mb-3 fw-bold text-primary"><i class="fas fa-tasks me-2"></i> Detail Kegiatan</h5>

                <div class="row mb-3">
                    <label for="peserta" class="col-md-3 col-form-label">Peserta</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" id="peserta" name="peserta" placeholder="Contoh: 5 Orang Mahasiswa, 1 Guru Pembimbing" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="keperluan" class="col-md-3 col-form-label">Untuk Keperluan</label>
                    <div class="col-md-9">
                        <textarea class="form-control" id="keperluan" name="keperluan" rows="3" placeholder="Jelaskan tujuan kegiatan (Contoh: Melakukan Penelitian dengan judul...)" required></textarea>
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="lokasi" class="col-md-3 col-form-label">Lokasi Kegiatan</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" id="lokasi" name="lokasi" placeholder="Contoh: Kantor Kecamatan Tanah Sareal / Sekolah Bogor Raya" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="lembaga" class="col-md-3 col-form-label">Lembaga/Instansi yang Dituju</label>
                    <div class="col-md-9">
                        <input type="text" class="form-control" id="lembaga" name="lembaga" placeholder="Contoh: PT. PLN (Persero) atau Dinas Pendidikan" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="tanggal_berlaku" class="col-md-3 col-form-label">Masa Berlaku Surat Hingga</label>
                    <div class="col-md-9">
                        <input type="date" class="form-control" id="tanggal_berlaku" name="tanggal_berlaku" required>
                        <small class="text-muted">Tanggal ini adalah batas waktu berakhirnya surat keterangan.</small>
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="file_permohonan" class="col-md-3 col-form-label fw-bold text-danger">Upload Surat Pengantar <span class="text-danger">*</span></label>
                    <div class="col-md-9">
                        <input type="file" class="form-control" id="file_permohonan" name="file_permohonan" accept=".pdf" required>
                        <small class="text-muted">Harus dalam format **PDF** dan dari Lembaga/Instansi Anda. Maksimal 2MB.</small>
                    </div>
                </div>
                
                <hr class="my-4">
                
                <div class="alert alert-info p-3">
                    <h6 class="fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> PERHATIAN!</h6>
                    <ul class="note-list">
                        <li>Pastikan semua data diisi dengan benar dan lengkap. Kesalahan pengisian dapat memperlambat proses persetujuan.</li>
                        <li>Format surat pengantar wajib **PDF** dan merupakan surat resmi dari institusi Anda.</li>
                        <li>Nomor surat yang tertera di atas akan menjadi nomor resmi setelah disetujui.</li>
                    </ul>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-submit btn-lg text-white" id="submitBtn"><i class="fas fa-paper-plane me-2"></i> AJUKAN PERMOHONAN</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php 
// Panggil blok informasi kontak/footer
require_once __DIR__ . '/contact_info_html.php';
?>
<div class="p-3 text-center" style="background-color: #002d5a; color: #ccc; position: relative; z-index: 5;">
    <small>© 2025 Sikesbang. All Rights Reserved. Badan Kesatuan Bangsa dan Politik Kota Bogor.</small>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // === SKRIP UMUM (CLOCK & FADE TRANSITION) ===
    document.addEventListener('DOMContentLoaded', function() {
        // 1. Fade-in saat halaman dimuat
        document.body.style.opacity = 1;

        // 2. Live Clock & Date
        const clockElement = document.getElementById('live-clock');
        function updateClock() {
            const now = new Date();
            const dateOptions = { year: 'numeric', month: 'long', day: 'numeric' };
            const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
            const dateString = now.toLocaleDateString('id-ID', dateOptions);
            const timeString = now.toLocaleTimeString('id-ID', timeOptions);
            if (clockElement) {
                clockElement.innerHTML = `<div>${dateString}</div><div class="mt-1">${timeString} WIB</div>`;
            }
        }
        updateClock();
        setInterval(updateClock, 1000);

        // 3. Tangani klik pada tautan untuk fade-out
        document.querySelectorAll('.navbar-kesbang a').forEach(link => {
            link.addEventListener('click', function(e) {
                // Cek jika link tidak mengarah ke dirinya sendiri
                if (this.href !== '#' && this.href.indexOf(window.location.pathname) === -1) { 
                    e.preventDefault();
                    document.body.classList.add('fade-out');
                    
                    setTimeout(() => {
                        window.location.href = this.href;
                    }, 400); 
                }
            });
        });
    });

    // === SKRIP KHUSUS FORM (Tambah/Hapus Nama) ===

    const container = document.getElementById("namaContainer");
    const addBtn = document.getElementById("addNamaBtn");
    
    // Fungsi untuk memperbarui nomor urut dan status tombol hapus
    function updateNomor() {
        const children = container.children;
        const isSingle = children.length <= 1;

        Array.from(children).forEach((el, i) => {
            el.querySelector(".nomor").textContent = (i + 1) + ".";
            const removeBtn = el.querySelector('.removeNamaBtn');
            if (removeBtn) {
                // Menonaktifkan tombol hapus jika hanya ada satu item
                removeBtn.disabled = isSingle; 
            }
        });
    }

    // Listener Tambah Nama
    addBtn.onclick = () => {
        // Cek batas maksimal 4 pemohon
        if (container.children.length >= 4) {
            alert('Maksimal 4 pemohon yang dapat ditambahkan.');
            return;
        }
        
        let div = document.createElement("div");
        div.className = "nama-item mb-2 d-flex align-items-center";
        // Ganti innerHTML untuk menyertakan dropdown pengenal dengan name yang benar
        div.innerHTML = `
            <span class="nomor me-2"></span>
            <input type="text" class="form-control me-2" name="nama[]" placeholder="Nama Lengkap" required style="max-width:250px;">
            <select class="form-select me-2 pengenal-type" name="pengenal_type[]" style="max-width:100px;">
                <option value="NPM">NPM</option>
                <option value="NIK">NIK</option>
                <option value="NIM">NIM</option>
                <option value="NIS">NIS</option>
            </select>
            <input type="text" class="form-control me-2 nomor-pengenal" name="nomor_pengenal[]" placeholder="Nomor Pengenal (Opsional)" style="max-width:200px;">
            <button type="button" class="btn btn-danger btn-sm removeNamaBtn">
                <i class="fas fa-trash"></i>
            </button>
        `;
        container.appendChild(div);
        updateNomor();
    };

    // Listener Hapus Nama (menggunakan event delegation)
    document.addEventListener("click", e => {
        if (e.target.classList.contains("removeNamaBtn") || 
            e.target.closest(".removeNamaBtn")) {
            // Hanya izinkan penghapusan jika jumlah item lebih dari satu
            if (container.children.length > 1) {
                e.target.closest(".nama-item").remove();
                updateNomor();
            }
        }
    });

    // Inisialisasi nomor saat halaman dimuat
    updateNomor();
</script>
</body>
</html>