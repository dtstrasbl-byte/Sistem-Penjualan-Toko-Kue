<?php
require_once 'auth_check.php';
require_once 'config.php';

if (!isset($_GET['id'])) { header('Location: pesanan.php'); exit; }
$id = (int)$_GET['id'];

$stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) { header('Location: pesanan.php'); exit; }

$stmt2 = $db->prepare("SELECT oi.*, k.gambar FROM order_items oi LEFT JOIN kue k ON oi.kue_id=k.id WHERE oi.order_id=?");
$stmt2->execute([$id]);
$items = $stmt2->fetchAll(PDO::FETCH_ASSOC);

$sCfg = [
    'pending'=>['Menunggu Konfirmasi','amber','clock'],
    'diproses'=>['Sedang Diproses','blue','cog'],
    'dikirim'=>['Sedang Dikirim','indigo','truck'],
    'selesai'=>['Selesai','emerald','check-circle'],
    'dibatalkan'=>['Dibatalkan','red','times-circle']
];
$pLbl = ['transfer'=>'Transfer Bank','cod'=>'Bayar di Tempat (COD)','qris'=>'QRIS'];
$cfg = $sCfg[$order['status']];
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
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
                    <p class="text-sm text-gray-500">Dashboard > <a href="pesanan.php" class="text-blue-600 hover:underline">Pesanan</a> > <?php echo htmlspecialchars($order['order_code']);?></p>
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
                        <form method="POST" action="update_status.php" class="flex items-center gap-3 no-print">
                            <input type="hidden" name="order_id" value="<?php echo $order['id'];?>">
                            <label class="text-sm font-semibold text-gray-700">Ubah Status:</label>
                            <select name="status" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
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
                                </div>
                                <span class="font-bold text-gray-800 text-sm">Rp <?php echo number_format($oi['subtotal'],0,',','.');?></span>
                            </div>
                            <?php endforeach;?>
                        </div>
                        <!-- Breakdown Subtotal + Ongkir + Total -->
                        <div class="p-6 bg-gradient-to-r from-blue-50 to-indigo-50 border-t border-blue-100 space-y-2">
                            <?php 
                            $itemsTotal = 0;
                            foreach($items as $oi) { $itemsTotal += $oi['subtotal']; }
                            $shippingFee = (int)($order['shipping_cost'] ?? 0);
                            ?>
                            <div class="flex justify-between items-center text-sm text-gray-600">
                                <span>Subtotal Produk</span>
                                <span class="font-semibold text-gray-800">Rp <?php echo number_format($itemsTotal,0,',','.');?></span>
                            </div>
                            <div class="flex justify-between items-center text-sm text-gray-600">
                                <span>
                                    Ongkos Kirim
                                    <?php if(($order['delivery_type'] ?? 'pickup') === 'delivery'): ?>
                                        <span class="text-xs text-gray-400">(<?= number_format($order['distance_km'] ?? 0, 1); ?> km)</span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">(Pick-up)</span>
                                    <?php endif; ?>
                                </span>
                                <?php if($shippingFee > 0): ?>
                                    <span class="font-semibold text-blue-700">Rp <?php echo number_format($shippingFee,0,',','.');?></span>
                                <?php else: ?>
                                    <span class="font-semibold text-emerald-600">Gratis (Rp 0)</span>
                                <?php endif; ?>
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
                            <i class="fas fa-user text-blue-500"></i> Info Pelanggan & Pengiriman
                        </h3>
                        <div class="space-y-4 text-sm">
                            <div>
                                <p class="text-gray-400 text-xs">Nama</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($order['customer_name']);?></p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Telepon</p>
                                <p class="font-semibold text-gray-800">
                                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/','',$order['customer_phone']);?>" target="_blank" class="text-blue-600 hover:underline">
                                        <i class="fab fa-whatsapp mr-1 text-emerald-500"></i><?php echo htmlspecialchars($order['customer_phone']);?>
                                    </a>
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Metode Pengiriman</p>
                                <?php if(($order['delivery_type'] ?? 'pickup') === 'delivery'): ?>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 mt-1">
                                        <i class="fas fa-motorcycle"></i> Pesan Antar / Delivery (<?= number_format($order['distance_km'] ?? 0, 1); ?> km)
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900 mt-1">
                                        <i class="fas fa-store"></i> Ambil Sendiri di Toko
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Alamat <?= ($order['delivery_type'] ?? 'pickup') === 'delivery' ? 'Pengantaran' : 'Pengambilan'; ?></p>
                                <p class="font-semibold text-gray-800"><?php echo nl2br(htmlspecialchars($order['customer_address']));?></p>
                            </div>
                            <?php if(!empty($order['customer_lat']) && !empty($order['customer_lng'])): ?>
                            <div class="pt-1">
                                <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo $order['customer_lat'];?>,<?php echo $order['customer_lng'];?>" 
                                   target="_blank"
                                   class="inline-flex items-center justify-center gap-2 w-full py-2.5 px-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-500/20 transition-all hover:-translate-y-0.5">
                                    <i class="fas fa-location-arrow"></i> Buka Rute di Google Maps (Kurir)
                                </a>
                            </div>
                            <?php endif; ?>
                            <?php if($order['notes']):?>
                            <div>
                                <p class="text-gray-400 text-xs">Catatan</p>
                                <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($order['notes']));?></p>
                            </div>
                            <?php endif;?>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4"><i class="fas fa-credit-card text-emerald-500 mr-2"></i>Pembayaran</h3>
                        <div class="space-y-4 text-sm">
                            <div><p class="text-gray-400 text-xs">Metode</p><p class="font-semibold text-gray-800"><?php echo $pLbl[$order['payment_method']]??$order['payment_method'];?></p></div>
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
</body></html>
