<?php
require_once 'config.php';
session_start();

// Validate request
if (!isset($_GET['name'])) {
    $_SESSION['error'] = "Nama kategori tidak ditemukan";
    header("Location: kategori.php");
    exit;
}

$category_name = trim($_GET['name']);

// Validate category name
if (empty($category_name)) {
    $_SESSION['error'] = "Nama kategori tidak valid";
    header("Location: kategori.php");
    exit;
}

try {
    $db->beginTransaction();
    
    // Check if category exists
    $stmt = $db->prepare("SELECT COUNT(*) FROM kategori WHERE nama = ?");
    $stmt->execute([$category_name]);
    if ($stmt->fetchColumn() == 0) {
        $_SESSION['error'] = "Kategori tidak ditemukan";
        header("Location: kategori.php");
        exit;
    }
    
    // Delete the category
    $stmt = $db->prepare("DELETE FROM kategori WHERE nama = ?");
    $stmt->execute([$category_name]);
    
    // Update associated products to 'Uncategorized'
    $stmt = $db->prepare("UPDATE kue SET kategori = 'Uncategorized' WHERE kategori = ?");
    $stmt->execute([$category_name]);
    
    $db->commit();
    $_SESSION['success'] = "Kategori berhasil dihapus";
    
} catch(PDOException $e) {
    $db->rollBack();
    $_SESSION['error'] = "Gagal menghapus kategori: " . $e->getMessage();
}

header("Location: kategori.php");
exit;
?>