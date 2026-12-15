<?php
require_once 'auth_check.php';
require_once 'config.php';

$type = $_GET['type'] ?? 'penjualan';
$period = $_GET['period'] ?? '30d';
$startDate = $_GET['start'] ?? '';
$endDate = $_GET['end'] ?? '';

// Build date condition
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
$filename = "laporan_{$type}_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
// BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

try {
    switch ($type) {
        case 'penjualan':
            fputcsv($output, ['Kode Pesanan', 'Pelanggan', 'Total', 'Status', 'Metode Bayar', 'Tanggal']);
            $sql = "SELECT o.order_code, o.customer_name, o.total_amount, o.status, o.payment_method, o.created_at
                    FROM orders o WHERE $dateCondition $nonCancelledFilter ORDER BY o.created_at DESC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $paymentLabels = ['qris' => 'QRIS', 'tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'cod' => 'COD'];
            $statusLabels = ['pending' => 'Pending', 'diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, [
                    $row['order_code'],
                    $row['customer_name'],
                    $row['total_amount'],
                    $statusLabels[$row['status']] ?? $row['status'],
                    $paymentLabels[$row['payment_method']] ?? $row['payment_method'],
                    date('d/m/Y H:i', strtotime($row['created_at']))
                ]);
            }
            break;

        case 'produk':
            fputcsv($output, ['Nama Produk', 'Jumlah Terjual', 'Total Pendapatan', 'Jumlah Pesanan']);
            $sql = "SELECT oi.product_name, SUM(oi.quantity) as total_sold,
                           SUM(oi.subtotal) as total_revenue, COUNT(DISTINCT oi.order_id) as order_count
                    FROM order_items oi JOIN orders o ON o.id = oi.order_id
                    WHERE $dateCondition $completedFilter
                    GROUP BY oi.product_name ORDER BY total_sold DESC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, [$row['product_name'], $row['total_sold'], $row['total_revenue'], $row['order_count']]);
            }
            break;

        case 'pendapatan':
            fputcsv($output, ['Tanggal', 'Jumlah Pesanan Selesai', 'Total Pendapatan']);
            $sql = "SELECT DATE_FORMAT(o.created_at, '%Y-%m-%d') as tanggal, COUNT(*) as total_orders,
                           COALESCE(SUM(o.total_amount), 0) as total_revenue
                    FROM orders o WHERE $dateCondition $completedFilter
                    GROUP BY tanggal ORDER BY tanggal ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, [$row['tanggal'], $row['total_orders'], $row['total_revenue']]);
            }
            break;
    }
} catch (Exception $e) {
    fputcsv($output, ['Error: ' . $e->getMessage()]);
}

fclose($output);
exit;
?>
