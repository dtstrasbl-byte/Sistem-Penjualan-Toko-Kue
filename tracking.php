<?php
require_once 'admin/config.php';
require_once 'admin/includes/settings_functions.php';
require_once 'customer_auth.php';

$storeLat = (float)getSetting($conn, 'store_lat', '-5.425217');
$storeLng = (float)getSetting($conn, 'store_lng', '105.277040');
$storeAddress = getSetting($conn, 'address', 'Outlet IDEW BAKERY');
$storeMapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($storeLat . ',' . $storeLng);
$storeWhatsApp = getStoreWhatsApp($db);

// Redirect ke login jika belum login
if (!isCustomerLoggedIn()) {
    header('Location: login_customer.php?redirect=tracking');
    exit;
}

include 'header.php';

$customer = getCustomerData();

// Ambil semua pesanan pelanggan
$activeOrders = [];
$completedOrders = [];
try {
    $stmt = $db->prepare("SELECT o.*, (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count FROM orders o WHERE o.customer_id = ? ORDER BY o.created_at DESC");
    $stmt->execute([$customer['id']]);
    $allOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($allOrders as $order) {
        if (in_array($order['status'], ['selesai', 'dibatalkan'])) {
            $completedOrders[] = $order;
        } else {
            $activeOrders[] = $order;
        }
    }
} catch (PDOException $e) {
    // Silent
}

// Detail pesanan jika ada parameter ?detail=ORDER_CODE
$detailOrder = null;
$detailItems = [];
if (isset($_GET['detail'])) {
    try {
        $stmt = $db->prepare("SELECT * FROM orders WHERE order_code = ? AND customer_id = ?");
        $stmt->execute([trim($_GET['detail']), $customer['id']]);
        $detailOrder = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($detailOrder) {
            $stmt2 = $db->prepare("SELECT oi.*, k.gambar FROM order_items oi LEFT JOIN kue k ON oi.kue_id = k.id WHERE oi.order_id = ?");
            $stmt2->execute([$detailOrder['id']]);
            $detailItems = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        $detailOrder = null;
    }
}

// Status config
$statusConfig = [
    'pending'      => ['label' => 'Menunggu Konfirmasi', 'color' => 'amber',   'icon' => 'clock',        'step' => 1],
    'diproses'     => ['label' => 'Sedang Diproses',     'color' => 'blue',    'icon' => 'cog',          'step' => 2],
    'siap_diambil' => ['label' => 'Siap Diambil',        'color' => 'indigo',  'icon' => 'store',        'step' => 3],
    'selesai'      => ['label' => 'Selesai',             'color' => 'emerald', 'icon' => 'check-circle', 'step' => 4],
    'dibatalkan'   => ['label' => 'Dibatalkan',          'color' => 'red',     'icon' => 'times-circle', 'step' => 0],
];

$paymentLabels = [
    'qris'     => 'QRIS',
    'tunai'    => 'Tunai (Bayar di Toko)',
    'transfer' => 'Transfer Bank',
    'cod'      => 'Bayar di Tempat (COD)',
];
?>

<style>
    .order-card { transition: all 0.3s ease; border: 1px solid #f1f5f9; }
    .order-card:hover { transform: translateY(-3px); box-shadow: 0 12px 40px rgba(0,0,0,0.08); border-color: #e2e8f0; }
    .tab-filter { transition: all 0.25s ease; }
    .tab-filter.active {
        background: linear-gradient(135deg, #3b82f6, #6366f1);
        color: white;
        box-shadow: 0 4px 15px rgba(59, 130, 246, 0.35);
    }
    .tab-filter:not(.active):hover { background: #f1f5f9; color: #1e293b; }
    .timeline-step { position: relative; }
    .timeline-step .timeline-dot {
        width: 40px; height: 40px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        background: #f1f5f9; color: #94a3b8;
        font-size: 14px; z-index: 2; position: relative;
        transition: all 0.3s ease;
    }
    .timeline-step.active .timeline-dot {
        background: linear-gradient(135deg, #3b82f6, #6366f1);
        color: white; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
    }
    .timeline-step.completed .timeline-dot {
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: white; box-shadow: 0 4px 15px rgba(34, 197, 94, 0.3);
    }
    .timeline-step.cancelled .timeline-dot {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
    }
    .timeline-connector { height: 3px; flex: 1; background: #e2e8f0; transition: background 0.3s ease; }
    .timeline-connector.done { background: linear-gradient(90deg, #22c55e, #3b82f6); }
    .tracking-card { transition: all 0.3s ease; }
    .tracking-card:hover { transform: translateY(-2px); box-shadow: 0 10px 40px rgba(0,0,0,0.08); }
    .badge-count {
        min-width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center;
        border-radius: 9999px; font-size: 11px; font-weight: 700; padding: 0 6px;
    }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .animate-card { animation: fadeUp 0.4s ease-out forwards; opacity: 0; }
</style>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

<?php if ($detailOrder):
    // ===== DETAIL VIEW =====
    $currentStatus = $detailOrder['status'];
    $cfg = $statusConfig[$currentStatus] ?? $statusConfig['pending'];
    $currentStep = $cfg['step'];
    $isCancelled = $currentStatus === 'dibatalkan';
?>
    <!-- Back Button -->
    <a href="tracking.php" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-blue-600 font-semibold mb-6 transition-colors group">
        <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i> Kembali ke Riwayat Pesanan
    </a>

    <div class="space-y-6">
        <!-- Status Badge & Timeline -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 tracking-card">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Kode Pesanan</p>
                    <h2 class="text-2xl font-extrabold text-gray-900"><?php echo htmlspecialchars($detailOrder['order_code']); ?></h2>
                </div>
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold
                    bg-<?php echo $cfg['color']; ?>-50 text-<?php echo $cfg['color']; ?>-700 border border-<?php echo $cfg['color']; ?>-200">
                    <i class="fas fa-<?php echo $cfg['icon']; ?>"></i>
                    <?php echo $cfg['label']; ?>
                </span>
            </div>

            <?php if (!$isCancelled): ?>
            <div class="flex items-center justify-between px-4">
                <?php
                $steps = [
                    ['label' => 'Menunggu',     'icon' => 'clock', 'step' => 1],
                    ['label' => 'Diproses',     'icon' => 'cog',   'step' => 2],
                    ['label' => 'Siap Diambil', 'icon' => 'store', 'step' => 3],
                    ['label' => 'Selesai',      'icon' => 'check', 'step' => 4],
                ];
                foreach ($steps as $i => $s):
                    $isCompleted = $s['step'] < $currentStep;
                    $isActive = $s['step'] === $currentStep;
                    $stepClass = $isCompleted ? 'completed' : ($isActive ? 'active' : '');
                ?>
                <div class="timeline-step <?php echo $stepClass; ?> flex flex-col items-center">
                    <div class="timeline-dot">
                        <?php if ($isCompleted): ?>
                            <i class="fas fa-check"></i>
                        <?php else: ?>
                            <i class="fas fa-<?php echo $s['icon']; ?>"></i>
                        <?php endif; ?>
                    </div>
                    <span class="text-xs font-semibold mt-2 text-center <?php echo ($isCompleted || $isActive) ? 'text-gray-700' : 'text-gray-400'; ?>">
                        <?php echo $s['label']; ?>
                    </span>
                </div>
                <?php if ($i < count($steps) - 1): ?>
                    <div class="timeline-connector <?php echo ($s['step'] < $currentStep) ? 'done' : ''; ?> mx-2"></div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php if ($currentStatus === 'pending'):
                $isLockedByProof = in_array($detailOrder['payment_method'], ['qris', 'transfer'], true) && !empty($detailOrder['payment_proof']);
            ?>
            <div class="mt-6 bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-amber-900 flex items-start gap-3">
                    <i class="fas fa-clock text-amber-600 mt-0.5 text-sm flex-shrink-0"></i>
                    <span>Pesanan Anda telah diterima dan sedang <strong>menunggu konfirmasi admin</strong>.</span>
                </div>
                <?php if (!$isLockedByProof): ?>
                <button type="button"
                    onclick="openCancelModal('<?php echo htmlspecialchars($detailOrder['order_code'], ENT_QUOTES); ?>')"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-white hover:bg-red-50 text-red-600 border border-red-200 hover:border-red-300 rounded-xl text-xs font-bold whitespace-nowrap shadow-sm transition-all">
                    <i class="fas fa-times-circle"></i> Batalkan Pesanan
                </button>
                <?php endif; ?>
            </div>
            <?php if ($isLockedByProof):
                $cancelWaMsg = "Halo Admin IDEW BAKERY, saya ingin mengajukan pembatalan untuk pesanan {$detailOrder['order_code']} (bukti pembayaran sudah terunggah). Mohon bantuannya, terima kasih.";
                $cancelWaUrl = !empty($storeWhatsApp) ? ('https://wa.me/' . $storeWhatsApp . '?text=' . rawurlencode($cancelWaMsg)) : '';
            ?>
            <div class="mt-3 bg-slate-50 border border-slate-200 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-slate-600 flex items-start gap-2.5">
                    <i class="fas fa-lock text-slate-400 mt-0.5 flex-shrink-0"></i>
                    <span>Pembatalan mandiri dikunci karena <strong>bukti pembayaran sudah diunggah</strong>. Hubungi Admin jika ingin membatalkan pesanan &amp; konfirmasi pengembalian dana.</span>
                </div>
                <?php if ($cancelWaUrl): ?>
                <a href="<?php echo htmlspecialchars($cancelWaUrl); ?>" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold whitespace-nowrap shadow-sm transition-all">
                    <i class="fab fa-whatsapp text-sm"></i> Hubungi Admin
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php elseif ($currentStatus === 'diproses'): ?>
            <div class="mt-6 bg-blue-50 border border-blue-200 rounded-xl p-4 text-xs text-blue-900 flex items-start gap-3">
                <i class="fas fa-cog text-blue-600 mt-0.5 text-sm flex-shrink-0"></i>
                <span>Pesanan Anda sudah dikonfirmasi dan <strong>sedang disiapkan</strong> oleh tim dapur kami.</span>
            </div>
            <?php elseif ($currentStatus === 'siap_diambil'): ?>
            <div class="mt-6 bg-indigo-50 border border-indigo-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3 text-xs text-indigo-950">
                    <i class="fas fa-store text-indigo-600 mt-0.5 text-base flex-shrink-0"></i>
                    <div>
                        <p class="font-bold text-sm text-indigo-900 mb-0.5">Pesanan Siap Diambil di Outlet!</p>
                        <p>Silakan datang ke toko dan tunjukkan kode pesanan <strong><?php echo htmlspecialchars($detailOrder['order_code']); ?></strong> kepada kasir.</p>
                    </div>
                </div>
                <a href="<?php echo htmlspecialchars($storeMapsUrl); ?>" target="_blank"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold whitespace-nowrap shadow-sm transition-all">
                    <i class="fas fa-map-marker-alt"></i> Petunjuk Arah
                </a>
            </div>
            <?php elseif ($currentStatus === 'selesai'): ?>
            <div class="mt-6 bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-xs text-emerald-900 flex items-start gap-3">
                <i class="fas fa-check-circle text-emerald-600 mt-0.5 text-sm flex-shrink-0"></i>
                <span>Pesanan telah diambil dan <strong>selesai</strong>. Terima kasih telah berbelanja di IDEW BAKERY!</span>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div class="bg-red-50 rounded-xl p-4 text-center">
                <p class="text-red-600 font-semibold text-sm"><i class="fas fa-ban mr-2"></i>Pesanan ini telah dibatalkan</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Order Details Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Customer Info -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 tracking-card">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-user text-blue-500"></i> Info Pemesan
                </h3>
                <div class="space-y-3">
                    <div class="flex items-start gap-3">
                        <i class="fas fa-user-tag text-gray-400 mt-1 w-5 text-center"></i>
                        <div>
                            <p class="text-xs text-gray-400">Nama</p>
                            <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($detailOrder['customer_name']); ?></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <i class="fas fa-phone text-gray-400 mt-1 w-5 text-center"></i>
                        <div>
                            <p class="text-xs text-gray-400">Telepon</p>
                            <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($detailOrder['customer_phone']); ?></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <i class="fas fa-store text-gray-400 mt-1 w-5 text-center"></i>
                        <div>
                            <p class="text-xs text-gray-400">Metode Pengambilan</p>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 mt-0.5">
                                <i class="fas fa-store"></i> Ambil di Outlet IDEW BAKERY
                            </span>
                        </div>
                    </div>
                    <?php if (!empty($detailOrder['pickup_date'])): ?>
                    <div class="flex items-start gap-3">
                        <i class="fas fa-calendar-check text-gray-400 mt-1 w-5 text-center"></i>
                        <div>
                            <p class="text-xs text-gray-400">Jadwal Perkiraan Pengambilan</p>
                            <p class="text-sm font-semibold text-gray-800">
                                <?php echo date('d M Y', strtotime($detailOrder['pickup_date'])); ?>
                                <?php if (!empty($detailOrder['pickup_time'])): ?>
                                    • <?php echo htmlspecialchars($detailOrder['pickup_time']); ?> WIB
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="flex items-start gap-3">
                        <i class="fas fa-map-marker-alt text-gray-400 mt-1 w-5 text-center"></i>
                        <div>
                            <p class="text-xs text-gray-400">Lokasi Pengambilan</p>
                            <p class="text-sm font-semibold text-gray-800"><?php echo nl2br(htmlspecialchars($storeAddress)); ?></p>
                            <a href="<?php echo htmlspecialchars($storeMapsUrl); ?>" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline mt-1">
                                <i class="fas fa-external-link-alt text-[10px]"></i> Buka di Google Maps
                            </a>
                        </div>
                    </div>
                    <?php if ($detailOrder['notes']): ?>
                    <div class="flex items-start gap-3">
                        <i class="fas fa-sticky-note text-gray-400 mt-1 w-5 text-center"></i>
                        <div>
                            <p class="text-xs text-gray-400">Catatan</p>
                            <p class="text-sm text-gray-700"><?php echo nl2br(htmlspecialchars($detailOrder['notes'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payment Info -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 tracking-card">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-credit-card text-emerald-500"></i> Info Pembayaran
                </h3>
                <div class="space-y-3">
                    <div class="flex items-start gap-3">
                        <i class="fas fa-wallet text-gray-400 mt-1 w-5 text-center"></i>
                        <div>
                            <p class="text-xs text-gray-400">Metode</p>
                            <p class="text-sm font-semibold text-gray-800"><?php echo $paymentLabels[$detailOrder['payment_method']] ?? $detailOrder['payment_method']; ?></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <i class="fas fa-calendar text-gray-400 mt-1 w-5 text-center"></i>
                        <div>
                            <p class="text-xs text-gray-400">Tanggal Pesan</p>
                            <p class="text-sm font-semibold text-gray-800"><?php echo date('d M Y, H:i', strtotime($detailOrder['created_at'])); ?></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <i class="fas fa-sync-alt text-gray-400 mt-1 w-5 text-center"></i>
                        <div>
                            <p class="text-xs text-gray-400">Terakhir Diperbarui</p>
                            <p class="text-sm font-semibold text-gray-800"><?php echo date('d M Y, H:i', strtotime($detailOrder['updated_at'])); ?></p>
                        </div>
                    </div>

                    <?php if (in_array($detailOrder['payment_method'], ['qris', 'transfer'], true)): ?>
                    <div class="pt-3 mt-3 border-t border-gray-100">
                        <div class="flex items-center justify-between mb-2">
                            <p class="text-xs font-bold text-gray-700 uppercase tracking-wider">Bukti Pembayaran</p>
                            <?php if (!empty($detailOrder['payment_proof'])): ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fas fa-check-circle"></i> Terunggah
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <i class="fas fa-exclamation-circle"></i> Belum Diunggah
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($detailOrder['payment_proof'])): ?>
                            <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 text-center">
                                <a href="admin/uploads/<?php echo htmlspecialchars($detailOrder['payment_proof']); ?>" target="_blank" rel="noopener noreferrer" class="inline-block group">
                                    <img src="admin/uploads/<?php echo htmlspecialchars($detailOrder['payment_proof']); ?>"
                                         alt="Bukti Pembayaran"
                                         class="max-h-48 mx-auto rounded-lg object-contain border border-gray-200 bg-white shadow-sm group-hover:opacity-90 transition-opacity">
                                    <span class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-blue-600 group-hover:underline">
                                        <i class="fas fa-up-right-from-square text-[10px]"></i> Lihat Ukuran Penuh
                                    </span>
                                </a>
                            </div>
                            <?php if ($currentStatus === 'pending'): ?>
                            <div class="mt-3">
                                <button type="button" onclick="document.getElementById('reuploadBox').classList.toggle('hidden')"
                                    class="text-xs font-semibold text-purple-600 hover:text-purple-800 inline-flex items-center gap-1">
                                    <i class="fas fa-upload"></i> Ganti Bukti Pembayaran
                                </button>
                                <div id="reuploadBox" class="hidden mt-2">
                                    <form onsubmit="submitTrackingProof(event, '<?php echo htmlspecialchars($detailOrder['order_code'], ENT_QUOTES); ?>')" class="space-y-2 bg-purple-50/60 border border-purple-200 rounded-xl p-3">
                                        <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required
                                            class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-purple-600 file:text-white hover:file:bg-purple-700">
                                        <button type="submit" class="w-full py-2 px-3 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5">
                                            <i class="fas fa-cloud-upload-alt"></i> Simpan Bukti Baru
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php elseif ($currentStatus === 'pending'): ?>
                            <div class="bg-purple-50 border border-purple-200 rounded-xl p-4 space-y-3">
                                <p class="text-xs text-purple-900 leading-relaxed">
                                    Silakan selesaikan pembayaran QRIS dan unggah screenshot/foto bukti bayar agar pesanan Anda segera diproses admin.
                                </p>
                                <?php if ($detailOrder['payment_method'] === 'qris'): ?>
                                <div>
                                    <button type="button" onclick="document.getElementById('trackingQrisModal').classList.toggle('hidden')"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold text-purple-700 bg-white border border-purple-200 hover:bg-purple-100 px-3 py-1.5 rounded-lg transition-colors shadow-sm">
                                        <i class="fas fa-qrcode"></i> Tampilkan Kode QRIS Toko
                                    </button>
                                    <div id="trackingQrisModal" class="hidden mt-3 bg-white border border-purple-100 rounded-xl p-3 text-center">
                                        <?php $qrisVerTrack = file_exists('img/qris_idew_bakery.png') ? filemtime('img/qris_idew_bakery.png') : time(); ?>
                                        <img src="img/qris_idew_bakery.png?v=<?php echo $qrisVerTrack; ?>" alt="QRIS IDEW BAKERY" class="w-44 h-44 object-contain mx-auto">
                                        <p class="text-[11px] font-semibold text-gray-700 mt-1">IDEW BAKERY — Total: Rp <?php echo number_format($detailOrder['total_amount'], 0, ',', '.'); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <form onsubmit="submitTrackingProof(event, '<?php echo htmlspecialchars($detailOrder['order_code'], ENT_QUOTES); ?>')" class="space-y-2.5 pt-1">
                                    <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required
                                        class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-purple-600 file:text-white hover:file:bg-purple-700 cursor-pointer">
                                    <p class="text-[11px] text-purple-700">Format JPG, PNG, atau WEBP (maks. 5MB)</p>
                                    <button type="submit" class="w-full py-2.5 px-4 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center justify-center gap-2">
                                        <i class="fas fa-cloud-upload-alt"></i> Unggah Bukti Pembayaran
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-gray-400 italic">Tidak ada bukti pembayaran yang diunggah.</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Order Items -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden tracking-card">
            <div class="p-6 border-b border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-box text-amber-500"></i> Detail Pesanan
                </h3>
            </div>
            <div class="divide-y divide-gray-50">
                <?php 
                $subtotalCalc = 0;
                foreach ($detailItems as $oi): 
                    $subtotalCalc += $oi['subtotal'];
                ?>
                <div class="flex items-center gap-4 p-5">
                    <?php if ($oi['gambar']): ?>
                    <img src="admin/uploads/<?php echo htmlspecialchars($oi['gambar']); ?>" class="w-14 h-14 rounded-xl object-cover flex-shrink-0" alt="">
                    <?php else: ?>
                    <div class="w-14 h-14 rounded-xl bg-gray-100 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-birthday-cake text-gray-300"></i>
                    </div>
                    <?php endif; ?>
                    <div class="flex-1 min-w-0">
                        <h4 class="font-semibold text-gray-800 text-sm"><?php echo htmlspecialchars($oi['product_name']); ?></h4>
                        <p class="text-xs text-gray-400"><?php echo $oi['quantity']; ?>x Rp <?php echo number_format($oi['unit_price'], 0, ',', '.'); ?></p>
                        <?php if (!empty($oi['notes'])): ?>
                            <p class="text-xs text-amber-800 bg-amber-50 border border-amber-100 rounded-lg px-2.5 py-1 mt-1.5 inline-block">
                                <i class="fas fa-pen mr-1 text-[10px] text-amber-600"></i><?php echo htmlspecialchars($oi['notes']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <span class="font-bold text-gray-800 text-sm whitespace-nowrap">Rp <?php echo number_format($oi['subtotal'], 0, ',', '.'); ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Breakdown Subtotal + Total -->
            <div class="p-6 bg-gradient-to-r from-blue-50 to-indigo-50 border-t border-blue-100 space-y-2.5">
                <div class="flex justify-between items-center text-sm">
                    <span class="text-gray-600">Subtotal Produk</span>
                    <span class="font-semibold text-gray-800">Rp <?php echo number_format($subtotalCalc, 0, ',', '.'); ?></span>
                </div>
                <div class="flex justify-between items-center text-sm">
                    <span class="text-gray-600">Pengambilan</span>
                    <span class="font-semibold text-emerald-600">Ambil di Toko (Rp 0)</span>
                </div>
                <div class="border-t border-blue-200/60 pt-3 flex justify-between items-center">
                    <span class="text-base font-bold text-gray-800">Total Pembayaran</span>
                    <span class="text-2xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                        Rp <?php echo number_format($detailOrder['total_amount'], 0, ',', '.'); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- ===== ORDER HISTORY LIST VIEW ===== -->
    <div class="text-center mb-8">
        <div class="inline-flex items-center gap-2 bg-blue-50 rounded-full px-4 py-1.5 mb-4">
            <i class="fas fa-shopping-bag text-blue-500 text-xs"></i>
            <span class="text-blue-600 text-sm font-semibold">Riwayat Pesanan</span>
        </div>
        <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-3">Riwayat Pesanan Anda</h1>
        <p class="text-gray-500 max-w-lg mx-auto">Pantau semua pesanan aktif dan riwayat belanja Anda di IDEW BAKERY</p>
    </div>

    <!-- Tab Filters -->
    <div class="flex gap-3 mb-8 justify-center flex-wrap">
        <button onclick="filterOrders('aktif')" id="tab-aktif"
            class="tab-filter active px-5 py-2.5 rounded-xl font-semibold text-sm text-gray-600 flex items-center gap-2">
            <i class="fas fa-spinner"></i> Pesanan Aktif
            <?php if (count($activeOrders) > 0): ?>
                <span class="badge-count bg-white/30 text-current"><?php echo count($activeOrders); ?></span>
            <?php endif; ?>
        </button>
        <button onclick="filterOrders('selesai')" id="tab-selesai"
            class="tab-filter px-5 py-2.5 rounded-xl font-semibold text-sm text-gray-600 flex items-center gap-2">
            <i class="fas fa-check-circle"></i> Selesai / Dibatalkan
            <?php if (count($completedOrders) > 0): ?>
                <span class="badge-count bg-gray-100 text-gray-600"><?php echo count($completedOrders); ?></span>
            <?php endif; ?>
        </button>
    </div>

    <!-- Active Orders -->
    <div id="section-aktif">
        <?php if (empty($activeOrders)): ?>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                <div class="w-20 h-20 bg-emerald-50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-double text-emerald-400 text-3xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-700 mb-2">Tidak Ada Pesanan Aktif</h3>
                <p class="text-gray-500 text-sm mb-6">Semua pesanan Anda sudah selesai diproses.</p>
                <a href="products.php" class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-2.5 rounded-xl text-sm font-semibold hover:shadow-lg hover:shadow-blue-500/25 transition-all">
                    <i class="fas fa-shopping-bag"></i> Belanja Sekarang
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($activeOrders as $idx => $order):
                    $cfg = $statusConfig[$order['status']] ?? $statusConfig['pending'];
                ?>
                <div class="order-card bg-white rounded-2xl shadow-sm p-5 animate-card" style="animation-delay: <?php echo $idx * 0.08; ?>s">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-<?php echo $cfg['color']; ?>-50 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-<?php echo $cfg['icon']; ?> text-<?php echo $cfg['color']; ?>-500 text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900"><?php echo htmlspecialchars($order['order_code']); ?></h3>
                                <p class="text-xs text-gray-400 mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span><i class="fas fa-calendar-alt mr-1"></i><?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?></span>
                                    <span>•</span>
                                    <span><?php echo $order['item_count']; ?> item</span>
                                    <span>•</span>
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-md">
                                        <i class="fas fa-store text-[10px]"></i> Ambil di Toko
                                    </span>
                                    <?php if (!empty($order['pickup_date'])): ?>
                                        <span>•</span>
                                        <span class="text-blue-600 font-medium">
                                            Ambil: <?php echo date('d M', strtotime($order['pickup_date'])); ?><?php echo !empty($order['pickup_time']) ? ', ' . htmlspecialchars($order['pickup_time']) : ''; ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (in_array($order['payment_method'], ['qris', 'transfer'], true) && $order['status'] === 'pending'): ?>
                                        <span>•</span>
                                        <?php if (!empty($order['payment_proof'])): ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                                                <i class="fas fa-receipt text-[10px]"></i> Bukti Terunggah
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-purple-700 bg-purple-50 px-2 py-0.5 rounded-md">
                                                <i class="fas fa-upload text-[10px]"></i> Belum Upload Bukti QRIS
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold
                                bg-<?php echo $cfg['color']; ?>-50 text-<?php echo $cfg['color']; ?>-700 border border-<?php echo $cfg['color']; ?>-200">
                                <i class="fas fa-<?php echo $cfg['icon']; ?>"></i> <?php echo $cfg['label']; ?>
                            </span>
                            <span class="font-extrabold text-gray-900 whitespace-nowrap">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                            <?php
                            $canSelfCancelList = ($order['status'] === 'pending') && !(in_array($order['payment_method'], ['qris', 'transfer'], true) && !empty($order['payment_proof']));
                            if ($canSelfCancelList):
                            ?>
                            <button type="button"
                                onclick="openCancelModal('<?php echo htmlspecialchars($order['order_code'], ENT_QUOTES); ?>')"
                                class="inline-flex items-center gap-1 text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 px-2.5 py-1 rounded-lg font-semibold text-xs transition-colors whitespace-nowrap">
                                <i class="fas fa-times-circle text-[11px]"></i> Batalkan
                            </button>
                            <?php endif; ?>
                            <a href="tracking.php?detail=<?php echo urlencode($order['order_code']); ?>"
                                class="inline-flex items-center gap-1.5 text-blue-600 hover:text-blue-800 font-semibold text-sm transition-colors whitespace-nowrap">
                                Detail <i class="fas fa-chevron-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Completed Orders -->
    <div id="section-selesai" class="hidden">
        <?php if (empty($completedOrders)): ?>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-box-open text-gray-300 text-3xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-700 mb-2">Belum Ada Riwayat</h3>
                <p class="text-gray-500 text-sm">Pesanan yang sudah selesai atau dibatalkan akan muncul di sini.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($completedOrders as $idx => $order):
                    $cfg = $statusConfig[$order['status']] ?? $statusConfig['pending'];
                ?>
                <div class="order-card bg-white rounded-2xl shadow-sm p-5 animate-card" style="animation-delay: <?php echo $idx * 0.08; ?>s">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-<?php echo $cfg['color']; ?>-50 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-<?php echo $cfg['icon']; ?> text-<?php echo $cfg['color']; ?>-500 text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900"><?php echo htmlspecialchars($order['order_code']); ?></h3>
                                <p class="text-xs text-gray-400 mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span><i class="fas fa-calendar-alt mr-1"></i><?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?></span>
                                    <span>•</span>
                                    <span><?php echo $order['item_count']; ?> item</span>
                                    <span>•</span>
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-md">
                                        <i class="fas fa-store text-[10px]"></i> Ambil di Toko
                                    </span>
                                    <?php if (!empty($order['pickup_date'])): ?>
                                        <span>•</span>
                                        <span class="text-blue-600 font-medium">
                                            Ambil: <?php echo date('d M', strtotime($order['pickup_date'])); ?><?php echo !empty($order['pickup_time']) ? ', ' . htmlspecialchars($order['pickup_time']) : ''; ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (in_array($order['payment_method'], ['qris', 'transfer'], true) && $order['status'] === 'pending'): ?>
                                        <span>•</span>
                                        <?php if (!empty($order['payment_proof'])): ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                                                <i class="fas fa-receipt text-[10px]"></i> Bukti Terunggah
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-purple-700 bg-purple-50 px-2 py-0.5 rounded-md">
                                                <i class="fas fa-upload text-[10px]"></i> Belum Upload Bukti QRIS
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 sm:gap-4">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold
                                bg-<?php echo $cfg['color']; ?>-50 text-<?php echo $cfg['color']; ?>-700 border border-<?php echo $cfg['color']; ?>-200">
                                <i class="fas fa-<?php echo $cfg['icon']; ?>"></i> <?php echo $cfg['label']; ?>
                            </span>
                            <span class="font-extrabold text-gray-900 whitespace-nowrap">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                            <a href="tracking.php?detail=<?php echo urlencode($order['order_code']); ?>"
                                class="inline-flex items-center gap-1.5 text-blue-600 hover:text-blue-800 font-semibold text-sm transition-colors whitespace-nowrap">
                                Detail <i class="fas fa-chevron-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

<?php endif; ?>
</div>

<!-- Modal Konfirmasi Pembatalan Pesanan -->
<div id="cancelOrderModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target===this)closeCancelModal()">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-gray-100">
        <div class="p-6">
            <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mb-4">
                <i class="fas fa-exclamation-triangle text-lg"></i>
            </div>
            <h3 class="text-lg font-extrabold text-gray-900 mb-1">Batalkan Pesanan Ini?</h3>
            <p class="text-xs text-gray-500 leading-relaxed mb-4">
                Anda akan membatalkan pesanan <strong id="cancelModalOrderCode" class="text-gray-800"></strong>. Stok kue akan dikembalikan dan pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali.
            </p>
            <div>
                <label for="cancelReasonInput" class="block text-xs font-semibold text-gray-700 mb-1.5">Alasan Pembatalan <span class="text-gray-400 font-normal">(opsional)</span></label>
                <input type="text" id="cancelReasonInput" maxlength="200"
                    placeholder="Contoh: Salah pilih menu / ingin ubah jadwal ambil"
                    class="w-full px-3.5 py-2.5 text-xs border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:border-red-400 focus:ring-2 focus:ring-red-500/15 transition-all">
            </div>
        </div>
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeCancelModal()" id="btnCancelModalClose"
                class="px-4 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-100 text-gray-700 text-xs font-semibold transition-colors">
                Kembali
            </button>
            <button type="button" onclick="confirmCancelOrder()" id="btnConfirmCancelOrder"
                class="px-4 py-2 rounded-xl bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-700 hover:to-rose-700 text-white text-xs font-bold shadow-sm transition-all inline-flex items-center gap-1.5">
                <i class="fas fa-times-circle"></i> Ya, Batalkan Pesanan
            </button>
        </div>
    </div>
</div>

<script>
let pendingCancelOrderCode = '';

function openCancelModal(orderCode) {
    pendingCancelOrderCode = orderCode;
    document.getElementById('cancelModalOrderCode').textContent = orderCode;
    document.getElementById('cancelReasonInput').value = '';
    document.getElementById('cancelOrderModal').classList.remove('hidden');
}

function closeCancelModal() {
    document.getElementById('cancelOrderModal').classList.add('hidden');
    pendingCancelOrderCode = '';
}

function confirmCancelOrder() {
    if (!pendingCancelOrderCode) return;

    const btn = document.getElementById('btnConfirmCancelOrder');
    const closeBtn = document.getElementById('btnCancelModalClose');
    const reason = document.getElementById('cancelReasonInput').value.trim();
    const originalHtml = btn.innerHTML;

    btn.disabled = true;
    closeBtn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membatalkan...';

    fetch('batalkan_pesanan.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            order_code: pendingCancelOrderCode,
            reason: reason
        })
    })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.message || 'Gagal membatalkan pesanan.');
            btn.disabled = false;
            closeBtn.disabled = false;
            btn.innerHTML = originalHtml;
            closeCancelModal();
        }
    })
    .catch(() => {
        alert('Terjadi kesalahan jaringan. Silakan coba lagi.');
        btn.disabled = false;
        closeBtn.disabled = false;
        btn.innerHTML = originalHtml;
    });
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeCancelModal();
    }
});
function filterOrders(tab) {
    document.getElementById('section-aktif').classList.add('hidden');
    document.getElementById('section-selesai').classList.add('hidden');
    document.getElementById('tab-aktif').classList.remove('active');
    document.getElementById('tab-selesai').classList.remove('active');

    document.getElementById('section-' + tab).classList.remove('hidden');
    document.getElementById('tab-' + tab).classList.add('active');

    // Re-trigger animations
    document.querySelectorAll('#section-' + tab + ' .animate-card').forEach(card => {
        card.style.animation = 'none';
        card.offsetHeight;
        card.style.animation = '';
    });
}

function submitTrackingProof(event, orderCode) {
    event.preventDefault();
    const form = event.target;
    const fileInput = form.querySelector('input[name="payment_proof"]');
    const submitBtn = form.querySelector('button[type="submit"]');

    if (!fileInput || !fileInput.files || !fileInput.files[0]) {
        alert('Pilih gambar bukti pembayaran terlebih dahulu.');
        return;
    }

    const file = fileInput.files[0];
    if (file.size > 5 * 1024 * 1024) {
        alert('Ukuran file maksimal 5MB.');
        return;
    }

    const originalHtml = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengunggah...';

    const formData = new FormData();
    formData.append('order_code', orderCode);
    formData.append('payment_proof', file);

    fetch('upload_bukti_bayar.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.message || 'Gagal mengunggah bukti pembayaran.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHtml;
        }
    })
    .catch(() => {
        alert('Terjadi kesalahan jaringan. Silakan coba lagi.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalHtml;
    });
}
</script>

<?php include 'footer.php'; ?>
