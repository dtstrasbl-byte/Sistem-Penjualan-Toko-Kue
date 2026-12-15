<?php
// Get settings from database if not already set
if (!isset($settings)) {
    require_once 'admin/config.php';
    $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
?>
<footer class="relative mt-16 overflow-hidden">
    <!-- Gradient top border -->
    <div class="h-1 bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500"></div>

    <div class="bg-gradient-to-b from-slate-900 to-slate-950 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">

                <!-- About Section -->
                <div class="lg:col-span-1">
                    <div class="flex items-center gap-2.5 mb-5">
                        <img src="img/logo.png" alt="IDEW BAKERY" class="w-9 h-9 rounded-lg object-cover shadow-lg shadow-blue-500/20">
                        <span class="text-xl font-extrabold bg-gradient-to-r from-blue-400 to-indigo-400 bg-clip-text text-transparent">IDEW BAKERY</span>
                    </div>
                    <p class="text-slate-400 text-sm leading-relaxed">
                        <?php echo htmlspecialchars($settings['footer_text'] ?? 'Toko Kue menyediakan berbagai macam kue tradisional dan modern dengan kualitas terbaik.'); ?>
                    </p>
                </div>

                <!-- Quick Links -->
                <div>
                    <h5 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-5">Menu</h5>
                    <ul class="space-y-3">
                        <li><a href="index.php" class="text-slate-400 hover:text-blue-400 text-sm transition-colors flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-slate-600"></i>Beranda</a></li>
                        <li><a href="products.php" class="text-slate-400 hover:text-blue-400 text-sm transition-colors flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-slate-600"></i>Menu Kue</a></li>
                        <li><a href="about.php" class="text-slate-400 hover:text-blue-400 text-sm transition-colors flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-slate-600"></i>Tentang Kami</a></li>
                        <li><a href="testimoni.php" class="text-slate-400 hover:text-blue-400 text-sm transition-colors flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-slate-600"></i>Testimoni</a></li>
                        <li><a href="kontak.php" class="text-slate-400 hover:text-blue-400 text-sm transition-colors flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-slate-600"></i>Kontak</a></li>
                    </ul>
                </div>

                <!-- Contact Section -->
                <div>
                    <h5 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-5">Kontak</h5>
                    <ul class="space-y-4">
                        <li class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-phone-alt text-blue-400 text-xs"></i>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500 mb-0.5">Telepon</p>
                                <p class="text-sm text-slate-300"><?php echo htmlspecialchars($settings['phone'] ?? '(021) 1234567'); ?></p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-envelope text-blue-400 text-xs"></i>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500 mb-0.5">Email</p>
                                <p class="text-sm text-slate-300"><?php echo htmlspecialchars($settings['email'] ?? 'info@tokokue.com'); ?></p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-map-marker-alt text-blue-400 text-xs"></i>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500 mb-0.5">Alamat</p>
                                <p class="text-sm text-slate-300"><?php echo htmlspecialchars($settings['address'] ?? 'Jl. Contoh No. 123'); ?></p>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Operating Hours -->
                <div>
                    <h5 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-5">Jam Operasional</h5>
                    <div class="space-y-3">
                        <div class="bg-white/5 rounded-xl p-4 border border-white/5">
                            <div class="flex items-center gap-2 mb-2">
                                <i class="fas fa-calendar-day text-blue-400 text-xs"></i>
                                <span class="text-xs font-semibold text-slate-400 uppercase">Senin - Jumat</span>
                            </div>
                            <?php if (isset($settings['weekday_closed']) && $settings['weekday_closed']): ?>
                                <p class="text-red-400 font-semibold text-sm">Tutup</p>
                            <?php else: ?>
                                <p class="text-slate-200 font-semibold text-sm">
                                    <?php echo htmlspecialchars($settings['weekday_open'] ?? '08:00'); ?> —
                                    <?php echo htmlspecialchars($settings['weekday_close'] ?? '20:00'); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="bg-white/5 rounded-xl p-4 border border-white/5">
                            <div class="flex items-center gap-2 mb-2">
                                <i class="fas fa-calendar-week text-purple-400 text-xs"></i>
                                <span class="text-xs font-semibold text-slate-400 uppercase">Sabtu - Minggu</span>
                            </div>
                            <?php if (isset($settings['weekend_closed']) && $settings['weekend_closed']): ?>
                                <p class="text-red-400 font-semibold text-sm">Tutup</p>
                            <?php else: ?>
                                <p class="text-slate-200 font-semibold text-sm">
                                    <?php echo htmlspecialchars($settings['weekend_open'] ?? '09:00'); ?> —
                                    <?php echo htmlspecialchars($settings['weekend_close'] ?? '21:00'); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Social Media & Copyright -->
            <div class="mt-12 pt-8 border-t border-white/5">
                <div class="flex flex-col md:flex-row justify-between items-center gap-6">
                    <p class="text-slate-500 text-sm">&copy; <?php echo date('Y'); ?> IDEW BAKERY. All rights reserved.</p>
                    <div class="flex items-center gap-4">
                        <?php if (!empty($settings['facebook'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['facebook']); ?>"
                           class="w-10 h-10 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-slate-400 hover:bg-blue-500/20 hover:text-blue-400 hover:border-blue-500/30 transition-all duration-300" target="_blank">
                            <i class="fab fa-facebook-f text-sm"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($settings['instagram'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['instagram']); ?>"
                           class="w-10 h-10 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-slate-400 hover:bg-pink-500/20 hover:text-pink-400 hover:border-pink-500/30 transition-all duration-300" target="_blank">
                            <i class="fab fa-instagram text-sm"></i>
                        </a>
                        <?php endif; ?>
                        <?php
                        $footerWa = formatWhatsAppNumber($settings['whatsapp'] ?? '');
                        if (!empty($footerWa)):
                        ?>
                        <a href="https://wa.me/<?php echo htmlspecialchars($footerWa); ?>" rel="noopener noreferrer"
                           class="w-10 h-10 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-slate-400 hover:bg-green-500/20 hover:text-green-400 hover:border-green-500/30 transition-all duration-300" target="_blank">
                            <i class="fab fa-whatsapp text-sm"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
</body>
</html>