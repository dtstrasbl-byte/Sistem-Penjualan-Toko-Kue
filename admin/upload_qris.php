<?php
require_once 'auth_check.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_FILES['qris_image']) || $_FILES['qris_image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'File tidak ditemukan atau terjadi error saat upload.']);
    exit;
}

$file = $_FILES['qris_image'];

// Validate file size (max 2MB)
if ($file['size'] > 2 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'Ukuran file maksimal 2MB.']);
    exit;
}

// Validate file type
$allowedTypes = ['image/png', 'image/jpeg', 'image/jpg'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Format file tidak valid. Gunakan PNG, JPG, atau JPEG.']);
    exit;
}

// Validate it's actually an image
$imageInfo = getimagesize($file['tmp_name']);
if ($imageInfo === false) {
    echo json_encode(['success' => false, 'message' => 'File bukan gambar yang valid.']);
    exit;
}

// Target path - always save as qris_idew_bakery.png
$targetPath = '../img/qris_idew_bakery.png';

// If the file is JPEG, convert to PNG for consistency
if ($mimeType === 'image/jpeg' || $mimeType === 'image/jpg') {
    $sourceImage = imagecreatefromjpeg($file['tmp_name']);
    if ($sourceImage === false) {
        echo json_encode(['success' => false, 'message' => 'Gagal memproses gambar.']);
        exit;
    }
    $result = imagepng($sourceImage, $targetPath);
    imagedestroy($sourceImage);
    
    if (!$result) {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan gambar.']);
        exit;
    }
} else {
    // PNG file, just move it
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file.']);
        exit;
    }
}

echo json_encode(['success' => true, 'message' => 'Gambar QRIS berhasil diperbarui!']);
