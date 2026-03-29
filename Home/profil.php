<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Profil – Badan Kesbangpol</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">

<style>
/* === FONT RESET & BODY SETUP === */
body {
  margin: 0;
  padding: 0;
  font-family: 'Inter', sans-serif; 
  color: #ffffff; /* Warna teks utama putih */
  line-height: 1.6;
  
  /* FIXED ASSET PATH */
  background: url('../assets/background tampilan.png') center/cover no-repeat fixed; 
  
  /* Transisi Fade */
  opacity: 0; 
  transition: opacity 0.5s ease-out; 
}
body.fade-out {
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

/* === HEADER & NAVBAR (Clean & Minimal) === */
.header-top {
  width: 100%;
  background: #004080; /* Biru Tua */
  padding: 16px 80px; 
  color: #fff; /* Putih */
  font-size: 20px; /* Disesuaikan dengan index.php */
  font-weight: 600; /* Disesuaikan dengan index.php */
  letter-spacing: 0.5px; /* Disesuaikan dengan index.php */
  display: flex; /* Untuk menyejajarkan logo */
  align-items: center;
  z-index: 10;
  position: relative;
}
.header-top img {
    height: 40px; /* Ukuran logo */
    margin-right: 15px;
}

.navbar-kesbang {
  padding: 15px 80px;
  display: flex;
  gap: 30px;
  background: #ffffff; /* Putih */
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); /* Shadow ringan */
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

/* Hover & Active Link Modern Effect (Yellow Underline Fade - Kuning: #FFC300) */
.navbar-kesbang a::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 0;
    width: 100%;
    height: 3px;
    background-color: #FFC300; /* Kuning Terang */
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

/* === KONTEN PROFIL (Card-like, modern) === */
.profil-container {
  padding: 60px 80px;
  min-height: calc(100vh - 100px); 
  position: relative;
  z-index: 5;
}

.box-profil {
  /* Gunakan Biru Tua Transparan */
  background: rgba(0, 64, 128, 0.95); 
  backdrop-filter: blur(10px); 
  padding: 50px;
  border-radius: 16px; 
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5); 
  max-width: 1000px;
  margin: 0 auto; 
}
.box-profil h2 {
  text-align: center;
  font-weight: 800;
  margin-bottom: 30px;
  color: #FFC300; /* Judul utama warna accent Kuning */
  font-size: 36px;
  text-transform: uppercase;
}
.box-profil h3 {
    font-weight: 700;
    margin-top: 35px;
    margin-bottom: 15px;
    color: #fff; /* Sub-judul warna putih */
    border-left: 5px solid #FFC300; /* Garis vertikal modern Kuning */
    padding-left: 15px;
    text-transform: uppercase;
    font-size: 24px;
}
.box-profil p, .box-profil li {
    font-size: 18px;
    color: #C0C0C0; /* Warna abu-abu lembut untuk teks biasa */
}

/* Daftar Misi */
.box-profil ul {
    list-style-type: none; 
    padding-left: 0;
}
.box-profil ul li {
    position: relative;
    padding-left: 30px;
    margin-bottom: 10px;
}
/* Bullet Kustom (Icon Kuning) */
.box-profil ul li::before {
    content: '★'; 
    position: absolute;
    left: 0;
    color: #FFC300; /* Kuning Terang */
    font-size: 16px;
    line-height: 1.6;
}

/* Tabel Fokus Utama (Modern Grid Style) */
.box-profil table {
    width: 100%;
    margin-top: 25px;
    border-collapse: separate;
    border-spacing: 0 10px; 
}
.box-profil th, .box-profil td {
    padding: 15px 20px;
    border: none; 
}
.box-profil th {
    /* Gunakan Biru Sedikit Lebih Gelap */
    background-color: #003366; 
    color: #FFC300; /* Kuning Terang */
    text-align: left;
    font-weight: 700;
    font-size: 18px;
    border-radius: 8px 8px 0 0; 
}
.box-profil td {
    /* Gunakan Biru Tua Transparan */
    background-color: rgba(0, 64, 128, 0.7); 
    border-radius: 0 0 8px 8px; 
    vertical-align: top;
    font-size: 17px;
}
/* Style untuk baris pertama data agar terpisah */
.box-profil tbody tr:first-child td {
    border-top: none; 
}
.box-profil tbody tr:hover td {
    background-color: rgba(0, 64, 128, 0.9); /* Hover effect Biru */
    transition: background-color 0.3s ease;
}

/* Responsive adjustments */
@media (max-width: 992px) {
    .header-top, .navbar-kesbang, .profil-container {
        padding-left: 30px;
        padding-right: 30px;
    }
    .navbar-kesbang {
        gap: 20px;
        flex-wrap: wrap;
    }
    .box-profil {
        padding: 30px;
    }
    .box-profil h2 {
        font-size: 28px;
    }
    .box-profil h3 {
        font-size: 20px;
    }
}
</style>
</head>

<body>
<?php $current_page = basename($_SERVER['PHP_SELF']); ?>

<div class="overlay-bg"></div>

<div class="header-top">
  <img src="../assets/Kesbang.png"> 
  BADAN KESATUAN BANGSA DAN POLITIK KOTA BOGOR
</div>

<div class="navbar-kesbang">
  <a href="index.php" class="<?= $current_page === 'index.php' ? 'active-link' : '' ?>">HOME</a>
  <a href="profil.php" class="<?= $current_page === 'profil.php' ? 'active-link' : '' ?>">PROFIL</a>
  <a href="pengisian_surat.php" class="<?= $current_page === 'pengisian_surat.php' ? 'active-link' : '' ?>">PENGISIAN SURAT</a>
  <a href="contoh_gambaran_surat.php" class="<?= $current_page === 'contoh_gambaran_surat.php' ? 'active-link' : '' ?>">CONTOH GAMBARAN SURAT</a>
  <a href="login.php" class="<?= $current_page === 'login.php' ? 'active-link' : '' ?>">LOGIN</a>
</div>

<div class="profil-container">
  <div class="box-profil">
    <h2>BADAN KESATUAN BANGSA DAN POLITIK</h2>

    <p>Badan Kesatuan Bangsa dan Politik (Kesbangpol) adalah lembaga pemerintah yang bertugas melaksanakan urusan pemerintahan di bidang kesatuan bangsa dan politik. Kesbangpol berperan sebagai garda terdepan pemerintah dalam menjaga stabilitas, kerukunan, dan keutuhan bangsa.</p>

    <h3>VISI KAMI</h3>
    <p>Mewujudkan masyarakat yang harmonis, toleran, dan berpegang teguh pada nilai-nilai Pancasila, serta menjamin stabilitas keamanan dan politik yang kondusif.</p>

    <h3>MISI KAMI</h3>
    <ul>
        <li>Menguatkan pelaksanaan nilai-nilai Pancasila dan Wawasan Kebangsaan.</li>
        <li>Meningkatkan ketahanan sosial dan budaya dalam rangka menjaga kerukunan dan persatuan bangsa.</li>
        <li>Melaksanakan fungsi deteksi dini, pencegahan, dan penanganan konflik sosial secara efektif.</li>
        <li>Memfasilitasi pengembangan kehidupan demokrasi, partai politik, dan organisasi kemasyarakatan (Ormas).</li>
        <li>Meningkatkan koordinasi antar lembaga dalam upaya menjaga stabilitas politik dan keamanan daerah.</li>
    </ul>

    <h3>FOKUS UTAMA</h3>
    <table>
        <thead>
            <tr>
                <th>Area Fokus</th>
                <th>Peran</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Persatuan & Kesatuan</td>
                <td>Memelihara kerukunan antar suku, agama, dan kelompok masyarakat (Pembauran Kebangsaan).</td>
            </tr>
            <tr>
                <td>Politik Dalam Negeri</td>
                <td>Membina partai politik dan organisasi kemasyarakatan (Ormas), serta memfasilitasi pendidikan politik bagi masyarakat.</td>
            </tr>
            <tr>
                <td>Kewaspadaan Nasional</td>
                <td>Melakukan deteksi dini dan pencegahan konflik sosial, serta menjaga stabilitas keamanan wilayah.</td>
            </tr>
            <tr>
                <td>Ideologi Pancasila</td>
                <td>Menguatkan nilai-nilai Pancasila dan Wawasan Kebangsaan di tengah masyarakat.</td>
            </tr>
        </tbody>
    </table>
    
    <p style="text-align: center; margin-top: 30px; font-weight: 600; color: #fff;">Kesbangpol berkomitmen menjadi mitra masyarakat dalam mewujudkan kehidupan berbangsa dan bernegara yang harmonis, stabil, dan demokratis.</p>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Fade-in saat halaman dimuat
    document.body.style.opacity = 1;

    // 2. Tangani klik pada tautan untuk fade-out
    document.querySelectorAll('.navbar-kesbang a').forEach(link => {
        link.addEventListener('click', function(e) {
            // Cek jika link tidak mengarah ke dirinya sendiri atau action khusus
            if (this.href !== '#' && this.href.indexOf(window.location.pathname) === -1) { 
                e.preventDefault();
                document.body.classList.add('fade-out');
                
                // Tunggu sebentar lalu navigasi
                setTimeout(() => {
                    window.location.href = this.href;
                }, 400); 
            }
        });
    });
});
</script>
</body>
</html>