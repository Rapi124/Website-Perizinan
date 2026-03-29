<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Contoh Pengisian Surat</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">

<style>
/* === FONT RESET & BODY SETUP === */
body {
  margin: 0;
  padding: 0;
  font-family: 'Inter', sans-serif;
  color: #E0E0E0;
  background: url('../assets/background tampilan.png') center/cover no-repeat fixed;
  
  /* === TRANSISI BARU: Awalnya sembunyikan body & set transisi fade-in === */
  opacity: 0; 
  transition: opacity 0.5s ease-out; 
}
body.fade-out {
  /* Untuk memaksa fade-out saat klik tautan */
  opacity: 0 !important; 
  transition: opacity 0.4s ease-in; 
}

/* OVERLAY BIRU GELAP (Konsisten dengan index.php) */
.overlay-bg {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0, 64, 128, 0.8); /* Deep Blue: #004080 dengan transparansi */
  backdrop-filter: blur(5px); 
  z-index: 0;
}

/* === HEADER & NAVBAR (Biru dan Putih) === */
.header-top {
  width: 100%;
  background: #004080; /* Biru Tua */
  padding: 16px 80px; 
  color: #fff; /* Putih */
  font-size: 20px; /* Konsisten */
  font-weight: 600; /* Konsisten */
  letter-spacing: 0.5px; /* Konsisten */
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
  background: #ffffff; /* Putih */
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); 
  z-index: 10;
  position: relative;
}

.navbar-kesbang a {
  color: #004080; /* Biru Tua */
  font-weight: 500;
  text-decoration: none;
  font-size: 16px;
  padding: 5px 0;
  position: relative;
  transition: color 0.3s ease;
}

/* Hover & Active Link (Kuning: #FFC300) */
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

.navbar-kesbang a:hover::after,
.navbar-kesbang .active-link::after {
    transform: scaleX(1); 
}

.navbar-kesbang .active-link {
    color: #FFC300 !important;
    font-weight: 700;
}

/* === CONTENT WRAPPER (MIRIP FORM WRAPPER) === */
.form-wrapper {
  margin: 60px auto; 
  width: 100%;
  max-width: 1100px; /* Lebih lebar untuk menampung dua gambar */
  background: #ffffff; /* Putih */
  border-radius: 16px; 
  padding: 40px 50px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.2); 
  border: 1px solid #e0e0e0; 
  color: #333333; /* Teks hitam */
  position: relative;
  z-index: 5;
}

.form-wrapper h4 {
    color: #004080; /* Judul Biru Tua */
    font-size: 24px;
    margin-bottom: 5px;
}
.form-wrapper p {
    color: #6c757d; /* Teks abu-abu untuk deskripsi */
    font-size: 16px;
}

.img-fluid {
    border: 3px solid #FFC300; /* Border Kuning pada contoh gambar */
    transition: transform 0.3s ease-in-out;
}
.img-fluid:hover {
    transform: scale(1.02);
}


/* Responsive adjustments */
@media (max-width: 992px) {
    .header-top, .navbar-kesbang, .form-wrapper {
        padding-left: 20px;
        padding-right: 20px;
    }
    .navbar-kesbang {
        gap: 15px;
        flex-wrap: wrap;
    }
    .form-wrapper {
        padding: 30px 20px;
        margin: 30px auto;
    }
}
</style>
</head>
<body>

<?php $current_page = basename($_SERVER['PHP_SELF']); ?>

<div class="overlay-bg"></div>

<div class="header-top">
  <img src="../assets/Kesbang.png" alt="Logo Kesbangpol"> 
  BADAN KESATUAN BANGSA DAN POLITIK KOTA BOGOR
</div>

<div class="navbar-kesbang">
  <a href="index.php" class="<?= $current_page === 'index.php' ? 'active-link' : '' ?>">HOME</a>
  <a href="profil.php" class="<?= $current_page === 'profil.php' ? 'active-link' : '' ?>">PROFIL</a>
  <a href="pengisian_surat.php" class="<?= $current_page === 'pengisian_surat.php' ? 'active-link' : '' ?>">PENGISIAN SURAT</a>
  <a href="contoh_gambaran_surat.php" class="<?= $current_page === 'contoh_gambaran_surat.php' ? 'active-link' : '' ?>">CONTOH GAMBARAN SURAT</a>
  <a href="login.php" class="<?= $current_page === 'login.php' ? 'active-link' : '' ?>">LOGIN</a>
</div>

<div class="form-wrapper">

<h4 class="text-center fw-bold">CONTOH GAMBARAN SURAT KETERANGAN</h4>
<p class="text-center text-muted mb-4">Berikut adalah contoh gambaran surat:</p>

<div class="row text-center">
    <div class="col-md-6 mb-3">
        <img src="../assets/01.png" class="img-fluid rounded shadow-sm" alt="Contoh gambaran 01">
    </div>
    <div class="col-md-6 mb-3">
        <img src="../assets/02.png" class="img-fluid rounded shadow-sm" alt="Contoh gambaran 02">
    </div>
</div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Fade-in saat halaman dimuat
    document.body.style.opacity = 1;

    // 2. Tangani klik pada tautan untuk fade-out
    document.querySelectorAll('.navbar-kesbang a').forEach(link => {
        
        link.addEventListener('click', function(e) {
            
            // Periksa jika link bukan hanya placeholder '#', dan bukan JavaScript
            if (this.href !== '#' && !this.href.startsWith('javascript:')) {
                
                // Cek jika link tidak mengarah ke dirinya sendiri
                if (this.href.indexOf(window.location.pathname) === -1) {
                    e.preventDefault();
                    document.body.classList.add('fade-out');
                    
                    // Tunggu sebentar lalu navigasi
                    setTimeout(() => {
                        window.location.href = this.href;
                    }, 400); 
                }
            }
        });
    });
});
</script>
</body>
</html>