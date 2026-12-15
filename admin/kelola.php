<?php
require_once 'auth_check.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - IDEW BAKERY</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-50">
<div class="min-h-screen flex">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main id="mainContent" class="ml-64 flex-1 transition-all duration-300">
            <div class="p-8">
                <!-- Header -->
                <div class="flex justify-between items-center mb-8">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Kelola Produk</h2>
                        <nav class="flex" aria-label="Breadcrumb">
                            <ol class="flex items-center space-x-2 text-gray-500 text-sm">
                                <li><a href="#" class="hover:text-blue-600">Home</a></li>
                                <li class="flex items-center space-x-2">
                                    <i class="fa-solid fa-chevron-right text-xs"></i>
                                    <span>Kelola Produk</span>
                                </li>
                            </ol>
                        </nav>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="relative">
                            <input type="search" id="searchInput" placeholder="Cari kue..." 
                                   class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <i class="fa-solid fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                        <div class="relative">
                            <button class="flex items-center space-x-2 text-gray-700 hover:text-gray-900">
                                <i class="fa-solid fa-user-circle text-xl"></i>
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Filter Options -->
                <div class="bg-white rounded-xl shadow-md p-6 mb-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Filter Kategori</label>
                            <select id="categoryFilter" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Semua Kategori</option>
                                <?php
                                require_once 'config.php';
                                try {
                                    $stmt = $db->query("SELECT DISTINCT kategori FROM kue ORDER BY kategori ASC");
                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo "<option value='" . htmlspecialchars($row['kategori']) . "'>" . 
                                            htmlspecialchars($row['kategori']) . "</option>";
                                    }
                                } catch (PDOException $e) {
                                    echo "<option value=''>Error loading categories</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Urutkan Berdasarkan</label>
                            <select id="sortOrder" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="new">Terbaru</option>
                                <option value="name-asc">Nama (A-Z)</option>
                                <option value="name-desc">Nama (Z-A)</option>
                                <option value="price-low">Harga Terendah</option>
                                <option value="price-high">Harga Tertinggi</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <a href="tambah.php" class="w-full inline-flex justify-center items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fa-solid fa-plus mr-2"></i>
                                Tambah Kue
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Product Table -->
                <div class="bg-white rounded-xl shadow-md">
    <div class="p-6">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gambar</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Harga</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stok</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deskripsi</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php
                    try {
                        // Pagination setup
                        $items_per_page = 10;
                        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                        $offset = ($page - 1) * $items_per_page;

                        // Get total number of records
                        $total_query = $db->query("SELECT COUNT(*) FROM kue");
                        $total_items = $total_query->fetchColumn();
                        $total_pages = ceil($total_items / $items_per_page);

                        // Get records for current page
                        $stmt = $db->prepare("SELECT * FROM kue ORDER BY id ASC LIMIT :offset, :items_per_page");
                        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                        $stmt->bindValue(':items_per_page', $items_per_page, PDO::PARAM_INT);
                        $stmt->execute();

                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            echo "<tr class='hover:bg-gray-50'>";
                            echo "<td class='px-6 py-4 whitespace-nowrap text-sm text-gray-500'>{$row['id']}</td>";
                            echo "<td class='px-6 py-4 whitespace-nowrap'><img src='uploads/{$row['gambar']}' class='w-12 h-12 rounded-lg object-cover'></td>";
                            echo "<td class='px-6 py-4 whitespace-nowrap text-sm text-gray-900'>{$row['nama']}</td>";
                            echo "<td class='px-6 py-4 whitespace-nowrap'><span class='px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full'>{$row['kategori']}</span></td>";
                            echo "<td class='px-6 py-4 whitespace-nowrap text-sm text-gray-900'>Rp " . number_format($row['harga'], 0, ',', '.') . "</td>";
                            // Stok badge
                            $stokVal = isset($row['stok']) ? (int)$row['stok'] : 0;
                            if ($stokVal <= 0) {
                                $stokBadge = "<span class='px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full'>Habis</span>";
                            } elseif ($stokVal <= 5) {
                                $stokBadge = "<span class='px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full'>$stokVal</span>";
                            } else {
                                $stokBadge = "<span class='px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full'>$stokVal</span>";
                            }
                            echo "<td class='px-6 py-4 whitespace-nowrap text-sm'>$stokBadge</td>";
                            echo "<td class='px-6 py-4 text-sm text-gray-500'>" . (strlen($row['deskripsi']) > 50 ? substr($row['deskripsi'], 0, 50) . '...' : $row['deskripsi']) . "</td>";
                            $csrfVal = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES);
                            $safeId = (int)$row['id'];
                            echo "<td class='px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2'>
                                    <a href='edit.php?id={$safeId}' class='text-blue-600 hover:text-blue-900'><i class='fa-solid fa-edit'></i></a>
                                    <form method='POST' action='hapus.php' class='inline' onsubmit='return confirm(\"Yakin ingin menghapus kue ini?\")'>
                                        <input type='hidden' name='id' value='{$safeId}'>
                                        <input type='hidden' name='redirect' value='kelola.php'>
                                        <input type='hidden' name='csrf_token' value='{$csrfVal}'>
                                        <button type='submit' class='text-red-600 hover:text-red-900'><i class='fa-solid fa-trash'></i></button>
                                    </form>
                                </td>";
                            echo "</tr>";
                        }
                    } catch (PDOException $e) {
                        echo "<tr><td colspan='7' class='px-6 py-4 text-center text-red-500'>Error: " . htmlspecialchars($e->getMessage()) . "</td></tr>";
                    }
                    ?>
                </tbody>
            </table>

            <!-- Pagination Controls -->
<?php if ($total_pages > 1): ?>
<div class="flex items-center justify-between px-6 py-4 border-t">
    <div class="flex items-center">
        <p class="text-sm text-gray-700">
            Menampilkan
            <span class="font-medium"><?php echo $offset + 1 ?></span>
            sampai
            <span class="font-medium"><?php echo min($offset + $items_per_page, $total_items) ?></span>
            dari
            <span class="font-medium"><?php echo $total_items ?></span>
            hasil
        </p>
    </div>
    <div class="flex items-center space-x-2">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1 ?>" class="px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
            Previous
        </a>
        <?php endif; ?>

        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1 ?>" class="px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
            Next
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
        </div>
    </div>
</div>
            </div>
        </main>
    </div>

</body>
    <script>
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('input', filterProducts);

        // Category filter
        const categoryFilter = document.getElementById('categoryFilter');
        categoryFilter.addEventListener('change', filterProducts);

        // Sort order
        const sortOrder = document.getElementById('sortOrder');
        sortOrder.addEventListener('change', sortProducts);

        function filterProducts() {
            const searchValue = searchInput.value.toLowerCase();
            const categoryValue = categoryFilter.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const name = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
                const category = row.querySelector('td:nth-child(4)').textContent.toLowerCase();
                const matchesSearch = name.includes(searchValue);
                const matchesCategory = !categoryValue || category.includes(categoryValue);
                
                row.style.display = matchesSearch && matchesCategory ? '' : 'none';
            });
        }

        function sortProducts() {
            const tbody = document.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            rows.sort((a, b) => {
                const getValue = (row, selector, type) => {
                    const cell = row.querySelector(selector).textContent;
                    if (type === 'price') {
                        return parseInt(cell.replace(/[^\d]/g, ''));
                    }
                    return cell;
                };

                switch (sortOrder.value) {
                    case 'name-asc':
                        return getValue(a, 'td:nth-child(3)').localeCompare(getValue(b, 'td:nth-child(3)'));
                    case 'name-desc':
                        return getValue(b, 'td:nth-child(3)').localeCompare(getValue(a, 'td:nth-child(3)'));
                    case 'price-low':
                        return getValue(a, 'td:nth-child(5)', 'price') - getValue(b, 'td:nth-child(5)', 'price');
                    case 'price-high':
                        return getValue(b, 'td:nth-child(5)', 'price') - getValue(a, 'td:nth-child(5)', 'price');
                    default:
                        return getValue(b, 'td:nth-child(1)') - getValue(a, 'td:nth-child(1)');
                }
            });

            rows.forEach(row => tbody.appendChild(row));
        }

        function filterProducts() {
    const searchValue = searchInput.value.toLowerCase();
    const categoryValue = categoryFilter.value.toLowerCase();
    const rows = document.querySelectorAll('tbody tr');
    let visibleCount = 0;

    rows.forEach(row => {
        const name = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
        const category = row.querySelector('td:nth-child(4)').textContent.toLowerCase();
        const matchesSearch = name.includes(searchValue);
        const matchesCategory = !categoryValue || category.includes(categoryValue);
        
        if (matchesSearch && matchesCategory) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
}

function sortProducts() {
    const tbody = document.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        const getValue = (row, selector, type) => {
            const cell = row.querySelector(selector).textContent;
            if (type === 'price') {
                return parseInt(cell.replace(/[^\d]/g, ''));
            }
            return cell;
        };

        switch (sortOrder.value) {
            case 'name-asc':
                return getValue(a, 'td:nth-child(3)').localeCompare(getValue(b, 'td:nth-child(3)'));
            case 'name-desc':
                return getValue(b, 'td:nth-child(3)').localeCompare(getValue(a, 'td:nth-child(3)'));
            case 'price-low':
                return getValue(a, 'td:nth-child(5)', 'price') - getValue(b, 'td:nth-child(5)', 'price');
            case 'price-high':
                return getValue(b, 'td:nth-child(5)', 'price') - getValue(a, 'td:nth-child(5)', 'price');
            default: // Sort by ID ascending
                return getValue(a, 'td:nth-child(1)') - getValue(b, 'td:nth-child(1)');
        }
    });

    rows.forEach(row => tbody.appendChild(row));
}

    </script>
<?php include 'includes/sidebar_js.php'; ?>
</html>