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

if (isset($_SESSION['customer_logged_in']) && $_SESSION['customer_logged_in'] === true) {
    header('Location: ' . ($redirectKey !== '' ? $redirectMap[$redirectKey] : 'profil.php'));
    exit();
}

if (!isset($_SESSION['cust_reset_csrf'])) {
    $_SESSION['cust_reset_csrf'] = bin2hex(random_bytes(32));
}

// Reset state jika klik "Ganti Akun" atau sesi verifikasi sudah lewat 10 menit
if (isset($_GET['restart']) || (isset($_SESSION['pw_reset_expires']) && time() > $_SESSION['pw_reset_expires'])) {
    unset($_SESSION['pw_reset_verified_id'], $_SESSION['pw_reset_verified_email'], $_SESSION['pw_reset_expires']);
    if (isset($_GET['restart'])) {
        header('Location: lupa_password.php' . ($redirectKey !== '' ? '?redirect=' . urlencode($redirectKey) : ''));
        exit();
    }
}

$error = '';
$storeWhatsApp = getStoreWhatsApp($db);
$waHelpUrl = $storeWhatsApp !== ''
    ? 'https://wa.me/' . $storeWhatsApp . '?text=' . rawurlencode('Halo Admin IDEW BAKERY, saya lupa password akun pelanggan saya dan membutuhkan bantuan reset password.')
    : '';

// Pembatas percobaan gagal (maksimal 5 percobaan dalam 10 menit)
if (!isset($_SESSION['pw_reset_attempts'])) {
    $_SESSION['pw_reset_attempts'] = 0;
    $_SESSION['pw_reset_window_start'] = time();
} elseif (time() - ($_SESSION['pw_reset_window_start'] ?? 0) > 600) {
    $_SESSION['pw_reset_attempts'] = 0;
    $_SESSION['pw_reset_window_start'] = time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($csrf) || !hash_equals($_SESSION['cust_reset_csrf'], $csrf)) {
        $error = 'Sesi keamanan tidak valid. Silakan muat ulang halaman.';
    } elseif ($_SESSION['pw_reset_attempts'] >= 5) {
        $error = 'Terlalu banyak percobaan gagal. Silakan tunggu 10 menit atau hubungi Admin via WhatsApp.';
    } else {
        $step = $_POST['step'] ?? 'verify';

        if ($step === 'verify') {
            $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
            $phoneInput = trim((string)($_POST['phone'] ?? ''));
            $normInputPhone = formatWhatsAppNumber($phoneInput);

            if ($email === '' || $normInputPhone === '') {
                $error = 'Mohon isi email dan nomor telepon/WhatsApp yang terdaftar.';
            } else {
                try {
                    $stmt = $db->prepare("SELECT id, email, phone FROM customers WHERE LOWER(email) = LOWER(?)");
                    $stmt->execute([$email]);
                    $cust = $stmt->fetch(PDO::FETCH_ASSOC);

                    $normDbPhone = $cust ? formatWhatsAppNumber($cust['phone'] ?? '') : '';
                    if ($cust && $normDbPhone !== '' && hash_equals($normDbPhone, $normInputPhone)) {
                        $_SESSION['pw_reset_attempts'] = 0;
                        $_SESSION['pw_reset_verified_id'] = (int)$cust['id'];
                        $_SESSION['pw_reset_verified_email'] = $cust['email'];
                        $_SESSION['pw_reset_expires'] = time() + 600;
                    } else {
                        $_SESSION['pw_reset_attempts']++;
                        $error = 'Kombinasi email dan nomor telepon tidak cocok dengan data akun kami.';
                    }
                } catch (PDOException $e) {
                    $error = 'Terjadi kesalahan server. Silakan coba lagi.';
                }
            }
        } elseif ($step === 'reset') {
            if (empty($_SESSION['pw_reset_verified_id']) || time() > ($_SESSION['pw_reset_expires'] ?? 0)) {
                unset($_SESSION['pw_reset_verified_id'], $_SESSION['pw_reset_verified_email'], $_SESSION['pw_reset_expires']);
                $error = 'Sesi verifikasi telah berakhir. Silakan verifikasi ulang akun Anda.';
            } else {
                $newPass = $_POST['new_password'] ?? '';
                $confPass = $_POST['confirm_password'] ?? '';

                if (strlen($newPass) < 6) {
                    $error = 'Password baru minimal 6 karakter.';
                } elseif ($newPass !== $confPass) {
                    $error = 'Konfirmasi password baru tidak cocok.';
                } else {
                    try {
                        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
                        $upd = $db->prepare("UPDATE customers SET password = ? WHERE id = ?");
                        $upd->execute([$hashed, (int)$_SESSION['pw_reset_verified_id']]);

                        unset($_SESSION['pw_reset_verified_id'], $_SESSION['pw_reset_verified_email'], $_SESSION['pw_reset_expires']);
                        $_SESSION['cust_reset_csrf'] = bin2hex(random_bytes(32));

                        $loginUrl = 'login_customer.php?reset=success' . ($redirectKey !== '' ? '&redirect=' . urlencode($redirectKey) : '');
                        header('Location: ' . $loginUrl);
                        exit();
                    } catch (PDOException $e) {
                        $error = 'Gagal menyimpan password baru. Silakan coba lagi.';
                    }
                }
            }
        }
    }
}

$isVerifiedStep = !empty($_SESSION['pw_reset_verified_id']) && time() <= ($_SESSION['pw_reset_expires'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - IDEW BAKERY</title>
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
    <div class="max-w-md w-full space-y-6 glass-panel p-8 rounded-2xl relative overflow-hidden">
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-blue-400 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
        <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-indigo-400 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>

        <div class="text-center relative z-10">
            <a href="index.php" class="inline-flex items-center gap-2 mb-4 group">
                <div class="w-10 h-10 rounded-lg overflow-hidden shadow-lg group-hover:shadow-blue-500/40 transition-all">
                    <img src="img/logo.png" alt="IDEW BAKERY" class="w-full h-full object-cover">
                </div>
                <span class="text-2xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">IDEW BAKERY</span>
            </a>
            <h2 class="text-2xl font-extrabold text-gray-900">
                <?php echo $isVerifiedStep ? 'Buat Password Baru' : 'Reset Password'; ?>
            </h2>
            <p class="mt-2 text-xs text-gray-600 leading-relaxed">
                <?php if ($isVerifiedStep): ?>
                    Akun <strong><?php echo htmlspecialchars($_SESSION['pw_reset_verified_email'] ?? ''); ?></strong> terverifikasi. Silakan masukkan password baru Anda.
                <?php else: ?>
                    Masukkan email dan nomor telepon/WhatsApp yang terdaftar pada akun Anda untuk memverifikasi kepemilikan akun.
                <?php endif; ?>
            </p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-md relative z-10">
                <div class="flex items-start">
                    <i class="fas fa-exclamation-circle text-red-500 mr-3 mt-0.5"></i>
                    <p class="text-xs text-red-700 leading-relaxed"><?php echo htmlspecialchars($error); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$isVerifiedStep): ?>
            <form class="space-y-4 relative z-10" method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['cust_reset_csrf']); ?>">
                <input type="hidden" name="step" value="verify">

                <div class="relative">
                    <i class="fas fa-envelope absolute top-3.5 left-3 text-gray-400 text-sm"></i>
                    <input name="email" type="email" required class="input-field text-sm" placeholder="Email Terdaftar"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="relative">
                    <i class="fas fa-phone absolute top-3.5 left-3 text-gray-400 text-sm"></i>
                    <input name="phone" type="tel" required class="input-field text-sm" placeholder="Nomor WhatsApp / Telepon Terdaftar"
                        value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>

                <button type="submit"
                    class="w-full flex justify-center items-center gap-2 py-3 px-4 text-sm font-semibold rounded-xl text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-lg hover:shadow-blue-500/30 transition-all">
                    <i class="fas fa-shield-halved"></i> Verifikasi Akun
                </button>
            </form>

            <?php if ($waHelpUrl !== ''): ?>
                <div class="pt-3 border-t border-gray-100 text-center relative z-10">
                    <p class="text-xs text-gray-500 mb-2">Lupa nomor telepon yang didaftarkan?</p>
                    <a href="<?php echo htmlspecialchars($waHelpUrl); ?>" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-4 py-2 rounded-xl transition-colors">
                        <i class="fab fa-whatsapp text-sm"></i> Minta Bantuan Admin via WhatsApp
                    </a>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <form class="space-y-4 relative z-10" method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['cust_reset_csrf']); ?>">
                <input type="hidden" name="step" value="reset">

                <div class="relative">
                    <i class="fas fa-lock absolute top-3.5 left-3 text-gray-400 text-sm"></i>
                    <input name="new_password" type="password" required minlength="6" class="input-field text-sm" placeholder="Password Baru (Min. 6 karakter)">
                </div>

                <div class="relative">
                    <i class="fas fa-check-circle absolute top-3.5 left-3 text-gray-400 text-sm"></i>
                    <input name="confirm_password" type="password" required minlength="6" class="input-field text-sm" placeholder="Konfirmasi Password Baru">
                </div>

                <button type="submit"
                    class="w-full flex justify-center items-center gap-2 py-3 px-4 text-sm font-semibold rounded-xl text-white bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 shadow-lg hover:shadow-emerald-500/30 transition-all">
                    <i class="fas fa-key"></i> Simpan Password Baru
                </button>

                <div class="text-center">
                    <a href="lupa_password.php?restart=1<?php echo $redirectKey !== '' ? '&redirect=' . urlencode($redirectKey) : ''; ?>"
                       class="text-xs text-gray-500 hover:text-gray-700 underline">
                        Bukan akun ini? Verifikasi ulang
                    </a>
                </div>
            </form>
        <?php endif; ?>

        <div class="text-center pt-2 relative z-10">
            <a href="login_customer.php<?php echo $redirectKey !== '' ? '?redirect=' . urlencode($redirectKey) : ''; ?>"
               class="text-sm font-semibold text-blue-600 hover:text-blue-500 transition-colors">
                <i class="fas fa-arrow-left mr-1 text-xs"></i> Kembali ke Halaman Login
            </a>
        </div>
    </div>
</body>
</html>
