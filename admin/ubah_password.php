<?php
require_once 'auth_check.php';
require_once 'config.php';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi input
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = "Semua field harus diisi";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Password baru dan konfirmasi password tidak cocok";
    } elseif (strlen($new_password) < 6) {
        $error_message = "Password baru minimal 6 karakter";
    } else {
        // Cek password saat ini dari database
        $stmt = $db->prepare("SELECT password FROM admin WHERE username = 'admin'");
        $stmt->execute();
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verifikasi password lama
        if (password_verify($current_password, $admin['password']) || $current_password === $admin['password']) {
            // Hash password baru
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password baru
            $stmt = $db->prepare("UPDATE admin SET password = :new_password WHERE username = 'admin'");
            $stmt->execute(['new_password' => $hashed_password]);
            
            if ($stmt->rowCount() > 0) {
                $success_message = "Password berhasil diubah";
            } else {
                $error_message = "Gagal mengubah password";
            }
        } else {
            $error_message = "Password saat ini tidak valid";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password - IDEW BAKERY</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside class="w-64 bg-slate-800 text-white fixed h-screen">
            <div class="p-6">
                <h4 class="text-xl font-bold">IDEW BAKERY</h4>
                <p class="text-slate-400 text-sm">Admin Dashboard</p>
            </div>
            <nav class="mt-6">
                <a href="index.php" class="flex items-center px-6 py-3 text-slate-300 hover:bg-slate-700 transition-colors">
                    <i class="fa-solid fa-chart-line w-5 h-5 mr-3"></i>
                    <span>Dashboard</span>
                </a>
                <a href="kelola.php" class="flex items-center px-6 py-3 text-slate-300 hover:bg-slate-700 transition-colors">
                    <i class="fa-solid fa-box w-5 h-5 mr-3"></i>
                    <span>Kelola Produk</span>
                </a>
                <a href="tambah.php" class="flex items-center px-6 py-3 text-slate-300 hover:bg-slate-700 transition-colors">
                    <i class="fa-solid fa-plus-circle w-5 h-5 mr-3"></i>
                    <span>Tambah Kue</span>
                </a>
                <a href="kategori.php" class="flex items-center px-6 py-3 text-slate-300 hover:bg-slate-700 transition-colors">
                    <i class="fa-solid fa-tags w-5 h-5 mr-3"></i>
                    <span>Kategori</span>
                </a>
                <a href="testimoni.php" class="flex items-center px-6 py-3 text-slate-300 hover:bg-slate-700 transition-colors">
                    <i class="fa-solid fa-comments w-5 h-5 mr-3"></i>
                    <span>Testimoni</span>
                </a>
                <a href="settings.php" class="flex items-center px-6 py-3 text-slate-300 hover:bg-slate-700 transition-colors">
                    <i class="fa-solid fa-cog w-5 h-5 mr-3"></i>
                    <span>Pengaturan</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="ml-64 flex-1">
            <!-- Header -->
            <div class="bg-white shadow">
                <div class="max-w-7xl mx-auto px-4 py-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">Ubah Password</h1>
                            <nav class="flex" aria-label="Breadcrumb">
                                <ol class="flex items-center space-x-2 text-gray-500 text-sm">
                                    <li><a href="index.php" class="hover:text-blue-600">Home</a></li>
                                    <li class="flex items-center space-x-2">
                                        <i class="fa-solid fa-chevron-right text-xs"></i>
                                        <span>Ubah Password</span>
                                    </li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Area -->
            <div class="max-w-4xl mx-auto mt-8 px-4">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <?php if ($success_message): ?>
                        <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg flex items-center">
                            <i class="fas fa-check-circle mr-2"></i>
                            <?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-6">
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-lock mr-2"></i>Password Saat Ini
                            </label>
                            <div class="relative">
                                <input type="password" name="current_password" id="current_password" required
                                    class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 pl-4 pr-12">
                                <button type="button" 
                                        onclick="togglePassword('current_password')"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-500 hover:text-gray-700">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-key mr-2"></i>Password Baru
                            </label>
                            <div class="relative">
                                <input type="password" name="new_password" id="new_password" required
                                    class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 pl-4 pr-12">
                                <button type="button" 
                                        onclick="togglePassword('new_password')"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-500 hover:text-gray-700">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-check-circle mr-2"></i>Konfirmasi Password Baru
                            </label>
                            <div class="relative">
                                <input type="password" name="confirm_password" id="confirm_password" required
                                    class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 pl-4 pr-12">
                                <button type="button" 
                                        onclick="togglePassword('confirm_password')"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-500 hover:text-gray-700">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-end space-x-4 pt-4">
                            <a href="index.php" 
                               class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <i class="fas fa-times mr-2"></i>
                                Batal
                            </a>
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <i class="fas fa-save mr-2"></i>
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
    function togglePassword(inputId) {
        const input = document.getElementById(inputId);
        const button = input.nextElementSibling;
        const icon = button.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    </script>
</body>
</html>