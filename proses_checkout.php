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

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

// Validate basic required fields
$required = ['customer_name', 'customer_phone', 'payment_method', 'items'];
foreach ($required as $field) {
    if (empty($input[$field])) {
        echo json_encode(['success' => false, 'message' => "Field '$field' wajib diisi"]);
        exit;
    }
}

$customerName = sanitize($input['customer_name']);
$customerPhone = sanitize($input['customer_phone']);
$notes = isset($input['notes']) ? strip_tags(trim($input['notes'])) : '';
$paymentMethod = $input['payment_method'];
$items = $input['items'];

// Validate payment method
$validPayments = ['transfer', 'cod', 'qris'];
if (!in_array($paymentMethod, $validPayments)) {
    echo json_encode(['success' => false, 'message' => 'Metode pembayaran tidak valid']);
    exit;
}

// Validate items
if (!is_array($items) || count($items) === 0) {
    echo json_encode(['success' => false, 'message' => 'Keranjang kosong']);
    exit;
}

// ==========================================
// VALIDASI METODE PENGIRIMAN & SERVER-SIDE ONGKIR
// ==========================================
$deliveryType = isset($input['delivery_type']) && $input['delivery_type'] === 'delivery' ? 'delivery' : 'pickup';
$customerAddress = isset($input['customer_address']) ? strip_tags(trim($input['customer_address'])) : '';

$storeLat = (float)getSetting($conn, 'store_lat', '-5.425217');
$storeLng = (float)getSetting($conn, 'store_lng', '105.277040');
$storeAddress = getSetting($conn, 'address', 'Outlet IDEW BAKERY');
$baseShippingCost = (int)getSetting($conn, 'base_shipping_cost', '5000');
$baseDistanceKm = (float)getSetting($conn, 'base_distance_km', '2');
$perKmCost = (int)getSetting($conn, 'per_km_cost', '2500');
$maxDeliveryDistance = (float)getSetting($conn, 'max_delivery_distance', '15');
$freeShippingMinOrder = (int)getSetting($conn, 'free_shipping_min_order', '0');

$customerLat = null;
$customerLng = null;
$distanceKm = 0.00;
$shippingCost = 0;

if ($deliveryType === 'delivery') {
    if (empty($customerAddress)) {
        echo json_encode(['success' => false, 'message' => 'Alamat pengiriman lengkap wajib diisi untuk opsi Pesan Antar']);
        exit;
    }

    if (!isset($input['customer_lat']) || !isset($input['customer_lng']) || !is_numeric($input['customer_lat']) || !is_numeric($input['customer_lng'])) {
        echo json_encode(['success' => false, 'message' => 'Titik lokasi pengantaran pada peta belum ditentukan']);
        exit;
    }

    $customerLat = (float)$input['customer_lat'];
    $customerLng = (float)$input['customer_lng'];

    // Rumus Haversine terkalibrasi faktor jalan raya 1.2x (server-side verification)
    $dLat = deg2rad($customerLat - $storeLat);
    $dLon = deg2rad($customerLng - $storeLng);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($storeLat)) * cos(deg2rad($customerLat)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $roadKm = (6371 * $c) * 1.2;
    $distanceKm = max(0.1, round($roadKm, 1));

    // Validasi batas jangkauan maksimal
    if ($maxDeliveryDistance > 0 && $distanceKm > $maxDeliveryDistance) {
        echo json_encode([
            'success' => false, 
            'message' => "Jarak pengantaran ({$distanceKm} km) melebihi batas jangkauan toko (maksimal {$maxDeliveryDistance} km). Silakan pilih opsi Ambil di Toko."
        ]);
        exit;
    }
} else {
    // Pickup: jika alamat kosong, isi otomatis keterangan ambil di outlet
    if (empty($customerAddress)) {
        $customerAddress = 'Ambil Sendiri di Toko (' . $storeAddress . ')';
    }
}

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

        $orderItems[] = [
            'kue_id' => $product['id'],
            'product_name' => $product['nama'],
            'quantity' => (int)$item['quantity'],
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal
        ];
    }

    // Hitung ongkir final berdasarkan subtotal belanja di server
    if ($deliveryType === 'delivery') {
        if ($freeShippingMinOrder > 0 && $subtotalAmount >= $freeShippingMinOrder) {
            $shippingCost = 0;
        } else {
            $calcCost = $baseShippingCost;
            if ($distanceKm > $baseDistanceKm) {
                $extraKm = $distanceKm - $baseDistanceKm;
                $calcCost += (int)round($extraKm * $perKmCost);
            }
            $shippingCost = $calcCost;
        }
    }

    // Total pembayaran akhir = Subtotal Kue + Ongkos Kirim
    $totalAmount = $subtotalAmount + $shippingCost;

    // Get customer_id
    $customerId = $_SESSION['customer_id'];

    // Insert order dengan data delivery
    $stmt = $db->prepare("INSERT INTO orders (
        order_code, customer_id, customer_name, customer_phone, customer_address, 
        notes, total_amount, status, payment_method,
        delivery_type, distance_km, shipping_cost, customer_lat, customer_lng
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?)");
    
    $stmt->execute([
        $orderCode, 
        $customerId, 
        $customerName, 
        $customerPhone, 
        $customerAddress, 
        $notes, 
        $totalAmount, 
        $paymentMethod,
        $deliveryType,
        $distanceKm,
        $shippingCost,
        $customerLat,
        $customerLng
    ]);
    $orderId = $db->lastInsertId();

    // Insert order items and reduce stock
    $insertItem = $db->prepare("INSERT INTO order_items (order_id, kue_id, product_name, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
    $updateStock = $db->prepare("UPDATE kue SET stok = stok - ? WHERE id = ? AND stok >= ?");

    foreach ($orderItems as $oi) {
        $insertItem->execute([$orderId, $oi['kue_id'], $oi['product_name'], $oi['quantity'], $oi['unit_price'], $oi['subtotal']]);

        // Reduce stock
        $updateStock->execute([$oi['quantity'], $oi['kue_id'], $oi['quantity']]);
        if ($updateStock->rowCount() === 0) {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => "Stok '{$oi['product_name']}' berubah, silakan coba lagi"]);
            exit;
        }
    }

    $db->commit();

    echo json_encode([
        'success' => true,
        'order_code' => $orderCode,
        'subtotal' => $subtotalAmount,
        'shipping_cost' => $shippingCost,
        'total' => $totalAmount,
        'delivery_type' => $deliveryType,
        'distance_km' => $distanceKm,
        'message' => 'Pesanan berhasil dibuat'
    ]);

} catch (PDOException $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server: ' . $e->getMessage()]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
