<?php
require_once 'auth_check.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pesanan.php');
    exit;
}

$orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$newStatus = isset($_POST['status']) ? $_POST['status'] : '';

$validStatuses = ['pending', 'diproses', 'siap_diambil', 'selesai', 'dibatalkan'];

if (!$orderId || !in_array($newStatus, $validStatuses)) {
    header('Location: pesanan.php');
    exit;
}

try {
    // Get current order
    $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header('Location: pesanan.php');
        exit;
    }

    $oldStatus = $order['status'];

    // If cancelling, restore stock
    if ($newStatus === 'dibatalkan' && $oldStatus !== 'dibatalkan') {
        $itemsStmt = $db->prepare("SELECT kue_id, quantity FROM order_items WHERE order_id = ?");
        $itemsStmt->execute([$orderId]);
        $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        $db->beginTransaction();
        foreach ($orderItems as $item) {
            if (!empty($item['kue_id'])) {
                $db->prepare("UPDATE kue SET stok = stok + ? WHERE id = ?")->execute([$item['quantity'], $item['kue_id']]);
            }
        }
        $db->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?")->execute([$newStatus, $orderId]);
        $db->commit();
    } else {
        $db->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?")->execute([$newStatus, $orderId]);
    }

    header("Location: detail_pesanan.php?id=$orderId&msg=updated");
    exit;

} catch (PDOException $e) {
    header("Location: detail_pesanan.php?id=$orderId&msg=error");
    exit;
}
?>
