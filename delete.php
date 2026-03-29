<?php
// File: admin/delete.php
session_start();
require_once __DIR__ . '/../Home/db.php';

if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
    
    // Ambil data sebelum dihapus untuk informasi
    $query_select = "SELECT nomor FROM permohonan WHERE id = ?";
    $stmt_select = $mysqli->prepare($query_select);
    $stmt_select->bind_param("i", $id);
    $stmt_select->execute();
    $result_select = $stmt_select->get_result();
    
    if ($result_select->num_rows > 0) {
        $surat = $result_select->fetch_assoc();
        
        // Hapus file terkait jika ada
        $query_files = "SELECT file_balasan_path FROM permohonan WHERE id = ?";
        $stmt_files = $mysqli->prepare($query_files);
        $stmt_files->bind_param("i", $id);
        $stmt_files->execute();
        $result_files = $stmt_files->get_result();
        
        if ($result_files->num_rows > 0) {
            $file_data = $result_files->fetch_assoc();
            // Hapus file balasan jika ada
            if (!empty($file_data['file_balasan_path'])) {
                $file_path_home = __DIR__ . '/../Home/uploads/balasan/' . $file_data['file_balasan_path'];
                $file_path_admin = __DIR__ . '/../uploads/balasan/' . $file_data['file_balasan_path'];
                
                if (file_exists($file_path_home)) unlink($file_path_home);
                if (file_exists($file_path_admin)) unlink($file_path_admin);
            }
        }
        $stmt_files->close();
        
        // Hapus dari database
        $query_delete = "DELETE FROM permohonan WHERE id = ?";
        $stmt_delete = $mysqli->prepare($query_delete);
        $stmt_delete->bind_param("i", $id);
        
        if ($stmt_delete->execute()) {
            // ===== LOGIKA RESET NOMOR URUT =====
            // Cek apakah masih ada data di tabel
            $query_count = "SELECT COUNT(*) as total FROM permohonan";
            $result_count = $mysqli->query($query_count);
            $row_count = $result_count->fetch_assoc();
            
            if ($row_count['total'] == 0) {
                // Jika tabel kosong, reset AUTO_INCREMENT ke 1
                $mysqli->query("ALTER TABLE permohonan AUTO_INCREMENT = 1");
                
                // Hapus baris yang mencoba update tabel settings karena tidak ada
                // $mysqli->query("UPDATE settings SET nomor_terakhir = 1 WHERE id = 1");
            }
            // ====================================
            
            $_SESSION['alert'] = [
                'judul' => 'Berhasil',
                'teks' => "Surat dengan nomor {$surat['nomor']} berhasil dihapus.",
                'ikon' => 'success'
            ];
        } else {
            $_SESSION['alert'] = [
                'judul' => 'Error',
                'teks' => "Gagal menghapus surat: " . $stmt_delete->error,
                'ikon' => 'error'
            ];
        }
        $stmt_delete->close();
    } else {
        $_SESSION['alert'] = [
            'judul' => 'Error',
            'teks' => "Surat tidak ditemukan.",
            'ikon' => 'error'
        ];
    }
    $stmt_select->close();
    
    header('Location: index_1.php');
    exit;
}
?>