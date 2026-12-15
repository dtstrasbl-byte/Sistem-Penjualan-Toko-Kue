<?php
require_once 'admin/config.php';
include 'header.php';
?>

<style>
    .product-card { transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
    .product-card:hover { transform: translateY(-8px); box-shadow: 0 20px 60px rgba(0,0,0,0.12); }
    .product-card img { transition: transform 0.5s ease; }
    .product-card:hover img { transform: scale(1.08); }
    .feature-card { transition: all 0.3s ease; }
    .feature-card:hover { transform: translateY(-6px); box-shadow: 0 16px 48px rgba(0,0,0,0.1); }
    .promo-card { transition: all 0.3s ease; }
    .promo-card:hover { transform: translateY(-4px); box-shadow: 0 20px 60px rgba(0,0,0,0.15); }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    .animate-fade-up { animation: fadeUp 0.6s ease-out forwards; }
    .animate-delay-1 { animation-delay: 0.15s; opacity: 0; }
    .animate-delay-2 { animation-delay: 0.3s; opacity: 0; }
    .animate-delay-3 { animation-delay: 0.45s; opacity: 0; }

    /* Canvas hero scroll styling */
    #hero-scroll-container {
        position: relative;
        width: 100%;
        background-color: #020617;
    }
    #hero-canvas {
        will-change: transform;
        touch-action: pan-y;
    }
</style>

<!-- Interactive Scroll Hero Section (300 Frames Storefront Walkthrough) -->
<div id="hero-scroll-container" class="relative w-full" style="height: 380vh;">
    <!-- Sticky Fullscreen Viewport -->
    <div class="sticky top-0 h-screen w-full overflow-hidden bg-slate-950 select-none">
        <!-- Canvas for 300 Frames Sequence -->
        <canvas id="hero-canvas" class="absolute inset-0 w-full h-full block"></canvas>

        <!-- Vignette & Lighting Overlays -->
        <div class="absolute inset-0 pointer-events-none bg-gradient-to-b from-slate-950/80 via-slate-950/20 to-slate-950/90"></div>
        <div class="absolute inset-x-0 bottom-0 h-36 pointer-events-none bg-gradient-to-t from-gray-50 via-gray-50/70 to-transparent"></div>

        <!-- Progress Loading Indicator (disappears once loaded) -->
        <div id="hero-load-progress" class="absolute top-0 left-0 w-full h-1 bg-white/10 z-30 transition-opacity duration-300">
            <div id="hero-progress-fill" class="h-full bg-gradient-to-r from-blue-500 via-indigo-500 to-amber-400 w-0 transition-all duration-150"></div>
        </div>

        <!-- Stage 1 Overlay: Welcome & Search Bar (Visible at start: 0% -> 22%) -->
        <div id="hero-stage-1" class="absolute inset-0 z-20 flex flex-col items-center justify-center px-4 transition-all duration-300">
            <div class="max-w-3xl w-full text-center">
                <div class="inline-flex items-center gap-2 bg-white/15 backdrop-blur-md border border-white/20 rounded-full px-5 py-2 mb-6 shadow-xl">
                    <i class="fas fa-fire text-amber-400 text-sm animate-pulse"></i>
                    <span class="text-white/95 text-xs sm:text-sm font-semibold tracking-wide">Fresh from Oven Setiap Hari</span>
                </div>
                <h1 class="text-4xl sm:text-5xl md:text-6xl font-black text-white mb-5 tracking-tight leading-tight drop-shadow-xl">
                    Selamat Datang di<br>
                    <span class="bg-gradient-to-r from-amber-300 via-orange-300 to-amber-400 bg-clip-text text-transparent">Idew Bakery</span>
                </h1>
                

                <!-- Scroll Prompt Hint -->
                <div class="inline-flex flex-col items-center gap-2 text-white/80 animate-bounce cursor-pointer" onclick="document.getElementById('produk-terlaris').scrollIntoView({behavior: 'smooth'})">
                    <span class="text-xs uppercase tracking-widest font-semibold">Gulir untuk Masuk ke Toko</span>
                    <i class="fas fa-chevron-down text-sm"></i>
                </div>
            </div>
        </div>

        <!-- Stage 2 Overlay: Entering the Bakery (Visible while scrolling middle: 25% -> 65%) -->
        <div id="hero-stage-2" class="absolute inset-0 z-20 flex items-center justify-center px-4 pointer-events-none opacity-0 transition-all duration-300">
            <div class="max-w-2xl text-center">
                <div class="inline-flex items-center gap-2 bg-blue-600/30 backdrop-blur-md border border-blue-400/30 rounded-full px-4 py-1.5 mb-4 text-blue-200 text-xs font-semibold">
                    <i class="fas fa-door-open text-blue-400"></i> Pintu Terbuka untuk Anda
                </div>
                <h2 class="text-3xl sm:text-4xl md:text-5xl font-extrabold text-white mb-4 drop-shadow-md">
                    Melangkah Masuk ke Dunia Kelezatan
                </h2>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <span class="bg-black/40 backdrop-blur-md border border-white/15 text-white/90 px-4 py-1.5 rounded-full text-xs font-medium">
                        <i class="fas fa-check-circle text-emerald-400 mr-1.5"></i>100% Bahan Alami
                    </span>
                    <span class="bg-black/40 backdrop-blur-md border border-white/15 text-white/90 px-4 py-1.5 rounded-full text-xs font-medium">
                        <i class="fas fa-heart text-rose-400 mr-1.5"></i>Dipanggang Penuh Cinta
                    </span>
                    <span class="bg-black/40 backdrop-blur-md border border-white/15 text-white/90 px-4 py-1.5 rounded-full text-xs font-medium">
                        <i class="fas fa-award text-amber-400 mr-1.5"></i>Kualitas Premium
                    </span>
                </div>
            </div>
        </div>

        <!-- Stage 3 Overlay: Front Counter & Explore Products Prompt (Visible at end: 70% -> 100%) -->
        <div id="hero-stage-3" class="absolute inset-0 z-20 flex items-center justify-center px-4 pointer-events-none opacity-0 transition-all duration-300">
            <div class="max-w-2xl text-center bg-slate-900/70 backdrop-blur-md border border-white/15 p-8 md:p-10 rounded-3xl shadow-2xl">
                <div class="w-12 h-12 mx-auto mb-4 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center text-white shadow-lg shadow-amber-500/30">
                    <i class="fas fa-bread-slice text-xl"></i>
                </div>
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-white mb-3">
                    Kue & Roti Segar Menanti Anda
                </h2>
                <p class="text-slate-300 text-sm sm:text-base mb-6 max-w-md mx-auto">
                    Silakan lihat aneka pilihan kue favorit pelanggan kami di bawah ini dan pesan sekarang!
                </p>
                <a href="#produk-terlaris"
                    class="inline-flex items-center gap-2.5 bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 hover:from-blue-700 hover:to-indigo-800 text-white px-8 py-3.5 rounded-xl font-bold text-sm shadow-xl shadow-blue-600/30 hover:scale-105 transition-all pointer-events-auto">
                    <span>Lihat Produk Terlaris</span>
                    <i class="fas fa-arrow-down text-xs animate-bounce"></i>
                </a>
            </div>
        </div>

        <!-- Skip to Products Button (Fixed at bottom right of hero) -->
        <a id="hero-skip-btn" href="#produk-terlaris"
            class="absolute bottom-6 right-6 z-30 inline-flex items-center gap-2 bg-black/50 hover:bg-black/75 backdrop-blur-md text-white/90 hover:text-white border border-white/20 px-4 py-2 rounded-full text-xs font-semibold transition-all shadow-lg hover:shadow-xl">
            <span>Langsung ke Produk</span>
            <i class="fas fa-chevron-down text-[10px]"></i>
        </a>
    </div>
</div>

<div id="produk-terlaris" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Page Title -->
    <div class="pt-12 pb-8">
        <?php if (isset($_GET['kategori'])): ?>
            <h2 class="text-3xl font-bold">
                <i class="fas fa-folder text-blue-500 mr-2"></i>Kategori: <?php echo htmlspecialchars($_GET['kategori']); ?>
            </h2>
        <?php elseif (isset($_GET['cari'])): ?>
            <h2 class="text-3xl font-bold">
                <i class="fas fa-search text-blue-500 mr-2"></i>Hasil: <?php echo htmlspecialchars($_GET['cari']); ?>
            </h2>
        <?php else: ?>
            <div class="flex items-center gap-3 mb-2">
                <div class="w-1.5 h-8 bg-gradient-to-b from-blue-500 to-indigo-600 rounded-full"></div>
                <h2 class="text-3xl font-bold text-gray-900">Produk Terlaris</h2>
            </div>
            <p class="text-gray-500 ml-5">Kue-kue favorit pelanggan kami</p>
        <?php endif; ?>
    </div>

    <!-- Products Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 pb-12">
        <?php
        try {
            $query = "SELECT * FROM kue ORDER BY RAND() LIMIT 3";
            $stmt = $db->prepare($query);
            $stmt->execute();

            $idx = 0;
            while ($kue = $stmt->fetch(PDO::FETCH_ASSOC)):
                $idx++;
        ?>
        <div class="product-card bg-white rounded-2xl shadow-md overflow-hidden animate-fade-up animate-delay-<?php echo $idx; ?>">
            <div class="relative overflow-hidden">
                <img src="admin/uploads/<?php echo htmlspecialchars($kue['gambar']); ?>"
                    class="w-full h-56 object-cover" alt="<?php echo htmlspecialchars($kue['nama']); ?>">
                <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent"></div>
                <span class="absolute top-4 right-4 bg-gradient-to-r from-red-500 to-orange-500 text-white px-3 py-1.5 rounded-full text-xs font-bold shadow-lg">
                    <i class="fas fa-fire mr-1"></i>Terlaris
                </span>
                <span class="absolute bottom-4 left-4 bg-white/90 backdrop-blur-sm text-gray-700 px-3 py-1 rounded-full text-xs font-medium">
                    <i class="fas fa-tag mr-1 text-blue-500"></i><?php echo htmlspecialchars($kue['kategori']); ?>
                </span>
            </div>
            <div class="p-6">
                <h3 class="text-xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($kue['nama']); ?></h3>
                <p class="text-gray-500 text-sm mb-4 leading-relaxed">
                    <?php
                    $deskripsi = htmlspecialchars($kue['deskripsi']);
                    echo strlen($deskripsi) > 100 ? substr($deskripsi, 0, 100) . "..." : $deskripsi;
                    ?>
                </p>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-2xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                        Rp <?php echo number_format($kue['harga'], 0, ',', '.'); ?>
                    </span>
                    <?php
                        $stokHome = isset($kue['stok']) ? (int)$kue['stok'] : 0;
                        if ($stokHome <= 0) {
                            echo '<span class="text-xs text-red-600 bg-red-50 px-2.5 py-1 rounded-full font-semibold"><i class="fas fa-times-circle mr-1"></i>Habis</span>';
                        } elseif ($stokHome <= 5) {
                            echo '<span class="text-xs text-amber-600 bg-amber-50 px-2.5 py-1 rounded-full font-semibold"><i class="fas fa-exclamation-triangle mr-1"></i>Sisa ' . $stokHome . '</span>';
                        } else {
                            echo '<span class="text-xs text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full font-semibold"><i class="fas fa-check-circle mr-1"></i>Stok: ' . $stokHome . '</span>';
                        }
                    ?>
                </div>
                <div class="flex gap-3">
                    <a href="detail.php?id=<?php echo $kue['id']; ?>"
                        class="flex-1 text-center bg-gradient-to-r from-blue-600 to-indigo-600 text-white py-3 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-blue-500/25 transition-all">
                        <i class="fas fa-eye mr-2"></i>Lihat Detail
                    </a>
                    <?php if ($stokHome > 0): ?>
                    <button onclick="addProductToCart(<?php echo htmlspecialchars(json_encode($kue)); ?>, 1)"
                        class="btn-add-cart w-12 h-12 flex items-center justify-center rounded-xl">
                        <i class="fas fa-cart-plus"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
            endwhile;
        } catch (PDOException $e) {
            echo '<div class="col-span-full bg-red-50 text-red-600 p-6 rounded-2xl text-center">
                <i class="fas fa-exclamation-circle mr-2"></i>' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
    </div>

    <!-- Why Choose Us Section -->
    <section class="py-16">
        <div class="text-center mb-12">
            <div class="inline-flex items-center gap-2 bg-blue-50 rounded-full px-4 py-1.5 mb-4">
                <i class="fas fa-star text-blue-500 text-xs"></i>
                <span class="text-blue-600 text-sm font-semibold">Keunggulan Kami</span>
            </div>
            <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-3">Mengapa Memilih Kami?</h2>
            <p class="text-gray-500 max-w-2xl mx-auto">Komitmen kami untuk memberikan produk berkualitas dan layanan terbaik</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="feature-card bg-white p-7 rounded-2xl shadow-sm border border-gray-100">
                <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl flex items-center justify-center mb-5 shadow-lg shadow-blue-500/25">
                    <i class="fas fa-medal text-white text-xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Kualitas Terbaik</h3>
                <p class="text-gray-500 text-sm leading-relaxed">Bahan-bahan premium dan resep teruji untuk cita rasa terbaik.</p>
            </div>
            <div class="feature-card bg-white p-7 rounded-2xl shadow-sm border border-gray-100">
                <div class="w-14 h-14 bg-gradient-to-br from-orange-500 to-red-500 rounded-2xl flex items-center justify-center mb-5 shadow-lg shadow-orange-500/25">
                    <i class="fas fa-fire text-white text-xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Fresh from Oven</h3>
                <p class="text-gray-500 text-sm leading-relaxed">Kue dibuat fresh setiap hari untuk kesegaran terjamin.</p>
            </div>
            <div class="feature-card bg-white p-7 rounded-2xl shadow-sm border border-gray-100">
                <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-2xl flex items-center justify-center mb-5 shadow-lg shadow-emerald-500/25">
                    <i class="fas fa-truck-fast text-white text-xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Pengiriman Cepat</h3>
                <p class="text-gray-500 text-sm leading-relaxed">Layanan pengiriman cepat dan aman ke lokasi Anda.</p>
            </div>
            <div class="feature-card bg-white p-7 rounded-2xl shadow-sm border border-gray-100">
                <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-indigo-500 rounded-2xl flex items-center justify-center mb-5 shadow-lg shadow-purple-500/25">
                    <i class="fas fa-wand-magic-sparkles text-white text-xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Custom Order</h3>
                <p class="text-gray-500 text-sm leading-relaxed">Pesanan khusus sesuai keinginan untuk acara spesial Anda.</p>
            </div>
        </div>
    </section>

    <!-- Promo Banner Section -->
    <section class="pb-16">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="promo-card relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 p-8 min-h-[220px]">
                <div class="absolute top-0 right-0 -mt-6 -mr-6 opacity-10">
                    <i class="fas fa-gift text-white text-[160px]"></i>
                </div>
                <div class="relative z-10">
                    <span class="inline-flex items-center gap-1.5 bg-white/15 backdrop-blur-sm rounded-full px-4 py-1.5 text-white/90 text-xs font-semibold mb-4">
                        <i class="fas fa-tag"></i>Promo Spesial
                    </span>
                    <h3 class="text-3xl font-extrabold text-white mb-3">Diskon 25%</h3>
                    <p class="text-blue-100 mb-6 text-sm">Untuk pembelian kue ulang tahun. Berlaku sampai akhir bulan!</p>
                    <a href="products.php" class="inline-flex items-center gap-2 bg-white text-blue-700 px-5 py-2.5 rounded-xl font-semibold text-sm hover:bg-blue-50 transition-all shadow-lg">
                        <span>Pesan Sekarang</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>

            <div class="promo-card relative overflow-hidden rounded-2xl bg-gradient-to-br from-orange-500 via-rose-500 to-pink-600 p-8 min-h-[220px]">
                <div class="absolute top-0 right-0 -mt-6 -mr-6 opacity-10">
                    <i class="fas fa-cake-candles text-white text-[160px]"></i>
                </div>
                <div class="relative z-10">
                    <span class="inline-flex items-center gap-1.5 bg-white/15 backdrop-blur-sm rounded-full px-4 py-1.5 text-white/90 text-xs font-semibold mb-4">
                        <i class="fas fa-fire"></i>Penawaran Terbatas
                    </span>
                    <h3 class="text-3xl font-extrabold text-white mb-3">Beli 3 Gratis 1</h3>
                    <p class="text-orange-100 mb-6 text-sm">Khusus untuk pembelian kue kering. Hanya berlaku hari ini!</p>
                    <a href="products.php" class="inline-flex items-center gap-2 bg-white text-orange-600 px-5 py-2.5 rounded-xl font-semibold text-sm hover:bg-orange-50 transition-all shadow-lg">
                        <span>Klaim Sekarang</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Testimonial Section -->
<?php
try {
    $stmtTesti = $db->query("SELECT * FROM testimoni WHERE status = 'approved' ORDER BY created_at DESC LIMIT 3");
    $homeTesti = $stmtTesti->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $homeTesti = [];
}
?>
<?php if (!empty($homeTesti)): ?>
<section class="py-16 bg-gradient-to-b from-gray-50 to-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <div class="inline-flex items-center gap-2 bg-amber-50 rounded-full px-4 py-1.5 mb-4">
                <i class="fas fa-quote-left text-amber-500 text-xs"></i>
                <span class="text-amber-600 text-sm font-semibold">Testimoni</span>
            </div>
            <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-3">Apa Kata Pelanggan Kami</h2>
            <p class="text-gray-500">Testimoni dari pelanggan setia kami</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($homeTesti as $ht): ?>
            <div class="bg-white p-7 rounded-2xl shadow-sm border border-gray-100 hover:shadow-lg hover:-translate-y-1 transition-all duration-300 relative">
                <div class="absolute top-4 right-6 text-6xl text-blue-50 font-serif leading-none">&ldquo;</div>
                <div class="flex gap-1 mb-4">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <i class="fas fa-star text-sm <?php echo $s <= $ht['rating'] ? 'text-amber-400' : 'text-gray-200'; ?>"></i>
                    <?php endfor; ?>
                </div>
                <p class="text-gray-600 text-sm mb-6 leading-relaxed relative z-10">
                    <?php echo htmlspecialchars(strlen($ht['pesan']) > 150 ? substr($ht['pesan'], 0, 150) . '...' : $ht['pesan']); ?>
                </p>
                <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white font-bold text-sm shadow-lg shadow-blue-500/25">
                        <?php echo strtoupper(substr($ht['nama'], 0, 1)); ?>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-800 text-sm"><?php echo htmlspecialchars($ht['nama']); ?></p>
                        <p class="text-xs text-gray-400"><?php echo date('d M Y', strtotime($ht['created_at'])); ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-10">
            <a href="testimoni.php" class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-7 py-3 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-blue-500/25 transition-all">
                Lihat Semua Testimoni
                <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<script src="js/hero-scroll.js"></script>
<?php include 'cart-widget.php'; ?>
<?php include 'footer.php'; ?>