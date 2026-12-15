<?php
require_once 'auth_check.php';
require_once 'config.php';
require_once 'includes/settings_functions.php';

if (!isset($_GET['id'])) { header('Location: pesanan.php'); exit; }
$id = (int)$_GET['id'];

$stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) { header('Location: pesanan.php'); exit; }

$stmt2 = $db->prepare("SELECT oi.*, k.gambar FROM order_items oi LEFT JOIN kue k ON oi.kue_id=k.id WHERE oi.order_id=?");
$stmt2->execute([$id]);
$items = $stmt2->fetchAll(PDO::FETCH_ASSOC);

$storeAddress = getSetting($conn, 'address', 'Outlet IDEW BAKERY');

$sCfg = [
    'pending'      => ['Menunggu Konfirmasi', 'amber',   'clock'],
    'diproses'     => ['Sedang Diproses',     'blue',    'cog'],
    'siap_diambil' => ['Siap Diambil',        'indigo',  'store'],
    'selesai'      => ['Selesai',             'emerald', 'check-circle'],
    'dibatalkan'   => ['Dibatalkan',          'red',     'times-circle']
];
$pLbl = [
    'qris'     => 'QRIS',
    'tunai'    => 'Tunai (Bayar di Toko)',
    'transfer' => 'Transfer Bank',
    'cod'      => 'Bayar di Tempat (COD)'
];
$cfg = $sCfg[$order['status']] ?? $sCfg['pending'];
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';

// Normalize Indonesian WhatsApp number & prepare contextual message
$rawWa = preg_replace('/[^0-9]/', '', $order['customer_phone']);
if (strpos($rawWa, '0') === 0) {
    $rawWa = '62' . substr($rawWa, 1);
}
$waMessage = "Halo Kak {$order['customer_name']}, ";
if ($order['status'] === 'siap_diambil') {
    $waMessage .= "pesanan kue Anda ({$order['order_code']}) di IDEW BAKERY sudah selesai dan SIAP DIAMBIL di outlet kami. Silakan tunjukkan kode pesanan saat pengambilan ya kak. Terima kasih!";
} elseif ($order['status'] === 'diproses') {
    $waMessage .= "pesanan kue Anda ({$order['order_code']}) di IDEW BAKERY sudah kami konfirmasi dan sedang diproses. Kami akan kabari kembali jika sudah siap diambil ya kak!";
} else {
    $waMessage .= "terkait pesanan Anda ({$order['order_code']}) di IDEW BAKERY.";
}
$waUrl = 'https://wa.me/' . $rawWa . '?text=' . rawurlencode($waMessage);

// Next stage helper for staged workflow
$nextStageMap = [
    'pending'      => ['diproses',     'Konfirmasi & Proses Pesanan',      'bg-blue-600 hover:bg-blue-700',       'cog'],
    'diproses'     => ['siap_diambil', 'Tandai Siap Diambil di Toko',      'bg-indigo-600 hover:bg-indigo-700',   'store'],
    'siap_diambil' => ['selesai',      'Tandai Selesai (Sudah Diambil)',   'bg-emerald-600 hover:bg-emerald-700', 'check-circle'],
];
$nextStage = $nextStageMap[$order['status']] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Detail Pesanan <?php echo htmlspecialchars($order['order_code']);?> - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');body{font-family:'Inter',sans-serif;}
    @media print{#sidebar,.no-print{display:none!important;}#mainContent{margin-left:0!important;}}</style>
</head>
<body class="bg-gray-50">
<div class="min-h-screen flex">
    <?php include 'includes/sidebar.php'; ?>
    <main id="mainContent" class="ml-64 flex-1 transition-all duration-300">
        <div class="p-8">
            <div class="flex justify-between items-center mb-6 no-print">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Detail Pesanan</h2>
                    <p class="text-sm text-gray-500">Dashboard &gt; <a href="pesanan.php" class="text-blue-600 hover:underline">Pesanan</a> &gt; <?php echo htmlspecialchars($order['order_code']);?></p>
                </div>
                <div class="flex gap-2">
                    <button onclick="window.print()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium"><i class="fas fa-print mr-2"></i>Cetak</button>
                    <a href="pesanan.php" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium"><i class="fas fa-arrow-left mr-2"></i>Kembali</a>
                </div>
            </div>

            <?php if($msg==='updated'):?>
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-6 no-print flex items-center gap-2">
                <i class="fas fa-check-circle"></i> Status pesanan berhasil diperbarui!
            </div>
            <?php endif;?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left: Order Info -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Status & Update -->
                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <div>
                                <p class="text-sm text-gray-500">Kode Pesanan</p>
                                <h3 class="text-xl font-extrabold text-gray-900"><?php echo htmlspecialchars($order['order_code']);?></h3>
                            </div>
                            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold bg-<?php echo $cfg[1];?>-100 text-<?php echo $cfg[1];?>-700">
                                <i class="fas fa-<?php echo $cfg[2];?>"></i> <?php echo $cfg[0];?>
                            </span>
                        </div>

                        <hr class="my-4 no-print">

                        <?php if ($nextStage):
                            $needsQrisProofWarning = ($order['status'] === 'pending' && in_array($order['payment_method'], ['qris', 'transfer'], true) && empty($order['payment_proof']));
                        ?>
                        <div class="mb-4 no-print flex flex-wrap items-center justify-between gap-3 bg-slate-50 border border-slate-200 rounded-xl p-3.5">
                            <div class="text-xs text-slate-600">
                                <span class="font-semibold text-slate-800">Tahap Berikutnya:</span> Lanjutkan pesanan ke status selanjutnya.
                                <?php if ($needsQrisProofWarning): ?>
                                    <span class="block text-amber-700 font-semibold mt-0.5"><i class="fas fa-exclamation-triangle mr-1"></i>Pelanggan belum mengunggah bukti bayar QRIS.</span>
                                <?php endif; ?>
                            </div>
                            <form method="POST" action="update_status.php" <?php echo $needsQrisProofWarning ? 'onsubmit="return confirm(\'Pelanggan belum mengunggah bukti pembayaran QRIS. Yakin tetap ingin mengonfirmasi pesanan ini?\');"' : ''; ?>>
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <input type="hidden" name="status" value="<?php echo $nextStage[0]; ?>">
                                <button type="submit" class="px-4 py-2 text-white rounded-lg text-xs font-bold shadow-sm transition-all flex items-center gap-1.5 <?php echo $nextStage[2]; ?>">
                                    <i class="fas fa-<?php echo $nextStage[3]; ?>"></i> <?php echo $nextStage[1]; ?>
                                </button>
                            </form>
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="update_status.php" class="flex flex-wrap items-center gap-3 no-print">
                            <input type="hidden" name="order_id" value="<?php echo $order['id'];?>">
                            <label class="text-sm font-semibold text-gray-700">Ubah Status Manual:</label>
                            <select name="status" class="flex-1 min-w-[200px] px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                                <?php foreach($sCfg as $k=>$v):?>
                                <option value="<?php echo $k;?>" <?php echo $order['status']===$k?'selected':'';?>><?php echo $v[0];?></option>
                                <?php endforeach;?>
                            </select>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-semibold"><i class="fas fa-save mr-1"></i>Update</button>
                        </form>
                    </div>

                    <!-- Items -->
                    <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                        <div class="p-6 border-b"><h3 class="text-lg font-bold text-gray-900"><i class="fas fa-box text-amber-500 mr-2"></i>Item Pesanan</h3></div>
                        <div class="divide-y">
                            <?php foreach($items as $oi):?>
                            <div class="flex items-center gap-4 p-5">
                                <?php if($oi['gambar']):?>
                                <img src="uploads/<?php echo htmlspecialchars($oi['gambar']);?>" class="w-14 h-14 rounded-xl object-cover" alt="">
                                <?php else:?>
                                <div class="w-14 h-14 rounded-xl bg-gray-100 flex items-center justify-center"><i class="fas fa-birthday-cake text-gray-300"></i></div>
                                <?php endif;?>
                                <div class="flex-1">
                                    <h4 class="font-semibold text-gray-800 text-sm"><?php echo htmlspecialchars($oi['product_name']);?></h4>
                                    <p class="text-xs text-gray-400"><?php echo $oi['quantity'];?>x Rp <?php echo number_format($oi['unit_price'],0,',','.');?></p>
                                    <?php if (!empty($oi['notes'])): ?>
                                        <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1 mt-1.5 inline-block">
                                            <i class="fas fa-pen mr-1 text-[10px] text-amber-600"></i>Catatan: <?php echo htmlspecialchars($oi['notes']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <span class="font-bold text-gray-800 text-sm">Rp <?php echo number_format($oi['subtotal'],0,',','.');?></span>
                            </div>
                            <?php endforeach;?>
                        </div>
                        <!-- Breakdown Subtotal + Total -->
                        <div class="p-6 bg-gradient-to-r from-blue-50 to-indigo-50 border-t border-blue-100 space-y-2">
                            <?php 
                            $itemsTotal = 0;
                            foreach($items as $oi) { $itemsTotal += $oi['subtotal']; }
                            ?>
                            <div class="flex justify-between items-center text-sm text-gray-600">
                                <span>Subtotal Produk</span>
                                <span class="font-semibold text-gray-800">Rp <?php echo number_format($itemsTotal,0,',','.');?></span>
                            </div>
                            <div class="flex justify-between items-center text-sm text-gray-600">
                                <span>Pengambilan</span>
                                <span class="font-semibold text-emerald-600">Ambil di Toko (Rp 0)</span>
                            </div>
                            <div class="border-t border-blue-200/60 pt-2 flex justify-between items-center">
                                <span class="text-base font-bold text-gray-800">Total Pembayaran</span>
                                <span class="text-2xl font-extrabold text-blue-600">Rp <?php echo number_format($order['total_amount'],0,',','.');?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Customer Info -->
                <div class="space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i class="fas fa-user text-blue-500"></i> Info Pelanggan &amp; Pengambilan
                        </h3>
                        <div class="space-y-4 text-sm">
                            <div>
                                <p class="text-gray-400 text-xs">Nama</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($order['customer_name']);?></p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Telepon / WhatsApp</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($order['customer_phone']);?></p>
                                <div class="mt-2 no-print">
                                    <a href="<?php echo htmlspecialchars($waUrl); ?>" target="_blank"
                                       class="inline-flex items-center justify-center gap-2 w-full py-2.5 px-4 bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all">
                                        <i class="fab fa-whatsapp text-sm"></i>
                                        <?php echo $order['status'] === 'siap_diambil' ? 'Kabari Pesanan Siap Diambil (WA)' : 'Hubungi Pelanggan via WhatsApp'; ?>
                                    </a>
                                </div>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Metode Pengambilan</p>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900 mt-1">
                                    <i class="fas fa-store"></i> Ambil Sendiri di Toko
                                </span>
                            </div>
                            <?php if(!empty($order['pickup_date'])): ?>
                            <div>
                                <p class="text-gray-400 text-xs">Jadwal Perkiraan Pengambilan</p>
                                <p class="font-bold text-indigo-700 mt-0.5">
                                    <i class="fas fa-calendar-check mr-1"></i>
                                    <?php echo date('d M Y', strtotime($order['pickup_date'])); ?>
                                    <?php if(!empty($order['pickup_time'])): ?>
                                        • <?php echo htmlspecialchars($order['pickup_time']); ?> WIB
                                    <?php endif; ?>
                                </p>
                            </div>
                            <?php endif; ?>
                            <div>
                                <p class="text-gray-400 text-xs">Lokasi Outlet</p>
                                <p class="font-medium text-gray-700 text-xs leading-relaxed"><?php echo nl2br(htmlspecialchars($storeAddress));?></p>
                            </div>
                            <?php if($order['notes']):?>
                            <div>
                                <p class="text-gray-400 text-xs">Catatan Pelanggan</p>
                                <p class="text-gray-700 bg-gray-50 p-2.5 rounded-lg border border-gray-100 mt-1"><?php echo nl2br(htmlspecialchars($order['notes']));?></p>
                            </div>
                            <?php endif;?>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4"><i class="fas fa-credit-card text-emerald-500 mr-2"></i>Pembayaran</h3>
                        <div class="space-y-4 text-sm">
                            <div><p class="text-gray-400 text-xs">Metode</p><p class="font-semibold text-gray-800"><?php echo $pLbl[$order['payment_method']]??$order['payment_method'];?></p></div>
                            <?php if (in_array($order['payment_method'], ['qris', 'transfer'], true)): ?>
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <p class="text-gray-400 text-xs">Bukti Pembayaran</p>
                                    <?php if (!empty($order['payment_proof'])): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fas fa-check-circle"></i> Sudah Diunggah
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <i class="fas fa-clock"></i> Belum Ada
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($order['payment_proof'])): ?>
                                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 text-center">
                                        <button type="button" onclick="openProofModal('uploads/<?php echo htmlspecialchars($order['payment_proof'], ENT_QUOTES); ?>')" class="group block w-full">
                                            <img src="uploads/<?php echo htmlspecialchars($order['payment_proof']); ?>"
                                                 alt="Bukti Pembayaran"
                                                 class="max-h-56 mx-auto rounded-lg object-contain bg-white border border-gray-200 shadow-sm group-hover:opacity-90 transition-opacity">
                                            <span class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-blue-600 group-hover:underline no-print">
                                                <i class="fas fa-magnifying-glass-plus text-[11px]"></i> Klik untuk Perbesar
                                            </span>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div class="bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-xl p-3 flex items-start gap-2">
                                        <i class="fas fa-exclamation-circle mt-0.5 text-amber-600"></i>
                                        <span>Pelanggan belum mengunggah bukti pembayaran QRIS.</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <div><p class="text-gray-400 text-xs">Tanggal Pesan</p><p class="font-semibold text-gray-800"><?php echo date('d M Y, H:i',strtotime($order['created_at']));?></p></div>
                            <div><p class="text-gray-400 text-xs">Terakhir Update</p><p class="font-semibold text-gray-800"><?php echo date('d M Y, H:i',strtotime($order['updated_at']));?></p></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php include 'includes/sidebar_js.php'; ?>
<!-- Lightbox Modal Bukti Pembayaran -->
<div id="proofLightbox" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4 no-print" onclick="if(event.target===this)closeProofModal()">
    <div class="relative max-w-3xl w-full bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b">
            <h4 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                <i class="fas fa-receipt text-emerald-600"></i> Bukti Pembayaran — <?php echo htmlspecialchars($order['order_code']); ?>
            </h4>
            <div class="flex items-center gap-3">
                <a id="proofLightboxDownload" href="#" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-blue-600 hover:underline">
                    <i class="fas fa-up-right-from-square mr-1"></i>Buka Tab Baru
                </a>
                <button type="button" onclick="closeProofModal()" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="p-4 bg-gray-900 flex items-center justify-center max-h-[80vh] overflow-auto">
            <img id="proofLightboxImg" src="" alt="Bukti Pembayaran" class="max-h-[74vh] w-auto object-contain rounded-lg">
        </div>
    </div>
</div>
<script>
function openProofModal(src) {
    document.getElementById('proofLightboxImg').src = src;
    document.getElementById('proofLightboxDownload').href = src;
    document.getElementById('proofLightbox').classList.remove('hidden');
}
function closeProofModal() {
    document.getElementById('proofLightbox').classList.add('hidden');
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeProofModal();
});
</script>
</body></html>
