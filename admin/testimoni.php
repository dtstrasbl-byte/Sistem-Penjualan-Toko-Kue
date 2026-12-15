<?php
require_once 'auth_check.php';
require_once 'config.php';

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    try {
        if ($action === 'approve') {
            $stmt = $db->prepare("UPDATE testimoni SET status = 'approved' WHERE id = ?");
            $stmt->execute([$id]);
            $msg = 'Testimoni berhasil disetujui!';
            $success = true;
        } elseif ($action === 'reject') {
            $stmt = $db->prepare("UPDATE testimoni SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$id]);
            $msg = 'Testimoni berhasil ditolak.';
            $success = true;
        } elseif ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM testimoni WHERE id = ?");
            $stmt->execute([$id]);
            $msg = 'Testimoni berhasil dihapus.';
            $success = true;
        }
    } catch (PDOException $e) {
        $msg = 'Error: ' . $e->getMessage();
        $success = false;
    }
}

// Fetch testimonials grouped by status
$filter = $_GET['filter'] ?? 'all';
$queryFilter = '';
if ($filter === 'pending') $queryFilter = "WHERE status = 'pending'";
elseif ($filter === 'approved') $queryFilter = "WHERE status = 'approved'";
elseif ($filter === 'rejected') $queryFilter = "WHERE status = 'rejected'";

$stmt = $db->query("SELECT * FROM testimoni $queryFilter ORDER BY created_at DESC");
$testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count by status
$countPending = $db->query("SELECT COUNT(*) FROM testimoni WHERE status = 'pending'")->fetchColumn();
$countApproved = $db->query("SELECT COUNT(*) FROM testimoni WHERE status = 'approved'")->fetchColumn();
$countRejected = $db->query("SELECT COUNT(*) FROM testimoni WHERE status = 'rejected'")->fetchColumn();
$countAll = $countPending + $countApproved + $countRejected;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Testimoni - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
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
                <h2 class="text-2xl font-bold text-gray-800">Kelola Testimoni</h2>
                <nav class="flex" aria-label="Breadcrumb">
                    <ol class="flex items-center space-x-2 text-gray-500 text-sm">
                        <li><a href="index.php" class="hover:text-blue-600">Dashboard</a></li>
                        <li class="flex items-center space-x-2">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                            <span>Testimoni</span>
                        </li>
                    </ol>
                </nav>
            </div>

            <!-- Alert Messages -->
            <?php if (isset($msg)): ?>
            <div class="mb-6 p-4 rounded-xl flex items-center gap-3 <?php echo $success ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">
                <i class="fas <?php echo $success ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> text-lg"></i>
                <span><?php echo htmlspecialchars($msg); ?></span>
            </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <a href="?filter=all" class="block bg-white rounded-xl p-5 shadow-sm border-2 <?php echo $filter === 'all' ? 'border-blue-500' : 'border-transparent'; ?> hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Semua</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $countAll; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-comments text-blue-600"></i>
                        </div>
                    </div>
                </a>
                <a href="?filter=pending" class="block bg-white rounded-xl p-5 shadow-sm border-2 <?php echo $filter === 'pending' ? 'border-yellow-500' : 'border-transparent'; ?> hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Menunggu</p>
                            <p class="text-2xl font-bold text-yellow-600"><?php echo $countPending; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-clock text-yellow-600"></i>
                        </div>
                    </div>
                </a>
                <a href="?filter=approved" class="block bg-white rounded-xl p-5 shadow-sm border-2 <?php echo $filter === 'approved' ? 'border-green-500' : 'border-transparent'; ?> hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Disetujui</p>
                            <p class="text-2xl font-bold text-green-600"><?php echo $countApproved; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-check-circle text-green-600"></i>
                        </div>
                    </div>
                </a>
                <a href="?filter=rejected" class="block bg-white rounded-xl p-5 shadow-sm border-2 <?php echo $filter === 'rejected' ? 'border-red-500' : 'border-transparent'; ?> hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Ditolak</p>
                            <p class="text-2xl font-bold text-red-600"><?php echo $countRejected; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-times-circle text-red-600"></i>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Testimonials Table -->
            <div class="bg-white rounded-xl shadow-md">
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rating</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pesan</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($testimonials)): ?>
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-400">
                                        <i class="fas fa-inbox text-4xl mb-3 block"></i>
                                        Tidak ada testimoni.
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($testimonials as $t): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm text-gray-500"><?php echo $t['id']; ?></td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-500 to-purple-500 flex items-center justify-center text-white font-bold text-xs">
                                                <?php echo strtoupper(substr($t['nama'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($t['nama']); ?></p>
                                                <?php if (!empty($t['email'])): ?>
                                                <p class="text-xs text-gray-400"><?php echo htmlspecialchars($t['email']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex gap-0.5">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="fas fa-star text-xs <?php echo $s <= $t['rating'] ? 'text-yellow-400' : 'text-gray-300'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 max-w-xs">
                                        <p class="truncate"><?php echo htmlspecialchars($t['pesan']); ?></p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <?php
                                        $statusClasses = [
                                            'pending'  => 'bg-yellow-100 text-yellow-800',
                                            'approved' => 'bg-green-100 text-green-800',
                                            'rejected' => 'bg-red-100 text-red-800'
                                        ];
                                        $statusLabels = [
                                            'pending'  => 'Menunggu',
                                            'approved' => 'Disetujui',
                                            'rejected' => 'Ditolak'
                                        ];
                                        $cls = $statusClasses[$t['status']] ?? 'bg-gray-100 text-gray-800';
                                        $lbl = $statusLabels[$t['status']] ?? $t['status'];
                                        ?>
                                        <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $cls; ?>">
                                            <?php echo $lbl; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-500">
                                        <?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <?php if ($t['status'] !== 'approved'): ?>
                                            <a href="?action=approve&id=<?php echo $t['id']; ?>&filter=<?php echo $filter; ?>"
                                               class="text-green-600 hover:text-green-800 text-sm" title="Setujui">
                                                <i class="fas fa-check-circle"></i>
                                            </a>
                                            <?php endif; ?>
                                            <?php if ($t['status'] !== 'rejected'): ?>
                                            <a href="?action=reject&id=<?php echo $t['id']; ?>&filter=<?php echo $filter; ?>"
                                               class="text-yellow-600 hover:text-yellow-800 text-sm" title="Tolak">
                                                <i class="fas fa-times-circle"></i>
                                            </a>
                                            <?php endif; ?>
                                            <a href="?action=delete&id=<?php echo $t['id']; ?>&filter=<?php echo $filter; ?>"
                                               class="text-red-600 hover:text-red-800 text-sm" title="Hapus"
                                               onclick="return confirm('Yakin ingin menghapus testimoni ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/sidebar_js.php'; ?>
</body>
</html>
