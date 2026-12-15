<!-- Sidebar -->
<aside id="sidebar" class="w-64 bg-slate-800 text-white fixed h-screen transition-all duration-300">
    <div class="p-6 flex justify-between items-center">
        <div><h4 class="text-xl font-bold">IDEW BAKERY</h4><p class="text-slate-400 text-sm">Admin Dashboard</p></div>
        <button id="sidebarToggle" class="text-white hover:text-gray-300"><i class="fa-solid fa-bars text-xl"></i></button>
    </div>
    <nav class="mt-6">
        <?php
        if (!isset($db)) {
            require_once __DIR__ . '/../config.php';
        }
        $pendingOrdersBadge = 0;
        $pendingTestiBadge = 0;
        try {
            $pendingOrdersBadge = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
            $pendingTestiBadge = (int)$db->query("SELECT COUNT(*) FROM testimoni WHERE status = 'pending'")->fetchColumn();
        } catch (PDOException $e) {
            // Silent fallback
        }

        $currentPage = basename($_SERVER['PHP_SELF']);
        $menuItems = [
            ['index.php', 'fa-chart-line', 'Dashboard', 0, ''],
            ['pesanan.php', 'fa-shopping-cart', 'Pesanan', $pendingOrdersBadge, 'bg-amber-500 text-white'],
            ['pelanggan.php', 'fa-users', 'Pelanggan', 0, ''],
            ['kelola.php', 'fa-box', 'Kelola Produk', 0, ''],
            ['tambah.php', 'fa-plus-circle', 'Tambah Kue', 0, ''],
            ['kategori.php', 'fa-tags', 'Kategori', 0, ''],
            ['testimoni.php', 'fa-comments', 'Testimoni', $pendingTestiBadge, 'bg-blue-500 text-white'],
            ['laporan.php', 'fa-chart-pie', 'Laporan', 0, ''],
            ['settings.php', 'fa-cog', 'Pengaturan', 0, ''],
        ];
        foreach ($menuItems as $item):
            $isActive = ($currentPage === $item[0]) || ($currentPage === 'edit.php' && $item[0] === 'kelola.php') || ($currentPage === 'detail_pesanan.php' && $item[0] === 'pesanan.php');
            $activeClass = $isActive ? 'text-white bg-blue-600 bg-opacity-25' : 'text-slate-300 hover:bg-slate-700 transition-colors';
            $badgeCount = $item[3];
            $badgeStyle = $item[4];
        ?>
        <a href="<?php echo $item[0]; ?>" class="flex items-center px-6 py-3 <?php echo $activeClass; ?>">
            <i class="fa-solid <?php echo $item[1]; ?> w-5 h-5 mr-3"></i>
            <span><?php echo $item[2]; ?></span>
            <?php if ($badgeCount > 0): ?>
                <span class="ml-auto inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold <?php echo $badgeStyle; ?> shadow-sm">
                    <?php echo $badgeCount > 99 ? '99+' : $badgeCount; ?>
                </span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>
</aside>
