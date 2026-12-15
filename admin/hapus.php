<?php
require_once 'config.php';

if (isset($_GET['id'])) {
    $id = sanitize($_GET['id']);
    
    try {
        // Ambil nama file gambar
        $stmt = $db->prepare("SELECT gambar FROM kue WHERE id = ?");
        $stmt->execute([$id]);
        $gambar = $stmt->fetchColumn();
        
        // Hapus file gambar jika ada
        if ($gambar && file_exists("uploads/" . $gambar)) {
            unlink("uploads/" . $gambar);
        }
        
        // Hapus data dari database
        $stmt = $db->prepare("DELETE FROM kue WHERE id = ?");
        $stmt->execute([$id]);
        
        header("Location: index.php");
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>