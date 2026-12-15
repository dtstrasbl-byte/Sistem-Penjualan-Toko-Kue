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
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($_POST['nama']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = sanitize($_POST['phone']);
    $alamat = sanitize($_POST['alamat']);

    if ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        try {
            // Cek email unik
            $stmt = $db->prepare("SELECT COUNT(*) FROM customers WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Email sudah terdaftar!";
            } else {
                // Insert user baru
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO customers (nama, email, password, phone, alamat) VALUES (?, ?, ?, ?, ?)");
                
                if ($stmt->execute([$nama, $email, $hashed_password, $phone, $alamat])) {
                    $customer_id = $db->lastInsertId();
                    
                    // Auto login
                    session_regenerate_id(true);
                    $_SESSION['customer_logged_in'] = true;
                    $_SESSION['customer_id'] = $customer_id;
                    $_SESSION['customer_name'] = $nama;
                    $_SESSION['customer_email'] = $email;
                    $_SESSION['customer_phone'] = $phone;
                    $_SESSION['customer_address'] = $alamat;

                    header('Location: ' . $targetRedirect);
                    exit();
                } else {
                    $error = "Terjadi kesalahan saat menyimpan data.";
                }
            }
        } catch (PDOException $e) {
            $error = "Error database: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - IDEW BAKERY</title>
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
        <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-purple-400 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>

        <div class="text-center relative z-10">
            <a href="index.php" class="inline-flex items-center gap-2 mb-4 group">
                <div class="w-10 h-10 rounded-lg overflow-hidden shadow-lg group-hover:shadow-blue-500/40 transition-all">
                    <img src="img/logo.png" alt="IDEW BAKERY" class="w-full h-full object-cover">
                </div>
                <span class="text-2xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">IDEW BAKERY</span>
            </a>
            <h2 class="text-3xl font-extrabold text-gray-900">Buat Akun</h2>
            <p class="mt-2 text-sm text-gray-600">Gabung sekarang untuk kemudahan berbelanja.</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-md relative z-10">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                    <p class="text-sm text-red-700"><?php echo $error; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <form class="mt-8 space-y-5 relative z-10" method="POST" action="">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="relative">
                    <i class="fas fa-user absolute top-3.5 left-3 text-gray-400"></i>
                    <input name="nama" type="text" required class="input-field" placeholder="Nama Lengkap" value="<?php echo isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>">
                </div>
                <div class="relative">
                    <i class="fas fa-envelope absolute top-3.5 left-3 text-gray-400"></i>
                    <input name="email" type="email" required class="input-field" placeholder="Email Address" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="relative">
                    <i class="fas fa-lock absolute top-3.5 left-3 text-gray-400"></i>
                    <input name="password" type="password" required class="input-field" placeholder="Password (Min. 6)">
                </div>
                <div class="relative">
                    <i class="fas fa-lock absolute top-3.5 left-3 text-gray-400"></i>
                    <input name="confirm_password" type="password" required class="input-field" placeholder="Konfirmasi Password">
                </div>
            </div>

            <div class="relative">
                <i class="fas fa-phone absolute top-3.5 left-3 text-gray-400"></i>
                <input name="phone" type="tel" required class="input-field" placeholder="Nomor WhatsApp / Telepon" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
            </div>

            <div class="relative">
                <i class="fas fa-map-marker-alt absolute top-3.5 left-3 text-gray-400"></i>
                <textarea name="alamat" rows="2" class="input-field" placeholder="Alamat Lengkap (Opsional)"><?php echo isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : ''; ?></textarea>
            </div>

            <div>
                <button type="submit" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-semibold rounded-xl text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-lg hover:shadow-blue-500/30 transition-all">
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <i class="fas fa-user-plus text-blue-300 group-hover:text-blue-200"></i>
                    </span>
                    Daftar Sekarang
                </button>
            </div>
        </form>

        <div class="text-center mt-6 relative z-10">
            <p class="text-sm text-gray-600">
                Sudah punya akun? 
                <a href="login_customer.php<?php echo $redirectKey !== '' ? '?redirect=' . urlencode($redirectKey) : ''; ?>" class="font-semibold text-blue-600 hover:text-blue-500 transition-colors">Masuk di sini</a>
            </p>
            <p class="mt-4">
                <a href="index.php" class="text-sm text-gray-500 hover:text-gray-700"><i class="fas fa-arrow-left mr-1"></i> Kembali ke Beranda</a>
            </p>
        </div>
    </div>
</body>
</html>
