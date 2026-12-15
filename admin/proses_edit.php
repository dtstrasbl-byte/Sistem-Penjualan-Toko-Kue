<?php
require_once 'auth_check.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = sanitize($_POST['id']);
    $nama = sanitize($_POST['nama']);
    $kategori = sanitize($_POST['kategori']);
    $harga = sanitize($_POST['harga']);
    $deskripsi = sanitize($_POST['deskripsi']);
    $stok = isset($_POST['stok']) ? (int)$_POST['stok'] : 0;
    
    try {
        // Jika ada upload gambar baru
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
            $gambar = uploadImage($_FILES['gambar']);
            if ($gambar) {
                // Hapus gambar lama
                $stmt = $db->prepare("SELECT gambar FROM kue WHERE id = ?");
                $stmt->execute([$id]);
                $old_image = $stmt->fetchColumn();
                if ($old_image && file_exists("uploads/" . $old_image)) {
                    unlink("uploads/" . $old_image);
                }
                
                // Update dengan gambar baru
                $stmt = $db->prepare("UPDATE kue SET nama = ?, kategori = ?, harga = ?, deskripsi = ?, gambar = ?, stok = ? WHERE id = ?");
                $stmt->execute([$nama, $kategori, $harga, $deskripsi, $gambar, $stok, $id]);
            }
        } else {
            // Update tanpa mengubah gambar
            $stmt = $db->prepare("UPDATE kue SET nama = ?, kategori = ?, harga = ?, deskripsi = ?, stok = ? WHERE id = ?");
            $stmt->execute([$nama, $kategori, $harga, $deskripsi, $stok, $id]);
        }
        header("Location: index.php");
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>