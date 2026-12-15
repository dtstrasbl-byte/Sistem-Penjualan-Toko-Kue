<?php
require_once 'auth_check.php';
require_once 'config.php';

$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$perPage = 15;
$offset = ($page-1)*$perPage;

$where = "WHERE 1=1";
$params = [];
if ($statusFilter && in_array($statusFilter,['pending','diproses','siap_diambil','selesai','dibatalkan'])) {
    $where .= " AND status = ?"; $params[] = $statusFilter;
}
if ($search) {
    $where .= " AND (order_code LIKE ? OR customer_name LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}

$countStmt = $db->prepare("SELECT COUNT(*) FROM orders $where");
$countStmt->execute($params); $total = $countStmt->fetchColumn();
$totalPages = ceil($total/$perPage);

$q = "SELECT * FROM orders $where ORDER BY created_at DESC LIMIT ?,?";
$p2 = array_merge($params,[$offset,$perPage]);
$stmt = $db->prepare($q);
foreach($p2 as $i=>$v) $stmt->bindValue($i+1,$v,is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR);
$stmt->execute(); $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sc = []; $ca = $db->query("SELECT status,COUNT(*) as c FROM orders GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
foreach($ca as $r) $sc[$r['status']]=$r['c'];
$totalAll = array_sum(array_column($ca,'c'));

$sCfg = [
    'pending'=>['Pending','bg-amber-100','text-amber-700','clock'],
    'diproses'=>['Diproses','bg-blue-100','text-blue-700','cog'],
    'siap_diambil'=>['Siap Diambil','bg-indigo-100','text-indigo-700','store'],
    'selesai'=>['Selesai','bg-emerald-100','text-emerald-700','check-circle'],
    'dibatalkan'=>['Dibatalkan','bg-red-100','text-red-700','times-circle']
];
$pLbl = ['qris'=>'QRIS','tunai'=>'Tunai','transfer'=>'Transfer','cod'=>'COD'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Kelola Pesanan - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="bg-gray-50">
<div class="min-h-screen flex">
    <?php include 'includes/sidebar.php'; ?>
    <main id="mainContent" class="ml-64 flex-1 transition-all duration-300">
        <div class="p-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Kelola Pesanan</h2>
                    <p class="text-sm text-gray-500">Dashboard > Pesanan</p>
                </div>
                <form method="GET" class="relative">
                    <?php if($statusFilter): ?><input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter);?>"><?php endif;?>
                    <input type="search" name="search" placeholder="Cari pesanan..." value="<?php echo htmlspecialchars($search);?>"
                        class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm">
                    <i class="fa-solid fa-search absolute left-3 top-3 text-gray-400 text-sm"></i>
                </form>
            </div>

            <!-- Status Tabs -->
            <div class="flex flex-wrap gap-2 mb-6">
                <a href="pesanan.php" class="px-4 py-2 rounded-xl text-sm font-semibold <?php echo !$statusFilter?'bg-slate-800 text-white':'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50';?>">
                    Semua <span class="text-xs opacity-75">(<?php echo $totalAll;?>)</span></a>
                <?php foreach($sCfg as $k=>$v): ?>
                <a href="pesanan.php?status=<?php echo $k;?>" class="px-4 py-2 rounded-xl text-sm font-semibold <?php echo $statusFilter===$k?$v[1].' '.$v[2]:'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50';?>">
                    <i class="fas fa-<?php echo $v[3];?> mr-1"></i><?php echo $v[0];?> <span class="text-xs opacity-75">(<?php echo $sc[$k]??0;?>)</span></a>
                <?php endforeach;?>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50"><tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode Order</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pelanggan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jadwal Ambil</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bayar</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200">
                        <?php if(empty($orders)):?>
                            <tr><td colspan="8" class="px-6 py-12 text-center text-gray-400"><i class="fas fa-inbox text-4xl mb-3 block"></i><p>Belum ada pesanan</p></td></tr>
                        <?php else: foreach($orders as $o): $s=$sCfg[$o['status']];?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4"><span class="text-sm font-bold text-blue-600"><?php echo htmlspecialchars($o['order_code']);?></span></td>
                                <td class="px-6 py-4"><div class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($o['customer_name']);?></div><div class="text-xs text-gray-400"><?php echo htmlspecialchars($o['customer_phone']);?></div></td>
                                <td class="px-6 py-4">
                                    <?php if(!empty($o['pickup_date'])): ?>
                                        <div class="text-xs font-semibold text-gray-800"><?php echo date('d M Y', strtotime($o['pickup_date'])); ?></div>
                                        <?php if(!empty($o['pickup_time'])): ?>
                                            <div class="text-[11px] text-indigo-600 font-medium"><?php echo htmlspecialchars($o['pickup_time']); ?> WIB</div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900">
                                            <i class="fas fa-store text-[10px]"></i> Ambil di Toko
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-bold text-gray-900">Rp <?php echo number_format($o['total_amount'],0,',','.');?></div>
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-600">
                                    <div class="font-semibold text-gray-800"><?php echo $pLbl[$o['payment_method']]??$o['payment_method'];?></div>
                                    <?php if (in_array($o['payment_method'], ['qris', 'transfer'], true)): ?>
                                        <?php if (!empty($o['payment_proof'])): ?>
                                            <span class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i class="fas fa-receipt"></i> Ada Bukti
                                            </span>
                                        <?php else: ?>
                                            <span class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                <i class="fas fa-exclamation-circle"></i> Belum Upload
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4"><span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $s[1].' '.$s[2];?>"><i class="fas fa-<?php echo $s[3];?>"></i> <?php echo $s[0];?></span></td>
                                <td class="px-6 py-4 text-xs text-gray-500"><?php echo date('d M Y H:i',strtotime($o['created_at']));?></td>
                                <td class="px-6 py-4"><a href="detail_pesanan.php?id=<?php echo $o['id'];?>" class="text-blue-600 hover:text-blue-800 text-sm font-medium"><i class="fas fa-eye mr-1"></i>Detail</a></td>
                            </tr>
                        <?php endforeach; endif;?>
                        </tbody>
                    </table>
                </div>
                <?php if($totalPages>1):$qp=[];if($statusFilter)$qp['status']=$statusFilter;if($search)$qp['search']=$search;?>
                <div class="flex items-center justify-between px-6 py-4 border-t">
                    <p class="text-sm text-gray-700">Hal <?php echo $page;?> dari <?php echo $totalPages;?> (<?php echo $total;?> pesanan)</p>
                    <div class="flex gap-2">
                        <?php if($page>1):?><a href="?<?php echo http_build_query(array_merge($qp,['page'=>$page-1]));?>" class="px-3 py-2 text-sm bg-white border rounded-md hover:bg-gray-50">Previous</a><?php endif;?>
                        <?php if($page<$totalPages):?><a href="?<?php echo http_build_query(array_merge($qp,['page'=>$page+1]));?>" class="px-3 py-2 text-sm bg-white border rounded-md hover:bg-gray-50">Next</a><?php endif;?>
                    </div>
                </div>
                <?php endif;?>
            </div>
        </div>
    </main>
</div>
<?php include 'includes/sidebar_js.php'; ?>
</body></html>
