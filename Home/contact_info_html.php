<?php
// File: Home/contact_info_html.php
// Berisi blok HTML untuk informasi kontak yang akan di-include di halaman publik.
?>
<div class="contact-info-footer container mt-5 pb-4" style="color: #ffffff;">
    <hr style="border-color: rgba(255, 255, 255, 0.2);">
    
    <!-- Judul -->
    <h5 class="fw-bold mb-4" style="color: #fff;">
        <i class="fas fa-building me-2"></i> Kantor Badan Kesbang Dan Politik Kota Bogor
    </h5>
    
    <div class="row">
        <!-- Kolom kiri untuk informasi kontak -->
        <div class="col-md-6 mb-4">
            <div class="contact-details">
                <div class="mb-3">
                    <i class="fas fa-map-marker-alt me-2"></i>
                    <span class="fw-semibold">Alamat:</span>
                    <span class="ms-1">Jl. Kesehatan No.2, RT.02/RW.02, Tanah Sareal, Kec. Tanah Sareal, Kota Bogor, Jawa Barat 16161</span>
                </div>
                
                <div class="mb-3">
                    <i class="fas fa-phone-alt me-2"></i>
                    <span class="fw-semibold">Telepon:</span>
                    <span class="ms-1">(0251) 8332775</span>
                </div>
                
                <div class="mb-3">
                    <i class="fas fa-globe me-2"></i>
                    <span class="fw-semibold">Provinsi:</span>
                    <span class="ms-1">Jawa Barat</span>
                </div>
                
                <div class="mb-3">
                    <i class="fas fa-star me-2"></i>
                    <span class="fw-semibold">Rating:</span>
                    <span class="ms-1">4,632 ulasan Google</span>
                </div>
            </div>
        </div>
        
        <!-- Kolom kanan untuk jam operasional -->
        <div class="col-md-6 mb-4">
            <h6 class="fw-bold mb-3">
                <i class="fas fa-clock me-2"></i> Jam Operasional:
            </h6>
            
            <div class="operational-hours">
                <!-- Menggunakan grid untuk alignment yang tepat -->
                <div class="row mb-2">
                    <div class="col-4">
                        <span>Senin</span>
                    </div>
                    <div class="col-1 text-center">
                        <span>:</span>
                    </div>
                    <div class="col-7">
                        <span>08.00–16.00</span>
                    </div>
                </div>
                
                <div class="row mb-2">
                    <div class="col-4">
                        <span>Selasa</span>
                    </div>
                    <div class="col-1 text-center">
                        <span>:</span>
                    </div>
                    <div class="col-7">
                        <span>08.00–16.00</span>
                    </div>
                </div>
                
                <div class="row mb-2">
                    <div class="col-4">
                        <span>Rabu</span>
                    </div>
                    <div class="col-1 text-center">
                        <span>:</span>
                    </div>
                    <div class="col-7">
                        <span>08.00–16.00</span>
                    </div>
                </div>
                
                <div class="row mb-2">
                    <div class="col-4">
                        <span>Kamis</span>
                    </div>
                    <div class="col-1 text-center">
                        <span>:</span>
                    </div>
                    <div class="col-7">
                        <span>08.00–16.00</span>
                    </div>
                </div>
                
                <div class="row mb-2">
                    <div class="col-4">
                        <span>Jumat</span>
                    </div>
                    <div class="col-1 text-center">
                        <span>:</span>
                    </div>
                    <div class="col-7">
                        <span>08.00–16.30</span>
                    </div>
                </div>
                
                <div class="row mb-2">
                    <div class="col-4">
                        <span>Sabtu</span>
                    </div>
                    <div class="col-1 text-center">
                        <span>:</span>
                    </div>
                    <div class="col-7">
                        <span>Tutup</span>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-4">
                        <span>Minggu</span>
                    </div>
                    <div class="col-1 text-center">
                        <span>:</span>
                    </div>
                    <div class="col-7">
                        <span>Tutup</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Garis pemisah -->
    <hr style="border-color: rgba(255, 255, 255, 0.2); margin-top: 1.5rem;">
    
    <!-- Copyright -->
    <div class="text-center mt-3">
        <small>&copy; <?= date('Y'); ?> Badan Kesbang Dan Politik Kota Bogor</small>
    </div>
</div>

<!-- Tambahkan style untuk tampilan lebih baik -->
<style>
.contact-info-footer .contact-details div {
    padding: 0.25rem 0;
}

.contact-info-footer .operational-hours {
    background-color: rgba(255, 255, 255, 0.05);
    border-radius: 8px;
    padding: 1rem;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.contact-info-footer .operational-hours .row {
    align-items: center;
    min-height: 32px;
}

.contact-info-footer .operational-hours .col-4 {
    font-weight: 500;
}

.contact-info-footer .operational-hours .col-1 {
    font-weight: bold;
}

.contact-info-footer .operational-hours .col-7 {
    font-family: 'Courier New', monospace;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .contact-info-footer .operational-hours {
        padding: 0.75rem;
    }
    
    .contact-info-footer .operational-hours .row {
        min-height: 28px;
    }
}
</style>