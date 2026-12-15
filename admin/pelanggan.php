<?php
require_once 'auth_check.php';
require_once 'config.php';

// Filter & Pagination
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$items_per_page = 15;
$offset = ($page - 1) * $items_per_page;

// Build query
$whereClause = "";
$params = [];
if ($search) {
    $whereClause = "WHERE c.nama LIKE ? OR c.email LIKE ? OR c.phone LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Get total for pagination
$countQuery = "SELECT COUNT(*) FROM customers c $whereClause";
$stmtCount = $db->prepare($countQuery);
$stmtCount->execute($params);
$total_items = $stmtCount->fetchColumn();
$total_pages = ceil($total_items / $items_per_page);

// Get data with order count & completed spending
$query = "
    SELECT c.*,
           COUNT(o.id) as total_orders,
           COALESCE(SUM(CASE WHEN o.status = 'selesai' THEN o.total_amount ELSE 0 END), 0) as total_spent
    FROM customers c
    LEFT JOIN orders o ON c.id = o.customer_id AND o.status != 'dibatalkan'
    $whereClause
    GROUP BY c.id
    ORDER BY c.created_at DESC
    LIMIT $items_per_page OFFSET $offset
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get some stats
$totalCustomers = $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$newCustomersThisMonth = $db->query("SELECT COUNT(*) FROM customers WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pelanggan - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50">
    <div class="min-h-screen flex">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 ml-64 p-8 transition-all duration-300" id="mainContent">
            <!-- Header -->
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Pelanggan</h1>
                    <p class="text-slate-500 text-sm mt-1">Kelola data pelanggan terdaftar</p>
                </div>
                
                <div class="flex items-center gap-4">
                    <form class="relative" method="GET" action="">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari pelanggan..." 
                            class="pl-10 pr-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm w-64">
                        <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <?php if($search): ?>
                            <a href="pelanggan.php" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center text-blue-600">
                        <i class="fas fa-users text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-500">Total Pelanggan</p>
                        <h3 class="text-2xl font-bold text-slate-800"><?php echo number_format($totalCustomers); ?></h3>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-600">
                        <i class="fas fa-user-plus text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-500">Pelanggan Baru (Bulan Ini)</p>
                        <h3 class="text-2xl font-bold text-slate-800"><?php echo number_format($newCustomersThisMonth); ?></h3>
                    </div>
                </div>
            </div>

            <!-- Data Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 border-b border-slate-100 text-slate-600 text-sm">
                            <tr>
                                <th class="px-6 py-4 font-semibold">Pelanggan</th>
                                <th class="px-6 py-4 font-semibold">Kontak</th>
                                <th class="px-6 py-4 font-semibold text-center">Total Pesanan</th>
                                <th class="px-6 py-4 font-semibold text-right">Total Belanja</th>
                                <th class="px-6 py-4 font-semibold text-center">Tgl Daftar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($customers)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                    <div class="flex flex-col items-center">
                                        <i class="fa-solid fa-users text-4xl text-slate-300 mb-3"></i>
                                        <p>Tidak ada pelanggan yang ditemukan.</p>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($customers as $c): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold flex-shrink-0">
                                                <?php echo strtoupper(substr($c['nama'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-800"><?php echo htmlspecialchars($c['nama']); ?></div>
                                                <div class="text-xs text-slate-500 mt-0.5"><?php echo htmlspecialchars($c['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <div class="text-slate-700"><i class="fas fa-phone text-slate-400 w-4"></i> <?php echo htmlspecialchars($c['phone'] ?: '-'); ?></div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                            <?php echo $c['total_orders']; ?> Pesanan
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-slate-800 text-right">
                                        Rp <?php echo number_format($c['total_spent'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-600 text-center">
                                        <?php echo date('d M Y', strtotime($c['created_at'])); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between">
                    <div class="text-sm text-slate-500">
                        Menampilkan <?php echo $offset + 1; ?> - <?php echo min($offset + $items_per_page, $total_items); ?> dari <?php echo $total_items; ?> pelanggan
                    </div>
                    <div class="flex gap-1">
                        <?php for ($i = 1; $i <= $total_pages; $i++): 
                            $active = $i == $page ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200';
                            $url = "?page=$i" . ($search ? "&search=".urlencode($search) : "");
                        ?>
                            <a href="<?php echo $url; ?>" class="w-8 h-8 flex items-center justify-center rounded-lg text-sm font-medium <?php echo $active; ?> transition-colors">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php include 'includes/sidebar_js.php'; ?>
</body>
</html>
