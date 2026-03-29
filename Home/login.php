<?php
session_start();
// LOAD DATABASE
require_once __DIR__ . '/db.php';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Admin Login – Sikesbang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">

    <style>
        /* === FONT & BACKGROUND SETUP === */
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            color: #ffffff;
            /* BACKGROUND */
            background: url('../assets/background tampilan.png') center/cover no-repeat fixed;
            /* TRANSITION */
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
            background: rgba(0, 64, 128, 0.8); /* Deep Blue: #004080 dengan opacity */
            backdrop-filter: blur(5px);
            z-index: 0;
        }

        /* === HEADER & NAVBAR === */
        .header-top {
            width: 100%;
            background: #004080; /* Biru Tua */
            padding: 16px 80px;
            color: #fff;
            font-size: 20px;
            font-weight: 600;
            letter-spacing: 0.5px;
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

        /* Hover & Active Link Modern Effect (Yellow Underline Fade) */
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

        .navbar-kesbang a:hover::after {
            transform: scaleX(1);
        }

        /* Tautan aktif (LOGIN) */
        .navbar-kesbang a[href="login.php"] {
            font-weight: 700 !important;
            color: #FFC300 !important;
        }
        .navbar-kesbang a[href="login.php"]::after {
            transform: scaleX(1);
        }

        /* === CARD LOGIN === */
        .card-login {
            max-width: 420px;
            position: absolute;
            top: 55%; /* Naikkan dari 50% */
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(255, 255, 255, 0.95);
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            z-index: 5;
        }

        /* Tombol Primary */
        .btn-primary {
            background-color: #004080 !important; /* Biru Tua Kesbang */
            border-color: #004080 !important;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        .btn-primary:hover {
            background-color: #002D5A !important;
            border-color: #002D5A !important;
        }

        /* Style untuk label */
        .form-label {
            color: #004080;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 14px;
            display: block;
        }
        
        /* Style untuk placeholder yang lebih baik */
        .form-control::placeholder {
            color: #999;
            font-size: 14px;
        }
        
        /* Style untuk input */
        .form-control {
            border: 1px solid #ddd;
            padding: 10px 12px;
            font-size: 14px;
            border-radius: 6px;
        }
        
        .form-control:focus {
            border-color: #004080;
            box-shadow: 0 0 0 0.2rem rgba(0, 64, 128, 0.25);
        }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .header-top, .navbar-kesbang {
                padding-left: 30px;
                padding-right: 30px;
            }
            .navbar-kesbang {
                gap: 20px;
                flex-wrap: wrap;
            }
            .card-login {
                /* Perubahan untuk tampilan mobile yang lebih baik */
                position: relative;
                top: auto;
                left: auto;
                transform: none;
                margin: 50px auto;
            }
        }
        
        /* Tambahan untuk tampilan lebih baik */
        .login-instruction {
            color: #666;
            font-size: 13px;
            text-align: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
    </style>

</head>
<body>

    <div class="overlay-bg"></div>

    <header class="header-top">
        <img src="../assets/Kesbang.png" alt="Logo Kesbang">
        BADAN KESATUAN BANGSA DAN POLITIK KOTA BOGOR
    </header>

    <nav class="navbar-kesbang">
        <a href="index.php">HOME</a>
        <a href="profil.php">PROFIL</a>
        <a href="pengisian_surat.php">PENGISIAN SURAT</a>
        <a href="contoh_gambaran_surat.php">CONTOH GAMBARAN SURAT</a>
        <a href="login.php">LOGIN</a>
    </nav>

    <main class="card-login">

        <?php if (!empty($_GET['error'])): ?>
            <div class="alert alert-danger text-center mb-4">
                <?= htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <div class="text-center mb-4">
            <img src="../assets/Kesbang.png" style="width:100px;" alt="Logo Kesbang">
        </div>

        <h4 class="text-center fw-bold mb-4" style="color: #004080;">Admin Login</h4>

        <form method="post" action="../admin/login_action.php">

            <div class="mb-3">
                <label for="username" class="form-label">
                    <i class="fas fa-user me-1"></i> Id
                </label>
                <input name="username" id="username" class="form-control" placeholder="Masukkan username Anda" required>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">
                    <i class="fas fa-lock me-1"></i> Password
                </label>
                <input name="password" id="password" type="password" class="form-control" placeholder="Masukkan password Anda" required>
            </div>

            <button class="btn btn-primary w-100">
                <i class="fas fa-sign-in-alt me-2"></i> Masuk
            </button>

        </form>
        
        <div class="login-instruction">
            <small>
                <i class="fas fa-info-circle me-1"></i>
                Hanya untuk administrator yang berwenang
            </small>
        </div>

    </main>

    <!-- Tambahkan Font Awesome untuk icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Fade-in saat halaman dimuat
            document.body.style.opacity = 1;

            // 2. Auto-focus pada field username
            const usernameInput = document.getElementById('username');
            if (usernameInput) {
                setTimeout(() => {
                    usernameInput.focus();
                }, 300);
            }

            // 3. Tangani klik pada tautan untuk fade-out
            document.querySelectorAll('.navbar-kesbang a').forEach(link => {
                link.addEventListener('click', function(e) {
                    // Cek jika link tidak mengarah ke dirinya sendiri (login.php)
                    if (this.href !== '#' && !this.href.endsWith('login.php')) {
                        e.preventDefault();
                        document.body.classList.add('fade-out');

                        // Tunggu sebentar lalu navigasi
                        setTimeout(() => {
                            window.location.href = this.href;
                        }, 400);
                    }
                });
            });
            
            // 4. Toggle password visibility (optional enhancement)
            const passwordInput = document.getElementById('password');
            if (passwordInput) {
                // Tambahkan tombol show/hide password jika diperlukan
                const passwordContainer = passwordInput.parentNode;
                const toggleButton = document.createElement('button');
                toggleButton.type = 'button';
                toggleButton.className = 'btn btn-sm btn-outline-secondary position-absolute';
                toggleButton.style.right = '10px';
                toggleButton.style.top = 'calc(50% + 12px)';
                toggleButton.style.transform = 'translateY(-50%)';
                toggleButton.innerHTML = '<i class="fas fa-eye"></i>';
                toggleButton.addEventListener('click', function() {
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        this.innerHTML = '<i class="fas fa-eye-slash"></i>';
                    } else {
                        passwordInput.type = 'password';
                        this.innerHTML = '<i class="fas fa-eye"></i>';
                    }
                });
                
                // Tambahkan wrapper untuk password input dengan relative positioning
                passwordContainer.style.position = 'relative';
                passwordContainer.appendChild(toggleButton);
            }
        });
    </script>
</body>
</html>