<!-- Sidebar -->
<aside id="sidebar" class="w-64 bg-slate-800 text-white fixed h-screen transition-all duration-300">
    <div class="p-6 flex justify-between items-center">
        <div><h4 class="text-xl font-bold">IDEW BAKERY</h4><p class="text-slate-400 text-sm">Admin Dashboard</p></div>
        <button id="sidebarToggle" class="text-white hover:text-gray-300"><i class="fa-solid fa-bars text-xl"></i></button>
    </div>
    <nav class="mt-6">
        <?php
        $currentPage = basename($_SERVER['PHP_SELF']);
        $menuItems = [
            ['index.php', 'fa-chart-line', 'Dashboard'],
            ['pesanan.php', 'fa-shopping-cart', 'Pesanan'],
            ['pelanggan.php', 'fa-users', 'Pelanggan'],
            ['kelola.php', 'fa-box', 'Kelola Produk'],
            ['tambah.php', 'fa-plus-circle', 'Tambah Kue'],
            ['kategori.php', 'fa-tags', 'Kategori'],
            ['testimoni.php', 'fa-comments', 'Testimoni'],
            ['laporan.php', 'fa-chart-pie', 'Laporan'],
            ['settings.php', 'fa-cog', 'Pengaturan'],
        ];
        foreach ($menuItems as $item):
            $isActive = ($currentPage === $item[0]) || ($currentPage === 'edit.php' && $item[0] === 'kelola.php') || ($currentPage === 'detail_pesanan.php' && $item[0] === 'pesanan.php');
            $activeClass = $isActive ? 'text-white bg-blue-600 bg-opacity-25' : 'text-slate-300 hover:bg-slate-700 transition-colors';
        ?>
        <a href="<?php echo $item[0]; ?>" class="flex items-center px-6 py-3 <?php echo $activeClass; ?>">
            <i class="fa-solid <?php echo $item[1]; ?> w-5 h-5 mr-3"></i><span><?php echo $item[2]; ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
</aside>
