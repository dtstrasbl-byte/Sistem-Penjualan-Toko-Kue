<?php
require_once 'auth_check.php';
require_once 'config.php';

// Stats
$totalKue = $db->query("SELECT COUNT(*) FROM kue")->fetchColumn();
$totalKategori = $db->query("SELECT COUNT(DISTINCT kategori) FROM kue")->fetchColumn();
$avgHarga = $db->query("SELECT AVG(harga) FROM kue")->fetchColumn();

// Order stats (pendapatan hanya dihitung dari pesanan berstatus 'selesai')
$totalPesanan = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pesananSelesai = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'selesai'")->fetchColumn();
$pesananHariIni = $db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$pesananPending = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$pendapatanTotal = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status = 'selesai'")->fetchColumn();
$pendapatanHariIni = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at) = CURDATE() AND status = 'selesai'")->fetchColumn();

// Recent orders
$recentOrders = $db->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Pagination for products
$items_per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $items_per_page;
$total_query = $db->query("SELECT COUNT(*) as count FROM kue");
$total_items = $total_query->fetch(PDO::FETCH_ASSOC)['count'];
$total_pages = ceil($total_items / $items_per_page);
$stmt = $db->prepare("SELECT * FROM kue ORDER BY created_at ASC LIMIT :offset, :items_per_page");
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':items_per_page', $items_per_page, PDO::PARAM_INT);
$stmt->execute();

$sCfg = [
    'pending'=>['Pending','bg-amber-100','text-amber-700','clock'],
    'diproses'=>['Diproses','bg-blue-100','text-blue-700','cog'],
    'siap_diambil'=>['Siap Diambil','bg-indigo-100','text-indigo-700','store'],
    'selesai'=>['Selesai','bg-emerald-100','text-emerald-700','check-circle'],
    'dibatalkan'=>['Dibatalkan','bg-red-100','text-red-700','times-circle']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - IDEW BAKERY</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex">
        <?php include 'includes/sidebar.php'; ?>

        <main id="mainContent" class="ml-64 flex-1 transition-all duration-300">
            <div class="p-8">
                <!-- Header -->
                <div class="flex justify-between items-center mb-8">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Dashboard</h2>
                        <p class="text-sm text-gray-500">Selamat datang di panel admin</p>
                    </div>
                    <div class="relative" id="profileDropdown">
                        <button type="button" id="profileButton" class="flex items-center space-x-2 text-gray-700 hover:text-gray-900">
                            <i class="fa-solid fa-user-circle text-xl"></i>
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </button>
                        <div id="dropdownMenu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-1 z-50">
                            <a href="ubah_password.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fa-solid fa-key mr-2"></i>Ubah Password
                            </a>
                            <hr class="my-1 border-gray-200">
                            <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-100">
                                <i class="fa-solid fa-sign-out-alt mr-2"></i>Logout
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Order Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-gradient-to-br from-violet-500 to-purple-600 rounded-xl p-6 text-white shadow-lg transform transition-transform hover:-translate-y-1">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-violet-100 text-sm">Pesanan Hari Ini</p>
                                <h3 class="text-3xl font-bold"><?php echo $pesananHariIni; ?></h3>
                                <p class="text-violet-100 text-sm">pesanan masuk</p>
                            </div>
                            <i class="fa-solid fa-shopping-cart text-4xl text-violet-200"></i>
                        </div>
                    </div>
                    <div class="bg-gradient-to-br from-orange-500 to-red-500 rounded-xl p-6 text-white shadow-lg transform transition-transform hover:-translate-y-1">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-orange-100 text-sm">Pesanan Pending</p>
                                <h3 class="text-3xl font-bold"><?php echo $pesananPending; ?></h3>
                                <p class="text-orange-100 text-sm">perlu ditangani</p>
                            </div>
                            <i class="fa-solid fa-clock text-4xl text-orange-200"></i>
                        </div>
                    </div>
                    <div class="bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl p-6 text-white shadow-lg transform transition-transform hover:-translate-y-1">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-emerald-100 text-sm">Pendapatan Hari Ini</p>
                                <h3 class="text-2xl font-bold">Rp <?php echo number_format($pendapatanHariIni, 0, ',', '.'); ?></h3>
                                <p class="text-emerald-100 text-sm">dari pesanan selesai</p>
                            </div>
                            <i class="fa-solid fa-money-bill-trend-up text-4xl text-emerald-200"></i>
                        </div>
                    </div>
                    <div class="bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl p-6 text-white shadow-lg transform transition-transform hover:-translate-y-1">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-blue-100 text-sm">Total Pendapatan</p>
                                <h3 class="text-2xl font-bold">Rp <?php echo number_format($pendapatanTotal, 0, ',', '.'); ?></h3>
                                <p class="text-blue-100 text-sm"><?php echo $pesananSelesai; ?> pesanan selesai</p>
                            </div>
                            <i class="fa-solid fa-coins text-4xl text-blue-200"></i>
                        </div>
                    </div>
                </div>

                <!-- Product Stats -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 hover:-translate-y-1 transition-transform">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Total Kue</p>
                                <h3 class="text-3xl font-bold text-gray-800"><?php echo $totalKue; ?></h3>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center">
                                <i class="fa-solid fa-birthday-cake text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 hover:-translate-y-1 transition-transform">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Kategori</p>
                                <h3 class="text-3xl font-bold text-gray-800"><?php echo $totalKategori; ?></h3>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-emerald-100 flex items-center justify-center">
                                <i class="fa-solid fa-tags text-emerald-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 hover:-translate-y-1 transition-transform">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Harga Rata-rata</p>
                                <h3 class="text-2xl font-bold text-gray-800">Rp <?php echo number_format($avgHarga, 0, ',', '.'); ?></h3>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-amber-100 flex items-center justify-center">
                                <i class="fa-solid fa-chart-bar text-amber-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dashboard Charts -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h5 class="text-base font-semibold text-gray-800"><i class="fas fa-chart-line text-blue-500 mr-2"></i>Tren Penjualan 7 Hari</h5>
                            <a href="laporan.php" class="text-xs text-blue-600 hover:text-blue-800 font-semibold">Lihat Detail →</a>
                        </div>
                        <div style="height:240px"><canvas id="trendChart"></canvas></div>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h5 class="text-base font-semibold text-gray-800 mb-4"><i class="fas fa-chart-pie text-indigo-500 mr-2"></i>Status Pesanan</h5>
                        <div style="height:240px"><canvas id="statusChart"></canvas></div>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="bg-white rounded-xl shadow-md mb-8">
                    <div class="p-6 flex justify-between items-center border-b">
                        <h5 class="text-xl font-semibold text-gray-800"><i class="fas fa-shopping-cart text-violet-500 mr-2"></i>Pesanan Terbaru</h5>
                        <a href="pesanan.php" class="text-blue-600 hover:text-blue-800 text-sm font-semibold">Lihat Semua →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pelanggan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($recentOrders)): ?>
                                <tr><td colspan="6" class="px-6 py-8 text-center text-gray-400"><i class="fas fa-inbox text-3xl mb-2 block"></i>Belum ada pesanan</td></tr>
                                <?php else: foreach ($recentOrders as $o): $s = $sCfg[$o['status']]; ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4"><span class="text-sm font-bold text-blue-600"><?php echo htmlspecialchars($o['order_code']); ?></span></td>
                                    <td class="px-6 py-4 text-sm text-gray-800"><?php echo htmlspecialchars($o['customer_name']); ?></td>
                                    <td class="px-6 py-4 text-sm font-semibold">Rp <?php echo number_format($o['total_amount'], 0, ',', '.'); ?></td>
                                    <td class="px-6 py-4"><span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $s[1].' '.$s[2]; ?>"><i class="fas fa-<?php echo $s[3]; ?>"></i> <?php echo $s[0]; ?></span></td>
                                    <td class="px-6 py-4 text-xs text-gray-500"><?php echo date('d M Y H:i', strtotime($o['created_at'])); ?></td>
                                    <td class="px-6 py-4"><a href="detail_pesanan.php?id=<?php echo $o['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm font-medium"><i class="fas fa-eye mr-1"></i>Detail</a></td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Products Table -->
                <div class="bg-white rounded-xl shadow-md">
                    <div class="p-6 flex justify-between items-center border-b">
                        <h5 class="text-xl font-semibold text-gray-800">Daftar Kue</h5>
                        <a href="tambah.php" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm">
                            <i class="fa-solid fa-plus mr-2"></i>Tambah Kue
                        </a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Gambar</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Harga</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stok</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                                    $stokVal = isset($row['stok']) ? (int)$row['stok'] : 0;
                                    if ($stokVal <= 0) $stokBadge = "<span class='px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full'>Habis</span>";
                                    elseif ($stokVal <= 5) $stokBadge = "<span class='px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full'>$stokVal</span>";
                                    else $stokBadge = "<span class='px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full'>$stokVal</span>";
                                ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm text-gray-500"><?php echo $row['id']; ?></td>
                                    <td class="px-6 py-4"><img src="uploads/<?php echo htmlspecialchars($row['gambar']); ?>" class="w-12 h-12 rounded-lg object-cover"></td>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?php echo htmlspecialchars($row['nama']); ?></td>
                                    <td class="px-6 py-4"><span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full"><?php echo htmlspecialchars($row['kategori']); ?></span></td>
                                    <td class="px-6 py-4 text-sm text-gray-900">Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?></td>
                                    <td class="px-6 py-4 text-sm"><?php echo $stokBadge; ?></td>
                                    <td class="px-6 py-4 text-sm font-medium space-x-2">
                                        <a href="edit.php?id=<?php echo (int)$row['id']; ?>" class="text-blue-600 hover:text-blue-900"><i class="fa-solid fa-edit"></i></a>
                                        <form method="POST" action="hapus.php" class="inline" onsubmit="return confirm('Yakin ingin menghapus kue ini?')">
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <input type="hidden" name="redirect" value="index.php">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php if ($total_pages > 1): ?>
                        <div class="flex items-center justify-between px-6 py-4 border-t">
                            <p class="text-sm text-gray-700">Hal <?php echo $page; ?> dari <?php echo $total_pages; ?></p>
                            <div class="flex items-center space-x-2">
                                <?php if ($page > 1): ?><a href="?page=<?php echo $page-1; ?>" class="px-3 py-2 text-sm bg-white border rounded-md hover:bg-gray-50">Previous</a><?php endif; ?>
                                <?php if ($page < $total_pages): ?><a href="?page=<?php echo $page+1; ?>" class="px-3 py-2 text-sm bg-white border rounded-md hover:bg-gray-50">Next</a><?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

<?php include 'includes/sidebar_js.php'; ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Profile dropdown
        const btn = document.getElementById('profileButton');
        const menu = document.getElementById('dropdownMenu');
        btn.addEventListener('click', e => { e.stopPropagation(); menu.classList.toggle('hidden'); });
        document.addEventListener('click', e => { if (!menu.contains(e.target) && !btn.contains(e.target)) menu.classList.add('hidden'); });

        // Load dashboard charts
        loadTrendChart();
        loadStatusChart();
    });

    const fmt = v => 'Rp ' + Number(v).toLocaleString('id-ID');

    async function loadTrendChart() {
        try {
            const res = await fetch('api_laporan.php?type=dashboard_trend');
            const data = await res.json();
            new Chart(document.getElementById('trendChart').getContext('2d'), {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Pendapatan', data: data.revenue, borderColor: '#6366f1',
                        backgroundColor: 'rgba(99,102,241,0.1)', fill: true, tension: 0.4, borderWidth: 2,
                        pointBackgroundColor: '#6366f1', pointRadius: 4
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { callback: v => fmt(v), font: { size: 10 } } },
                        x: { ticks: { font: { size: 10 } } }
                    }
                }
            });
        } catch(e) { console.error('Trend chart error:', e); }
    }

    async function loadStatusChart() {
        try {
            const res = await fetch('api_laporan.php?type=dashboard_status');
            const data = await res.json();
            new Chart(document.getElementById('statusChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: data.labels,
                    datasets: [{ data: data.data, backgroundColor: data.colors, hoverOffset: 8, borderWidth: 2 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', font: { size: 11 }, padding: 12 } } }
                }
            });
        } catch(e) { console.error('Status chart error:', e); }
    }
</script>
</body>
</html>