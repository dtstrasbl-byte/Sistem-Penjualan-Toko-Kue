<?php
require_once 'admin/config.php';
include 'header.php';
?>

<style>
    .value-card { transition: all 0.3s ease; }
    .value-card:hover { transform: translateY(-6px); box-shadow: 0 16px 48px rgba(0,0,0,0.1); }
</style>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Hero Section -->
    <div class="text-center mb-14">
        <div class="inline-flex items-center gap-2 bg-blue-50 rounded-full px-4 py-1.5 mb-4">
            <i class="fas fa-heart text-blue-500 text-xs"></i>
            <span class="text-blue-600 text-sm font-semibold">Sejak 2010</span>
        </div>
        <h1 class="text-3xl md:text-5xl font-extrabold text-gray-900 mb-4">Tentang Kami</h1>
        <p class="text-lg text-gray-500 max-w-2xl mx-auto leading-relaxed">Selamat datang di IDEW BAKERY, tempat di mana tradisi dan inovasi berpadu dalam setiap gigitan.</p>
    </div>

    <!-- Story Section -->
    <div class="grid md:grid-cols-2 gap-10 mb-20 items-center">
        <div class="space-y-5">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-1.5 h-8 bg-gradient-to-b from-blue-500 to-indigo-600 rounded-full"></div>
                <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900">Cerita Kami</h2>
            </div>
            <p class="text-gray-500 leading-relaxed">
                Didirikan pada tahun 2010, IDEW BAKERY berawal dari dapur kecil dengan impian besar untuk membawa kebahagiaan melalui kue-kue berkualitas. Setelah lebih dari satu dekade, kami terus berkomitmen untuk menghadirkan cita rasa autentik dengan sentuhan modern.
            </p>
            <p class="text-gray-500 leading-relaxed">
                Setiap produk kami dibuat dengan bahan-bahan pilihan terbaik dan dipanggang fresh setiap hari untuk menjamin kualitas dan kelezatan yang tak tertandingi.
            </p>
            <div class="flex items-center gap-6 pt-4">
                <div class="text-center">
                    <div class="text-3xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">15+</div>
                    <div class="text-xs text-gray-400 font-medium uppercase tracking-wider mt-1">Tahun</div>
                </div>
                <div class="w-px h-10 bg-gray-200"></div>
                <div class="text-center">
                    <div class="text-3xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">50+</div>
                    <div class="text-xs text-gray-400 font-medium uppercase tracking-wider mt-1">Menu</div>
                </div>
                <div class="w-px h-10 bg-gray-200"></div>
                <div class="text-center">
                    <div class="text-3xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">10K+</div>
                    <div class="text-xs text-gray-400 font-medium uppercase tracking-wider mt-1">Pelanggan</div>
                </div>
            </div>
        </div>
        <div class="relative">
            <div class="rounded-2xl overflow-hidden shadow-xl">
                <img src="./img/idew_bakery.png" alt="Toko Kue Store" class="w-full h-80 object-cover">
            </div>
            <div class="absolute -bottom-4 -right-4 w-24 h-24 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl -z-10"></div>
            <div class="absolute -top-4 -left-4 w-16 h-16 bg-gradient-to-br from-amber-400 to-orange-500 rounded-xl -z-10 opacity-60"></div>
        </div>
    </div>

    <!-- Values Section -->
    <div class="mb-20">
        <div class="text-center mb-10">
            <div class="inline-flex items-center gap-2 bg-amber-50 rounded-full px-4 py-1.5 mb-4">
                <i class="fas fa-star text-amber-500 text-xs"></i>
                <span class="text-amber-600 text-sm font-semibold">Nilai Kami</span>
            </div>
            <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900">Yang Membuat Kami Istimewa</h2>
        </div>
        <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-6">
            <div class="value-card bg-white p-7 rounded-2xl shadow-sm border border-gray-100 text-center">
                <div class="w-16 h-16 mx-auto bg-gradient-to-br from-red-400 to-rose-500 rounded-2xl flex items-center justify-center mb-5 shadow-lg shadow-red-400/25">
                    <i class="fas fa-heart text-white text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Dibuat dengan Cinta</h3>
                <p class="text-gray-500 text-sm leading-relaxed">Setiap kue kami dibuat dengan penuh dedikasi dan passion untuk memberikan pengalaman terbaik.</p>
            </div>
            <div class="value-card bg-white p-7 rounded-2xl shadow-sm border border-gray-100 text-center">
                <div class="w-16 h-16 mx-auto bg-gradient-to-br from-amber-400 to-yellow-500 rounded-2xl flex items-center justify-center mb-5 shadow-lg shadow-amber-400/25">
                    <i class="fas fa-award text-white text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Kualitas Premium</h3>
                <p class="text-gray-500 text-sm leading-relaxed">Kami hanya menggunakan bahan-bahan berkualitas tinggi untuk menjamin kualitas produk kami.</p>
            </div>
            <div class="value-card bg-white p-7 rounded-2xl shadow-sm border border-gray-100 text-center">
                <div class="w-16 h-16 mx-auto bg-gradient-to-br from-emerald-400 to-green-500 rounded-2xl flex items-center justify-center mb-5 shadow-lg shadow-emerald-400/25">
                    <i class="fas fa-leaf text-white text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Fresh & Natural</h3>
                <p class="text-gray-500 text-sm leading-relaxed">Komitmen kami untuk menggunakan bahan-bahan segar dan alami dalam setiap produk.</p>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 p-10 md:p-14 text-center">
        <div class="absolute top-0 right-0 -mt-10 -mr-10 opacity-10">
            <i class="fas fa-cake-candles text-white text-[200px]"></i>
        </div>
        <div class="relative z-10">
            <h2 class="text-3xl md:text-4xl font-extrabold text-white mb-4">Ingin Mencoba Kue Kami?</h2>
            <p class="text-blue-100 text-lg mb-8 max-w-xl mx-auto">Kunjungi toko kami atau hubungi untuk melakukan pemesanan</p>
            <div class="flex flex-col sm:flex-row justify-center gap-4">
                <a href="products.php" class="inline-flex items-center justify-center gap-2 bg-white text-blue-700 px-7 py-3 rounded-xl font-semibold hover:bg-blue-50 transition-all shadow-lg">
                    <i class="fas fa-birthday-cake"></i>
                    Lihat Menu
                </a>
                <a href="kontak.php" class="inline-flex items-center justify-center gap-2 bg-white/10 border border-white/20 text-white px-7 py-3 rounded-xl font-semibold hover:bg-white/20 transition-all backdrop-blur-sm">
                    <i class="fas fa-phone"></i>
                    Hubungi Kami
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>