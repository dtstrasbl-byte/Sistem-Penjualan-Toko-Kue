<?php
require_once 'admin/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

session_start();
if (!isset($_SESSION['customer_logged_in']) || $_SESSION['customer_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

$orderCode = isset($_POST['order_code']) ? trim($_POST['order_code']) : '';
if ($orderCode === '') {
    echo json_encode(['success' => false, 'message' => 'Kode pesanan tidak valid.']);
    exit;
}

if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] === UPLOAD_ERR_NO_FILE) {
    echo json_encode(['success' => false, 'message' => 'Silakan pilih file gambar bukti pembayaran terlebih dahulu.']);
    exit;
}

try {
    $customerId = $_SESSION['customer_id'];
    $stmt = $db->prepare("SELECT id, order_code, status, payment_method, payment_proof FROM orders WHERE order_code = ? AND customer_id = ?");
    $stmt->execute([$orderCode, $customerId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan.']);
        exit;
    }

    if (!in_array($order['payment_method'], ['qris', 'transfer'], true)) {
        echo json_encode(['success' => false, 'message' => 'Metode pembayaran pesanan ini tidak memerlukan unggah bukti bayar.']);
        exit;
    }

    if ($order['status'] !== 'pending') {
        echo json_encode(['success' => false, 'message' => 'Bukti pembayaran hanya dapat diunggah atau diganti saat status pesanan masih Menunggu Konfirmasi.']);
        exit;
    }

    $uploadResult = savePaymentProofFile($_FILES['payment_proof'], $order['order_code']);
    if (!$uploadResult['success']) {
        echo json_encode(['success' => false, 'message' => $uploadResult['message']]);
        exit;
    }

    $newProofPath = $uploadResult['path'];
    $oldProofPath = $order['payment_proof'];

    $upd = $db->prepare("UPDATE orders SET payment_proof = ? WHERE id = ?");
    $upd->execute([$newProofPath, $order['id']]);

    // Hapus file bukti lama jika ada dan berada di dalam folder payments/
    if (!empty($oldProofPath) && strpos($oldProofPath, 'payments/') === 0 && strpos($oldProofPath, '..') === false) {
        $oldFull = __DIR__ . '/admin/uploads/' . $oldProofPath;
        if (is_file($oldFull)) {
            @unlink($oldFull);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Bukti pembayaran berhasil diunggah!',
        'proof_url' => 'admin/uploads/' . $newProofPath
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan database: ' . $e->getMessage()]);
}
