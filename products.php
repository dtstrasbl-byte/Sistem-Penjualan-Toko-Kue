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

$priceRanges = [
    'all' => 'Semua Harga',
    '0-50000' => 'Di bawah Rp 50.000',
    '50000-100000' => 'Rp 50.000 - Rp 100.000',
    '100000-200000' => 'Rp 100.000 - Rp 200.000',
    '200000-up' => 'Di atas Rp 200.000'
];
?>

<style>
    .product-card { transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
    .product-card:hover { transform: translateY(-6px); box-shadow: 0 20px 60px rgba(0,0,0,0.1); }
    .product-card img { transition: transform 0.5s ease; }
    .product-card:hover img { transform: scale(1.06); }
    .filter-select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
    }
</style>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Page Header -->
    <div class="text-center mb-10">
        <div class="inline-flex items-center gap-2 bg-blue-50 rounded-full px-4 py-1.5 mb-4">
            <i class="fas fa-birthday-cake text-blue-500 text-xs"></i>
            <span class="text-blue-600 text-sm font-semibold">Koleksi Lengkap</span>
        </div>
        <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-3">Menu Kami</h1>
        <p class="text-gray-500 max-w-lg mx-auto">Temukan berbagai pilihan kue dan pastry lezat untuk setiap momen spesial Anda</p>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-10">
        <div class="flex flex-col md:flex-row items-center gap-4">
            <div class="flex-1 w-full">
                <select id="categoryFilter" onchange="applyFilters()"
                    class="filter-select w-full bg-gray-50 border border-gray-200 text-gray-700 py-3 px-4 pr-10 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 transition-all">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category); ?>" <?php echo ($selectedCategory === $category) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex-1 w-full">
                <select id="priceFilter" onchange="applyFilters()"
                    class="filter-select w-full bg-gray-50 border border-gray-200 text-gray-700 py-3 px-4 pr-10 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 transition-all">
                    <?php foreach ($priceRanges as $value => $label): ?>
                        <option value="<?php echo $value; ?>" <?php echo ($selectedPrice === $value) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex-1 w-full">
                <div class="relative">
                    <input type="search" id="searchInput" value="<?php echo htmlspecialchars($searchQuery); ?>"
                        placeholder="Cari kue..."
                        class="w-full bg-gray-50 border border-gray-200 text-gray-700 py-3 px-4 pl-10 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 transition-all">
                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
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
                echo '<div class="col-span-full text-center py-16">
                    <div class="w-20 h-20 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-cookie-bite text-3xl text-gray-300"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-500 mb-1">Tidak ada produk ditemukan</h3>
                    <p class="text-sm text-gray-400">Coba ubah filter atau kata kunci pencarian</p>
                </div>';
            }

            foreach ($products as $product):
                $stokProd = isset($product['stok']) ? (int)$product['stok'] : 0;
        ?>
        <div class="product-card bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden <?php echo $stokProd <= 0 ? 'opacity-70' : ''; ?>">
            <div class="relative overflow-hidden cursor-pointer"
                onclick="openDetailView(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                <img src="admin/uploads/<?php echo htmlspecialchars($product['gambar']); ?>"
                    class="w-full h-52 object-cover" alt="<?php echo htmlspecialchars($product['nama']); ?>">
                <div class="absolute inset-0 bg-gradient-to-t from-black/30 via-transparent to-transparent"></div>
                <?php if ($stokProd <= 0): ?>
                <div class="absolute inset-0 bg-black/40 flex items-center justify-center">
                    <span class="bg-red-600 text-white px-4 py-1.5 rounded-full text-sm font-bold">Stok Habis</span>
                </div>
                <?php endif; ?>
                <span class="absolute bottom-3 left-3 bg-white/90 backdrop-blur-sm text-gray-700 px-3 py-1 rounded-full text-xs font-medium">
                    <i class="fas fa-tag mr-1 text-blue-500"></i><?php echo htmlspecialchars($product['kategori']); ?>
                </span>
            </div>
            <div class="p-5">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <h3 class="text-lg font-bold text-gray-900 cursor-pointer hover:text-blue-600 transition-colors"
                        onclick="openDetailView(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                        <?php echo htmlspecialchars($product['nama']); ?>
                    </h3>
                    <span class="text-lg font-extrabold text-blue-600 whitespace-nowrap">
                        Rp <?php echo number_format($product['harga'], 0, ',', '.'); ?>
                    </span>
                </div>
                <?php
                    if ($stokProd > 0 && $stokProd <= 5) {
                        echo '<span class="inline-block text-xs text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full mb-2 font-medium"><i class="fas fa-exclamation-triangle mr-1"></i>Sisa ' . $stokProd . '</span>';
                    } elseif ($stokProd > 5) {
                        echo '<span class="inline-block text-xs text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full mb-2 font-medium"><i class="fas fa-check-circle mr-1"></i>Stok: ' . $stokProd . '</span>';
                    }
                ?>
                <p class="text-gray-500 text-sm mb-4 leading-relaxed">
                    <?php
                    echo strlen($product['deskripsi']) > 80 ?
                        substr(htmlspecialchars($product['deskripsi']), 0, 80) . '...' :
                        htmlspecialchars($product['deskripsi']);
                    ?>
                </p>
                <div class="flex items-center gap-2">
                    <button onclick="openDetailView(<?php echo htmlspecialchars(json_encode($product)); ?>)"
                        class="text-blue-600 hover:text-blue-700 text-sm font-semibold transition-colors flex items-center gap-1.5">
                        <i class="fas fa-eye text-xs"></i>
                        <span>Detail</span>
                    </button>
                    <?php if ($stokProd > 0): ?>
                    <button onclick="addProductToCart(<?php echo htmlspecialchars(json_encode($product)); ?>, 1)"
                        class="btn-add-cart ml-auto">
                        <i class="fas fa-cart-plus"></i>
                        <span>+ Keranjang</span>
                    </button>
                    <?php else: ?>
                    <span class="ml-auto text-xs text-red-500 font-semibold"><i class="fas fa-ban mr-1"></i>Stok Habis</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
            endforeach;
        } catch (PDOException $e) {
            echo '<div class="col-span-full text-red-500 bg-red-50 p-6 rounded-2xl text-center">Error loading products</div>';
        }
        ?>
    </div>

    <!-- Detail View Modal -->
    <div id="detailModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden transition-opacity">
        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto shadow-2xl">
                <div class="flex justify-between items-center p-6 border-b border-gray-100">
                    <h3 class="text-2xl font-bold text-gray-900" id="modalTitle"></h3>
                    <button onclick="closeDetailView()" class="w-10 h-10 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500 transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-6">
                    <div class="flex flex-col lg:flex-row gap-8">
                        <div class="w-full lg:w-1/2">
                            <div class="relative bg-gray-100 rounded-2xl overflow-hidden">
                                <img id="modalImage" class="w-full h-[400px] object-cover" src="" alt="">
                                <span id="modalBestSeller" class="absolute top-4 left-4 bg-gradient-to-r from-red-500 to-orange-500 text-white px-4 py-2 rounded-full text-sm font-bold hidden">
                                    <i class="fas fa-star mr-1"></i>Best Seller
                                </span>
                            </div>
                        </div>
                        <div class="w-full lg:w-1/2">
                            <div class="flex flex-col h-full">
                                <div class="mb-6">
                                    <span id="modalCategory" class="inline-block bg-blue-50 text-blue-600 px-4 py-1.5 rounded-full text-sm font-medium mb-4"></span>
                                    <div class="text-3xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent mb-3" id="modalPrice"></div>
                                    <div id="modalStockBadge"></div>
                                </div>
                                <div class="flex-grow">
                                    <h4 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-2">Deskripsi Produk</h4>
                                    <div class="bg-gray-50 rounded-xl p-5 mb-6 border border-gray-100">
                                        <p class="text-gray-600 text-sm leading-relaxed" id="modalDescription"></p>
                                    </div>
                                </div>
                                <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                                    <h4 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-4">Pesan Sekarang</h4>
                                    <div id="modalOrderControls" class="space-y-4">
                                        <div>
                                            <label class="block text-gray-600 text-sm mb-2">Jumlah</label>
                                            <div class="flex items-center gap-3">
                                                <button type="button" onclick="updateQuantity(-1)"
                                                    class="w-10 h-10 bg-white border border-gray-200 rounded-xl flex items-center justify-center text-gray-600 hover:bg-gray-50 transition-colors">
                                                    <i class="fas fa-minus text-xs"></i>
                                                </button>
                                                <input type="number" id="quantity" value="1" min="1"
                                                    class="w-20 text-center border border-gray-200 rounded-xl py-2 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400">
                                                <button type="button" onclick="updateQuantity(1)"
                                                    class="w-10 h-10 bg-white border border-gray-200 rounded-xl flex items-center justify-center text-gray-600 hover:bg-gray-50 transition-colors">
                                                    <i class="fas fa-plus text-xs"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-gray-600 text-sm mb-2">Catatan (Opsional)</label>
                                            <textarea id="modalNotes" rows="2"
                                                placeholder="Contoh: Tolong tulis 'Selamat Ulang Tahun' di kue"
                                                class="w-full border border-gray-200 rounded-xl py-2.5 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 resize-none transition-all bg-white"></textarea>
                                        </div>
                                        <div class="pt-2 space-y-3">
                                            <button type="button" onclick="addModalProductToCart()"
                                                class="btn-add-cart btn-add-cart-lg">
                                                <i class="fas fa-cart-plus"></i>
                                                Tambah ke Keranjang
                                            </button>
                                            <button type="button" onclick="sendWhatsAppOrder(event)"
                                                class="w-full bg-gradient-to-r from-green-500 to-emerald-600 text-white py-3 px-6 rounded-xl font-semibold text-sm flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-green-500/25 transition-all">
                                                <i class="fab fa-whatsapp text-lg"></i>
                                                Pesan via WhatsApp
                                            </button>
                                        </div>
                                    </div>
                                    <div id="modalOutOfStock" class="hidden w-full bg-gray-200 text-gray-500 py-3 px-6 rounded-xl text-center font-semibold text-sm cursor-not-allowed">
                                        <i class="fas fa-ban mr-2"></i>Stok Habis — Tidak Bisa Dipesan
                                    </div>
                                </div>
                                <button onclick="closeDetailView()"
                                    class="mt-4 w-full bg-gray-100 text-gray-600 px-6 py-3 rounded-xl hover:bg-gray-200 transition-colors text-sm font-medium flex items-center justify-center gap-2">
                                    <i class="fas fa-arrow-left text-xs"></i>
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

    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') applyFilters();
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
        bestSellerBadge.classList.toggle('hidden', product.is_best_seller != 1);

        const stok = product.stok !== undefined ? parseInt(product.stok, 10) : 0;
        const stockBadgeEl = document.getElementById('modalStockBadge');
        const orderControlsEl = document.getElementById('modalOrderControls');
        const outOfStockEl = document.getElementById('modalOutOfStock');
        const qtyInput = document.getElementById('quantity');
        const notesInput = document.getElementById('modalNotes');

        if (notesInput) notesInput.value = '';
        qtyInput.value = 1;
        qtyInput.max = stok > 0 ? stok : 1;

        if (stok <= 0) {
            stockBadgeEl.innerHTML = '<span class="inline-flex items-center gap-1 text-sm text-red-600 bg-red-50 px-3 py-1.5 rounded-full font-semibold"><i class="fas fa-times-circle text-xs"></i>Stok Habis</span>';
            orderControlsEl.classList.add('hidden');
            outOfStockEl.classList.remove('hidden');
        } else {
            if (stok <= 5) {
                stockBadgeEl.innerHTML = `<span class="inline-flex items-center gap-1 text-sm text-amber-600 bg-amber-50 px-3 py-1.5 rounded-full font-semibold"><i class="fas fa-exclamation-triangle text-xs"></i>Sisa ${stok} item</span>`;
            } else {
                stockBadgeEl.innerHTML = `<span class="inline-flex items-center gap-1 text-sm text-emerald-600 bg-emerald-50 px-3 py-1.5 rounded-full font-semibold"><i class="fas fa-check-circle text-xs"></i>Tersedia: ${stok} item</span>`;
            }
            orderControlsEl.classList.remove('hidden');
            outOfStockEl.classList.add('hidden');
        }

        document.getElementById('detailModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function updateQuantity(change) {
        const qi = document.getElementById('quantity');
        const maxStok = currentProduct && currentProduct.stok !== undefined ? Math.max(1, parseInt(currentProduct.stok, 10)) : Infinity;
        const nextVal = Math.max(1, (parseInt(qi.value, 10) || 1) + change);
        qi.value = Math.min(maxStok, nextVal);
    }

    function addModalProductToCart() {
        if (!currentProduct || (parseInt(currentProduct.stok, 10) || 0) <= 0) return;
        const qty = parseInt(document.getElementById('quantity').value, 10) || 1;
        const note = (document.getElementById('modalNotes')?.value || '').trim();
        addProductToCart(currentProduct, qty, note);
        closeDetailView();
    }

    const storeWhatsApp = <?php echo json_encode(getStoreWhatsApp($db)); ?>;

    function sendWhatsAppOrder(event) {
        event.preventDefault();
        if (!currentProduct || (parseInt(currentProduct.stok, 10) || 0) <= 0) return;
        if (!storeWhatsApp) {
            alert('Nomor WhatsApp toko belum diatur oleh admin.');
            return;
        }
        const quantity = parseInt(document.getElementById('quantity').value, 10) || 1;
        const notes = (document.getElementById('modalNotes')?.value || '').trim();
        const totalPrice = currentProduct.harga * quantity;
        let message = `Halo, saya ingin memesan:\n\n*${currentProduct.nama}*\nJumlah: ${quantity}\nTotal: Rp ${new Intl.NumberFormat('id-ID').format(totalPrice)}\n`;
        if (notes) message += `\nCatatan: ${notes}\n`;
        window.open(`https://wa.me/${storeWhatsApp}?text=${encodeURIComponent(message)}`, '_blank');
    }

    function closeDetailView() {
        document.getElementById('detailModal').classList.add('hidden');
        document.body.style.overflow = 'auto';
        currentProduct = null;
    }

    document.getElementById('detailModal').addEventListener('click', function(e) { if (e.target === this) closeDetailView(); });
    document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeDetailView(); });
</script>

<?php include 'cart-widget.php'; ?>
<?php include 'footer.php'; ?>