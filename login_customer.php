<?php
session_start();
require_once 'admin/config.php';

$redirectMap = [
    'checkout'  => 'checkout.php',
    'tracking'  => 'tracking.php',
    'testimoni' => 'testimoni.php',
    'profil'    => 'profil.php'
];
$redirectKey = (isset($_GET['redirect']) && isset($redirectMap[$_GET['redirect']])) ? $_GET['redirect'] : '';
$targetRedirect = $redirectKey !== '' ? $redirectMap[$redirectKey] : 'profil.php';

if (isset($_SESSION['customer_logged_in']) && $_SESSION['customer_logged_in'] === true) {
    header('Location: ' . $targetRedirect);
    exit();
}

$error = '';
$resetSuccess = isset($_GET['reset']) && $_GET['reset'] === 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $db->prepare("SELECT * FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($customer && password_verify($password, $customer['password'])) {
            session_regenerate_id(true);
            $_SESSION['customer_logged_in'] = true;
            $_SESSION['customer_id'] = $customer['id'];
            $_SESSION['customer_name'] = $customer['nama'];
            $_SESSION['customer_email'] = $customer['email'];
            $_SESSION['customer_phone'] = $customer['phone'];
            $_SESSION['customer_address'] = $customer['alamat'];

            header('Location: ' . $targetRedirect);
            exit();
        } else {
            $error = "Email atau password salah!";
        }
    } catch (PDOException $e) {
        $error = "Error database: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - IDEW BAKERY</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass-panel {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        .input-field {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            transition: all 0.2s;
            background: #f8fafc;
        }
        .input-field:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
            background: #ffffff;
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 bg-gradient-to-br from-blue-50 to-indigo-100">
    <div class="max-w-md w-full space-y-8 glass-panel p-8 rounded-2xl relative overflow-hidden">
        
        <!-- Decorative elements -->
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-blue-400 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
        <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-indigo-400 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>

        <div class="text-center relative z-10">
            <a href="index.php" class="inline-flex items-center gap-2 mb-4 group">
                <div class="w-10 h-10 rounded-lg overflow-hidden shadow-lg group-hover:shadow-blue-500/40 transition-all">
                    <img src="img/logo.png" alt="IDEW BAKERY" class="w-full h-full object-cover">
                </div>
                <span class="text-2xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">IDEW BAKERY</span>
            </a>
            <h2 class="text-3xl font-extrabold text-gray-900">Selamat Datang</h2>
            <p class="mt-2 text-sm text-gray-600">Masuk ke akun Anda untuk melanjutkan.</p>
        </div>

        <?php if ($resetSuccess): ?>
            <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-md relative z-10">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-emerald-500 mr-3"></i>
                    <p class="text-sm text-emerald-700 font-medium">Password berhasil diperbarui! Silakan masuk dengan password baru Anda.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-md relative z-10">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                    <p class="text-sm text-red-700"><?php echo htmlspecialchars($error); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($redirectKey === 'checkout'): ?>
            <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-md relative z-10 mb-4">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-amber-500 mr-3"></i>
                    <p class="text-sm text-amber-700">Anda harus login terlebih dahulu untuk melakukan checkout pesanan.</p>
                </div>
            </div>
        <?php elseif ($redirectKey === 'tracking'): ?>
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-md relative z-10 mb-4">
                <div class="flex items-center">
                    <i class="fas fa-info-circle text-blue-500 mr-3"></i>
                    <p class="text-sm text-blue-700">Silakan masuk ke akun Anda untuk melihat dan melacak riwayat pesanan.</p>
                </div>
            </div>
        <?php endif; ?>

        <form class="mt-8 space-y-6 relative z-10" method="POST" action="">
            <div class="space-y-4">
                <div class="relative">
                    <i class="fas fa-envelope absolute top-3.5 left-3 text-gray-400"></i>
                    <input name="email" type="email" required class="input-field" placeholder="Email Address" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                <div>
                    <div class="relative">
                        <i class="fas fa-lock absolute top-3.5 left-3 text-gray-400"></i>
                        <input name="password" type="password" required class="input-field" placeholder="Password">
                    </div>
                    <div class="flex justify-end mt-2">
                        <a href="lupa_password.php<?php echo $redirectKey !== '' ? '?redirect=' . urlencode($redirectKey) : ''; ?>" class="text-xs font-semibold text-blue-600 hover:text-blue-500 transition-colors">
                            Lupa password?
                        </a>
                    </div>
                </div>
            </div>

            <div>
                <button type="submit" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-semibold rounded-xl text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-lg hover:shadow-blue-500/30 transition-all">
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <i class="fas fa-sign-in-alt text-blue-300 group-hover:text-blue-200"></i>
                    </span>
                    Masuk
                </button>
            </div>
        </form>

        <div class="text-center mt-6 relative z-10">
            <p class="text-sm text-gray-600">
                Belum punya akun? 
                <a href="register.php<?php echo $redirectKey !== '' ? '?redirect=' . urlencode($redirectKey) : ''; ?>" class="font-semibold text-blue-600 hover:text-blue-500 transition-colors">Daftar sekarang</a>
            </p>
            <p class="mt-4">
                <a href="index.php" class="text-sm text-gray-500 hover:text-gray-700"><i class="fas fa-arrow-left mr-1"></i> Kembali ke Beranda</a>
            </p>
        </div>
    </div>
</body>
</html>
