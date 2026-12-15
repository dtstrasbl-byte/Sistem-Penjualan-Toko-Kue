<?php
require_once 'admin/config.php';
require_once 'customer_auth.php';
requireCustomerLogin();
include 'header.php';

$customer = getCustomerData();
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'profil';

// Ambil riwayat pesanan
$orders = [];
try {
    $stmt = $db->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC");
    $stmt->execute([$customer['id']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Error handling silent for user
}

// Status config untuk badge
$statusConfig = [
    'pending'      => ['label' => 'Menunggu',     'color' => 'amber',   'icon' => 'clock'],
    'diproses'     => ['label' => 'Diproses',     'color' => 'blue',    'icon' => 'cog'],
    'siap_diambil' => ['label' => 'Siap Diambil', 'color' => 'indigo',  'icon' => 'store'],
    'selesai'      => ['label' => 'Selesai',      'color' => 'emerald', 'icon' => 'check-circle'],
    'dibatalkan'   => ['label' => 'Batal',        'color' => 'red',     'icon' => 'times-circle'],
];
?>

<style>
    .tab-btn { transition: all 0.2s ease; }
    .tab-btn.active {
        background: linear-gradient(135deg, #3b82f6, #6366f1);
        color: white;
        box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
    }
    .tab-btn:not(.active):hover {
        background: #f1f5f9;
        color: #1e293b;
    }
    .input-field {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        transition: all 0.2s;
        background: #f8fafc;
    }
    .input-field:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        background: white;
    }
</style>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col md:flex-row gap-8">
        
        <!-- Sidebar -->
        <div class="w-full md:w-64 flex-shrink-0">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
                <div class="text-center mb-6">
                    <div class="w-20 h-20 rounded-full bg-gradient-to-br from-blue-100 to-indigo-100 flex items-center justify-center mx-auto mb-4 border-4 border-white shadow-sm">
                        <i class="fas fa-user text-3xl text-blue-500"></i>
                    </div>
                    <h3 class="font-bold text-gray-900 text-lg"><?php echo htmlspecialchars($customer['nama']); ?></h3>
                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($customer['email']); ?></p>
                </div>
                
                <div class="space-y-2">
                    <button onclick="switchTab('profil')" id="btn-profil" class="tab-btn w-full flex items-center gap-3 px-4 py-3 rounded-xl font-semibold text-sm <?php echo $activeTab === 'profil' ? 'active' : 'text-gray-600'; ?>">
                        <i class="fas fa-user-edit w-5 text-center"></i> Data Diri
                    </button>
                    <button onclick="switchTab('password')" id="btn-password" class="tab-btn w-full flex items-center gap-3 px-4 py-3 rounded-xl font-semibold text-sm <?php echo $activeTab === 'password' ? 'active' : 'text-gray-600'; ?>">
                        <i class="fas fa-lock w-5 text-center"></i> Ubah Password
                    </button>
                    <button onclick="switchTab('riwayat')" id="btn-riwayat" class="tab-btn w-full flex items-center gap-3 px-4 py-3 rounded-xl font-semibold text-sm <?php echo $activeTab === 'riwayat' ? 'active' : 'text-gray-600'; ?>">
                        <i class="fas fa-shopping-bag w-5 text-center"></i> Riwayat Pesanan
                    </button>
                    <a href="logout_customer.php" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl font-semibold text-sm text-red-500 hover:bg-red-50 transition-colors mt-4">
                        <i class="fas fa-sign-out-alt w-5 text-center"></i> Keluar
                    </a>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1">
            <div id="alert-container"></div>
            
            <!-- Tab: Profil -->
            <div id="tab-profil" class="<?php echo $activeTab === 'profil' ? 'block' : 'hidden'; ?>">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8">
                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                        <i class="fas fa-user-edit text-blue-500"></i> Informasi Data Diri
                    </h2>
                    
                    <form id="formProfil" onsubmit="updateProfil(event)">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Lengkap</label>
                                <input type="text" id="nama" class="input-field" value="<?php echo htmlspecialchars($customer['nama']); ?>" required>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                                <input type="email" id="email" class="input-field" value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Nomor Telepon</label>
                                <input type="tel" id="phone" class="input-field" value="<?php echo htmlspecialchars($customer['phone']); ?>">
                            </div>
                        </div>
                        <div class="mb-8">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Alamat Lengkap <span class="text-gray-400 font-normal">(Opsional)</span></label>
                            <textarea id="alamat" rows="3" class="input-field" placeholder="Masukkan alamat tempat tinggal Anda"><?php echo htmlspecialchars($customer['alamat']); ?></textarea>
                        </div>
                        
                        <div class="flex justify-end">
                            <button type="submit" id="btnUpdateProfil" class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-2.5 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-blue-500/30 transition-all flex items-center gap-2">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tab: Password -->
            <div id="tab-password" class="<?php echo $activeTab === 'password' ? 'block' : 'hidden'; ?>">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8">
                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                        <i class="fas fa-lock text-indigo-500"></i> Ubah Password
                    </h2>
                    
                    <form id="formPassword" onsubmit="updatePassword(event)">
                        <div class="max-w-md space-y-5 mb-8">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Password Saat Ini</label>
                                <input type="password" id="old_password" class="input-field" required>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Password Baru</label>
                                <input type="password" id="new_password" class="input-field" required placeholder="Minimal 6 karakter">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Konfirmasi Password Baru</label>
                                <input type="password" id="confirm_password" class="input-field" required>
                            </div>
                        </div>
                        
                        <div class="flex justify-start">
                            <button type="submit" id="btnUpdatePassword" class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-6 py-2.5 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-indigo-500/30 transition-all flex items-center gap-2">
                                <i class="fas fa-key"></i> Perbarui Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tab: Riwayat Pesanan -->
            <div id="tab-riwayat" class="<?php echo $activeTab === 'riwayat' ? 'block' : 'hidden'; ?>">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-6 border-b border-gray-100">
                        <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-shopping-bag text-emerald-500"></i> Riwayat Pesanan Anda
                        </h2>
                    </div>
                    
                    <?php if (empty($orders)): ?>
                        <div class="p-12 text-center">
                            <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-box-open text-gray-300 text-3xl"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-700 mb-2">Belum Ada Pesanan</h3>
                            <p class="text-gray-500 mb-6">Anda belum pernah melakukan pesanan di IDEW BAKERY.</p>
                            <a href="products.php" class="inline-flex items-center gap-2 bg-blue-600 text-white px-6 py-2.5 rounded-xl text-sm font-semibold hover:bg-blue-700 transition-colors">
                                Mulai Belanja <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                                        <th class="p-4 font-semibold">Kode Pesanan</th>
                                        <th class="p-4 font-semibold">Tanggal</th>
                                        <th class="p-4 font-semibold">Total</th>
                                        <th class="p-4 font-semibold">Status</th>
                                        <th class="p-4 font-semibold text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($orders as $order): 
                                        $cfg = $statusConfig[$order['status']] ?? $statusConfig['pending'];
                                    ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="p-4 font-bold text-gray-800"><?php echo htmlspecialchars($order['order_code']); ?></td>
                                        <td class="p-4 text-sm text-gray-600"><?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?></td>
                                        <td class="p-4 font-bold text-gray-800">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                                        <td class="p-4">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-<?php echo $cfg['color']; ?>-50 text-<?php echo $cfg['color']; ?>-700 border border-<?php echo $cfg['color']; ?>-200">
                                                <i class="fas fa-<?php echo $cfg['icon']; ?>"></i> <?php echo $cfg['label']; ?>
                                            </span>
                                        </td>
                                        <td class="p-4 text-center">
                                            <a href="tracking.php?detail=<?php echo urlencode($order['order_code']); ?>" class="inline-flex items-center gap-1.5 text-blue-600 hover:text-blue-800 font-semibold text-sm transition-colors">
                                                Lihat Detail <i class="fas fa-chevron-right text-[10px]"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function switchTab(tabId) {
    // Sembunyikan semua tab
    ['profil', 'password', 'riwayat'].forEach(t => {
        document.getElementById(`tab-${t}`).classList.add('hidden');
        document.getElementById(`btn-${t}`).classList.remove('active');
        document.getElementById(`btn-${t}`).classList.add('text-gray-600');
    });
    
    // Tampilkan tab aktif
    document.getElementById(`tab-${tabId}`).classList.remove('hidden');
    document.getElementById(`btn-${tabId}`).classList.add('active');
    document.getElementById(`btn-${tabId}`).classList.remove('text-gray-600');
    
    // Update URL hash/query tanpa reload
    const url = new URL(window.location);
    url.searchParams.set('tab', tabId);
    window.history.pushState({}, '', url);
}

function showAlert(type, message) {
    const isSuccess = type === 'success';
    const bgClass = isSuccess ? 'bg-green-50 border-green-500' : 'bg-red-50 border-red-500';
    const textClass = isSuccess ? 'text-green-700' : 'text-red-700';
    const iconClass = isSuccess ? 'fa-check-circle text-green-500' : 'fa-exclamation-circle text-red-500';
    
    const html = `
        <div class="${bgClass} border-l-4 p-4 rounded-md mb-6 transition-all">
            <div class="flex items-center">
                <i class="fas ${iconClass} mr-3"></i>
                <p class="text-sm font-medium ${textClass}">${message}</p>
            </div>
        </div>
    `;
    
    const container = document.getElementById('alert-container');
    container.innerHTML = html;
    
    setTimeout(() => { container.innerHTML = ''; }, 5000);
}

function updateProfil(e) {
    e.preventDefault();
    const btn = document.getElementById('btnUpdateProfil');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    
    const data = {
        action: 'update_profil',
        nama: document.getElementById('nama').value,
        email: document.getElementById('email').value,
        phone: document.getElementById('phone').value,
        alamat: document.getElementById('alamat').value
    };
    
    fetch('proses_profil.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(res => {
        showAlert(res.success ? 'success' : 'error', res.message);
        if(res.success) {
            // Update UI
            document.querySelector('h3.font-bold').textContent = data.nama;
            document.querySelector('.text-sm.text-gray-500').textContent = data.email;
        }
    })
    .catch(() => showAlert('error', 'Terjadi kesalahan jaringan.'))
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Simpan Perubahan';
    });
}

function updatePassword(e) {
    e.preventDefault();
    const oldPass = document.getElementById('old_password').value;
    const newPass = document.getElementById('new_password').value;
    const confPass = document.getElementById('confirm_password').value;
    
    if (newPass !== confPass) {
        showAlert('error', 'Konfirmasi password baru tidak cocok.');
        return;
    }
    
    const btn = document.getElementById('btnUpdatePassword');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memperbarui...';
    
    fetch('proses_profil.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'update_password',
            old_password: oldPass,
            new_password: newPass
        })
    })
    .then(res => res.json())
    .then(res => {
        showAlert(res.success ? 'success' : 'error', res.message);
        if(res.success) {
            document.getElementById('formPassword').reset();
        }
    })
    .catch(() => showAlert('error', 'Terjadi kesalahan jaringan.'))
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-key"></i> Perbarui Password';
    });
}
</script>

<?php include 'footer.php'; ?>
