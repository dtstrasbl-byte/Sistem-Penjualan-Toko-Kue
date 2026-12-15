<?php
require_once 'admin/config.php';
include 'header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $query = "SELECT * FROM kue WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) { throw new Exception("Produk tidak ditemukan"); }

    $queryRelated = "SELECT * FROM kue WHERE kategori = ? AND id != ? ORDER BY RAND() LIMIT 3";
    $stmtRelated = $db->prepare($queryRelated);
    $stmtRelated->execute([$product['kategori'], $id]);
    $relatedProducts = $stmtRelated->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    echo '<div class="max-w-7xl mx-auto px-4 py-12"><div class="bg-red-50 text-red-600 p-6 rounded-2xl text-center"><i class="fas fa-exclamation-circle mr-2"></i>' . htmlspecialchars($e->getMessage()) . '</div></div>';
    include 'footer.php';
    exit;
}

$stokDetail = isset($product['stok']) ? (int)$product['stok'] : 0;
$storeWhatsApp = getStoreWhatsApp($db);
?>

<style>
    .product-card { transition: all 0.4s ease; }
    .product-card:hover { transform: translateY(-6px); box-shadow: 0 16px 48px rgba(0,0,0,0.1); }
    .product-card img { transition: transform 0.5s ease; }
    .product-card:hover img { transform: scale(1.05); }
</style>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-sm text-gray-400 mb-8">
        <a href="index.php" class="text-gray-500 hover:text-blue-600 transition-colors"><i class="fas fa-home"></i></a>
        <i class="fas fa-chevron-right text-[10px]"></i>
        <a href="products.php" class="text-gray-500 hover:text-blue-600 transition-colors">Produk</a>
        <i class="fas fa-chevron-right text-[10px]"></i>
        <a href="products.php?kategori=<?php echo urlencode($product['kategori']); ?>" class="text-gray-500 hover:text-blue-600 transition-colors">
            <?php echo htmlspecialchars($product['kategori']); ?>
        </a>
        <i class="fas fa-chevron-right text-[10px]"></i>
        <span class="text-gray-700 font-medium"><?php echo htmlspecialchars($product['nama']); ?></span>
    </nav>

    <!-- Product Detail Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="flex flex-col lg:flex-row">
            <!-- Image -->
            <div class="w-full lg:w-1/2">
                <div class="relative">
                    <img src="admin/uploads/<?php echo htmlspecialchars($product['gambar']); ?>"
                        class="w-full h-[350px] md:h-[500px] object-cover"
                        alt="<?php echo htmlspecialchars($product['nama']); ?>">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/10 via-transparent to-transparent"></div>
                </div>
            </div>

            <!-- Info -->
            <div class="w-full lg:w-1/2 p-6 md:p-8 lg:p-10">
                <div class="flex flex-col h-full">
                    <div class="mb-6">
                        <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-600 px-3 py-1.5 rounded-full text-xs font-semibold mb-4">
                            <i class="fas fa-tag text-[10px]"></i><?php echo htmlspecialchars($product['kategori']); ?>
                        </span>
                        <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900 mb-3"><?php echo htmlspecialchars($product['nama']); ?></h1>
                        <div class="text-3xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent mb-3">
                            Rp <?php echo number_format($product['harga'], 0, ',', '.'); ?>
                        </div>
                        <?php
                            if ($stokDetail <= 0) {
                                echo '<span class="inline-flex items-center gap-1 text-sm text-red-600 bg-red-50 px-3 py-1.5 rounded-full font-semibold"><i class="fas fa-times-circle text-xs"></i>Stok Habis</span>';
                            } elseif ($stokDetail <= 5) {
                                echo '<span class="inline-flex items-center gap-1 text-sm text-amber-600 bg-amber-50 px-3 py-1.5 rounded-full font-semibold"><i class="fas fa-exclamation-triangle text-xs"></i>Sisa ' . $stokDetail . ' item</span>';
                            } else {
                                echo '<span class="inline-flex items-center gap-1 text-sm text-emerald-600 bg-emerald-50 px-3 py-1.5 rounded-full font-semibold"><i class="fas fa-check-circle text-xs"></i>Tersedia: ' . $stokDetail . ' item</span>';
                            }
                        ?>
                    </div>

                    <div class="flex-grow">
                        <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-2">Deskripsi Produk</h4>
                        <div class="bg-gray-50 rounded-xl p-5 mb-6 border border-gray-100">
                            <p class="text-gray-600 text-sm leading-relaxed"><?php echo nl2br(htmlspecialchars($product['deskripsi'])); ?></p>
                        </div>
                    </div>

                    <!-- Order Form -->
                    <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                        <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-4">Pesan Sekarang</h4>
                        <form id="orderForm" onsubmit="sendWhatsAppOrder(event)" class="space-y-4">
                            <div>
                                <label class="block text-gray-600 text-sm mb-2">Jumlah</label>
                                <div class="flex items-center gap-3">
                                    <button type="button" onclick="updateQuantity(-1)"
                                        class="w-10 h-10 bg-white border border-gray-200 rounded-xl flex items-center justify-center text-gray-600 hover:bg-gray-50 transition-colors">
                                        <i class="fas fa-minus text-xs"></i>
                                    </button>
                                    <input type="number" id="quantity" name="quantity" value="1" min="1"
                                        class="w-20 text-center border border-gray-200 rounded-xl py-2 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400">
                                    <button type="button" onclick="updateQuantity(1)"
                                        class="w-10 h-10 bg-white border border-gray-200 rounded-xl flex items-center justify-center text-gray-600 hover:bg-gray-50 transition-colors">
                                        <i class="fas fa-plus text-xs"></i>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="block text-gray-600 text-sm mb-2">Catatan (Opsional)</label>
                                <textarea id="notes" name="notes" rows="2"
                                    placeholder="Contoh: Tolong tulis 'Selamat Ulang Tahun' di kue"
                                    class="w-full border border-gray-200 rounded-xl py-2.5 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 resize-none transition-all"></textarea>
                            </div>

                            <div class="pt-2 space-y-3">
                                <?php if ($stokDetail > 0): ?>
                                <button type="button" onclick="addDetailProductToCart()"
                                    class="btn-add-cart btn-add-cart-lg">
                                    <i class="fas fa-cart-plus"></i>
                                    Tambah ke Keranjang
                                </button>
                                <button type="submit"
                                    class="w-full bg-gradient-to-r from-green-500 to-emerald-600 text-white py-3 px-6 rounded-xl font-semibold text-sm flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-green-500/25 transition-all">
                                    <i class="fab fa-whatsapp text-lg"></i>
                                    Pesan via WhatsApp
                                </button>
                                <?php else: ?>
                                <div class="w-full bg-gray-200 text-gray-500 py-3 px-6 rounded-xl text-center font-semibold text-sm cursor-not-allowed">
                                    <i class="fas fa-ban mr-2"></i>Stok Habis — Tidak Bisa Dipesan
                                </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <a href="products.php"
                       class="mt-4 w-full bg-gray-100 text-gray-600 px-6 py-3 rounded-xl hover:bg-gray-200 transition-colors text-sm font-medium flex items-center justify-center gap-2">
                        <i class="fas fa-arrow-left text-xs"></i>
                        Kembali ke Daftar Produk
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
    <div class="mt-14">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-1.5 h-8 bg-gradient-to-b from-blue-500 to-indigo-600 rounded-full"></div>
            <h2 class="text-2xl font-bold text-gray-900">Produk Terkait</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
            <?php foreach ($relatedProducts as $related):
                $relStok = isset($related['stok']) ? (int)$related['stok'] : 0;
            ?>
            <div class="product-card bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="relative overflow-hidden">
                    <img src="admin/uploads/<?php echo htmlspecialchars($related['gambar']); ?>"
                        class="w-full h-48 object-cover"
                        alt="<?php echo htmlspecialchars($related['nama']); ?>">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-transparent"></div>
                    <span class="absolute bottom-3 left-3 bg-white/90 backdrop-blur-sm text-gray-700 px-3 py-1 rounded-full text-xs font-medium">
                        <i class="fas fa-tag mr-1 text-blue-500"></i><?php echo htmlspecialchars($related['kategori']); ?>
                    </span>
                </div>
                <div class="p-5">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <h3 class="font-bold text-gray-900"><?php echo htmlspecialchars($related['nama']); ?></h3>
                        <span class="font-extrabold text-blue-600 whitespace-nowrap text-sm">
                            Rp <?php echo number_format($related['harga'], 0, ',', '.'); ?>
                        </span>
                    </div>
                    <p class="text-gray-500 text-sm mb-4">
                        <?php echo strlen($related['deskripsi']) > 80 ? substr(htmlspecialchars($related['deskripsi']), 0, 80) . '...' : htmlspecialchars($related['deskripsi']); ?>
                    </p>
                    <div class="flex items-center gap-2">
                        <a href="detail.php?id=<?php echo $related['id']; ?>"
                           class="text-blue-600 hover:text-blue-700 text-sm font-semibold flex items-center gap-1.5 transition-colors">
                            <i class="fas fa-eye text-xs"></i>Detail
                        </a>
                        <?php if ($relStok > 0): ?>
                        <button onclick="addProductToCart(<?php echo htmlspecialchars(json_encode($related)); ?>, 1)"
                            class="btn-add-cart ml-auto">
                            <i class="fas fa-cart-plus"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
    const detailProduct = <?php echo json_encode($product); ?>;
    const storeWhatsApp = <?php echo json_encode($storeWhatsApp); ?>;

    function updateQuantity(change) {
        const qi = document.getElementById('quantity');
        qi.value = Math.max(1, parseInt(qi.value) + change);
    }

    function addDetailProductToCart() {
        const qty = parseInt(document.getElementById('quantity').value) || 1;
        const notesInput = document.getElementById('notes');
        const note = notesInput ? notesInput.value.trim() : '';
        addProductToCart(detailProduct, qty, note);
        if (notesInput && note !== '') {
            notesInput.value = '';
        }
    }

    function sendWhatsAppOrder(event) {
        event.preventDefault();
        if (!storeWhatsApp) {
            alert('Nomor WhatsApp toko belum diatur oleh admin.');
            return;
        }
        const quantity = document.getElementById('quantity').value;
        const notes = document.getElementById('notes').value;
        const totalPrice = detailProduct.harga * quantity;
        let message = `Halo, saya ingin memesan:\n\n*${detailProduct.nama}*\nJumlah: ${quantity}\nTotal: Rp ${new Intl.NumberFormat('id-ID').format(totalPrice)}\n`;
        if (notes.trim()) message += `\nCatatan: ${notes}\n`;
        window.open(`https://wa.me/${storeWhatsApp}?text=${encodeURIComponent(message)}`, '_blank');
    }
</script>

<?php include 'cart-widget.php'; ?>
<?php include 'footer.php'; ?>