<?php
require_once 'auth_check.php';
require_once 'config.php';
require_once 'includes/settings_functions.php';

// Ambil semua pengaturan
$settings = getAllSettings($conn);

// Tentukan tab aktif dari URL atau default ke 'contact'
$activeTab = $_GET['tab'] ?? 'contact';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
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
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-800">Pengaturan</h2>
                    <nav class="flex" aria-label="Breadcrumb">
                        <ol class="flex items-center space-x-2 text-gray-500 text-sm">
                            <li><a href="#" class="hover:text-blue-600">Home</a></li>
                            <li class="flex items-center space-x-2">
                                <i class="fa-solid fa-chevron-right text-xs"></i>
                                <span>Pengaturan</span>
                            </li>
                        </ol>
                    </nav>
                </div>

                <!-- Notification Messages -->
                <?php if (isset($_GET['message'])): ?>
                <div class="mb-4 p-4 rounded-lg <?php echo $_GET['success'] === 'true' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo htmlspecialchars($_GET['message']); ?>
                </div>
                <?php endif; ?>

                <!-- Settings Content -->
                <div class="bg-white rounded-xl shadow-md">
                    <div class="border-b border-gray-200">
                        <nav class="flex space-x-4 px-6 py-4" aria-label="Tabs">
                            <button onclick="showTab('contact')" 
                                    class="tab-button px-4 py-2 text-sm font-medium rounded-lg transition-colors <?php echo $activeTab === 'contact' ? 'bg-blue-50 text-blue-600' : 'text-gray-500'; ?>"
                                    data-tab="contact">
                                <i class="fa-solid fa-phone-alt mr-2"></i>Kontak
                            </button>
                            <button onclick="showTab('hours')"
                                    class="tab-button px-4 py-2 text-sm font-medium rounded-lg transition-colors <?php echo $activeTab === 'hours' ? 'bg-blue-50 text-blue-600' : 'text-gray-500'; ?>"
                                    data-tab="hours">
                                <i class="fa-solid fa-clock mr-2"></i>Jam Operasional
                            </button>
                            <button onclick="showTab('footer')"
                                    class="tab-button px-4 py-2 text-sm font-medium rounded-lg transition-colors <?php echo $activeTab === 'footer' ? 'bg-blue-50 text-blue-600' : 'text-gray-500'; ?>"
                                    data-tab="footer">
                                <i class="fa-solid fa-file-alt mr-2"></i>Footer
                            </button>
                            <button onclick="showTab('payment')"
                                    class="tab-button px-4 py-2 text-sm font-medium rounded-lg transition-colors <?php echo $activeTab === 'payment' ? 'bg-blue-50 text-blue-600' : 'text-gray-500'; ?>"
                                    data-tab="payment">
                                <i class="fa-solid fa-qrcode mr-2"></i>Pembayaran
                            </button>
                            <button onclick="showTab('delivery')"
                                    class="tab-button px-4 py-2 text-sm font-medium rounded-lg transition-colors <?php echo $activeTab === 'delivery' ? 'bg-blue-50 text-blue-600' : 'text-gray-500'; ?>"
                                    data-tab="delivery">
                                <i class="fa-solid fa-truck-fast mr-2"></i>Pengiriman & Ongkir
                            </button>
                        </nav>
                    </div>

                    <div class="p-6">
                        <!-- Contact Tab -->
                        <div id="contact" class="tab-content <?php echo $activeTab === 'contact' ? 'active' : ''; ?>">
                            <form action="process_settings.php" method="POST" class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Nomor Telepon
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-solid fa-phone text-gray-400"></i>
                                            </div>
                                            <input type="tel" name="phone" 
                                                   value="<?php echo htmlspecialchars($settings['phone'] ?? ''); ?>"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            WhatsApp
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-brands fa-whatsapp text-gray-400"></i>
                                            </div>
                                            <input type="tel" name="whatsapp" 
                                                   value="<?php echo htmlspecialchars($settings['whatsapp'] ?? ''); ?>"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Email
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-solid fa-envelope text-gray-400"></i>
                                            </div>
                                            <input type="email" name="email" 
                                                   value="<?php echo htmlspecialchars($settings['email'] ?? ''); ?>"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Alamat
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 pt-2 pointer-events-none">
                                                <i class="fa-solid fa-location-dot text-gray-400"></i>
                                            </div>
                                            <textarea name="address" rows="1"
                                                class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Google Maps URL
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="fa-solid fa-map-marker-alt text-gray-400"></i>
                                        </div>
                                        <input type="url" name="maps_url" 
                                               value="<?php echo htmlspecialchars($settings['maps_url'] ?? ''); ?>"
                                               class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                        <i class="fa-solid fa-save mr-2"></i>Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Hours Tab -->
                        <div id="hours" class="tab-content <?php echo $activeTab === 'hours' ? 'active' : ''; ?>">
    <form action="process_settings.php" method="POST" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Senin - Jumat
                </label>
                <div class="space-y-3">
                    <div class="flex items-center">
                        <input type="checkbox" name="weekday_closed" id="weekday_closed"
                               <?php echo isset($settings['weekday_closed']) && $settings['weekday_closed'] ? 'checked' : ''; ?>
                               class="h-4 w-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 mr-2">
                        <label for="weekday_closed" class="text-sm text-gray-600">Tutup</label>
                    </div>
                    <div class="flex space-x-4" id="weekday_hours">
                        <input type="time" name="weekday_open" 
                               value="<?php echo htmlspecialchars($settings['weekday_open'] ?? '08:00'); ?>"
                               class="block w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <span class="self-center">-</span>
                        <input type="time" name="weekday_close" 
                               value="<?php echo htmlspecialchars($settings['weekday_close'] ?? '17:00'); ?>"
                               class="block w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Sabtu - Minggu
                </label>
                <div class="space-y-3">
                    <div class="flex items-center">
                        <input type="checkbox" name="weekend_closed" id="weekend_closed"
                               <?php echo isset($settings['weekend_closed']) && $settings['weekend_closed'] ? 'checked' : ''; ?>
                               class="h-4 w-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 mr-2">
                        <label for="weekend_closed" class="text-sm text-gray-600">Tutup</label>
                    </div>
                    <div class="flex space-x-4" id="weekend_hours">
                        <input type="time" name="weekend_open" 
                               value="<?php echo htmlspecialchars($settings['weekend_open'] ?? '10:00'); ?>"
                               class="block w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <span class="self-center">-</span>
                        <input type="time" name="weekend_close" 
                               value="<?php echo htmlspecialchars($settings['weekend_close'] ?? '15:00'); ?>"
                               class="block w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit"
                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                <i class="fa-solid fa-save mr-2"></i>Simpan Perubahan
            </button>
        </div>
    </form>
</div>

                        <!-- Footer Tab -->
                        <div id="footer" class="tab-content <?php echo $activeTab === 'footer' ? 'active' : ''; ?>">
                            <form action="process_settings.php" method="POST" class="space-y-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Footer Text
                                    </label>
                                    <textarea name="footer_text" rows="4"
                                        class="block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($settings['footer_text'] ?? ''); ?></textarea>
                                </div>
                                <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Social Media Links
                                    </label>
                                    <div class="space-y-4">
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-brands fa-instagram text-gray-400"></i>
                                            </div>
                                            <input type="url" name="instagram" 
                                                   value="<?php echo htmlspecialchars($settings['instagram'] ?? ''); ?>"
                                                   placeholder="Instagram URL"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-brands fa-facebook text-gray-400"></i>
                                            </div>
                                            <input type="url" name="facebook" 
                                                   value="<?php echo htmlspecialchars($settings['facebook'] ?? ''); ?>"
                                                   placeholder="Facebook URL"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex justify-end">
                                    <button type="submit"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                        <i class="fa-solid fa-save mr-2"></i>Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Payment Tab -->
                        <div id="payment" class="tab-content <?php echo $activeTab === 'payment' ? 'active' : ''; ?>">
                            <div class="space-y-6">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800 mb-1">QRIS Pembayaran</h3>
                                    <p class="text-sm text-gray-500 mb-4">Upload gambar barcode QRIS yang akan ditampilkan kepada pelanggan saat memilih metode pembayaran QRIS di halaman checkout.</p>
                                </div>

                                <!-- Current QRIS Preview -->
                                <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                                    <label class="block text-sm font-medium text-gray-700 mb-3">Gambar QRIS Saat Ini</label>
                                    <div class="flex flex-col sm:flex-row items-start gap-6">
                                        <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
                                            <?php
                                            $qrisFile = '../img/qris_idew_bakery.png';
                                            $qrisExists = file_exists($qrisFile);
                                            ?>
                                            <?php if ($qrisExists): ?>
                                                <img src="../img/qris_idew_bakery.png?v=<?php echo filemtime($qrisFile); ?>" alt="QRIS" class="w-48 h-48 object-contain" id="qrisPreview">
                                            <?php else: ?>
                                                <div class="w-48 h-48 flex items-center justify-center bg-gray-100 rounded-lg" id="qrisPreviewEmpty">
                                                    <div class="text-center">
                                                        <i class="fas fa-qrcode text-4xl text-gray-300 mb-2"></i>
                                                        <p class="text-xs text-gray-400">Belum ada gambar QRIS</p>
                                                    </div>
                                                </div>
                                                <img src="" alt="QRIS" class="w-48 h-48 object-contain hidden" id="qrisPreview">
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-1">
                                            <form id="qrisUploadForm" enctype="multipart/form-data" class="space-y-4">
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-2">Upload Gambar QRIS Baru</label>
                                                    <input type="file" name="qris_image" id="qrisFileInput" accept="image/png,image/jpeg,image/jpg"
                                                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer border border-gray-300 rounded-lg">
                                                    <p class="text-xs text-gray-400 mt-1"><i class="fas fa-info-circle mr-1"></i>Format: PNG, JPG, JPEG. Maksimal 2MB. Disarankan ukuran kotak (1:1).</p>
                                                </div>
                                                <button type="submit" id="btnUploadQris"
                                                    class="px-5 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-semibold flex items-center gap-2">
                                                    <i class="fa-solid fa-upload"></i> Upload & Ganti QRIS
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Info -->
                                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                                    <div class="flex items-start gap-3">
                                        <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
                                        <div>
                                            <p class="text-sm font-semibold text-blue-800 mb-1">Informasi</p>
                                            <ul class="text-xs text-blue-600 space-y-1">
                                                <li><i class="fas fa-check mr-1"></i>Gambar ini akan tampil saat pelanggan memilih metode pembayaran QRIS di checkout</li>
                                                <li><i class="fas fa-check mr-1"></i>Pastikan gambar QRIS yang diupload jelas dan bisa di-scan</li>
                                                <li><i class="fas fa-check mr-1"></i>Anda bisa mendapatkan QRIS dari bank atau penyedia layanan pembayaran Anda</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Delivery / Ongkir Tab -->
                        <div id="delivery" class="tab-content <?php echo $activeTab === 'delivery' ? 'active' : ''; ?>">
                            <form action="process_settings.php" method="POST" class="space-y-8" id="deliverySettingsForm">
                                
                                <!-- Section 1: Lokasi Toko / Outlet -->
                                <div>
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                                        <div>
                                            <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                                                <i class="fa-solid fa-store text-blue-600"></i> Titik Lokasi Toko (Idew Bakery)
                                            </h3>
                                            <p class="text-xs text-gray-500">Koordinat toko ini menjadi titik acuan perhitungan jarak (KM) saat pelanggan memesan dengan opsi Delivery.</p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button type="button" onclick="resetToIdewBakeryLampung()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg text-xs font-semibold transition-colors border border-emerald-200">
                                                <i class="fa-solid fa-store text-emerald-600"></i> Reset ke Idew Bakery
                                            </button>
                                            <button type="button" onclick="getCurrentStoreLocation()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-xs font-semibold transition-colors border border-blue-200">
                                                <i class="fa-solid fa-crosshairs"></i> GPS Saya
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Store Address Banner Info -->
                                    <div class="mb-4 p-3 bg-gradient-to-r from-blue-50/80 to-indigo-50/80 border border-blue-200 rounded-xl flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                                            <i class="fa-solid fa-location-dot text-sm"></i>
                                        </div>
                                        <div class="text-xs text-blue-950 flex-grow">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-bold text-gray-800">Alamat Toko (IDEW BAKERY):</span>
                                                <span class="px-2 py-0.5 bg-blue-100 text-blue-700 font-semibold rounded text-[10px]">Titik Pusat Ongkir</span>
                                            </div>
                                            <p class="mt-0.5 text-gray-700 font-medium leading-relaxed"><?php echo htmlspecialchars($settings['address'] ?? 'Jl. Merbau No.33, Tj. Gading, Kec. Kedamaian, Kota Bandar Lampung, Lampung, kode pos 35128.'); ?></p>
                                        </div>
                                    </div>

                                    <!-- Search & Quick Paste Tools -->
                                    <div class="space-y-2 mb-4">
                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                            <div class="sm:col-span-8 relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 text-xs">
                                                    <i class="fa-solid fa-magnifying-glass"></i>
                                                </div>
                                                <input type="text" id="searchStoreAddress" 
                                                       placeholder="Ketik nama jalan / lokasi di peta (mis: Jl. Merbau Bandar Lampung)"
                                                       class="block w-full pl-9 pr-20 py-2 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                       onkeydown="if(event.key==='Enter'){event.preventDefault();searchStoreLocation();}">
                                                <button type="button" onclick="searchStoreLocation()" id="btnSearchStore" 
                                                        class="absolute right-1 top-1 bottom-1 px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-xs font-semibold transition-colors flex items-center gap-1">
                                                    <span>Cari</span>
                                                </button>
                                            </div>
                                            <div class="sm:col-span-4 relative">
                                                <input type="text" id="pasteCoordsInput" placeholder="Atau paste koordinat / link Maps" 
                                                       class="block w-full px-3 py-2 text-xs border border-dashed border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-gray-50/50"
                                                       oninput="handlePasteCoords(this.value)"
                                                       title="Paste koordinat (mis: -5.425217, 105.277040) atau link Google Maps di sini">
                                            </div>
                                        </div>
                                        <div id="storeSearchResultMsg" class="hidden text-xs py-1.5 px-3 rounded-lg"></div>
                                    </div>

                                    <!-- Coordinate Inputs -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-600 mb-1.5">Latitude Toko</label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 text-xs">
                                                    <i class="fa-solid fa-map-pin"></i>
                                                </div>
                                                <input type="text" name="store_lat" id="store_lat" 
                                                       value="<?php echo htmlspecialchars($settings['store_lat'] ?? '-5.425217'); ?>"
                                                       class="block w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-mono" required>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-600 mb-1.5">Longitude Toko</label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 text-xs">
                                                    <i class="fa-solid fa-map-pin"></i>
                                                </div>
                                                <input type="text" name="store_lng" id="store_lng" 
                                                       value="<?php echo htmlspecialchars($settings['store_lng'] ?? '105.277040'); ?>"
                                                       class="block w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-mono" required>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Interactive Map Container -->
                                    <div class="rounded-xl overflow-hidden border border-gray-200 shadow-sm relative">
                                        <div id="storeDeliveryMap" style="height: 320px; width: 100%; z-index: 1;"></div>
                                        <div class="absolute bottom-3 left-3 bg-white/95 backdrop-blur-sm px-3 py-1.5 rounded-lg text-xs text-gray-600 border border-gray-200 shadow-sm pointer-events-none z-10 flex items-center gap-1.5">
                                            <i class="fa-solid fa-hand-pointer text-blue-500"></i> Geser pin atau klik peta untuk mengubah lokasi toko
                                        </div>
                                    </div>
                                </div>

                                <hr class="border-gray-200">

                                <!-- Section 2: Tarif & Skema Perhitungan -->
                                <div>
                                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2 mb-1">
                                        <i class="fa-solid fa-calculator text-emerald-600"></i> Skema Tarif Ongkos Kirim
                                    </h3>
                                    <p class="text-xs text-gray-500 mb-5">Atur skema ongkir berjenjang per kilometer dan batas radius maksimal jangkauan pengiriman.</p>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <!-- Tarif Dasar -->
                                        <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-200">
                                            <label class="block text-sm font-semibold text-gray-800 mb-1">
                                                Tarif Dasar Ongkir (Rp)
                                            </label>
                                            <p class="text-xs text-gray-400 mb-2">Biaya minimum pengantaran untuk jarak awal.</p>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-500 font-semibold text-sm">
                                                    Rp
                                                </div>
                                                <input type="number" name="base_shipping_cost" id="base_shipping_cost" min="0" step="500"
                                                       value="<?php echo htmlspecialchars($settings['base_shipping_cost'] ?? '5000'); ?>"
                                                       class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-semibold" required>
                                            </div>
                                        </div>

                                        <!-- Jarak Dasar -->
                                        <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-200">
                                            <label class="block text-sm font-semibold text-gray-800 mb-1">
                                                Jarak Tarif Dasar (KM)
                                            </label>
                                            <p class="text-xs text-gray-400 mb-2">Jarak awal yang sudah dicakup dalam tarif dasar.</p>
                                            <div class="relative">
                                                <input type="number" name="base_distance_km" id="base_distance_km" min="0" step="0.5"
                                                       value="<?php echo htmlspecialchars($settings['base_distance_km'] ?? '2'); ?>"
                                                       class="block w-full pr-12 pl-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-semibold" required>
                                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-gray-500 text-sm font-semibold">
                                                    KM
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Tarif per KM Berikutnya -->
                                        <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-200">
                                            <label class="block text-sm font-semibold text-gray-800 mb-1">
                                                Tarif per KM Berikutnya (Rp/KM)
                                            </label>
                                            <p class="text-xs text-gray-400 mb-2">Biaya tambahan tiap kilometer setelah melebihi jarak dasar.</p>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-500 font-semibold text-sm">
                                                    Rp
                                                </div>
                                                <input type="number" name="per_km_cost" id="per_km_cost" min="0" step="500"
                                                       value="<?php echo htmlspecialchars($settings['per_km_cost'] ?? '2500'); ?>"
                                                       class="block w-full pl-10 pr-12 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-semibold" required>
                                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-gray-500 text-sm">
                                                    / km
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Radius Maksimal -->
                                        <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-200">
                                            <label class="block text-sm font-semibold text-gray-800 mb-1">
                                                Batas Jarak Maksimal Delivery (KM)
                                            </label>
                                            <p class="text-xs text-gray-400 mb-2">Pesanan melebihi radius ini tidak dapat diantar (diarahkan ambil sendiri).</p>
                                            <div class="relative">
                                                <input type="number" name="max_delivery_distance" id="max_delivery_distance" min="1" step="1"
                                                       value="<?php echo htmlspecialchars($settings['max_delivery_distance'] ?? '15'); ?>"
                                                       class="block w-full pr-12 pl-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-semibold" required>
                                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-gray-500 text-sm font-semibold">
                                                    KM
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Gratis Ongkir Bersyarat -->
                                        <div class="md:col-span-2 bg-gradient-to-r from-emerald-50 to-teal-50 p-4 rounded-xl border border-emerald-200">
                                            <label class="block text-sm font-semibold text-emerald-900 mb-1 flex items-center gap-2">
                                                <i class="fa-solid fa-gift text-emerald-600"></i> Gratis Ongkir (Minimal Belanja)
                                            </label>
                                            <p class="text-xs text-emerald-700 mb-2">Gratis biaya pengiriman jika subtotal belanja pelanggan mencapai nominal ini. Isi <strong>0</strong> untuk menonaktifkan.</p>
                                            <div class="relative max-w-sm">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-emerald-700 font-semibold text-sm">
                                                    Rp
                                                </div>
                                                <input type="number" name="free_shipping_min_order" id="free_shipping_min_order" min="0" step="5000"
                                                       value="<?php echo htmlspecialchars($settings['free_shipping_min_order'] ?? '0'); ?>"
                                                       class="block w-full pl-10 pr-3 py-2 bg-white border border-emerald-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 font-semibold">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Section 3: Live Preview / Simulasi Ongkir -->
                                <div class="bg-blue-50/60 rounded-xl p-5 border border-blue-200">
                                    <h4 class="text-sm font-bold text-blue-900 flex items-center gap-2 mb-3">
                                        <i class="fa-solid fa-vial"></i> Simulasi Perhitungan Ongkir (Live Preview)
                                    </h4>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                        <div>
                                            <label class="block text-xs font-semibold text-blue-800 mb-1">Coba Jarak (KM):</label>
                                            <input type="number" id="simDistance" value="4.5" min="0" step="0.5" class="w-full px-3 py-1.5 border border-blue-200 rounded-lg text-sm bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-blue-800 mb-1">Coba Total Belanja (Rp):</label>
                                            <input type="number" id="simSubtotal" value="45000" min="0" step="5000" class="w-full px-3 py-1.5 border border-blue-200 rounded-lg text-sm bg-white">
                                        </div>
                                        <div class="p-2.5 bg-white rounded-lg border border-blue-200">
                                            <p class="text-xs text-gray-500">Estimasi Biaya Ongkir:</p>
                                            <p class="text-base font-extrabold text-blue-700" id="simResult">Rp 11.250</p>
                                        </div>
                                    </div>
                                    <p class="text-xs text-blue-600 mt-2.5 font-medium" id="simExplanation">
                                        * Jarak 4.5 km: Tarif dasar (2 km = Rp 5.000) + Sisa 2.5 km x Rp 2.500 = Rp 11.250
                                    </p>
                                </div>

                                <div class="flex justify-end pt-2">
                                    <button type="submit"
                                        class="px-6 py-2.5 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition-all font-semibold text-sm shadow-md shadow-blue-500/20 flex items-center gap-2">
                                        <i class="fa-solid fa-save"></i> Simpan Pengaturan Pengiriman
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

</body>
<script>
    function showTab(tabId) {
        // Existing tab switching code
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });

        document.querySelectorAll('.tab-button').forEach(button => {
            button.classList.remove('bg-blue-50', 'text-blue-600');
            button.classList.add('text-gray-500');
        });

        document.getElementById(tabId).classList.add('active');

        const selectedButton = document.querySelector(`[data-tab="${tabId}"]`);
        if (selectedButton) {
            selectedButton.classList.remove('text-gray-500');
            selectedButton.classList.add('bg-blue-50', 'text-blue-600');
        }

        const url = new URL(window.location);
        url.searchParams.set('tab', tabId);
        window.history.pushState({}, '', url);

        // Jika tab delivery dibuka, pastikan peta terinisialisasi dan render dengan benar
        if (tabId === 'delivery') {
            setTimeout(() => {
                if (storeDeliveryMap) {
                    storeDeliveryMap.invalidateSize();
                } else {
                    initStoreDeliveryMap();
                }
            }, 100);
        }
    }

    // ==========================================
    // DELIVERY SETTINGS & LEAFLET MAP LOGIC
    // ==========================================
    let storeDeliveryMap = null;
    let storeMarker = null;
    let storeRadiusCircle = null;

    function initStoreDeliveryMap() {
        if (storeDeliveryMap) return;
        const latInput = document.getElementById('store_lat');
        const lngInput = document.getElementById('store_lng');
        const maxDistInput = document.getElementById('max_delivery_distance');
        if (!latInput || !lngInput) return;

        let lat = parseFloat(latInput.value) || -5.425217;
        let lng = parseFloat(lngInput.value) || 105.277040;
        let maxDistKm = parseFloat(maxDistInput ? maxDistInput.value : 15) || 15;

        storeDeliveryMap = L.map('storeDeliveryMap').setView([lat, lng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(storeDeliveryMap);

        // Marker Outlet
        storeMarker = L.marker([lat, lng], { draggable: true }).addTo(storeDeliveryMap);
        storeMarker.bindPopup('<b>Lokasi Toko IDEW BAKERY</b><br>Geser untuk menentukan titik akurat toko.').openPopup();

        // Lingkaran Jangkauan Pengiriman Maksimal
        storeRadiusCircle = L.circle([lat, lng], {
            color: '#2563eb',
            fillColor: '#60a5fa',
            fillOpacity: 0.15,
            weight: 2,
            radius: maxDistKm * 1000
        }).addTo(storeDeliveryMap);

        // Update saat marker digeser
        storeMarker.on('dragend', function (e) {
            const pos = e.target.getLatLng();
            updateStoreCoords(pos.lat, pos.lng);
        });

        // Update saat peta diklik
        storeDeliveryMap.on('click', function (e) {
            updateStoreCoords(e.latlng.lat, e.latlng.lng);
        });

        // Update saat input koordinat diubah manual
        latInput.addEventListener('input', updateMapFromInputs);
        lngInput.addEventListener('input', updateMapFromInputs);

        if (maxDistInput) {
            maxDistInput.addEventListener('input', function() {
                let km = parseFloat(this.value) || 15;
                if (storeRadiusCircle) {
                    storeRadiusCircle.setRadius(km * 1000);
                }
                updateSimulasiOngkir();
            });
        }

        // Pasang event listener live simulasi ongkir
        ['base_shipping_cost', 'base_distance_km', 'per_km_cost', 'free_shipping_min_order', 'simDistance', 'simSubtotal'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('input', updateSimulasiOngkir);
        });

        updateSimulasiOngkir();
    }

    function updateStoreCoords(lat, lng) {
        const latInput = document.getElementById('store_lat');
        const lngInput = document.getElementById('store_lng');
        if (latInput) latInput.value = lat.toFixed(6);
        if (lngInput) lngInput.value = lng.toFixed(6);
        if (storeMarker) storeMarker.setLatLng([lat, lng]);
        if (storeRadiusCircle) storeRadiusCircle.setLatLng([lat, lng]);
    }

    function updateMapFromInputs() {
        const lat = parseFloat(document.getElementById('store_lat')?.value);
        const lng = parseFloat(document.getElementById('store_lng')?.value);
        if (!isNaN(lat) && !isNaN(lng) && storeDeliveryMap) {
            if (storeMarker) storeMarker.setLatLng([lat, lng]);
            if (storeRadiusCircle) storeRadiusCircle.setLatLng([lat, lng]);
            storeDeliveryMap.setView([lat, lng]);
        }
    }

    function getCurrentStoreLocation() {
        if (!navigator.geolocation) {
            alert('Browser Anda tidak mendukung geolokasi GPS.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                updateStoreCoords(lat, lng);
                if (storeDeliveryMap) {
                    storeDeliveryMap.setView([lat, lng], 15);
                }
                showAlert('Koordinat GPS berhasil diperoleh!', true);
            },
            (err) => {
                alert('Gagal mengambil lokasi GPS: ' + err.message);
            },
            { enableHighAccuracy: true }
        );
    }

    // Reset posisi pin ke outlet asli Idew Bakery di Bandar Lampung
    function resetToIdewBakeryLampung() {
        const idewLat = -5.425217;
        const idewLng = 105.277040;
        updateStoreCoords(idewLat, idewLng);
        if (storeDeliveryMap) {
            storeDeliveryMap.setView([idewLat, idewLng], 16);
        }
        showAlert('Lokasi berhasil diatur ke Outlet Utama Idew Bakery (Bandar Lampung)!', true);
    }

    // Cari alamat atau nama tempat menggunakan OpenStreetMap Nominatim
    async function searchStoreLocation() {
        const queryInput = document.getElementById('searchStoreAddress');
        const query = queryInput ? queryInput.value.trim() : '';
        const msgEl = document.getElementById('storeSearchResultMsg');
        const btn = document.getElementById('btnSearchStore');

        if (!query) {
            alert('Silakan ketik nama jalan, kelurahan, atau lokasi yang ingin dicari.');
            return;
        }

        if (btn) btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
        if (msgEl) {
            msgEl.className = 'text-xs py-1.5 px-3 rounded-lg bg-blue-50 text-blue-700 block';
            msgEl.textContent = 'Mencari lokasi "' + query + '"...';
        }

        try {
            const resp = await fetch('https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(query + ', Lampung'));
            const data = await resp.json();

            let target = null;
            if (data && data.length > 0) {
                target = data[0];
            } else {
                // Coba search global tanpa keyword tambahan Lampung jika tidak ketemu
                const globalResp = await fetch('https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(query));
                const globalData = await globalResp.json();
                if (globalData && globalData.length > 0) {
                    target = globalData[0];
                }
            }

            if (target) {
                const lat = parseFloat(target.lat);
                const lon = parseFloat(target.lon);
                updateStoreCoords(lat, lon);
                if (storeDeliveryMap) {
                    storeDeliveryMap.setView([lat, lon], 16);
                }
                if (msgEl) {
                    msgEl.className = 'text-xs py-1.5 px-3 rounded-lg bg-green-50 text-green-700 block';
                    msgEl.innerHTML = '<i class="fa-solid fa-circle-check mr-1"></i> Ditemukan: <strong>' + (target.display_name.split(',').slice(0, 3).join(',')) + '</strong>';
                }
            } else {
                if (msgEl) {
                    msgEl.className = 'text-xs py-1.5 px-3 rounded-lg bg-red-50 text-red-700 block';
                    msgEl.textContent = 'Lokasi tidak ditemukan. Coba ketik nama jalan atau daerah yang lebih spesifik.';
                }
            }
        } catch (err) {
            if (msgEl) {
                msgEl.className = 'text-xs py-1.5 px-3 rounded-lg bg-red-50 text-red-700 block';
                msgEl.textContent = 'Gagal melakukan pencarian lokasi: ' + err.message;
            }
        } finally {
            if (btn) btn.innerHTML = '<span>Cari</span>';
        }
    }

    // Parsing otomatis koordinat atau URL Google Maps yang di-paste
    function handlePasteCoords(text) {
        if (!text) return;
        text = text.trim();

        // 1. Regex untuk format angka lat, lng (misal: -5.425217, 105.277040 atau -5.425217 105.277040)
        const coordRegex = /(-?\d+\.\d+)[\s,]+(-?\d+\.\d+)/;
        let match = text.match(coordRegex);

        // 2. Regex untuk URL Google Maps format !3d<lat>!4d<lng>
        if (!match) {
            const mapsRegex = /!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/;
            match = text.match(mapsRegex);
        }

        // 3. Regex untuk URL Google Maps format @<lat>,<lng>
        if (!match) {
            const atRegex = /@(-?\d+\.\d+),(-?\d+\.\d+)/;
            match = text.match(atRegex);
        }

        if (match) {
            const lat = parseFloat(match[1]);
            const lng = parseFloat(match[2]);
            if (!isNaN(lat) && !isNaN(lng)) {
                updateStoreCoords(lat, lng);
                if (storeDeliveryMap) {
                    storeDeliveryMap.setView([lat, lng], 16);
                }
                const msgEl = document.getElementById('storeSearchResultMsg');
                if (msgEl) {
                    msgEl.className = 'text-xs py-1.5 px-3 rounded-lg bg-green-50 text-green-700 block';
                    msgEl.innerHTML = `<i class="fa-solid fa-check mr-1"></i> Koordinat berhasil dipasang: <b>${lat.toFixed(6)}, ${lng.toFixed(6)}</b>`;
                }
            }
        }
    }

    function updateSimulasiOngkir() {
        const baseCost = parseFloat(document.getElementById('base_shipping_cost')?.value) || 0;
        const baseKm = parseFloat(document.getElementById('base_distance_km')?.value) || 0;
        const perKm = parseFloat(document.getElementById('per_km_cost')?.value) || 0;
        const maxKm = parseFloat(document.getElementById('max_delivery_distance')?.value) || 0;
        const freeMin = parseFloat(document.getElementById('free_shipping_min_order')?.value) || 0;

        const testDist = parseFloat(document.getElementById('simDistance')?.value) || 0;
        const testSubtotal = parseFloat(document.getElementById('simSubtotal')?.value) || 0;

        const resEl = document.getElementById('simResult');
        const expEl = document.getElementById('simExplanation');
        if (!resEl || !expEl) return;

        if (maxKm > 0 && testDist > maxKm) {
            resEl.textContent = 'Di Luar Jangkauan';
            resEl.className = 'text-base font-extrabold text-red-600';
            expEl.textContent = `* Jarak ${testDist} km melebihi batas maksimal pengantaran (${maxKm} km). Opsi pesan antar akan otomatis ditolak sistem.`;
            return;
        }

        if (freeMin > 0 && testSubtotal >= freeMin) {
            resEl.textContent = 'Gratis (Rp 0)';
            resEl.className = 'text-base font-extrabold text-emerald-600';
            expEl.textContent = `* Memenuhi syarat promo gratis ongkir (Belanja Rp ${testSubtotal.toLocaleString('id-ID')} >= Rp ${freeMin.toLocaleString('id-ID')}).`;
            return;
        }

        let totalOngkir = baseCost;
        let extraKm = 0;
        if (testDist > baseKm) {
            extraKm = testDist - baseKm;
            totalOngkir += Math.round(extraKm * perKm);
        }

        resEl.textContent = 'Rp ' + totalOngkir.toLocaleString('id-ID');
        resEl.className = 'text-base font-extrabold text-blue-700';

        if (testDist <= baseKm) {
            expEl.textContent = `* Jarak ${testDist} km masih dalam jarak dasar (${baseKm} km), hanya dikenakan tarif dasar Rp ${baseCost.toLocaleString('id-ID')}.`;
        } else {
            expEl.textContent = `* Jarak ${testDist} km: Tarif dasar (${baseKm} km = Rp ${baseCost.toLocaleString('id-ID')}) + Tambahan (${extraKm.toFixed(1)} km x Rp ${perKm.toLocaleString('id-ID')} = Rp ${(Math.round(extraKm * perKm)).toLocaleString('id-ID')}).`;
        }
    }

    function initializeOperatingHours() {
        // Get all operating hours sections
        const weekdaySection = document.getElementById('weekday_hours');
        const weekendSection = document.getElementById('weekend_hours');
        const weekdayClosed = document.getElementById('weekday_closed');
        const weekendClosed = document.getElementById('weekend_closed');

        // Function to toggle time inputs based on closed status
        function toggleTimeInputs(section, isClosed) {
            const timeInputs = section.querySelectorAll('input[type="time"]');
            timeInputs.forEach(input => {
                input.disabled = isClosed;
                // Add visual feedback
                if (isClosed) {
                    input.classList.add('bg-gray-100');
                    input.classList.add('cursor-not-allowed');
                    input.classList.add('opacity-50');
                } else {
                    input.classList.remove('bg-gray-100');
                    input.classList.remove('cursor-not-allowed');
                    input.classList.remove('opacity-50');
                }
            });
        }

        // Initialize weekday section
        if (weekdayClosed && weekdaySection) {
            toggleTimeInputs(weekdaySection, weekdayClosed.checked);
            weekdayClosed.addEventListener('change', (e) => {
                toggleTimeInputs(weekdaySection, e.target.checked);
            });
        }

        // Initialize weekend section
        if (weekendClosed && weekendSection) {
            toggleTimeInputs(weekendSection, weekendClosed.checked);
            weekendClosed.addEventListener('change', (e) => {
                toggleTimeInputs(weekendSection, e.target.checked);
            });
        }
    }

    // Function untuk update footer
    function updateFooter() {
        fetch('get_footer.php')
            .then(response => response.text())
            .then(html => {
                const footerElement = document.querySelector('footer');
                if (footerElement) {
                    footerElement.outerHTML = html;
                }
            })
            .catch(error => {
                console.error('Error updating footer:', error);
            });
    }

    // Function untuk menampilkan alert
    function showAlert(message, isSuccess) {
        // Create alert element
        const alertDiv = document.createElement('div');
        alertDiv.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg ${
            isSuccess ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
        } transition-opacity duration-500 z-50`;
        alertDiv.style.opacity = '0';
        
        // Create flex container for alert content
        const alertContent = document.createElement('div');
        alertContent.className = 'flex items-center';
        
        // Add icon
        const icon = document.createElement('i');
        icon.className = `mr-2 ${
            isSuccess ? 'fa-solid fa-check-circle' : 'fa-solid fa-exclamation-circle'
        }`;
        
        // Add message
        const messageSpan = document.createElement('span');
        messageSpan.textContent = message;
        
        // Assemble alert
        alertContent.appendChild(icon);
        alertContent.appendChild(messageSpan);
        alertDiv.appendChild(alertContent);
        document.body.appendChild(alertDiv);
        
        // Fade in
        setTimeout(() => {
            alertDiv.style.opacity = '1';
        }, 10);
        
        // Remove after 3 seconds
        setTimeout(() => {
            alertDiv.style.opacity = '0';
            setTimeout(() => {
                alertDiv.remove();
            }, 500);
        }, 3000);
    }

    // Initialize everything when DOM is loaded
    document.addEventListener('DOMContentLoaded', () => {
        // Initialize active tab
        const urlParams = new URLSearchParams(window.location.search);
        const activeTab = urlParams.get('tab') || 'contact';
        showTab(activeTab);

        // Initialize operating hours
        initializeOperatingHours();

        // Handle form submissions (exclude QRIS form)
        document.querySelectorAll('form:not(#qrisUploadForm)').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Enable disabled inputs temporarily for form submission
                const disabledInputs = form.querySelectorAll('input:disabled');
                disabledInputs.forEach(input => input.disabled = false);
                
                fetch('process_settings.php', {
                    method: 'POST',
                    body: new FormData(this)
                })
                .then(response => response.json())
                .then(data => {
                    showAlert(data.message, data.success);
                    
                    // Jika sukses dan form adalah footer, update footer
                    if (data.success && form.closest('#footer')) {
                        updateFooter();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Terjadi kesalahan saat menyimpan pengaturan', false);
                })
                .finally(() => {
                    // Re-disable inputs if necessary
                    disabledInputs.forEach(input => input.disabled = true);
                });
            });
        });

        // QRIS file preview
        const qrisInput = document.getElementById('qrisFileInput');
        if (qrisInput) {
            qrisInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = document.getElementById('qrisPreview');
                        const emptyDiv = document.getElementById('qrisPreviewEmpty');
                        if (preview) {
                            preview.src = e.target.result;
                            preview.classList.remove('hidden');
                        }
                        if (emptyDiv) emptyDiv.classList.add('hidden');
                    };
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }

        // QRIS upload form
        const qrisForm = document.getElementById('qrisUploadForm');
        if (qrisForm) {
            qrisForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const fileInput = document.getElementById('qrisFileInput');
                if (!fileInput.files || !fileInput.files[0]) {
                    showAlert('Pilih file gambar QRIS terlebih dahulu.', false);
                    return;
                }

                const file = fileInput.files[0];
                if (file.size > 2 * 1024 * 1024) {
                    showAlert('Ukuran file maksimal 2MB.', false);
                    return;
                }

                const btn = document.getElementById('btnUploadQris');
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengupload...';

                fetch('upload_qris.php', {
                    method: 'POST',
                    body: new FormData(this)
                })
                .then(res => res.json())
                .then(data => {
                    showAlert(data.message, data.success);
                    if (data.success) {
                        // Refresh preview
                        const preview = document.getElementById('qrisPreview');
                        if (preview) {
                            preview.src = '../img/qris_idew_bakery.png?v=' + Date.now();
                            preview.classList.remove('hidden');
                        }
                        const emptyDiv = document.getElementById('qrisPreviewEmpty');
                        if (emptyDiv) emptyDiv.classList.add('hidden');
                        fileInput.value = '';
                    }
                })
                .catch(() => showAlert('Terjadi kesalahan saat upload.', false))
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-upload"></i> Upload & Ganti QRIS';
                });
            });
        }
    });
</script>
<?php include 'includes/sidebar_js.php'; ?>
</html>