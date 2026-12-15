<?php
require_once 'auth_check.php';
require_once 'config.php';

header('Content-Type: application/json');

$type = $_GET['type'] ?? 'penjualan';
$period = $_GET['period'] ?? '30d';
$startDate = $_GET['start'] ?? '';
$endDate = $_GET['end'] ?? '';

// Build date range
$dateCondition = '';
$params = [];

switch ($period) {
    case 'today':
        $dateCondition = "DATE(o.created_at) = CURDATE()";
        break;
    case '7d':
        $dateCondition = "o.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case '30d':
        $dateCondition = "o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        break;
    case 'month':
        $dateCondition = "MONTH(o.created_at) = MONTH(CURDATE()) AND YEAR(o.created_at) = YEAR(CURDATE())";
        break;
    case 'year':
        $dateCondition = "YEAR(o.created_at) = YEAR(CURDATE())";
        break;
    case 'custom':
        if ($startDate && $endDate) {
            $dateCondition = "DATE(o.created_at) BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $startDate;
            $params[':end_date'] = $endDate;
        } else {
            $dateCondition = "o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        }
        break;
    default:
        $dateCondition = "o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
}

$nonCancelledFilter = "AND o.status != 'dibatalkan'";
$completedFilter = "AND o.status = 'selesai'";

try {
    switch ($type) {
        case 'penjualan':
            echo json_encode(getSalesData($db, $dateCondition, $nonCancelledFilter, $params, $period));
            break;
        case 'produk':
            echo json_encode(getProductData($db, $dateCondition, $completedFilter, $params));
            break;
        case 'pendapatan':
            echo json_encode(getRevenueData($db, $dateCondition, $completedFilter, $params, $period));
            break;
        case 'dashboard_trend':
            echo json_encode(getDashboardTrend($db));
            break;
        case 'dashboard_status':
            echo json_encode(getDashboardStatus($db));
            break;
        case 'dashboard_top_products':
            echo json_encode(getDashboardTopProducts($db));
            break;
        default:
            echo json_encode(['error' => 'Tipe laporan tidak valid']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

function getSalesData($db, $dateCondition, $statusFilter, $params, $period) {
    // Determine grouping format
    if ($period === 'today') {
        $groupFormat = '%H:00';
        $labelFormat = 'Jam';
    } elseif ($period === 'year') {
        $groupFormat = '%Y-%m';
        $labelFormat = 'Bulan';
    } elseif (in_array($period, ['7d', '30d', 'month', 'custom'])) {
        $groupFormat = '%Y-%m-%d';
        $labelFormat = 'Tanggal';
    } else {
        $groupFormat = '%Y-%m-%d';
        $labelFormat = 'Tanggal';
    }

    // Chart data - daily sales (pesanan aktif+selesai, pendapatan hanya dari pesanan 'selesai')
    $sql = "SELECT DATE_FORMAT(o.created_at, '$groupFormat') as label,
                   COUNT(*) as total_orders,
                   COALESCE(SUM(CASE WHEN o.status = 'selesai' THEN o.total_amount ELSE 0 END), 0) as total_revenue
            FROM orders o
            WHERE $dateCondition $statusFilter
            GROUP BY label
            ORDER BY label ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $chartData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Summary stats (pendapatan & rata-rata dihitung dari pesanan yang sudah selesai)
    $sql2 = "SELECT COUNT(*) as total_orders,
                    COALESCE(SUM(CASE WHEN o.status = 'selesai' THEN o.total_amount ELSE 0 END), 0) as total_revenue,
                    COALESCE(AVG(CASE WHEN o.status = 'selesai' THEN o.total_amount END), 0) as avg_order
             FROM orders o
             WHERE $dateCondition $statusFilter";
    $stmt2 = $db->prepare($sql2);
    $stmt2->execute($params);
    $summary = $stmt2->fetch(PDO::FETCH_ASSOC);

    // Order list
    $sql3 = "SELECT o.order_code, o.customer_name, o.total_amount, o.status, o.payment_method, o.created_at
             FROM orders o
             WHERE $dateCondition $statusFilter
             ORDER BY o.created_at DESC
             LIMIT 50";
    $stmt3 = $db->prepare($sql3);
    $stmt3->execute($params);
    $orders = $stmt3->fetchAll(PDO::FETCH_ASSOC);

    return [
        'chart' => [
            'labels' => array_column($chartData, 'label'),
            'orders' => array_map('intval', array_column($chartData, 'total_orders')),
            'revenue' => array_map('floatval', array_column($chartData, 'total_revenue'))
        ],
        'summary' => [
            'total_orders' => (int)$summary['total_orders'],
            'total_revenue' => (float)$summary['total_revenue'],
            'avg_order' => (float)$summary['avg_order']
        ],
        'orders' => $orders,
        'label_format' => $labelFormat
    ];
}

function getProductData($db, $dateCondition, $statusFilter, $params) {
    $sql = "SELECT oi.product_name,
                   SUM(oi.quantity) as total_sold,
                   SUM(oi.subtotal) as total_revenue,
                   COUNT(DISTINCT oi.order_id) as order_count
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            WHERE $dateCondition $statusFilter
            GROUP BY oi.product_name
            ORDER BY total_sold DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'chart' => [
            'labels' => array_column(array_slice($products, 0, 10), 'product_name'),
            'data' => array_map('intval', array_column(array_slice($products, 0, 10), 'total_sold')),
            'revenue' => array_map('floatval', array_column(array_slice($products, 0, 10), 'total_revenue'))
        ],
        'products' => $products
    ];
}

function getRevenueData($db, $dateCondition, $statusFilter, $params, $period) {
    // Group by appropriate interval
    if ($period === 'year') {
        $groupFormat = '%Y-%m';
        $groupLabel = 'Bulan';
    } else {
        $groupFormat = '%Y-%m-%d';
        $groupLabel = 'Tanggal';
    }

    // Revenue per day/month
    $sql = "SELECT DATE_FORMAT(o.created_at, '$groupFormat') as label,
                   COUNT(*) as total_orders,
                   COALESCE(SUM(o.total_amount), 0) as total_revenue
            FROM orders o
            WHERE $dateCondition $statusFilter
            GROUP BY label
            ORDER BY label ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $revenueData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Payment method distribution
    $sql2 = "SELECT o.payment_method,
                    COUNT(*) as count,
                    COALESCE(SUM(o.total_amount), 0) as total
             FROM orders o
             WHERE $dateCondition $statusFilter
             GROUP BY o.payment_method";
    $stmt2 = $db->prepare($sql2);
    $stmt2->execute($params);
    $paymentData = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    $paymentLabels = ['qris' => 'QRIS', 'tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'cod' => 'COD'];

    // Total revenue for comparison
    $sql3 = "SELECT COALESCE(SUM(o.total_amount), 0) as current_total FROM orders o WHERE $dateCondition $statusFilter";
    $stmt3 = $db->prepare($sql3);
    $stmt3->execute($params);
    $currentTotal = (float)$stmt3->fetchColumn();

    return [
        'chart' => [
            'labels' => array_column($revenueData, 'label'),
            'revenue' => array_map('floatval', array_column($revenueData, 'total_revenue')),
            'orders' => array_map('intval', array_column($revenueData, 'total_orders'))
        ],
        'payment' => [
            'labels' => array_map(function($p) use ($paymentLabels) {
                return $paymentLabels[$p['payment_method']] ?? $p['payment_method'];
            }, $paymentData),
            'data' => array_map('intval', array_column($paymentData, 'count')),
            'amounts' => array_map('floatval', array_column($paymentData, 'total'))
        ],
        'details' => $revenueData,
        'current_total' => $currentTotal,
        'group_label' => $groupLabel
    ];
}

function getDashboardTrend($db) {
    $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m-%d') as label,
                   DATE_FORMAT(created_at, '%d %b') as short_label,
                   COUNT(*) as total_orders,
                   COALESCE(SUM(total_amount), 0) as total_revenue
            FROM orders
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND status = 'selesai'
            GROUP BY label, short_label
            ORDER BY label ASC";
    $data = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    return [
        'labels' => array_column($data, 'short_label'),
        'orders' => array_map('intval', array_column($data, 'total_orders')),
        'revenue' => array_map('floatval', array_column($data, 'total_revenue'))
    ];
}

function getDashboardStatus($db) {
    $sql = "SELECT status, COUNT(*) as count FROM orders GROUP BY status";
    $data = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $statusLabels = [
        'pending' => 'Pending', 'diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil',
        'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'
    ];
    $statusColors = [
        'pending' => '#f59e0b', 'diproses' => '#3b82f6', 'siap_diambil' => '#6366f1',
        'selesai' => '#10b981', 'dibatalkan' => '#ef4444'
    ];
    return [
        'labels' => array_map(fn($d) => $statusLabels[$d['status']] ?? $d['status'], $data),
        'data' => array_map('intval', array_column($data, 'count')),
        'colors' => array_map(fn($d) => $statusColors[$d['status']] ?? '#94a3b8', $data)
    ];
}

function getDashboardTopProducts($db) {
    $sql = "SELECT oi.product_name, SUM(oi.quantity) as total_sold
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            WHERE o.status = 'selesai'
            GROUP BY oi.product_name
            ORDER BY total_sold DESC
            LIMIT 5";
    $data = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    return [
        'labels' => array_column($data, 'product_name'),
        'data' => array_map('intval', array_column($data, 'total_sold'))
    ];
}
?>
