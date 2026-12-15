<?php
require_once 'admin/config.php';
include 'header.php';

$stmt = $db->query("SELECT setting_key, setting_value FROM settings");
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Hero Section -->
    <div class="text-center mb-12">
        <div class="inline-flex items-center gap-2 bg-blue-50 rounded-full px-4 py-1.5 mb-4">
            <i class="fas fa-envelope text-blue-500 text-xs"></i>
            <span class="text-blue-600 text-sm font-semibold">Hubungi Kami</span>
        </div>
        <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-3">Hubungi Kami</h1>
        <p class="text-gray-500 max-w-lg mx-auto">Kami siap membantu Anda dengan pertanyaan dan pesanan kue</p>
    </div>

    <div class="grid md:grid-cols-2 gap-8">
        <!-- Contact Information -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
            <h3 class="text-xl font-bold text-gray-900 mb-8">Informasi Kontak</h3>

            <div class="space-y-6">
                <!-- Address -->
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center flex-shrink-0 shadow-lg shadow-blue-500/20">
                        <i class="fas fa-location-dot text-white text-sm"></i>
                    </div>
                    <div>
                        <h5 class="font-semibold text-gray-900 text-sm mb-1">Alamat</h5>
                        <p class="text-gray-500 text-sm leading-relaxed">
                            <?php echo nl2br(htmlspecialchars($settings['address'] ?? 'Jl. Contoh No. 123')); ?>
                        </p>
                    </div>
                </div>

                <!-- Phone -->
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center flex-shrink-0 shadow-lg shadow-emerald-500/20">
                        <i class="fas fa-phone text-white text-sm"></i>
                    </div>
                    <div>
                        <h5 class="font-semibold text-gray-900 text-sm mb-1">Telepon</h5>
                        <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($settings['phone'] ?? '+62 21 1234 5678'); ?></p>
                    </div>
                </div>

                <!-- Email -->
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center flex-shrink-0 shadow-lg shadow-amber-500/20">
                        <i class="fas fa-envelope text-white text-sm"></i>
                    </div>
                    <div>
                        <h5 class="font-semibold text-gray-900 text-sm mb-1">Email</h5>
                        <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($settings['email'] ?? 'info@tokokue.com'); ?></p>
                    </div>
                </div>

                <!-- Operating Hours -->
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-purple-500 to-indigo-600 flex items-center justify-center flex-shrink-0 shadow-lg shadow-purple-500/20">
                        <i class="fas fa-clock text-white text-sm"></i>
                    </div>
                    <div>
                        <h5 class="font-semibold text-gray-900 text-sm mb-1">Jam Operasional</h5>
                        <p class="text-gray-500 text-sm leading-relaxed">
                            Senin - Jumat: <?php echo htmlspecialchars($settings['weekday_open'] ?? '08:00'); ?> — <?php echo htmlspecialchars($settings['weekday_close'] ?? '20:00'); ?><br>
                            Sabtu - Minggu: <?php echo htmlspecialchars($settings['weekend_open'] ?? '09:00'); ?> — <?php echo htmlspecialchars($settings['weekend_close'] ?? '21:00'); ?>
                        </p>
                    </div>
                </div>
            </div>

            <?php
            $waNumber = formatWhatsAppNumber($settings['whatsapp'] ?? ($settings['phone'] ?? ''));
            if (!empty($waNumber)):
            ?>
            <div class="mt-8">
                <a href="https://wa.me/<?php echo htmlspecialchars($waNumber); ?>" target="_blank" rel="noopener noreferrer"
                   class="flex items-center justify-center gap-2 w-full bg-gradient-to-r from-green-500 to-emerald-600 text-white py-3.5 px-6 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-green-500/25 transition-all">
                    <i class="fab fa-whatsapp text-lg"></i>
                    Chat via WhatsApp
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Map Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
            <div class="flex-grow relative min-h-[400px]">
                <iframe
                    src="<?php echo htmlspecialchars($settings['maps_url'] ?? 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3971.945726773968!2d105.27703997498423!3d-5.425216994554081!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e40db2ef3611db3%3A0xb5ea5034e9994c2a!2sIdew%20bakery!5e0!3m2!1sid!2sid!4v1736926857016!5m2!1sid!2sid'); ?>"
                    class="absolute inset-0 w-full h-full border-0"
                    allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
            <div class="p-4 bg-white border-t border-gray-100">
                <a href="<?php echo htmlspecialchars(!empty($settings['maps_url']) ? $settings['maps_url'] : 'https://www.google.com/maps?q=-5.425217,105.277040'); ?>"
                   target="_blank"
                   class="flex items-center justify-center gap-2 w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white py-3 px-4 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-blue-500/25 transition-all">
                    <i class="fas fa-expand text-xs"></i>
                    Lihat Peta Lebih Besar
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>