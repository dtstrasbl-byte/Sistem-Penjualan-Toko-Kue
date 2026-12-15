<?php
require_once 'auth_check.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Validasi input
        if (empty($_POST['nama']) || empty($_POST['kategori']) || empty($_POST['harga'])) {
            throw new Exception("Semua field wajib diisi!");
        }
        
        $nama = sanitize($_POST['nama']);
        $kategori = sanitize($_POST['kategori']);
        $harga = filter_var(sanitize($_POST['harga']), FILTER_VALIDATE_FLOAT);
        $deskripsi = sanitize($_POST['deskripsi']);
        $stok = isset($_POST['stok']) ? (int)$_POST['stok'] : 0;
        
        if ($harga === false || $harga < 0) {
            throw new Exception("Harga tidak valid!");
        }
        
        // Validasi file upload
        if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] !== 0) {
            throw new Exception("Gambar wajib diupload!");
        }
        
        // Upload gambar
        $gambar = uploadImage($_FILES['gambar']);
        if (!$gambar) {
            throw new Exception("Gagal mengupload gambar!");
        }
        
        // Insert ke database
        $stmt = $db->prepare("INSERT INTO kue (nama, kategori, harga, deskripsi, gambar, stok) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $kategori, $harga, $deskripsi, $gambar, $stok]);
        
        // Redirect ke halaman index dengan pesan sukses
        header("Location: index.php?status=success&message=Data berhasil ditambahkan");
        exit;
        
    } catch (Exception $e) {
        // Tampilkan pesan error dan form
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Error - Tambah Kue</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body>
            <div class="container mt-5">
                <div class="alert alert-danger">
                    Error: <?php echo $e->getMessage(); ?>
                </div>
                <a href="javascript:history.back()" class="btn btn-primary">Kembali</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}