<?php
require_once 'admin/config.php';
require_once 'admin/includes/settings_functions.php';

header('Content-Type: application/json');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Pelanggan harus login untuk checkout
session_start();
if (!isset($_SESSION['customer_logged_in']) || $_SESSION['customer_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Anda harus login terlebih dahulu untuk melakukan checkout.', 'require_login' => true]);
    exit;
}

// Read input (supports multipart/form-data with 'payload' or raw application/json)
if (isset($_POST['payload'])) {
    $input = json_decode($_POST['payload'], true);
} else {
    $input = json_decode(file_get_contents('php://input'), true);
}
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

// Validate basic required fields
$required = ['customer_name', 'customer_phone', 'pickup_date', 'pickup_time', 'payment_method', 'items'];
foreach ($required as $field) {
    if (empty($input[$field])) {
        echo json_encode(['success' => false, 'message' => "Field '$field' wajib diisi"]);
        exit;
    }
}

$customerName = sanitize($input['customer_name']);
$customerPhone = sanitize($input['customer_phone']);
if ($customerName === '' || $customerPhone === '') {
    echo json_encode(['success' => false, 'message' => 'Nama dan nomor telepon pemesan wajib diisi']);
    exit;
}
$notes = isset($input['notes']) ? strip_tags(trim($input['notes'])) : '';
$paymentMethod = $input['payment_method'];
$pickupDate = trim($input['pickup_date']);
$pickupTime = trim($input['pickup_time']);
$items = $input['items'];

// Validate payment method (hanya QRIS dan Tunai)
$validPayments = ['qris', 'tunai'];
if (!in_array($paymentMethod, $validPayments)) {
    echo json_encode(['success' => false, 'message' => 'Metode pembayaran tidak valid. Pilih QRIS atau Tunai.']);
    exit;
}

// Validate pickup date & time
$parsedDate = DateTime::createFromFormat('Y-m-d', $pickupDate);
if (!$parsedDate || $parsedDate->format('Y-m-d') !== $pickupDate) {
    echo json_encode(['success' => false, 'message' => 'Format tanggal pengambilan tidak valid']);
    exit;
}

$today = date('Y-m-d');
if ($pickupDate < $today) {
    echo json_encode(['success' => false, 'message' => 'Tanggal pengambilan tidak boleh di masa lalu']);
    exit;
}

if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $pickupTime)) {
    echo json_encode(['success' => false, 'message' => 'Format jam pengambilan tidak valid']);
    exit;
}

// Check store closed schedule & operating hours on selected date
$dayOfWeek = (int)$parsedDate->format('N'); // 1 (Mon) - 7 (Sun)
$isWeekend = ($dayOfWeek >= 6);
$weekdayClosed = getSetting($conn, 'weekday_closed', '0') === '1';
$weekendClosed = getSetting($conn, 'weekend_closed', '0') === '1';
if (($isWeekend && $weekendClosed) || (!$isWeekend && $weekdayClosed)) {
    echo json_encode(['success' => false, 'message' => 'Maaf, outlet tutup pada hari yang Anda pilih. Silakan pilih tanggal pengambilan lain.']);
    exit;
}

$rawOpen = $isWeekend ? getSetting($conn, 'weekend_open', '10:00') : getSetting($conn, 'weekday_open', '08:00');
$rawClose = $isWeekend ? getSetting($conn, 'weekend_close', '15:00') : getSetting($conn, 'weekday_close', '17:00');
$openTime = substr(trim($rawOpen), 0, 5);
$closeTime = substr(trim($rawClose), 0, 5);

if ($openTime !== '' && $closeTime !== '' && $openTime <= $closeTime) {
    if ($pickupTime < $openTime || $pickupTime > $closeTime) {
        $dayLabel = $isWeekend ? 'Sabtu - Minggu' : 'Senin - Jumat';
        echo json_encode([
            'success' => false,
            'message' => "Maaf, jam pengambilan di luar jam operasional outlet ($dayLabel: $openTime - $closeTime WIB)."
        ]);
        exit;
    }
}

if ($pickupDate === $today && $pickupTime < date('H:i')) {
    echo json_encode([
        'success' => false,
        'message' => 'Jam pengambilan untuk hari ini tidak boleh di waktu yang sudah terlewat. Silakan pilih jam berikutnya atau tanggal besok.'
    ]);
    exit;
}

// Validate items
if (!is_array($items) || count($items) === 0) {
    echo json_encode(['success' => false, 'message' => 'Keranjang kosong']);
    exit;
}

// Self Pick-up only: tidak ada biaya ongkir
$storeAddress = getSetting($conn, 'address', 'Outlet IDEW BAKERY');
$customerAddress = 'Ambil di Outlet (' . $storeAddress . ')';
$deliveryType = 'pickup';
$distanceKm = 0.00;
$shippingCost = 0;
$customerLat = null;
$customerLng = null;
$uploadedProofFullPath = null;

try {
    $db->beginTransaction();

    // Generate unique order code
    $orderCode = 'ORD-' . strtoupper(substr(uniqid(), -6));
    $checkStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE order_code = ?");
    $checkStmt->execute([$orderCode]);
    while ($checkStmt->fetchColumn() > 0) {
        $orderCode = 'ORD-' . strtoupper(substr(uniqid(), -6));
        $checkStmt->execute([$orderCode]);
    }

    $subtotalAmount = 0;
    $orderItems = [];

    // Validate each item and check stock
    foreach ($items as $item) {
        if (empty($item['id']) || empty($item['quantity']) || $item['quantity'] < 1) {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => 'Data item tidak valid']);
            exit;
        }

        // Get product from database
        $stmt = $db->prepare("SELECT id, nama, harga, stok FROM kue WHERE id = ?");
        $stmt->execute([$item['id']]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => "Produk '{$item['nama']}' tidak ditemukan"]);
            exit;
        }

        // Check stock
        if ($product['stok'] < $item['quantity']) {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => "Stok '{$product['nama']}' tidak cukup (tersisa: {$product['stok']})"]);
            exit;
        }

        $unitPrice = $product['harga'];
        $subtotal = $unitPrice * $item['quantity'];
        $subtotalAmount += $subtotal;
        $itemNote = isset($item['note']) ? strip_tags(trim((string)$item['note'])) : '';

        $orderItems[] = [
            'kue_id' => $product['id'],
            'product_name' => $product['nama'],
            'quantity' => (int)$item['quantity'],
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
            'notes' => $itemNote !== '' ? $itemNote : null
        ];
    }

    // Handle optional QRIS payment proof upload
    $paymentProofPath = null;
    if ($paymentMethod === 'qris' && isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = savePaymentProofFile($_FILES['payment_proof'], $orderCode);
        if (!$uploadResult['success']) {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => $uploadResult['message']]);
            exit;
        }
        $paymentProofPath = $uploadResult['path'];
        $uploadedProofFullPath = __DIR__ . '/admin/uploads/' . $paymentProofPath;
    }

    // Total pembayaran akhir murni subtotal produk (Ongkir = Rp 0)
    $totalAmount = $subtotalAmount;

    // Get customer_id
    $customerId = $_SESSION['customer_id'];

    // Insert order (Self Pick-up + Jadwal Pengambilan + Bukti Bayar)
    $stmt = $db->prepare("INSERT INTO orders (
        order_code, customer_id, customer_name, customer_phone, customer_address,
        notes, total_amount, status, payment_method, payment_proof, pickup_date, pickup_time,
        delivery_type, distance_km, shipping_cost, customer_lat, customer_lng
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $orderCode,
        $customerId,
        $customerName,
        $customerPhone,
        $customerAddress,
        $notes,
        $totalAmount,
        $paymentMethod,
        $paymentProofPath,
        $pickupDate,
        $pickupTime,
        $deliveryType,
        $distanceKm,
        $shippingCost,
        $customerLat,
        $customerLng
    ]);
    $orderId = $db->lastInsertId();

    // Insert order items (with per-item notes) and reduce stock
    $insertItem = $db->prepare("INSERT INTO order_items (order_id, kue_id, product_name, quantity, unit_price, subtotal, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $updateStock = $db->prepare("UPDATE kue SET stok = stok - ? WHERE id = ? AND stok >= ?");

    foreach ($orderItems as $oi) {
        $insertItem->execute([$orderId, $oi['kue_id'], $oi['product_name'], $oi['quantity'], $oi['unit_price'], $oi['subtotal'], $oi['notes']]);

        // Reduce stock
        $updateStock->execute([$oi['quantity'], $oi['kue_id'], $oi['quantity']]);
        if ($updateStock->rowCount() === 0) {
            $db->rollBack();
            if ($uploadedProofFullPath && file_exists($uploadedProofFullPath)) {
                @unlink($uploadedProofFullPath);
            }
            echo json_encode(['success' => false, 'message' => "Stok '{$oi['product_name']}' berubah, silakan coba lagi"]);
            exit;
        }
    }

    $db->commit();

    echo json_encode([
        'success' => true,
        'order_code' => $orderCode,
        'subtotal' => $subtotalAmount,
        'total' => $totalAmount,
        'pickup_date' => $pickupDate,
        'pickup_time' => $pickupTime,
        'payment_method' => $paymentMethod,
        'has_payment_proof' => ($paymentProofPath !== null),
        'message' => 'Pesanan berhasil dibuat'
    ]);

} catch (PDOException $e) {
    if ($db->inTransaction()) $db->rollBack();
    if ($uploadedProofFullPath && file_exists($uploadedProofFullPath)) {
        @unlink($uploadedProofFullPath);
    }
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server: ' . $e->getMessage()]);
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    if ($uploadedProofFullPath && file_exists($uploadedProofFullPath)) {
        @unlink($uploadedProofFullPath);
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
