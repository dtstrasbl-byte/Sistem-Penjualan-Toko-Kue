<?php
require_once 'admin/config.php';
require_once 'admin/includes/settings_functions.php';
require_once 'customer_auth.php';

$storeLat = (float)getSetting($conn, 'store_lat', '-5.425217');
$storeLng = (float)getSetting($conn, 'store_lng', '105.277040');
$storeAddress = getSetting($conn, 'address', 'Outlet IDEW BAKERY');
$baseShippingCost = (int)getSetting($conn, 'base_shipping_cost', '5000');
$baseDistanceKm = (float)getSetting($conn, 'base_distance_km', '2');
$perKmCost = (int)getSetting($conn, 'per_km_cost', '2500');
$maxDeliveryDistance = (float)getSetting($conn, 'max_delivery_distance', '15');
$freeShippingMinOrder = (int)getSetting($conn, 'free_shipping_min_order', '0');

include 'header.php';

$isLoggedIn = isCustomerLoggedIn();
$customerData = getCustomerData();

// Jika belum login, tampilkan halaman info login/register
if (!$isLoggedIn):
?>
<div class="min-h-[70vh] flex items-center justify-center px-4 py-16">
    <div class="max-w-lg w-full text-center">
        <!-- Icon -->
        <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-gradient-to-br from-amber-100 to-orange-100 flex items-center justify-center shadow-lg shadow-amber-200/40">
            <i class="fas fa-lock text-4xl text-amber-500"></i>
        </div>

        <!-- Heading -->
        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mb-3">Login Diperlukan</h2>
        <p class="text-gray-500 text-sm sm:text-base mb-8 max-w-md mx-auto leading-relaxed">
            Anda harus <strong>login</strong> atau <strong>mendaftar akun</strong> terlebih dahulu untuk melakukan checkout pesanan.
        </p>

        <!-- Buttons -->
        <div class="flex flex-col sm:flex-row gap-3 justify-center mb-6">
            <a href="login_customer.php?redirect=checkout"
               class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-8 py-3.5 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-blue-500/25 transition-all hover:-translate-y-0.5">
                <i class="fas fa-sign-in-alt"></i> Login Sekarang
            </a>
            <a href="register.php?redirect=checkout"
               class="inline-flex items-center justify-center gap-2 border-2 border-gray-200 text-gray-700 px-8 py-3.5 rounded-xl font-semibold text-sm hover:bg-gray-50 hover:border-gray-300 transition-all hover:-translate-y-0.5">
                <i class="fas fa-user-plus"></i> Daftar Akun Baru
            </a>
        </div>

        <!-- Back link -->
        <a href="products.php" class="inline-flex items-center gap-2 text-sm text-gray-400 hover:text-gray-600 transition-colors">
            <i class="fas fa-arrow-left"></i> Kembali ke Menu
        </a>

        <!-- Info box -->
        <div class="mt-8 bg-blue-50 border border-blue-100 rounded-xl p-4 text-left">
            <div class="flex items-start gap-3">
                <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
                <div>
                    <p class="text-sm font-semibold text-blue-800 mb-1">Kenapa harus login?</p>
                    <ul class="text-xs text-blue-600 space-y-1">
                        <li><i class="fas fa-check mr-1"></i> Melacak status pesanan Anda</li>
                        <li><i class="fas fa-check mr-1"></i> Melihat riwayat pembelian</li>
                        <li><i class="fas fa-check mr-1"></i> Checkout lebih cepat di lain waktu</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; exit; endif;
// --- Lanjut ke halaman checkout jika sudah login ---
?>

<style>
    .checkout-step { transition: all 0.3s ease; }
    .checkout-step.active .step-number {
        background: linear-gradient(135deg, #3b82f6, #6366f1);
        color: white;
        box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
    }
    .checkout-step.completed .step-number {
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: white;
    }
    .step-number {
        width: 40px; height: 40px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 14px;
        background: #f1f5f9; color: #94a3b8;
        transition: all 0.3s ease;
    }
    .step-connector {
        height: 3px; flex: 1;
        background: #e2e8f0;
        transition: background 0.3s ease;
    }
    .step-connector.active { background: linear-gradient(90deg, #22c55e, #3b82f6); }

    .checkout-summary-item {
        animation: fadeIn 0.3s ease-out;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .success-checkmark {
        animation: scaleIn 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    @keyframes scaleIn {
        0% { transform: scale(0); }
        100% { transform: scale(1); }
    }

    .input-field {
        width: 100%;
        padding: 12px 16px;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        font-size: 14px;
        transition: all 0.2s;
        background: #f8fafc;
    }
    .input-field:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        background: white;
    }
    .input-field.error {
        border-color: #ef4444;
        box-shadow: 0 0 0 3px rgba(239,68,68,0.1);
    }

    .payment-option {
        border: 2px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px;
        cursor: pointer;
        transition: all 0.2s;
    }
    .payment-option:hover { border-color: #93c5fd; background: #f0f9ff; }
    .payment-option.selected {
        border-color: #3b82f6;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
    }

    .delivery-option {
        border: 2px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px;
        cursor: pointer;
        transition: all 0.25s ease;
        background: #ffffff;
    }
    .delivery-option:hover {
        border-color: #93c5fd;
        background: #f0f9ff;
    }
    .delivery-option.selected {
        border-color: #3b82f6;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
    }
</style>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Steps Indicator -->
    <div class="flex items-center justify-center mb-10 px-4" id="stepsIndicator">
        <div class="checkout-step active" id="step1">
            <div class="flex flex-col items-center">
                <div class="step-number">1</div>
                <span class="text-xs font-semibold mt-2 text-gray-600">Ringkasan</span>
            </div>
        </div>
        <div class="step-connector mx-3" id="connector1"></div>
        <div class="checkout-step" id="step2">
            <div class="flex flex-col items-center">
                <div class="step-number">2</div>
                <span class="text-xs font-semibold mt-2 text-gray-400">Data Diri</span>
            </div>
        </div>
        <div class="step-connector mx-3" id="connector2"></div>
        <div class="checkout-step" id="step3">
            <div class="flex flex-col items-center">
                <div class="step-number">3</div>
                <span class="text-xs font-semibold mt-2 text-gray-400">Selesai</span>
            </div>
        </div>
    </div>

    <!-- Step 1: Order Summary -->
    <div id="sectionSummary">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100">
                <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-shopping-bag text-blue-500"></i> Ringkasan Pesanan
                </h2>
            </div>
            <div class="p-6" id="checkoutItems">
                <!-- Filled by JS -->
            </div>
            <div class="p-6 border-t border-gray-100 bg-gray-50">
                <div class="flex justify-between items-center mb-4">
                    <span class="text-lg font-semibold text-gray-700">Total</span>
                    <span class="text-2xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent" id="checkoutTotal">Rp 0</span>
                </div>
                <div class="flex gap-3">
                    <a href="products.php" class="flex-1 text-center py-3 px-6 border border-gray-200 rounded-xl text-gray-600 font-semibold text-sm hover:bg-gray-50 transition-all">
                        <i class="fas fa-arrow-left mr-2"></i>Lanjut Belanja
                    </a>
                    <button onclick="goToStep2()" id="btnToStep2"
                        class="flex-1 py-3 px-6 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-blue-500/25 transition-all flex items-center justify-center gap-2">
                        Lanjut ke Pembayaran <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Step 2: Customer Info Form -->
    <div id="sectionForm" class="hidden">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <!-- Form -->
            <div class="lg:col-span-3">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                        <i class="fas fa-user text-blue-500"></i> Data Pemesan
                    </h2>
                    



                    <form id="checkoutForm" onsubmit="return false;">
                        <div class="space-y-5">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Lengkap <span class="text-red-500">*</span></label>
                                <input type="text" id="customerName" class="input-field" placeholder="Masukkan nama lengkap" value="<?php echo $isLoggedIn ? htmlspecialchars($customerData['nama']) : ''; ?>" required>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Nomor Telepon <span class="text-red-500">*</span></label>
                                <input type="tel" id="customerPhone" class="input-field" placeholder="08xxxxxxxxxx" value="<?php echo $isLoggedIn ? htmlspecialchars($customerData['phone']) : ''; ?>" required>
                            </div>
                            <!-- Metode Pengiriman (Pick-up vs Delivery) -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Metode Pengiriman <span class="text-red-500">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                                    <!-- Opsi 1: Ambil di Toko -->
                                    <div class="delivery-option selected" onclick="selectDelivery('pickup', this)" id="optPickup">
                                        <div class="flex items-start gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0 text-amber-600">
                                                <i class="fas fa-store text-lg"></i>
                                            </div>
                                            <div class="flex-1">
                                                <div class="flex items-center justify-between">
                                                    <p class="font-bold text-sm text-gray-800">Ambil di Toko</p>
                                                    <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">Gratis</span>
                                                </div>
                                                <p class="text-xs text-gray-500 mt-0.5">Ambil pesanan langsung ke outlet</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Opsi 2: Pesan Antar -->
                                    <div class="delivery-option" onclick="selectDelivery('delivery', this)" id="optDelivery">
                                        <div class="flex items-start gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center flex-shrink-0 text-blue-600">
                                                <i class="fas fa-motorcycle text-lg"></i>
                                            </div>
                                            <div class="flex-1">
                                                <div class="flex items-center justify-between">
                                                    <p class="font-bold text-sm text-gray-800">Pesan Antar (Delivery)</p>
                                                    <span class="text-xs font-semibold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full" id="badgeDeliveryFare">Berdasarkan Jarak</span>
                                                </div>
                                                <p class="text-xs text-gray-500 mt-0.5">Diantar kurir langsung ke rumah</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Detail Info Ambil di Toko -->
                                <div id="pickupInfoSection" class="p-4 bg-amber-50/80 border border-amber-200 rounded-xl flex items-start gap-3">
                                    <i class="fas fa-store text-amber-600 mt-1 flex-shrink-0"></i>
                                    <div class="text-xs text-amber-900 leading-relaxed">
                                        <p class="font-bold text-sm mb-1 text-amber-950">Lokasi Outlet Pengambilan:</p>
                                        <p class="font-medium"><?php echo htmlspecialchars($storeAddress); ?></p>
                                        <p class="text-amber-700 mt-1.5"><i class="fas fa-info-circle mr-1"></i>Pesanan Anda akan disiapkan dan dapat diambil saat status pesanan <strong>"Diproses / Siap Diambil"</strong>.</p>
                                    </div>
                                </div>

                                <!-- Detail Section Pesan Antar (Peta + Alamat Lengkap) -->
                                <div id="deliveryMapSection" class="hidden space-y-3">
                                    <!-- Search input for customer location -->
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-blue-500 text-xs">
                                            <i class="fas fa-search"></i>
                                        </div>
                                        <input type="text" id="searchCustomerLocation" 
                                               placeholder="Ketik kelurahan / jalan / patokan (misal: Kedamaian, Sukabumi, Jl. Hayam Wuruk)"
                                               class="w-full pl-9 pr-20 py-2.5 text-xs border border-blue-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-blue-50/20"
                                               onkeydown="if(event.key==='Enter'){event.preventDefault();searchCustomerMapLocation();}">
                                        <button type="button" onclick="searchCustomerMapLocation()" id="btnSearchCustomerMap"
                                                class="absolute right-1 top-1 bottom-1 px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition-all">
                                            Cari
                                        </button>
                                    </div>
                                    <div id="customerSearchMsg" class="hidden text-xs py-1.5 px-3 rounded-lg"></div>

                                    <!-- Container Peta Leaflet -->
                                    <div class="border border-blue-200 rounded-2xl overflow-hidden bg-white shadow-sm">
                                        <div class="p-3 bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-map-marked-alt text-blue-600 text-sm"></i>
                                                <span class="text-xs font-bold text-blue-900">Geser Pin atau Klik Peta untuk Titik Rumah</span>
                                            </div>
                                            <button type="button" onclick="locateCustomerGPS()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition-all">
                                                <i class="fas fa-crosshairs"></i> 📍 Gunakan GPS Saya
                                            </button>
                                        </div>

                                        <div id="customerDeliveryMap" style="height: 250px; width: 100%; z-index: 1;"></div>

                                        <!-- Distance & Shipping Cost Real-time Bar -->
                                        <div class="p-3 bg-white border-t border-gray-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                                            <div class="flex items-center gap-2 text-gray-600">
                                                <i class="fas fa-route text-blue-500"></i>
                                                <span>Jarak Tempuh: <strong id="lblDistance" class="text-gray-900 text-sm">-- km</strong></span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="text-gray-500">Biaya Ongkir:</span>
                                                <span class="text-sm font-extrabold text-blue-600" id="lblShippingCost">Rp 0</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Warning Alert jika di luar jangkauan -->
                                    <div id="outOfRangeAlert" class="hidden p-3.5 bg-red-50 border border-red-200 rounded-xl flex items-start gap-2.5 text-xs text-red-700">
                                        <i class="fas fa-exclamation-triangle text-red-500 mt-0.5 text-sm flex-shrink-0"></i>
                                        <div>
                                            <strong class="font-bold">Di Luar Jangkauan Kurir!</strong>
                                            <p id="outOfRangeMsg">Lokasi Anda melebihi batas jangkauan pengantaran kami (maks. <?= $maxDeliveryDistance ?> km). Silakan pilih opsi <strong>Ambil di Toko</strong>.</p>
                                        </div>
                                    </div>

                                    <!-- Info Promo Gratis Ongkir jika ada -->
                                    <?php if ($freeShippingMinOrder > 0): ?>
                                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-2 text-xs text-emerald-800">
                                        <i class="fas fa-gift text-emerald-600 text-sm"></i>
                                        <span>Dapatkan <strong>Gratis Ongkir</strong> untuk belanja minimal <strong>Rp <?php echo number_format($freeShippingMinOrder, 0, ',', '.'); ?></strong> (dalam radius <?= $maxDeliveryDistance ?> km).</span>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Alamat Lengkap & Patokan -->
                                    <div id="customerAddressWrapper">
                                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Alamat Pengiriman Lengkap & Patokan Rumah <span class="text-red-500">*</span></label>
                                        <textarea id="customerAddress" class="input-field" rows="3" placeholder="Contoh: Jl. Mawar No. 15, RT 02/RW 05 (Pagar putih, samping Masjid At-Taqwa)"><?php echo $isLoggedIn ? htmlspecialchars($customerData['alamat']) : ''; ?></textarea>
                                        <p class="text-[11px] text-gray-400 mt-1">Sertakan detail alamat lengkap dan patokan agar kurir mudah menemukan rumah Anda.</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Hidden inputs for delivery metadata -->
                            <input type="hidden" id="deliveryType" value="pickup">
                            <input type="hidden" id="distanceKm" value="0">
                            <input type="hidden" id="shippingCost" value="0">
                            <input type="hidden" id="customerLat" value="">
                            <input type="hidden" id="customerLng" value="">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Catatan Pesanan</label>
                                <textarea id="orderNotes" class="input-field" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
                            </div>

                            <!-- Payment Method -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-3">Metode Pembayaran <span class="text-red-500">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="payment-option selected" onclick="selectPayment('transfer', this)">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center">
                                                <i class="fas fa-university text-blue-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-sm text-gray-800">Transfer Bank</p>
                                                <p class="text-xs text-gray-500">BCA / BNI / BRI</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="payment-option" onclick="selectPayment('cod', this)">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center">
                                                <i class="fas fa-money-bill-wave text-emerald-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-sm text-gray-800">COD</p>
                                                <p class="text-xs text-gray-500">Bayar di tempat</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="payment-option" onclick="selectPayment('qris', this)">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-purple-100 flex items-center justify-center">
                                                <i class="fas fa-qrcode text-purple-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-sm text-gray-800">QRIS</p>
                                                <p class="text-xs text-gray-500">Scan QR untuk bayar</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- QRIS QR Code Display -->
                                <div id="qrisSection" class="hidden mt-4 animate-fadeIn">
                                    <div class="bg-gradient-to-br from-purple-50 to-indigo-50 border-2 border-dashed border-purple-200 rounded-2xl p-6 text-center">
                                        <div class="inline-flex items-center gap-2 bg-purple-100 rounded-full px-4 py-1.5 mb-4">
                                            <i class="fas fa-qrcode text-purple-600 text-xs"></i>
                                            <span class="text-purple-700 text-xs font-bold">Scan QRIS untuk Pembayaran</span>
                                        </div>
                                        <div class="bg-white rounded-xl p-4 inline-block shadow-sm border border-purple-100 mb-3">
                                            <img src="img/qris_idew_bakery.png" alt="QRIS IDEW BAKERY" class="w-56 h-56 object-contain mx-auto">
                                        </div>
                                        <p class="text-sm font-semibold text-gray-700">IDEW BAKERY</p>
                                        <p class="text-xs text-gray-500 mt-1">Scan menggunakan aplikasi e-wallet, mobile banking, atau aplikasi pembayaran yang mendukung QRIS</p>
                                    </div>
                                </div>
                                </div>
                                <input type="hidden" id="paymentMethod" value="transfer">
                            </div>
                        </div>

                        <div class="flex gap-3 mt-8">
                            <button type="button" onclick="goToStep1()"
                                class="flex-1 py-3 px-6 border border-gray-200 rounded-xl text-gray-600 font-semibold text-sm hover:bg-gray-50 transition-all">
                                <i class="fas fa-arrow-left mr-2"></i>Kembali
                            </button>
                            <button type="button" onclick="submitCheckout()" id="btnSubmit"
                                class="flex-1 py-3 px-6 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-green-500/25 transition-all flex items-center justify-center gap-2">
                                <i class="fas fa-check-circle"></i> Buat Pesanan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Mini Summary -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sticky top-24">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i class="fas fa-receipt text-amber-500"></i> Ringkasan
                    </h3>
                    <div id="miniSummaryItems" class="space-y-3 mb-4 max-h-60 overflow-y-auto">
                        <!-- Filled by JS -->
                    </div>
                    <div class="border-t border-gray-100 pt-4 space-y-2">
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500">Subtotal Belanja</span>
                            <span class="font-semibold text-gray-800" id="miniSubtotal">Rp 0</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500" id="miniShippingLabel">Pengiriman (Ambil di Toko)</span>
                            <span class="font-semibold text-emerald-600" id="miniShippingCost">Gratis (Rp 0)</span>
                        </div>
                        <div class="border-t border-dashed border-gray-200 pt-2 flex justify-between items-center">
                            <span class="font-bold text-gray-800">Total Pembayaran</span>
                            <span class="text-xl font-extrabold text-blue-600" id="miniTotal">Rp 0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Step 3: Success -->
    <div id="sectionSuccess" class="hidden">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-10 text-center max-w-2xl mx-auto">
            <div class="success-checkmark w-20 h-20 mx-auto bg-gradient-to-br from-green-400 to-emerald-500 rounded-full flex items-center justify-center mb-6 shadow-lg shadow-green-500/30">
                <i class="fas fa-check text-white text-3xl"></i>
            </div>
            <h2 class="text-2xl font-extrabold text-gray-900 mb-2">Pesanan Berhasil Dibuat!</h2>
            <p class="text-gray-500 mb-6">Terima kasih atas pesanan Anda. Berikut adalah kode pesanan Anda:</p>

            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-dashed border-blue-200 rounded-2xl p-6 mb-6 inline-block">
                <p class="text-sm text-gray-500 mb-1">Kode Pesanan</p>
                <p class="text-3xl font-extrabold text-blue-600 tracking-wider" id="successOrderCode">ORD-XXXXXX</p>
            </div>

            <p class="text-sm text-gray-500 mb-8">Anda dapat melihat status pesanan ini di halaman Riwayat Pesanan.</p>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="tracking.php" class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-3 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-blue-500/25 transition-all">
                    <i class="fas fa-shopping-bag"></i> Riwayat Pesanan
                </a>
                <a href="products.php" class="inline-flex items-center justify-center gap-2 border border-gray-200 text-gray-600 px-6 py-3 rounded-xl font-semibold text-sm hover:bg-gray-50 transition-all">
                    <i class="fas fa-shopping-bag"></i> Belanja Lagi
                </a>
            </div>
        </div>
    </div>
</div>

<script src="js/cart.js"></script>
<script>
window.DELIVERY_CONFIG = {
    storeLat: <?php echo json_encode($storeLat); ?>,
    storeLng: <?php echo json_encode($storeLng); ?>,
    storeAddress: <?php echo json_encode($storeAddress); ?>,
    baseShippingCost: <?php echo $baseShippingCost; ?>,
    baseDistanceKm: <?php echo $baseDistanceKm; ?>,
    perKmCost: <?php echo $perKmCost; ?>,
    maxDeliveryDistance: <?php echo $maxDeliveryDistance; ?>,
    freeShippingMinOrder: <?php echo $freeShippingMinOrder; ?>
};

let selectedPayment = 'transfer';
let selectedDelivery = 'pickup';
let currentDistanceKm = 0;
let currentShippingCost = 0;
let customerLat = null;
let customerLng = null;

let customerMap = null;
let customerMarker = null;
let storeMarker = null;
let routePolyline = null;

function renderCheckoutSummary() {
    const items = cart.getCart();
    const container = document.getElementById('checkoutItems');
    const miniContainer = document.getElementById('miniSummaryItems');

    if (items.length === 0) {
        container.innerHTML = `
            <div class="text-center py-12">
                <div class="w-16 h-16 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-shopping-basket text-2xl text-gray-300"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-500 mb-1">Keranjang Kosong</h3>
                <p class="text-sm text-gray-400 mb-4">Tambahkan produk terlebih dahulu</p>
                <a href="products.php" class="inline-flex items-center gap-2 bg-blue-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-blue-700 transition-all">
                    <i class="fas fa-arrow-left"></i> Lihat Menu
                </a>
            </div>`;
        document.getElementById('btnToStep2').disabled = true;
        document.getElementById('btnToStep2').classList.add('opacity-50', 'cursor-not-allowed');
        return;
    }

    let html = '';
    let miniHtml = '';
    items.forEach(item => {
        const subtotal = item.harga * item.quantity;
        html += `
            <div class="checkout-summary-item flex items-center gap-4 py-4 border-b border-gray-50 last:border-0">
                <img src="admin/uploads/${escapeHtml(item.gambar)}" class="w-16 h-16 rounded-xl object-cover flex-shrink-0" alt="">
                <div class="flex-1 min-w-0">
                    <h4 class="font-semibold text-gray-800 text-sm">${escapeHtml(item.nama)}</h4>
                    <p class="text-xs text-gray-400">${item.quantity}x ${cart.formatPrice(item.harga)}</p>
                </div>
                <span class="font-bold text-gray-800 text-sm whitespace-nowrap">${cart.formatPrice(subtotal)}</span>
            </div>`;
        miniHtml += `
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-600 truncate mr-2">${escapeHtml(item.nama)} x${item.quantity}</span>
                <span class="font-semibold text-gray-800 whitespace-nowrap">${cart.formatPrice(subtotal)}</span>
            </div>`;
    });

    container.innerHTML = html;
    miniContainer.innerHTML = miniHtml;
    document.getElementById('checkoutTotal').textContent = cart.formatPrice(cart.getTotal());
    updateTotalsWithShipping();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

// ==========================================
// METODE PENGIRIMAN & PERHITUNGAN ONGKIR
// ==========================================
function selectDelivery(type, el) {
    selectedDelivery = type;
    document.getElementById('deliveryType').value = type;

    document.querySelectorAll('.delivery-option').forEach(opt => opt.classList.remove('selected'));
    if (el) el.classList.add('selected');

    const pickupSection = document.getElementById('pickupInfoSection');
    const deliveryMapSection = document.getElementById('deliveryMapSection');
    const btnSubmit = document.getElementById('btnSubmit');

    if (type === 'pickup') {
        pickupSection.classList.remove('hidden');
        deliveryMapSection.classList.add('hidden');
        currentDistanceKm = 0;
        currentShippingCost = 0;
        document.getElementById('distanceKm').value = 0;
        document.getElementById('shippingCost').value = 0;
        if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
        }
        updateTotalsWithShipping();
    } else {
        pickupSection.classList.add('hidden');
        deliveryMapSection.classList.remove('hidden');

        // Init map jika belum
        setTimeout(() => {
            if (!customerMap) {
                initCustomerDeliveryMap();
            } else {
                customerMap.invalidateSize();
            }

            // Jika belum ada titik pelanggan, set default dekat toko & hitung
            if (customerLat === null || customerLng === null) {
                const defaultLat = window.DELIVERY_CONFIG.storeLat + 0.012;
                const defaultLng = window.DELIVERY_CONFIG.storeLng + 0.012;
                updateCustomerMarker(defaultLat, defaultLng);
            } else {
                recalculateDeliveryCost();
            }
        }, 100);
    }
}

function initCustomerDeliveryMap() {
    if (customerMap) return;
    const cfg = window.DELIVERY_CONFIG;
    const mapContainer = document.getElementById('customerDeliveryMap');
    if (!mapContainer) return;

    customerMap = L.map('customerDeliveryMap').setView([cfg.storeLat, cfg.storeLng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(customerMap);

    // Marker Toko Idew Bakery (Icon Toko Merah)
    const storeIcon = L.divIcon({
        className: 'custom-store-pin',
        html: '<div style="background:#dc2626;color:white;width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 10px rgba(220,38,38,0.4);border:2px solid white;"><i class="fas fa-store text-xs"></i></div>',
        iconSize: [32, 32],
        iconAnchor: [16, 16]
    });
    storeMarker = L.marker([cfg.storeLat, cfg.storeLng], { icon: storeIcon }).addTo(customerMap);
    storeMarker.bindPopup(`<b>${escapeHtml(cfg.storeAddress)}</b><br><span class="text-xs text-gray-500">Outlet Utama Idew Bakery</span>`);

    // Polyline garis rute pengantaran
    routePolyline = L.polyline([], {
        color: '#2563eb',
        weight: 3,
        dashArray: '6, 8',
        opacity: 0.8
    }).addTo(customerMap);

    // Klik peta untuk memindahkan pin lokasi pelanggan
    customerMap.on('click', function(e) {
        updateCustomerMarker(e.latlng.lat, e.latlng.lng);
    });
}

function updateCustomerMarker(lat, lng) {
    customerLat = lat;
    customerLng = lng;
    document.getElementById('customerLat').value = lat.toFixed(6);
    document.getElementById('customerLng').value = lng.toFixed(6);

    const cfg = window.DELIVERY_CONFIG;

    if (!customerMarker) {
        const customerIcon = L.divIcon({
            className: 'custom-customer-pin',
            html: '<div style="background:#2563eb;color:white;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(37,99,235,0.45);border:2px solid white;cursor:grab;"><i class="fas fa-home text-xs"></i></div>',
            iconSize: [34, 34],
            iconAnchor: [17, 17]
        });

        customerMarker = L.marker([lat, lng], { draggable: true, icon: customerIcon }).addTo(customerMap);
        customerMarker.bindPopup('<b>Lokasi Anda</b><br><span class="text-xs text-gray-500">Geser pin ke titik tepat rumah Anda</span>').openPopup();

        customerMarker.on('dragend', function(e) {
            const pos = e.target.getLatLng();
            updateCustomerMarker(pos.lat, pos.lng);
        });
    } else {
        customerMarker.setLatLng([lat, lng]);
    }

    // Update garis rute
    if (routePolyline && storeMarker) {
        routePolyline.setLatLngs([
            [cfg.storeLat, cfg.storeLng],
            [lat, lng]
        ]);
    }

    recalculateDeliveryCost();
}

// Rumus Haversine * 1.2 untuk estimasi jarak tempuh jalan raya
function calculateHaversineDistance(lat1, lon1, lat2, lon2) {
    const R = 6371; // km
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    const straightKm = R * c;
    // Kalibrasi faktor kelokan jalan raya ~1.2x
    const roadKm = straightKm * 1.2;
    return Math.max(0.1, Math.round(roadKm * 10) / 10);
}

function recalculateDeliveryCost() {
    if (selectedDelivery !== 'delivery' || customerLat === null || customerLng === null) return;

    const cfg = window.DELIVERY_CONFIG;
    const distance = calculateHaversineDistance(cfg.storeLat, cfg.storeLng, customerLat, customerLng);
    currentDistanceKm = distance;
    document.getElementById('distanceKm').value = distance;

    const subtotal = cart.getTotal();
    const lblDistance = document.getElementById('lblDistance');
    const lblCost = document.getElementById('lblShippingCost');
    const alertOutOfRange = document.getElementById('outOfRangeAlert');
    const btnSubmit = document.getElementById('btnSubmit');

    lblDistance.textContent = distance.toFixed(1) + ' km';

    // Cek batas radius maksimal
    if (cfg.maxDeliveryDistance > 0 && distance > cfg.maxDeliveryDistance) {
        lblCost.textContent = 'Di Luar Jangkauan';
        lblCost.className = 'text-sm font-extrabold text-red-600';
        alertOutOfRange.classList.remove('hidden');
        document.getElementById('outOfRangeMsg').innerHTML = `Jarak pengantaran (<strong>${distance.toFixed(1)} km</strong>) melebihi batas jangkauan kurir kami (maksimal <strong>${cfg.maxDeliveryDistance} km</strong>). Silakan pilih opsi <strong>Ambil di Toko</strong>.`;
        currentShippingCost = 0;
        document.getElementById('shippingCost').value = 0;
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.classList.add('opacity-50', 'cursor-not-allowed');
        }
        updateTotalsWithShipping();
        return;
    }

    // Dalam jangkauan
    alertOutOfRange.classList.add('hidden');
    if (btnSubmit) {
        btnSubmit.disabled = false;
        btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
    }

    // Cek promo gratis ongkir
    if (cfg.freeShippingMinOrder > 0 && subtotal >= cfg.freeShippingMinOrder) {
        currentShippingCost = 0;
        document.getElementById('shippingCost').value = 0;
        lblCost.textContent = 'Gratis (Promo)';
        lblCost.className = 'text-sm font-extrabold text-emerald-600';
    } else {
        // Hitung bertingkat (dasar + per km)
        let cost = cfg.baseShippingCost;
        if (distance > cfg.baseDistanceKm) {
            const extraKm = distance - cfg.baseDistanceKm;
            cost += Math.round(extraKm * cfg.perKmCost);
        }
        currentShippingCost = cost;
        document.getElementById('shippingCost').value = cost;
        lblCost.textContent = cart.formatPrice(cost);
        lblCost.className = 'text-sm font-extrabold text-blue-600';
    }

    updateTotalsWithShipping();
}

function locateCustomerGPS() {
    if (!navigator.geolocation) {
        alert('Browser Anda tidak mendukung geolokasi GPS.');
        return;
    }

    const btn = event?.currentTarget;
    const oldHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mencari...';
    }

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            if (!customerMap) initCustomerDeliveryMap();
            updateCustomerMarker(lat, lng);
            if (customerMap) {
                customerMap.setView([lat, lng], 15);
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = oldHtml;
            }
        },
        (err) => {
            alert('Tidak dapat mendeteksi lokasi GPS Anda (' + err.message + '). Silakan geser pin di peta secara manual.');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = oldHtml;
            }
        },
        { enableHighAccuracy: true, timeout: 8000 }
    );
}

async function searchCustomerMapLocation() {
    const queryInput = document.getElementById('searchCustomerLocation');
    const query = queryInput ? queryInput.value.trim() : '';
    const msgEl = document.getElementById('customerSearchMsg');
    const btn = document.getElementById('btnSearchCustomerMap');

    if (!query) {
        alert('Silakan ketik nama kelurahan, jalan, atau patokan rumah Anda.');
        return;
    }

    if (btn) btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    if (msgEl) {
        msgEl.className = 'text-xs py-1.5 px-3 rounded-lg bg-blue-50 text-blue-700 block';
        msgEl.textContent = 'Mencari lokasi "' + query + '"...';
    }

    try {
        if (!customerMap) initCustomerDeliveryMap();
        const resp = await fetch('https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(query + ', Bandar Lampung'));
        const data = await resp.json();

        let target = null;
        if (data && data.length > 0) {
            target = data[0];
        } else {
            const globalResp = await fetch('https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(query + ', Lampung'));
            const globalData = await globalResp.json();
            if (globalData && globalData.length > 0) {
                target = globalData[0];
            }
        }

        if (target) {
            const lat = parseFloat(target.lat);
            const lon = parseFloat(target.lon);
            updateCustomerMarker(lat, lon);
            if (customerMap) {
                customerMap.setView([lat, lon], 15);
            }
            if (msgEl) {
                msgEl.className = 'text-xs py-1.5 px-3 rounded-lg bg-green-50 text-green-700 block';
                msgEl.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Titik dipindahkan ke: <strong>' + (target.display_name.split(',').slice(0, 3).join(',')) + '</strong>';
            }
        } else {
            if (msgEl) {
                msgEl.className = 'text-xs py-1.5 px-3 rounded-lg bg-red-50 text-red-700 block';
                msgEl.textContent = 'Lokasi tidak ditemukan. Coba ketik nama jalan utama atau daerah yang lebih umum.';
            }
        }
    } catch (err) {
        if (msgEl) {
            msgEl.className = 'text-xs py-1.5 px-3 rounded-lg bg-red-50 text-red-700 block';
            msgEl.textContent = 'Gagal melakukan pencarian lokasi: ' + err.message;
        }
    } finally {
        if (btn) btn.innerHTML = 'Cari';
    }
}

function updateTotalsWithShipping() {
    const subtotal = cart.getTotal();
    const subtotalEl = document.getElementById('miniSubtotal');
    const shipLabelEl = document.getElementById('miniShippingLabel');
    const shipCostEl = document.getElementById('miniShippingCost');
    const miniTotalEl = document.getElementById('miniTotal');

    if (subtotalEl) subtotalEl.textContent = cart.formatPrice(subtotal);

    if (selectedDelivery === 'pickup') {
        if (shipLabelEl) shipLabelEl.textContent = 'Pengiriman (Ambil di Toko)';
        if (shipCostEl) {
            shipCostEl.textContent = 'Gratis (Rp 0)';
            shipCostEl.className = 'font-semibold text-emerald-600';
        }
        if (miniTotalEl) miniTotalEl.textContent = cart.formatPrice(subtotal);
    } else {
        if (shipLabelEl) shipLabelEl.textContent = `Pengiriman (${currentDistanceKm.toFixed(1)} km)`;
        if (shipCostEl) {
            if (currentShippingCost === 0 && window.DELIVERY_CONFIG.freeShippingMinOrder > 0 && subtotal >= window.DELIVERY_CONFIG.freeShippingMinOrder) {
                shipCostEl.textContent = 'Gratis (Promo)';
                shipCostEl.className = 'font-semibold text-emerald-600';
            } else {
                shipCostEl.textContent = cart.formatPrice(currentShippingCost);
                shipCostEl.className = 'font-semibold text-blue-600';
            }
        }
        if (miniTotalEl) miniTotalEl.textContent = cart.formatPrice(subtotal + currentShippingCost);
    }
}

function selectPayment(method, el) {
    selectedPayment = method;
    document.getElementById('paymentMethod').value = method;
    document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
    el.classList.add('selected');

    // Toggle QRIS QR code section
    const qrisSection = document.getElementById('qrisSection');
    if (method === 'qris') {
        qrisSection.classList.remove('hidden');
    } else {
        qrisSection.classList.add('hidden');
    }
}

function goToStep2() {
    if (cart.getCart().length === 0) return;
    document.getElementById('sectionSummary').classList.add('hidden');
    document.getElementById('sectionForm').classList.remove('hidden');

    // Update step indicators
    document.getElementById('step1').classList.remove('active');
    document.getElementById('step1').classList.add('completed');
    document.getElementById('step1').querySelector('.step-number').innerHTML = '<i class="fas fa-check text-sm"></i>';
    document.getElementById('connector1').classList.add('active');
    document.getElementById('step2').classList.add('active');
    document.getElementById('step2').querySelector('span:last-child').classList.replace('text-gray-400', 'text-gray-600');

    updateTotalsWithShipping();

    // Pastikan peta ter-refresh ukurannya saat tab dibuka
    if (selectedDelivery === 'delivery') {
        setTimeout(() => {
            if (customerMap) customerMap.invalidateSize();
        }, 150);
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goToStep1() {
    document.getElementById('sectionForm').classList.add('hidden');
    document.getElementById('sectionSummary').classList.remove('hidden');

    // Reset step indicators
    document.getElementById('step1').classList.add('active');
    document.getElementById('step1').classList.remove('completed');
    document.getElementById('step1').querySelector('.step-number').textContent = '1';
    document.getElementById('connector1').classList.remove('active');
    document.getElementById('step2').classList.remove('active');
    document.getElementById('step2').querySelector('span:last-child').classList.replace('text-gray-600', 'text-gray-400');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goToStep3(orderCode) {
    document.getElementById('sectionForm').classList.add('hidden');
    document.getElementById('sectionSuccess').classList.remove('hidden');
    document.getElementById('successOrderCode').textContent = orderCode;

    // Update step indicators
    document.getElementById('step2').classList.remove('active');
    document.getElementById('step2').classList.add('completed');
    document.getElementById('step2').querySelector('.step-number').innerHTML = '<i class="fas fa-check text-sm"></i>';
    document.getElementById('connector2').classList.add('active');
    document.getElementById('step3').classList.add('active');
    document.getElementById('step3').querySelector('span:last-child').classList.replace('text-gray-400', 'text-gray-600');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function submitCheckout() {
    const name = document.getElementById('customerName').value.trim();
    const phone = document.getElementById('customerPhone').value.trim();
    let address = document.getElementById('customerAddress').value.trim();
    const notes = document.getElementById('orderNotes').value.trim();
    const payment = document.getElementById('paymentMethod').value;
    const delivery = selectedDelivery;

    // Reset errors
    document.querySelectorAll('.input-field').forEach(f => f.classList.remove('error'));

    // Validate fields
    let hasError = false;
    if (!name) { document.getElementById('customerName').classList.add('error'); hasError = true; }
    if (!phone) { document.getElementById('customerPhone').classList.add('error'); hasError = true; }

    if (delivery === 'delivery') {
        if (!address) {
            document.getElementById('customerAddress').classList.add('error');
            hasError = true;
        }
        if (customerLat === null || customerLng === null) {
            alert('Mohon tentukan titik lokasi pengantaran Anda pada peta terlebih dahulu.');
            return;
        }
        if (window.DELIVERY_CONFIG.maxDeliveryDistance > 0 && currentDistanceKm > window.DELIVERY_CONFIG.maxDeliveryDistance) {
            alert(`Jarak pengantaran (${currentDistanceKm.toFixed(1)} km) melebihi batas maksimal kami (${window.DELIVERY_CONFIG.maxDeliveryDistance} km). Silakan pilih opsi Ambil di Toko.`);
            return;
        }
    } else {
        // Pickup: jika alamat kosong, isi otomatis keterangan ambil di toko
        if (!address) {
            address = 'Ambil Sendiri di Toko (' + window.DELIVERY_CONFIG.storeAddress + ')';
        }
    }

    if (hasError) {
        alert('Mohon lengkapi data yang wajib diisi.');
        return;
    }

    const cartItems = cart.getCart();
    if (cartItems.length === 0) {
        alert('Keranjang kosong!');
        return;
    }

    const btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';

    const data = {
        customer_name: name,
        customer_phone: phone,
        customer_address: address,
        notes: notes,
        payment_method: payment,
        delivery_type: delivery,
        distance_km: currentDistanceKm,
        shipping_cost: currentShippingCost,
        customer_lat: customerLat,
        customer_lng: customerLng,
        items: cartItems.map(item => ({
            id: item.id,
            nama: item.nama,
            harga: item.harga,
            quantity: item.quantity
        }))
    };

    fetch('proses_checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            cart.clearCart();
            if (typeof updateCartBadges === 'function') updateCartBadges();
            goToStep3(result.order_code);
        } else {
            if (result.require_login) {
                alert(result.message);
                window.location.href = 'login_customer.php?redirect=checkout';
                return;
            }
            alert('Error: ' + (result.message || 'Terjadi kesalahan'));
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check-circle"></i> Buat Pesanan';
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan jaringan. Silakan coba lagi.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Buat Pesanan';
    });
}

// Init
document.addEventListener('DOMContentLoaded', renderCheckoutSummary);
</script>

<?php include 'footer.php'; ?>
