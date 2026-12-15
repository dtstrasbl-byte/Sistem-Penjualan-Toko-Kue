<?php
require_once 'admin/config.php';
require_once 'customer_auth.php';

if (!isset($_SESSION['testi_csrf'])) {
    $_SESSION['testi_csrf'] = bin2hex(random_bytes(32));
}

$loggedCustomer = isCustomerLoggedIn() ? getCustomerData() : null;
$formNama = $loggedCustomer ? ($loggedCustomer['nama'] ?? '') : '';
$formEmail = $loggedCustomer ? ($loggedCustomer['email'] ?? '') : '';
$formPesan = '';
$formRating = 5;

// Handle testimonial submission (with CSRF, honeypot, rate-limit, and PRG redirect)
$submitSuccess = isset($_GET['sent']) && $_GET['sent'] === '1';
$submitError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_testimoni'])) {
    $formNama = strip_tags(trim((string)($_POST['nama'] ?? '')));
    $formEmail = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $formRating = isset($_POST['rating']) ? max(1, min(5, (int)$_POST['rating'])) : 5;
    $formPesan = strip_tags(trim((string)($_POST['pesan'] ?? '')));
    $honeypot = trim((string)($_POST['website_url'] ?? ''));
    $csrf = $_POST['csrf_token'] ?? '';

    $cooldownSeconds = 60;
    $elapsed = time() - (int)($_SESSION['last_testimoni_at'] ?? 0);

    if (!is_string($csrf) || !hash_equals($_SESSION['testi_csrf'], $csrf)) {
        $submitError = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($honeypot !== '') {
        // Bot spam terdeteksi via honeypot
        header('Location: testimoni.php?sent=1');
        exit;
    } elseif ($elapsed < $cooldownSeconds) {
        $sisaDetik = $cooldownSeconds - $elapsed;
        $submitError = "Mohon tunggu {$sisaDetik} detik sebelum mengirim testimoni baru.";
    } elseif ($formNama === '' || $formPesan === '') {
        $submitError = 'Nama dan pesan testimoni wajib diisi!';
    } elseif (mb_strlen($formPesan) < 5) {
        $submitError = 'Pesan testimoni terlalu singkat (minimal 5 karakter).';
    } elseif (mb_strlen($formPesan) > 1000) {
        $submitError = 'Pesan testimoni maksimal 1000 karakter.';
    } elseif ($formEmail !== '' && !filter_var($formEmail, FILTER_VALIDATE_EMAIL)) {
        $submitError = 'Format alamat email tidak valid.';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO testimoni (nama, email, rating, pesan, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([mb_substr($formNama, 0, 100), mb_substr($formEmail, 0, 100), $formRating, $formPesan]);
            $_SESSION['last_testimoni_at'] = time();
            $_SESSION['testi_csrf'] = bin2hex(random_bytes(32));
            header('Location: testimoni.php?sent=1');
            exit;
        } catch (PDOException $e) {
            $submitError = 'Gagal mengirim testimoni. Silakan coba lagi.';
        }
    }
}

include 'header.php';

// Fetch approved testimonials
try {
    $stmt = $db->query("SELECT * FROM testimoni WHERE status = 'approved' ORDER BY created_at DESC");
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $testimonials = [];
}

// Calculate average rating
$avgRating = 0;
$totalReviews = count($testimonials);
if ($totalReviews > 0) {
    $sumRating = array_sum(array_column($testimonials, 'rating'));
    $avgRating = round($sumRating / $totalReviews, 1);
}
?>

<style>
    .testi-card {
        background: white;
        border-radius: 1rem;
        padding: 1.75rem;
        border: 1px solid #f1f5f9;
        transition: all 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        position: relative;
        overflow: hidden;
    }
    .testi-card::before {
        content: '\201C';
        position: absolute;
        top: 10px; right: 18px;
        font-size: 72px;
        font-family: serif;
        color: #eff6ff;
        line-height: 1;
    }
    .testi-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 16px 48px rgba(0,0,0,0.08);
    }

    .star-rating { display: flex; gap: 6px; }
    .star-rating .star { color: #e2e8f0; font-size: 22px; cursor: pointer; transition: all 0.2s ease; }
    .star-rating .star.active { color: #f59e0b; transform: scale(1.1); }
    .star-rating .star:hover { color: #f59e0b; transform: scale(1.15); }

    .testi-stars { display: flex; gap: 2px; }
    .testi-stars i { color: #f59e0b; font-size: 13px; }
    .testi-stars i.empty { color: #e2e8f0; }

    .stat-ring {
        width: 90px; height: 90px;
        border-radius: 50%;
        background: conic-gradient(#60a5fa calc(var(--pct) * 3.6deg), rgba(255,255,255,0.15) calc(var(--pct) * 3.6deg));
        display: flex; align-items: center; justify-content: center;
    }
    .stat-ring-inner {
        width: 72px; height: 72px;
        border-radius: 50%;
        background: linear-gradient(135deg, #2563eb, #4f46e5);
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; font-weight: 800; color: white;
        box-shadow: 0 4px 16px rgba(37, 99, 235, 0.3);
    }

    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in { animation: fadeInUp 0.5s ease-out forwards; opacity: 0; }
</style>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

    <!-- Hero Section -->
    <div class="text-center mb-12">
        <div class="inline-flex items-center gap-2 bg-amber-50 rounded-full px-4 py-1.5 mb-4">
            <i class="fas fa-quote-left text-amber-500 text-xs"></i>
            <span class="text-amber-600 text-sm font-semibold">Testimoni Pelanggan</span>
        </div>
        <h1 class="text-3xl md:text-5xl font-extrabold text-gray-900 mb-4">Apa Kata Mereka</h1>
        <p class="text-lg text-gray-500 max-w-2xl mx-auto">Apa kata pelanggan kami tentang produk dan layanan IDEW BAKERY</p>
    </div>

    <!-- Stats Section -->
    <?php if ($totalReviews > 0): ?>
    <div class="relative overflow-hidden bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 rounded-2xl p-8 md:p-10 mb-12">
        <div class="absolute top-0 right-0 -mt-8 -mr-8 opacity-10">
            <i class="fas fa-star text-white text-[180px]"></i>
        </div>
        <div class="relative grid grid-cols-1 md:grid-cols-3 gap-8 items-center">
            <div class="text-center">
                <div class="flex justify-center mb-3">
                    <div class="stat-ring" style="--pct: <?php echo ($avgRating / 5) * 100; ?>">
                        <div class="stat-ring-inner"><?php echo $avgRating; ?></div>
                    </div>
                </div>
                <p class="text-blue-200 text-sm font-medium">Rating Rata-rata</p>
            </div>
            <div class="text-center">
                <div class="text-5xl font-extrabold text-white mb-2"><?php echo $totalReviews; ?></div>
                <p class="text-blue-200 text-sm font-medium">Total Ulasan</p>
            </div>
            <div class="text-center">
                <div class="flex justify-center gap-1.5 mb-3">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <i class="fas fa-star text-2xl <?php echo $s <= round($avgRating) ? 'text-amber-400' : 'text-blue-300/40'; ?>"></i>
                    <?php endfor; ?>
                </div>
                <p class="text-blue-200 text-sm font-medium"><?php echo round($avgRating, 1); ?> dari 5 bintang</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Submit Form -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 mb-12">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-1.5 h-8 bg-gradient-to-b from-blue-500 to-indigo-600 rounded-full"></div>
            <h2 class="text-2xl font-bold text-gray-900">Tulis Testimoni Anda</h2>
        </div>

        <?php if ($submitSuccess): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-6 py-4 rounded-xl mb-6 flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check text-emerald-600"></i>
                </div>
                <div>
                    <p class="font-semibold text-sm">Terima kasih atas testimoni Anda!</p>
                    <p class="text-xs text-emerald-600">Testimoni Anda akan ditampilkan setelah disetujui oleh admin.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($submitError): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-xl mb-6 flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-exclamation text-red-600"></i>
                </div>
                <p class="text-sm"><?php echo htmlspecialchars($submitError); ?></p>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-5">
            <input type="hidden" name="submit_testimoni" value="1">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['testi_csrf']); ?>">
            <input type="text" name="website_url" value="" class="hidden" tabindex="-1" autocomplete="off">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Anda <span class="text-red-400">*</span></label>
                    <input type="text" name="nama" required maxlength="100" placeholder="Masukkan nama Anda"
                        value="<?php echo htmlspecialchars($formNama); ?>"
                        class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 transition-all">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email <span class="text-gray-400 font-normal">(Opsional)</span></label>
                    <input type="email" name="email" maxlength="100" placeholder="email@contoh.com"
                        value="<?php echo htmlspecialchars($formEmail); ?>"
                        class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 transition-all">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Rating <span class="text-red-400">*</span></label>
                <div class="star-rating" id="starRating">
                    <input type="hidden" name="rating" id="ratingInput" value="<?php echo (int)$formRating; ?>">
                    <?php for ($r = 1; $r <= 5; $r++): ?>
                        <i class="fas fa-star star <?php echo $r <= $formRating ? 'active' : ''; ?>" data-value="<?php echo $r; ?>"></i>
                    <?php endfor; ?>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Pesan <span class="text-red-400">*</span></label>
                <textarea name="pesan" rows="4" required maxlength="1000" placeholder="Ceritakan pengalaman Anda..."
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 transition-all resize-none"><?php echo htmlspecialchars($formPesan); ?></textarea>
            </div>

            <button type="submit"
                class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-8 py-3 rounded-xl font-semibold text-sm hover:shadow-lg hover:shadow-blue-500/25 hover:-translate-y-0.5 transition-all flex items-center gap-2">
                <i class="fas fa-paper-plane"></i>
                Kirim Testimoni
            </button>
        </form>
    </div>

    <!-- Testimonials Grid -->
    <?php if (!empty($testimonials)): ?>
    <div class="mb-12">
        <div class="flex items-center gap-3 mb-8">
            <div class="w-1.5 h-8 bg-gradient-to-b from-amber-400 to-orange-500 rounded-full"></div>
            <h2 class="text-2xl font-bold text-gray-900">Ulasan dari Pelanggan</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($testimonials as $idx => $testi): ?>
            <div class="testi-card animate-fade-in" style="animation-delay: <?php echo $idx * 0.08; ?>s">
                <!-- Stars -->
                <div class="testi-stars mb-4">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <i class="fas fa-star <?php echo $s <= $testi['rating'] ? '' : 'empty'; ?>"></i>
                    <?php endfor; ?>
                </div>

                <!-- Message -->
                <p class="text-gray-600 text-sm mb-6 leading-relaxed relative z-10">
                    <?php echo nl2br(htmlspecialchars($testi['pesan'])); ?>
                </p>

                <!-- Author -->
                <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white font-bold text-sm shadow-lg shadow-blue-500/20">
                        <?php echo strtoupper(substr($testi['nama'], 0, 1)); ?>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-800 text-sm"><?php echo htmlspecialchars($testi['nama']); ?></p>
                        <p class="text-xs text-gray-400">
                            <i class="fas fa-clock mr-1"></i>
                            <?php echo date('d M Y', strtotime($testi['created_at'])); ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="text-center py-16">
        <div class="w-24 h-24 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-5">
            <i class="fas fa-comment-dots text-4xl text-gray-300"></i>
        </div>
        <h3 class="text-xl font-bold text-gray-500 mb-2">Belum Ada Testimoni</h3>
        <p class="text-gray-400 text-sm">Jadilah yang pertama memberikan ulasan!</p>
    </div>
    <?php endif; ?>
</div>

<script>
    // Star rating interaction
    document.querySelectorAll('#starRating .star').forEach(star => {
        star.addEventListener('click', function() {
            const value = parseInt(this.dataset.value);
            document.getElementById('ratingInput').value = value;
            document.querySelectorAll('#starRating .star').forEach((s, i) => {
                s.classList.toggle('active', i < value);
            });
        });

        star.addEventListener('mouseenter', function() {
            const value = parseInt(this.dataset.value);
            document.querySelectorAll('#starRating .star').forEach((s, i) => {
                s.classList.toggle('active', i < value);
            });
        });
    });

    document.getElementById('starRating').addEventListener('mouseleave', function() {
        const currentValue = parseInt(document.getElementById('ratingInput').value);
        document.querySelectorAll('#starRating .star').forEach((s, i) => {
            s.classList.toggle('active', i < currentValue);
        });
    });
</script>

<?php include 'cart-widget.php'; ?>
<?php include 'footer.php'; ?>
