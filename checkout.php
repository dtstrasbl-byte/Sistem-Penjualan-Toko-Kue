<?php
require_once 'admin/config.php';
require_once 'admin/includes/settings_functions.php';
require_once 'customer_auth.php';

$storeLat = (float)getSetting($conn, 'store_lat', '-5.425217');
$storeLng = (float)getSetting($conn, 'store_lng', '105.277040');
$storeAddress = getSetting($conn, 'address', 'Outlet IDEW BAKERY');
$weekdayClosed = getSetting($conn, 'weekday_closed', '0') === '1';
$weekendClosed = getSetting($conn, 'weekend_closed', '0') === '1';
$weekdayOpen = getSetting($conn, 'weekday_open', '08:00');
$weekdayClose = getSetting($conn, 'weekday_close', '17:00');
$weekendOpen = getSetting($conn, 'weekend_open', '10:00');
$weekendClose = getSetting($conn, 'weekend_close', '15:00');
$storeMapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($storeLat . ',' . $storeLng);

$todayDate = date('Y-m-d');
$defaultDate = $todayDate;
for ($i = 0; $i < 7; $i++) {
    $candidate = date('Y-m-d', strtotime("+$i days"));
    $dow = (int)date('N', strtotime($candidate));
    $isWknd = ($dow >= 6);
    if (($isWknd && !$weekendClosed) || (!$isWknd && !$weekdayClosed)) {
        $defaultDate = $candidate;
        break;
    }
}
$defaultDow = (int)date('N', strtotime($defaultDate));
$defaultOpen = ($defaultDow >= 6) ? $weekendOpen : $weekdayOpen;
$defaultClose = ($defaultDow >= 6) ? $weekendClose : $weekdayClose;
$defaultTime = $defaultOpen;
if ($defaultDate === $todayDate) {
    $nowHi = date('H:i');
    $twoHoursLater = date('H:i', strtotime('+2 hours'));
    // Jika hari ini sudah lewat jam tutup atau +2 jam melewati jam tutup, cari hari buka berikutnya
    if ($nowHi > $defaultClose || ($twoHoursLater > $defaultClose && strtotime('+2 hours') < strtotime('tomorrow'))) {
        for ($i = 1; $i <= 7; $i++) {
            $nextCandidate = date('Y-m-d', strtotime("+$i days"));
            $nDow = (int)date('N', strtotime($nextCandidate));
            $nIsWknd = ($nDow >= 6);
            if (($nIsWknd && !$weekendClosed) || (!$nIsWknd && !$weekdayClosed)) {
                $defaultDate = $nextCandidate;
                $defaultTime = $nIsWknd ? $weekendOpen : $weekdayOpen;
                break;
            }
        }
    } elseif ($twoHoursLater >= $defaultOpen && $twoHoursLater <= $defaultClose) {
        $defaultTime = $twoHoursLater;
    } elseif ($nowHi > $defaultOpen && $nowHi <= $defaultClose) {
        $defaultTime = $nowHi;
    }
}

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
                        <li><i class="fas fa-check mr-1"></i> Melacak status pesanan hingga siap diambil</li>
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
</style>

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
                <span class="text-xs font-semibold mt-2 text-gray-400">Pengambilan &amp; Bayar</span>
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

    <!-- Step 2: Customer Info Form (Self Pick-up Only) -->
    <div id="sectionForm" class="hidden">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <!-- Form -->
            <div class="lg:col-span-3">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                        <i class="fas fa-user text-blue-500"></i> Data Pemesan &amp; Jadwal Pengambilan
                    </h2>

                    <form id="checkoutForm" onsubmit="return false;">
                        <div class="space-y-5">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Lengkap <span class="text-red-500">*</span></label>
                                <input type="text" id="customerName" class="input-field" placeholder="Masukkan nama lengkap" value="<?php echo $isLoggedIn ? htmlspecialchars($customerData['nama']) : ''; ?>" required>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Nomor WhatsApp / Telepon <span class="text-red-500">*</span></label>
                                <input type="tel" id="customerPhone" class="input-field" placeholder="08xxxxxxxxxx" value="<?php echo $isLoggedIn ? htmlspecialchars($customerData['phone']) : ''; ?>" required>
                            </div>

                            <!-- Informasi Pengambilan di Outlet -->
                            <div class="p-4 bg-amber-50/80 border border-amber-200 rounded-2xl space-y-3">
                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                                        <i class="fas fa-store text-base"></i>
                                    </div>
                                    <div class="flex-1 text-xs text-amber-950 leading-relaxed">
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                            <p class="font-bold text-sm text-amber-950">Ambil Langsung di Outlet (Self Pick-up)</p>
                                            <span class="text-[11px] font-bold text-emerald-700 bg-emerald-100 px-2.5 py-0.5 rounded-full">Tanpa Ongkir (Rp 0)</span>
                                        </div>
                                        <p class="font-medium text-amber-900"><?php echo htmlspecialchars($storeAddress); ?></p>
                                        <div class="mt-2 pt-2 border-t border-amber-200/70 text-[11px] text-amber-800 space-y-0.5">
                                            <p><i class="fas fa-clock mr-1.5"></i><strong>Jam Buka:</strong> Sen-Jum <?php echo $weekdayClosed ? 'Tutup' : htmlspecialchars($weekdayOpen . ' - ' . $weekdayClose); ?> | Sab-Min <?php echo $weekendClosed ? 'Tutup' : htmlspecialchars($weekendOpen . ' - ' . $weekendClose); ?></p>
                                            <p><i class="fas fa-info-circle mr-1.5"></i>Pesanan dikelola bertahap oleh admin sampai berstatus <strong>"Siap Diambil"</strong> di outlet.</p>
                                        </div>
                                        <div class="mt-3">
                                            <a href="<?php echo htmlspecialchars($storeMapsUrl); ?>" target="_blank"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 rounded-lg text-xs font-semibold transition-all shadow-sm">
                                                <i class="fas fa-map-marker-alt text-red-500"></i> Petunjuk Arah Google Maps
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Jadwal Perkiraan Pengambilan -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Rencana Pengambilan di Toko <span class="text-red-500">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1" for="pickupDate">Tanggal Ambil</label>
                                        <input type="date" id="pickupDate" class="input-field" min="<?php echo $todayDate; ?>" value="<?php echo $defaultDate; ?>" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1" for="pickupTime">Perkiraan Jam Ambil</label>
                                        <input type="time" id="pickupTime" class="input-field" value="<?php echo $defaultTime; ?>" required>
                                    </div>
                                </div>
                                <div id="closedDayAlert" class="hidden mt-2 p-2.5 bg-red-50 border border-red-200 rounded-xl text-xs text-red-700 flex items-center gap-2">
                                    <i class="fas fa-exclamation-circle flex-shrink-0"></i>
                                    <span>Outlet tutup pada hari yang Anda pilih. Silakan pilih tanggal pengambilan lain.</span>
                                </div>
                                <div id="invalidHoursAlert" class="hidden mt-2 p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800 flex items-center gap-2">
                                    <i class="fas fa-clock flex-shrink-0 text-amber-600"></i>
                                    <span id="invalidHoursAlertText">Jam pengambilan berada di luar jam operasional outlet.</span>
                                </div>
                                <p class="text-[11px] text-gray-400 mt-1.5">Jadwal ini membantu tim dapur menyiapkan pesanan Anda tepat waktu sebelum Anda tiba.</p>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Catatan Pesanan</label>
                                <textarea id="orderNotes" class="input-field" rows="2" placeholder="Contoh: Tulisan ucapan di kue, permintaan lilin, dll (opsional)"></textarea>
                            </div>

                            <!-- Payment Method (QRIS & Tunai Only) -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-3">Metode Pembayaran <span class="text-red-500">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="payment-option selected" onclick="selectPayment('qris', this)">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-purple-100 flex items-center justify-center flex-shrink-0">
                                                <i class="fas fa-qrcode text-purple-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-sm text-gray-800">QRIS</p>
                                                <p class="text-xs text-gray-500">Scan QR untuk bayar</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="payment-option" onclick="selectPayment('tunai', this)">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
                                                <i class="fas fa-money-bill-wave text-emerald-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-sm text-gray-800">Tunai (Di Toko)</p>
                                                <p class="text-xs text-gray-500">Bayar di kasir saat ambil</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- QRIS QR Code Display + Upload Bukti Bayar -->
                                <div id="qrisSection" class="mt-4 animate-fadeIn space-y-4">
                                    <div class="bg-gradient-to-br from-purple-50 to-indigo-50 border-2 border-dashed border-purple-200 rounded-2xl p-6 text-center">
                                        <div class="inline-flex items-center gap-2 bg-purple-100 rounded-full px-4 py-1.5 mb-4">
                                            <i class="fas fa-qrcode text-purple-600 text-xs"></i>
                                            <span class="text-purple-700 text-xs font-bold">Scan QRIS untuk Pembayaran</span>
                                        </div>
                                        <div class="bg-white rounded-xl p-4 inline-block shadow-sm border border-purple-100 mb-3">
                                            <?php $qrisVer = file_exists('img/qris_idew_bakery.png') ? filemtime('img/qris_idew_bakery.png') : time(); ?>
                                            <img src="img/qris_idew_bakery.png?v=<?php echo $qrisVer; ?>" alt="QRIS IDEW BAKERY" class="w-56 h-56 object-contain mx-auto">
                                        </div>
                                        <p class="text-sm font-semibold text-gray-700">IDEW BAKERY</p>
                                        <p class="text-xs text-gray-500 mt-1">Scan menggunakan aplikasi e-wallet, mobile banking, atau aplikasi pembayaran yang mendukung QRIS</p>
                                    </div>

                                    <!-- Upload Bukti Pembayaran QRIS -->
                                    <div class="bg-white border border-purple-200 rounded-2xl p-4">
                                        <div class="flex items-center justify-between mb-2">
                                            <label class="text-sm font-bold text-gray-800 flex items-center gap-2" for="paymentProofInput">
                                                <i class="fas fa-receipt text-purple-600"></i> Bukti Pembayaran QRIS
                                            </label>
                                            <span class="text-[11px] font-medium text-purple-700 bg-purple-50 px-2.5 py-0.5 rounded-full">JPG/PNG/WEBP • Maks 5MB</span>
                                        </div>
                                        <p class="text-xs text-gray-500 mb-3">
                                            Unggah screenshot/foto bukti bayar agar pesanan cepat diverifikasi admin. <em>(Jika belum sempat bayar sekarang, Anda tetap bisa mengunggahnya nanti di halaman Detail Pesanan).</em>
                                        </p>

                                        <label for="paymentProofInput" id="paymentProofDropzone"
                                            class="flex flex-col items-center justify-center border-2 border-dashed border-gray-200 hover:border-purple-400 hover:bg-purple-50/40 rounded-xl p-4 cursor-pointer transition-all text-center">
                                            <div id="paymentProofPlaceholder" class="py-2">
                                                <div class="w-10 h-10 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center mx-auto mb-2">
                                                    <i class="fas fa-cloud-upload-alt"></i>
                                                </div>
                                                <p class="text-xs font-semibold text-gray-700">Klik untuk memilih gambar bukti pembayaran</p>
                                                <p class="text-[11px] text-gray-400 mt-0.5">Format JPG, JPEG, PNG, atau WEBP</p>
                                            </div>
                                            <div id="paymentProofPreviewWrap" class="hidden w-full">
                                                <img id="paymentProofPreviewImg" src="" alt="Preview Bukti Bayar" class="max-h-48 mx-auto rounded-lg shadow-sm border border-gray-200 object-contain mb-2">
                                                <p id="paymentProofFileName" class="text-xs font-semibold text-emerald-700 truncate"></p>
                                            </div>
                                        </label>
                                        <input type="file" id="paymentProofInput" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="handlePaymentProofChange(this)">
                                        <button type="button" id="btnRemoveProof" onclick="clearPaymentProof()" class="hidden mt-2 text-xs font-semibold text-red-600 hover:text-red-700 inline-flex items-center gap-1">
                                            <i class="fas fa-times-circle"></i> Hapus gambar terpilih
                                        </button>
                                    </div>
                                </div>

                                <!-- Tunai Info Display -->
                                <div id="tunaiSection" class="hidden mt-4 animate-fadeIn">
                                    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex items-start gap-3">
                                        <i class="fas fa-cash-register text-emerald-600 mt-0.5 text-base flex-shrink-0"></i>
                                        <div class="text-xs text-emerald-900 leading-relaxed">
                                            <p class="font-bold text-sm mb-0.5">Pembayaran Tunai di Kasir Outlet</p>
                                            <p>Anda dapat melakukan pembayaran tunai langsung kepada kasir di outlet IDEW BAKERY saat mengambil pesanan Anda.</p>
                                        </div>
                                    </div>
                                </div>

                                <input type="hidden" id="paymentMethod" value="qris">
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
                            <span class="text-gray-500">Metode Pengambilan</span>
                            <span class="font-semibold text-amber-700">Ambil di Toko (Rp 0)</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500">Jadwal Ambil</span>
                            <span class="font-semibold text-gray-800 text-right" id="miniPickupSchedule">-</span>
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
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 sm:p-10 text-center max-w-2xl mx-auto">
            <div class="success-checkmark w-20 h-20 mx-auto bg-gradient-to-br from-green-400 to-emerald-500 rounded-full flex items-center justify-center mb-6 shadow-lg shadow-green-500/30">
                <i class="fas fa-check text-white text-3xl"></i>
            </div>
            <h2 class="text-2xl font-extrabold text-gray-900 mb-2">Pesanan Berhasil Dibuat!</h2>
            <p class="text-gray-500 mb-6">Pesanan Anda telah masuk dan sedang menunggu konfirmasi admin.</p>

            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-dashed border-blue-200 rounded-2xl p-6 mb-6 inline-block">
                <p class="text-sm text-gray-500 mb-1">Kode Pesanan</p>
                <p class="text-3xl font-extrabold text-blue-600 tracking-wider" id="successOrderCode">ORD-XXXXXX</p>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-left text-xs text-amber-950 mb-6 space-y-1.5">
                <p><i class="fas fa-calendar-check text-amber-600 mr-1.5"></i><strong>Rencana Pengambilan:</strong> <span id="successPickupSchedule">-</span></p>
                <p><i class="fas fa-wallet text-amber-600 mr-1.5"></i><strong>Pembayaran:</strong> <span id="successPaymentLabel">-</span></p>
                <p><i class="fas fa-store text-amber-600 mr-1.5"></i><strong>Lokasi Outlet:</strong> <?php echo htmlspecialchars($storeAddress); ?></p>
            </div>

            <div id="successProofReminder" class="hidden bg-purple-50 border border-purple-200 rounded-2xl p-4 text-left text-xs text-purple-900 mb-6 flex items-start gap-2.5">
                <i class="fas fa-info-circle text-purple-600 mt-0.5 text-sm flex-shrink-0"></i>
                <div>
                    <p class="font-bold mb-0.5">Belum Mengunggah Bukti Pembayaran QRIS</p>
                    <p>Silakan unggah bukti transfer/QRIS Anda melalui tombol <strong>Pantau Status Pesanan</strong> di bawah agar admin dapat segera memproses pesanan.</p>
                </div>
            </div>

            <p class="text-sm text-gray-500 mb-8">Pantau proses pembuatan pesanan Anda di halaman <strong>Riwayat Pesanan</strong>. Anda dapat langsung mengambil pesanan ke outlet setelah status berubah menjadi <strong>Siap Diambil</strong>.</p>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="tracking.php" id="btnTrackOrder" class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-3 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-blue-500/25 transition-all">
                    <i class="fas fa-clipboard-list"></i> Pantau Status Pesanan
                </a>
                <a href="<?php echo htmlspecialchars($storeMapsUrl); ?>" target="_blank" class="inline-flex items-center justify-center gap-2 border border-amber-300 bg-amber-50 text-amber-900 px-6 py-3 rounded-xl font-semibold text-sm hover:bg-amber-100 transition-all">
                    <i class="fas fa-map-marker-alt text-red-500"></i> Lokasi Outlet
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
window.OUTLET_CONFIG = {
    weekdayClosed: <?php echo $weekdayClosed ? 'true' : 'false'; ?>,
    weekendClosed: <?php echo $weekendClosed ? 'true' : 'false'; ?>,
    weekdayOpen: <?php echo json_encode(substr(trim($weekdayOpen), 0, 5)); ?>,
    weekdayClose: <?php echo json_encode(substr(trim($weekdayClose), 0, 5)); ?>,
    weekendOpen: <?php echo json_encode(substr(trim($weekendOpen), 0, 5)); ?>,
    weekendClose: <?php echo json_encode(substr(trim($weekendClose), 0, 5)); ?>,
    todayDate: <?php echo json_encode($todayDate); ?>
};

let selectedPayment = 'qris';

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
        const itemNote = (item.note || '').trim();
        html += `
            <div class="checkout-summary-item flex items-start gap-4 py-4 border-b border-gray-50 last:border-0">
                <img src="admin/uploads/${escapeHtml(item.gambar)}" class="w-16 h-16 rounded-xl object-cover flex-shrink-0" alt="">
                <div class="flex-1 min-w-0">
                    <h4 class="font-semibold text-gray-800 text-sm">${escapeHtml(item.nama)}</h4>
                    <p class="text-xs text-gray-400 mb-1.5">${item.quantity}x ${cart.formatPrice(item.harga)}</p>
                    <div class="flex items-center gap-1.5 max-w-md bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1 focus-within:border-blue-400 focus-within:bg-white transition-colors">
                        <i class="fas fa-pen text-[10px] text-gray-400"></i>
                        <input type="text" value="${escapeHtml(itemNote)}"
                            placeholder="Catatan untuk kue ini (opsional)..."
                            onchange="updateCheckoutItemNote(${item.id}, this.value)"
                            class="w-full bg-transparent text-xs text-gray-600 focus:outline-none">
                    </div>
                </div>
                <span class="font-bold text-gray-800 text-sm whitespace-nowrap pt-1">${cart.formatPrice(subtotal)}</span>
            </div>`;
        miniHtml += `
            <div class="text-sm">
                <div class="flex items-center justify-between">
                    <span class="text-gray-600 truncate mr-2">${escapeHtml(item.nama)} x${item.quantity}</span>
                    <span class="font-semibold text-gray-800 whitespace-nowrap">${cart.formatPrice(subtotal)}</span>
                </div>
                ${itemNote ? `<p class="text-[11px] text-amber-700 italic mt-0.5 truncate"><i class="fas fa-pen mr-1 text-[9px]"></i>${escapeHtml(itemNote)}</p>` : ''}
            </div>`;
    });

    container.innerHTML = html;
    miniContainer.innerHTML = miniHtml;
    document.getElementById('checkoutTotal').textContent = cart.formatPrice(cart.getTotal());
    updateTotals();
    updatePickupPreview();
}

function updateCheckoutItemNote(productId, note) {
    cart.updateItemNote(productId, note);
    renderCheckoutSummary();
}

function handlePaymentProofChange(input) {
    const file = input.files && input.files[0];
    const placeholder = document.getElementById('paymentProofPlaceholder');
    const previewWrap = document.getElementById('paymentProofPreviewWrap');
    const previewImg = document.getElementById('paymentProofPreviewImg');
    const fileNameEl = document.getElementById('paymentProofFileName');
    const removeBtn = document.getElementById('btnRemoveProof');

    if (!file) {
        clearPaymentProof();
        return;
    }

    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    if (!allowedTypes.includes(file.type)) {
        alert('Format file tidak didukung. Gunakan gambar JPG, PNG, atau WEBP.');
        clearPaymentProof();
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert('Ukuran file terlalu besar. Maksimal 5MB.');
        clearPaymentProof();
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        previewImg.src = e.target.result;
        fileNameEl.textContent = file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB)';
        placeholder.classList.add('hidden');
        previewWrap.classList.remove('hidden');
        removeBtn.classList.remove('hidden');
    };
    reader.readAsDataURL(file);
}

function clearPaymentProof() {
    const input = document.getElementById('paymentProofInput');
    if (input) input.value = '';
    document.getElementById('paymentProofPlaceholder')?.classList.remove('hidden');
    document.getElementById('paymentProofPreviewWrap')?.classList.add('hidden');
    document.getElementById('btnRemoveProof')?.classList.add('hidden');
    const previewImg = document.getElementById('paymentProofPreviewImg');
    if (previewImg) previewImg.src = '';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

function updateTotals() {
    const subtotal = cart.getTotal();
    const subtotalEl = document.getElementById('miniSubtotal');
    const miniTotalEl = document.getElementById('miniTotal');
    if (subtotalEl) subtotalEl.textContent = cart.formatPrice(subtotal);
    if (miniTotalEl) miniTotalEl.textContent = cart.formatPrice(subtotal);
}

function isDateClosed(dateStr) {
    if (!dateStr) return false;
    const parts = dateStr.split('-');
    if (parts.length !== 3) return false;
    const dt = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    const day = dt.getDay(); // 0 = Sun, 6 = Sat
    const isWeekend = (day === 0 || day === 6);
    return (isWeekend && window.OUTLET_CONFIG.weekendClosed) || (!isWeekend && window.OUTLET_CONFIG.weekdayClosed);
}

function formatPickupSchedule(dateStr, timeStr) {
    if (!dateStr || !timeStr) return '-';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return `${dateStr} ${timeStr}`;
    const dt = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    const formattedDate = dt.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    return `${formattedDate}, ${timeStr} WIB`;
}

function getHoursForDate(dateStr) {
    if (!dateStr) return null;
    const parts = dateStr.split('-');
    if (parts.length !== 3) return null;
    const dt = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    const day = dt.getDay(); // 0 = Sun, 6 = Sat
    const isWeekend = (day === 0 || day === 6);
    return {
        isWeekend: isWeekend,
        open: isWeekend ? window.OUTLET_CONFIG.weekendOpen : window.OUTLET_CONFIG.weekdayOpen,
        close: isWeekend ? window.OUTLET_CONFIG.weekendClose : window.OUTLET_CONFIG.weekdayClose,
        dayLabel: isWeekend ? 'Sabtu - Minggu' : 'Senin - Jumat'
    };
}

function getPickupTimeError(dateStr, timeStr) {
    if (!dateStr || !timeStr || isDateClosed(dateStr)) return '';
    const hrs = getHoursForDate(dateStr);
    if (!hrs || !hrs.open || !hrs.close) return '';

    if (hrs.open <= hrs.close && (timeStr < hrs.open || timeStr > hrs.close)) {
        return `Jam pengambilan di luar jam buka outlet (${hrs.dayLabel}: ${hrs.open} - ${hrs.close} WIB).`;
    }

    if (dateStr === window.OUTLET_CONFIG.todayDate) {
        const now = new Date();
        const nowHi = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
        if (timeStr < nowHi) {
            return `Jam pengambilan hari ini (${timeStr} WIB) sudah lewat. Pilih jam setelah ${nowHi} WIB atau pilih tanggal besok.`;
        }
    }
    return '';
}

function updatePickupPreview() {
    const dateEl = document.getElementById('pickupDate');
    const timeEl = document.getElementById('pickupTime');
    const dateVal = dateEl?.value || '';
    const timeVal = timeEl?.value || '';
    const previewEl = document.getElementById('miniPickupSchedule');
    const alertEl = document.getElementById('closedDayAlert');
    const hoursAlertEl = document.getElementById('invalidHoursAlert');
    const hoursAlertTextEl = document.getElementById('invalidHoursAlertText');

    const hrs = getHoursForDate(dateVal);
    if (timeEl && hrs && hrs.open && hrs.close) {
        timeEl.min = hrs.open;
        timeEl.max = hrs.close;
    }

    if (previewEl) {
        previewEl.textContent = formatPickupSchedule(dateVal, timeVal);
    }

    const closed = isDateClosed(dateVal);
    if (alertEl) {
        alertEl.classList.toggle('hidden', !closed);
    }

    const timeErr = closed ? '' : getPickupTimeError(dateVal, timeVal);
    if (hoursAlertEl && hoursAlertTextEl) {
        if (timeErr) {
            hoursAlertTextEl.textContent = timeErr;
            hoursAlertEl.classList.remove('hidden');
        } else {
            hoursAlertEl.classList.add('hidden');
        }
    }
}

function selectPayment(method, el) {
    selectedPayment = method;
    document.getElementById('paymentMethod').value = method;
    document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
    el.classList.add('selected');

    const qrisSection = document.getElementById('qrisSection');
    const tunaiSection = document.getElementById('tunaiSection');
    if (method === 'qris') {
        qrisSection.classList.remove('hidden');
        tunaiSection.classList.add('hidden');
    } else {
        qrisSection.classList.add('hidden');
        tunaiSection.classList.remove('hidden');
    }
}

function goToStep2() {
    if (cart.getCart().length === 0) return;
    document.getElementById('sectionSummary').classList.add('hidden');
    document.getElementById('sectionForm').classList.remove('hidden');

    document.getElementById('step1').classList.remove('active');
    document.getElementById('step1').classList.add('completed');
    document.getElementById('step1').querySelector('.step-number').innerHTML = '<i class="fas fa-check text-sm"></i>';
    document.getElementById('connector1').classList.add('active');
    document.getElementById('step2').classList.add('active');
    document.getElementById('step2').querySelector('span:last-child').classList.replace('text-gray-400', 'text-gray-600');

    updateTotals();
    updatePickupPreview();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goToStep1() {
    document.getElementById('sectionForm').classList.add('hidden');
    document.getElementById('sectionSummary').classList.remove('hidden');

    document.getElementById('step1').classList.add('active');
    document.getElementById('step1').classList.remove('completed');
    document.getElementById('step1').querySelector('.step-number').textContent = '1';
    document.getElementById('connector1').classList.remove('active');
    document.getElementById('step2').classList.remove('active');
    document.getElementById('step2').querySelector('span:last-child').classList.replace('text-gray-600', 'text-gray-400');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goToStep3(orderCode, pickupDate, pickupTime, paymentMethod, hasPaymentProof) {
    document.getElementById('sectionForm').classList.add('hidden');
    document.getElementById('sectionSuccess').classList.remove('hidden');
    document.getElementById('successOrderCode').textContent = orderCode;
    document.getElementById('successPickupSchedule').textContent = formatPickupSchedule(pickupDate, pickupTime);

    const reminderEl = document.getElementById('successProofReminder');
    if (paymentMethod === 'qris') {
        document.getElementById('successPaymentLabel').textContent = hasPaymentProof
            ? 'QRIS (Bukti Pembayaran Terunggah)'
            : 'QRIS (Menunggu Bukti Pembayaran)';
        if (reminderEl) {
            reminderEl.classList.toggle('hidden', !!hasPaymentProof);
        }
    } else {
        document.getElementById('successPaymentLabel').textContent = 'Tunai (Bayar di Kasir Outlet)';
        if (reminderEl) reminderEl.classList.add('hidden');
    }

    const trackBtn = document.getElementById('btnTrackOrder');
    if (trackBtn) {
        trackBtn.href = 'tracking.php?detail=' + encodeURIComponent(orderCode);
    }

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
    const pickupDate = document.getElementById('pickupDate').value;
    const pickupTime = document.getElementById('pickupTime').value;
    const notes = document.getElementById('orderNotes').value.trim();
    const payment = document.getElementById('paymentMethod').value;

    document.querySelectorAll('.input-field').forEach(f => f.classList.remove('error'));

    let hasError = false;
    if (!name) { document.getElementById('customerName').classList.add('error'); hasError = true; }
    if (!phone) { document.getElementById('customerPhone').classList.add('error'); hasError = true; }
    if (!pickupDate) { document.getElementById('pickupDate').classList.add('error'); hasError = true; }
    if (!pickupTime) { document.getElementById('pickupTime').classList.add('error'); hasError = true; }

    if (hasError) {
        alert('Mohon lengkapi data pemesan dan jadwal pengambilan terlebih dahulu.');
        return;
    }

    if (isDateClosed(pickupDate)) {
        document.getElementById('pickupDate').classList.add('error');
        alert('Outlet tutup pada tanggal yang Anda pilih. Silakan pilih tanggal pengambilan lain.');
        return;
    }

    const pickupTimeErr = getPickupTimeError(pickupDate, pickupTime);
    if (pickupTimeErr) {
        document.getElementById('pickupTime').classList.add('error');
        updatePickupPreview();
        alert(pickupTimeErr);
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
        pickup_date: pickupDate,
        pickup_time: pickupTime,
        notes: notes,
        payment_method: payment,
        items: cartItems.map(item => ({
            id: item.id,
            nama: item.nama,
            harga: item.harga,
            quantity: item.quantity,
            note: (item.note || '').trim()
        }))
    };

    const formData = new FormData();
    formData.append('payload', JSON.stringify(data));
    const proofInput = document.getElementById('paymentProofInput');
    if (payment === 'qris' && proofInput && proofInput.files && proofInput.files[0]) {
        formData.append('payment_proof', proofInput.files[0]);
    }

    fetch('proses_checkout.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            cart.clearCart();
            clearPaymentProof();
            if (typeof updateCartBadges === 'function') updateCartBadges();
            goToStep3(result.order_code, result.pickup_date, result.pickup_time, result.payment_method, result.has_payment_proof);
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

document.addEventListener('DOMContentLoaded', function() {
    renderCheckoutSummary();
    const orderNotesEl = document.getElementById('orderNotes');
    if (orderNotesEl) {
        if (!orderNotesEl.value) {
            orderNotesEl.value = cart.getOrderNotes();
        }
        orderNotesEl.addEventListener('input', function() {
            cart.saveOrderNotes(this.value);
        });
    }
    document.getElementById('pickupDate')?.addEventListener('change', updatePickupPreview);
    document.getElementById('pickupTime')?.addEventListener('change', updatePickupPreview);
});
</script>

<?php include 'footer.php'; ?>
