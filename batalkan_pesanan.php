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

// Dukung pengiriman JSON maupun FormData / x-www-form-urlencoded
$rawBody = file_get_contents('php://input');
$jsonInput = $rawBody ? json_decode($rawBody, true) : null;

$orderCode = '';
$cancelReason = '';
if (is_array($jsonInput)) {
    $orderCode = isset($jsonInput['order_code']) ? trim((string)$jsonInput['order_code']) : '';
    $cancelReason = isset($jsonInput['reason']) ? strip_tags(trim((string)$jsonInput['reason'])) : '';
} else {
    $orderCode = isset($_POST['order_code']) ? trim((string)$_POST['order_code']) : '';
    $cancelReason = isset($_POST['reason']) ? strip_tags(trim((string)$_POST['reason'])) : '';
}

if ($orderCode === '') {
    echo json_encode(['success' => false, 'message' => 'Kode pesanan tidak valid.']);
    exit;
}

try {
    $customerId = $_SESSION['customer_id'];
    $db->beginTransaction();

    // Kunci baris pesanan (FOR UPDATE) agar tidak bentrok dengan konfirmasi admin atau klik ganda
    $stmt = $db->prepare("SELECT id, order_code, status, payment_method, payment_proof, notes FROM orders WHERE order_code = ? AND customer_id = ? FOR UPDATE");
    $stmt->execute([$orderCode, $customerId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan.']);
        exit;
    }

    if ($order['status'] !== 'pending') {
        $db->rollBack();
        $msg = $order['status'] === 'dibatalkan'
            ? 'Pesanan ini sudah dibatalkan sebelumnya.'
            : 'Pesanan tidak dapat dibatalkan karena sudah dikonfirmasi atau sedang diproses oleh toko.';
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }

    // Kunci pembatalan mandiri jika bukti bayar QRIS/transfer sudah telanjur diunggah
    if (in_array($order['payment_method'], ['qris', 'transfer'], true) && !empty($order['payment_proof'])) {
        $db->rollBack();
        echo json_encode([
            'success' => false,
            'locked_by_proof' => true,
            'message' => 'Karena bukti pembayaran sudah diunggah, pembatalan mandiri dikunci. Silakan hubungi Admin via WhatsApp untuk bantuan pembatalan & pengembalian dana.'
        ]);
        exit;
    }

    // Kembalikan stok seluruh item pada pesanan ini
    $itemsStmt = $db->prepare("SELECT kue_id, quantity FROM order_items WHERE order_id = ?");
    $itemsStmt->execute([$order['id']]);
    $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    $restoreStmt = $db->prepare("UPDATE kue SET stok = stok + ? WHERE id = ?");
    foreach ($orderItems as $item) {
        if (!empty($item['kue_id'])) {
            $restoreStmt->execute([(int)$item['quantity'], (int)$item['kue_id']]);
        }
    }

    // Catat keterangan pembatalan pelanggan pada notes pesanan agar admin mengetahui
    $cancelTag = $cancelReason !== ''
        ? '[Dibatalkan oleh Pelanggan: ' . mb_substr($cancelReason, 0, 200) . ']'
        : '[Dibatalkan oleh Pelanggan]';
    $existingNotes = trim((string)($order['notes'] ?? ''));
    $updatedNotes = $existingNotes !== '' ? ($existingNotes . "\n" . $cancelTag) : $cancelTag;

    $updStmt = $db->prepare("UPDATE orders SET status = 'dibatalkan', notes = ?, updated_at = NOW() WHERE id = ?");
    $updStmt->execute([$updatedNotes, $order['id']]);

    $db->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Pesanan ' . $order['order_code'] . ' berhasil dibatalkan dan stok produk telah dikembalikan.'
    ]);
} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server: ' . $e->getMessage()]);
}
