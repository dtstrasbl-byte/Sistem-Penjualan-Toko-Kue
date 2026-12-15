<?php
require_once 'admin/config.php';
include 'header.php';

try {
    $stmt = $db->query("SELECT DISTINCT kategori FROM kue ORDER BY kategori");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $categories = [];
}

$selectedCategory = isset($_GET['kategori']) ? $_GET['kategori'] : null;
$selectedPrice = isset($_GET['harga']) ? $_GET['harga'] : null;
$searchQuery = isset($_GET['cari']) ? $_GET['cari'] : null;

// Define price ranges
$priceRanges = [
    'all' => 'Semua Harga',
    '0-50000' => 'Di bawah Rp 50.000',
    '50000-100000' => 'Rp 50.000 - Rp 100.000',
    '100000-200000' => 'Rp 100.000 - Rp 200.000',
    '200000-up' => 'Di atas Rp 200.000'
];
?>

<div class="container mx-auto px-4 py-8">
    <!-- Hero Section -->
    <div class="text-center mb-8">
        <h1 class="text-4xl font-bold mb-4">Menu Kami</h1>
        <p class="text-gray-600 text-lg">Temukan berbagai pilihan kue dan pastry lezat untuk setiap momen spesial Anda
        </p>
    </div>

    
    <!-- Filters Section -->
    <div class="mb-8 flex flex-col md:flex-row justify-center items-center gap-4">
        <!-- Category Filter -->
        <div class="relative inline-block w-64">
            <select id="categoryFilter" onchange="applyFilters()"
                class="block appearance-none w-full bg-white border border-gray-300 text-gray-700 py-3 px-4 pr-8 rounded-lg leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="">Semua Kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo htmlspecialchars($category); ?>" <?php echo ($selectedCategory === $category) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                <i class="fas fa-chevron-down"></i>
            </div>
        </div>

        <!-- Price Filter -->
        <div class="relative inline-block w-64">
            <select id="priceFilter" onchange="applyFilters()"
                class="block appearance-none w-full bg-white border border-gray-300 text-gray-700 py-3 px-4 pr-8 rounded-lg leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <?php foreach ($priceRanges as $value => $label): ?>
                    <option value="<?php echo $value; ?>" <?php echo ($selectedPrice === $value) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                <i class="fas fa-chevron-down"></i>
            </div>
        </div>

        <!-- Search Box -->
        <div class="relative inline-block w-64">
            <input type="search" id="searchInput" value="<?php echo htmlspecialchars($searchQuery); ?>"
                placeholder="Cari kue..."
                class="block w-full bg-white border border-gray-300 text-gray-700 py-3 px-4 pr-8 rounded-lg leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <button onclick="applyFilters()"
                class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                <i class="fas fa-search"></i>
            </button>
        </div>
    </div>

    <!-- Featured Products Section -->
    <div class="mb-12">
        <h2 class="text-2xl font-bold mb-6 text-center">Menu Unggulan</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Featured Product 1 -->
            <div
                class="bg-white rounded-xl shadow-lg overflow-hidden transform transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <div class="relative">
                    <img src="/api/placeholder/400/300" class="w-full h-48 object-cover cursor-pointer"
                        alt="Red Velvet Cake">
                    <div class="absolute top-4 left-4">
                        <span class="bg-red-500 text-white px-3 py-1 rounded-full text-sm flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z">
                                </path>
                            </svg>
                            Best Seller
                        </span>
                    </div>
                </div>
                <div class="p-4">
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Red Velvet Cake</h3>
                    <p class="text-gray-600 text-sm mb-3">Kue red velvet lembut dengan cream cheese frosting yang
                        creamy, sempurna untuk setiap perayaan...</p>
                    <div class="flex justify-between items-center">
                        <span class="text-blue-500 font-bold">Rp 280.000</span>
                        <button class="text-blue-500 hover:text-blue-700 transition duration-200 flex items-center">
                            <span>Lihat Detail</span>
                            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7">
                                </path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Featured Product 2 -->
            <div
                class="bg-white rounded-xl shadow-lg overflow-hidden transform transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <div class="relative">
                    <img src="/api/placeholder/400/300" class="w-full h-48 object-cover cursor-pointer"
                        alt="Classic Tiramisu">
                    <div class="absolute top-4 left-4">
                        <span class="bg-red-500 text-white px-3 py-1 rounded-full text-sm flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z">
                                </path>
                            </svg>
                            Best Seller
                        </span>
                    </div>
                </div>
                <div class="p-4">
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Classic Tiramisu</h3>
                    <p class="text-gray-600 text-sm mb-3">Dessert Italia klasik dengan lapisan coffee-soaked ladyfingers
                        dan mascarpone cheese yang lembut...</p>
                    <div class="flex justify-between items-center">
                        <span class="text-blue-500 font-bold">Rp 320.000</span>
                        <button class="text-blue-500 hover:text-blue-700 transition duration-200 flex items-center">
                            <span>Lihat Detail</span>
                            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7">
                                </path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Featured Product 3 -->
            <div
                class="bg-white rounded-xl shadow-lg overflow-hidden transform transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <div class="relative">
                    <img src="/api/placeholder/400/300" class="w-full h-48 object-cover cursor-pointer"
                        alt="Opera Cake">
                    <div class="absolute top-4 left-4">
                        <span class="bg-red-500 text-white px-3 py-1 rounded-full text-sm flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z">
                                </path>
                            </svg>
                            Best Seller
                        </span>
                    </div>
                </div>
                <div class="p-4">
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Opera Cake</h3>
                    <p class="text-gray-600 text-sm mb-3">Kue berlapis dengan almond sponge cake, coffee buttercream,
                        dan chocolate ganache...</p>
                    <div class="flex justify-between items-center">
                        <span class="text-blue-500 font-bold">Rp 350.000</span>
                        <button class="text-blue-500 hover:text-blue-700 transition duration-200 flex items-center">
                            <span>Lihat Detail</span>
                            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7">
                                </path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Products Grid -->
    <h1 class="text-4xl font-bold mb-4">Semua Menu</h1>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php
        try {
            $query = "SELECT * FROM kue WHERE 1=1";
            $params = [];

            if ($selectedCategory) {
                $query .= " AND kategori = ?";
                $params[] = $selectedCategory;
            }

            if ($selectedPrice && $selectedPrice !== 'all') {
                list($min, $max) = explode('-', $selectedPrice);
                if ($max === 'up') {
                    $query .= " AND harga >= ?";
                    $params[] = $min;
                } else {
                    $query .= " AND harga BETWEEN ? AND ?";
                    $params[] = $min;
                    $params[] = $max;
                }
            }

            if ($searchQuery) {
                $query .= " AND (nama LIKE ? OR deskripsi LIKE ?)";
                $searchParam = "%$searchQuery%";
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            $query .= " ORDER BY nama";
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($products)) {
                echo '<div class="col-span-full text-center py-8">
                        <i class="fas fa-cookie-bite text-4xl text-gray-400 mb-4"></i>
                        <p class="text-gray-500">Tidak ada produk yang ditemukan</p>
                      </div>';
            }

            foreach ($products as $product):
                ?>
                <div
                    class="bg-white rounded-lg shadow-lg overflow-hidden transform transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                    <div class="flex">
                        <div class="w-1/3 cursor-pointer"
                            onclick="openDetailView(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                            <img src="admin/uploads/<?php echo htmlspecialchars($product['gambar']); ?>"
                                class="w-full h-full object-cover" alt="<?php echo htmlspecialchars($product['nama']); ?>">
                        </div>
                        <div class="w-2/3 p-4">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="text-lg font-semibold text-gray-800 cursor-pointer"
                                    onclick="openDetailView(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                                    <?php echo htmlspecialchars($product['nama']); ?>
                                </h3>
                                <span class="bg-blue-500 text-white px-3 py-1 rounded-full text-sm">
                                    Rp <?php echo number_format($product['harga'], 0, ',', '.'); ?>
                                </span>
                            </div>
                            <p class="text-gray-600 text-sm mb-4">
                                <?php
                                echo strlen($product['deskripsi']) > 80 ?
                                    substr(htmlspecialchars($product['deskripsi']), 0, 80) . '...' :
                                    htmlspecialchars($product['deskripsi']);
                                ?>
                            </p>
                            <button onclick="openDetailView(<?php echo htmlspecialchars(json_encode($product)); ?>)"
                                class="inline-flex items-center space-x-2 text-blue-500 hover:text-blue-700 transition duration-200">
                                <span>Lihat Detail</span>
                                <i class="fas fa-eye text-sm"></i>
                            </button>
                        </div>
                    </div>
                    <div class="px-4 py-2 bg-gray-50 flex items-center space-x-2 text-sm text-gray-500">
                        <i class="fas fa-tag"></i>
                        <span><?php echo htmlspecialchars($product['kategori']); ?></span>
                    </div>
                </div>
                <?php
            endforeach;
        } catch (PDOException $e) {
            echo '<div class="text-red-500 bg-red-100 p-4 rounded-lg">Error loading products</div>';
        }
        ?>
    </div>

    <!-- Detail View Modal -->
    <div id="detailModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <!-- Modal Header -->
                <div class="flex justify-between items-center p-6 border-b">
                    <h3 class="text-2xl font-bold" id="modalTitle"></h3>
                    <button onclick="closeDetailView()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="p-6">
                    <div class="flex flex-col lg:flex-row gap-8">
                        <!-- Product Image Section -->
                        <div class="w-full lg:w-1/2">
                            <div class="relative bg-gray-100 rounded-xl overflow-hidden">
                                <img id="modalImage" class="w-full h-[400px] object-cover" src="" alt="">
                                <span id="modalBestSeller"
                                    class="absolute top-4 left-4 bg-red-500 text-white px-4 py-2 rounded-full text-sm hidden">
                                    <i class="fas fa-star mr-1"></i>Best Seller
                                </span>
                            </div>
                        </div>

                        <!-- Product Info Section -->
                        <div class="w-full lg:w-1/2">
                            <div class="flex flex-col h-full">
                                <!-- Category & Price -->
                                <div class="mb-6">
                                    <span id="modalCategory"
                                        class="inline-block bg-gray-100 text-gray-700 px-4 py-2 rounded-full text-sm mb-4"></span>
                                    <div class="text-3xl font-bold text-blue-600" id="modalPrice"></div>
                                </div>

                                <!-- Description -->
                                <div class="flex-grow">
                                    <h4 class="text-lg font-semibold mb-2">Deskripsi Produk</h4>
                                    <div class="bg-gray-50 rounded-lg p-4 mb-6">
                                        <p class="text-gray-600" id="modalDescription"></p>
                                    </div>
                                </div>

                                <!-- Order Form -->
                                <div class="mt-6 bg-gray-50 rounded-lg p-6">
                                    <h4 class="text-lg font-semibold mb-4">Pesan Sekarang</h4>
                                    <form id="orderForm" onsubmit="sendWhatsAppOrder(event)" class="space-y-4">
                                        <div class="space-y-2">
                                            <label class="block text-gray-700">Jumlah</label>
                                            <div class="flex items-center space-x-3">
                                                <button type="button" onclick="updateQuantity(-1)"
                                                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 w-8 h-8 rounded-full flex items-center justify-center focus:outline-none">
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                                <input type="number" id="quantity" name="quantity" value="1" min="1"
                                                    class="w-20 text-center border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                                <button type="button" onclick="updateQuantity(1)"
                                                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 w-8 h-8 rounded-full flex items-center justify-center focus:outline-none">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="space-y-2">
                                            <label class="block text-gray-700">Catatan (Opsional)</label>
                                            <textarea id="notes" name="notes" rows="2"
                                                placeholder="Contoh: Tolong tulis 'Selamat Ulang Tahun' di kue"
                                                class="w-full border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"></textarea>
                                        </div>

                                        <div class="pt-4">
                                            <button type="submit"
                                                class="w-full bg-green-500 hover:bg-green-600 text-white py-3 px-6 rounded-lg transition duration-200 flex items-center justify-center space-x-2">
                                                <i class="fab fa-whatsapp text-xl"></i>
                                                <span>Pesan via WhatsApp</span>
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                <!-- Back Button -->
                                <button onclick="closeDetailView()"
                                    class="mt-4 w-full bg-gray-100 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-200 transition duration-200 inline-flex items-center justify-center">
                                    <i class="fas fa-arrow-left mr-2"></i>
                                    Kembali
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let currentProduct = null;

    function applyFilters() {
        const category = document.getElementById('categoryFilter').value;
        const price = document.getElementById('priceFilter').value;
        const search = document.getElementById('searchInput').value;

        let url = 'products.php?';
        const params = new URLSearchParams();

        if (category) params.append('kategori', category);
        if (price !== 'all') params.append('harga', price);
        if (search) params.append('cari', search);

        window.location.href = url + params.toString();
    }

    // Add event listener for search on enter key
    document.getElementById('searchInput').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            applyFilters();
        }
    });

    function openDetailView(product) {
        currentProduct = product;
        document.getElementById('modalTitle').textContent = product.nama;
        document.getElementById('modalImage').src = 'admin/uploads/' + product.gambar;
        document.getElementById('modalImage').alt = product.nama;
        document.getElementById('modalCategory').textContent = product.kategori;
        document.getElementById('modalPrice').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(product.harga);
        document.getElementById('modalDescription').textContent = product.deskripsi;

        const bestSellerBadge = document.getElementById('modalBestSeller');
        if (product.is_best_seller == 1) {
            bestSellerBadge.classList.remove('hidden');
        } else {
            bestSellerBadge.classList.add('hidden');
        }

        // Reset form
        document.getElementById('orderForm').reset();
        document.getElementById('quantity').value = 1;

        document.getElementById('detailModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function updateQuantity(change) {
        const quantityInput = document.getElementById('quantity');
        const newValue = Math.max(1, parseInt(quantityInput.value) + change);
        quantityInput.value = newValue;
    }

    function sendWhatsAppOrder(event) {
        event.preventDefault();

        const quantity = document.getElementById('quantity').value;
        const notes = document.getElementById('notes').value;
        const totalPrice = currentProduct.harga * quantity;

        let message = `Halo, saya ingin memesan:\n\n`;
        message += `*${currentProduct.nama}*\n`;
        message += `Jumlah: ${quantity}\n`;
        message += `Total: Rp ${new Intl.NumberFormat('id-ID').format(totalPrice)}\n`;

        if (notes.trim()) {
            message += `\nCatatan: ${notes}\n`;
        }

        const whatsappNumber = 'your-number'; // Replace with your actual WhatsApp number
        const whatsappUrl = `https://wa.me/${whatsappNumber}?text=${encodeURIComponent(message)}`;
        window.open(whatsappUrl, '_blank');
    }

    function closeDetailView() {
        document.getElementById('detailModal').classList.add('hidden');
        document.body.style.overflow = 'auto';
        currentProduct = null;
    }

    // Close modal when clicking outside
    document.getElementById('detailModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeDetailView();
        }
    });

    // Close modal on escape key press
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeDetailView();
        }
    });
</script>

<?php include 'footer.php'; ?>