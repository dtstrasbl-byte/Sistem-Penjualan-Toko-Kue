<?php
require_once 'config.php';

function handleErrors($error) {
    $_SESSION['error'] = $error;
    header("Location: kategori.php");
    exit;
}

function handleSuccess($message) {
    $_SESSION['success'] = $message;
    header("Location: kategori.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add new category
    if (isset($_POST['category_name'])) {
        $category_name = trim($_POST['category_name']);
        $description = isset($_POST['category_description']) ? trim($_POST['category_description']) : '';
        
        // Validation
        if (empty($category_name)) {
            handleErrors("Nama kategori tidak boleh kosong");
        }
        
        try {
            // Check if category already exists
            $stmt = $db->prepare("SELECT COUNT(*) FROM kategori WHERE nama = ?");
            $stmt->execute([$category_name]);
            if ($stmt->fetchColumn() > 0) {
                handleErrors("Kategori sudah ada");
            }
            
            // Insert new category
            $stmt = $db->prepare("INSERT INTO kategori (nama, deskripsi) VALUES (?, ?)");
            $stmt->execute([$category_name, $description]);
            handleSuccess("Kategori berhasil ditambahkan");
            
        } catch(PDOException $e) {
            handleErrors("Gagal menambahkan kategori: " . $e->getMessage());
        }
    }
    
    // Edit existing category
    if (isset($_POST['old_category_name']) && isset($_POST['new_category_name'])) {
        $old_name = trim($_POST['old_category_name']);
        $new_name = trim($_POST['new_category_name']);
        $description = isset($_POST['category_description']) ? trim($_POST['category_description']) : '';
        
        // Validation
        if (empty($new_name)) {
            handleErrors("Nama kategori tidak boleh kosong");
        }
        
        try {
            $db->beginTransaction();
            
            // Update kategori table
            $stmt = $db->prepare("UPDATE kategori SET nama = ?, deskripsi = ? WHERE nama = ?");
            $stmt->execute([$new_name, $description, $old_name]);
            
            // Update kue table
            $stmt = $db->prepare("UPDATE kue SET kategori = ? WHERE kategori = ?");
            $stmt->execute([$new_name, $old_name]);
            
            $db->commit();
            handleSuccess("Kategori berhasil diperbarui");
            
        } catch(PDOException $e) {
            $db->rollBack();
            handleErrors("Gagal memperbarui kategori: " . $e->getMessage());
        }
    }
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'delete') {
    $category = trim($_GET['category']);
    
    try {
        $db->beginTransaction();
        
        // Delete category
        $stmt = $db->prepare("DELETE FROM kategori WHERE nama = ?");
        $stmt->execute([$category]);
        
        // Update products to 'Uncategorized'
        $stmt = $db->prepare("UPDATE kue SET kategori = 'Uncategorized' WHERE kategori = ?");
        $stmt->execute([$category]);
        
        $db->commit();
        handleSuccess("Kategori berhasil dihapus");
        
    } catch(PDOException $e) {
        $db->rollBack();
        handleErrors("Gagal menghapus kategori: " . $e->getMessage());
    }
}

handleErrors("Invalid request");
?>