<!DOCTYPE html>
<?php require_once 'customer_auth.php'; ?>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IDEW BAKERY</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        brand: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe',
                            400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb',
                            700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        * { font-family: 'Inter', sans-serif; }

        /* ── Navbar ── */
        .navbar {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255,255,255,0.06);
            transition: box-shadow 0.3s ease;
        }
        .navbar.scrolled { box-shadow: 0 8px 32px rgba(0,0,0,0.35); }

        /* Nav links */
        .nav-link {
            position: relative;
            color: #cbd5e1;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 0.5rem 0;
            transition: color 0.25s ease;
        }
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -2px; left: 0;
            width: 0; height: 2px;
            background: linear-gradient(90deg, #60a5fa, #818cf8);
            border-radius: 2px;
            transition: width 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .nav-link:hover { color: #f1f5f9; }
        .nav-link:hover::after { width: 100%; }
        .nav-link.active { color: #f1f5f9; }
        .nav-link.active::after { width: 100%; }





        /* Mobile menu */
        .mobile-menu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
            opacity: 0;
        }
        .mobile-menu.open {
            max-height: 500px;
            opacity: 1;
        }
        .mobile-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: #cbd5e1;
            border-radius: 0.75rem;
            transition: all 0.2s ease;
            font-weight: 500;
        }
        .mobile-link:hover {
            background: rgba(255,255,255,0.06);
            color: #f1f5f9;
            transform: translateX(4px);
        }

        /* Logo */
        .logo-text {
            background: linear-gradient(135deg, #60a5fa, #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>

<body class="bg-gray-50">
    <nav class="navbar fixed top-0 left-0 right-0 z-50" id="mainNav">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <a href="index.php" class="flex items-center gap-2.5 group">
                    <img src="img/logo.png" alt="IDEW BAKERY" class="w-9 h-9 rounded-lg object-cover shadow-lg group-hover:shadow-blue-500/40 transition-shadow">
                    <span class="logo-text text-xl font-extrabold tracking-tight">IDEW BAKERY</span>
                </a>

                <!-- Mobile buttons -->
                <div class="md:hidden flex items-center gap-3">
                    <button type="button" class="text-slate-300 hover:text-white p-2 transition-colors"
                        id="mobileMenuBtn">
                        <i class="fas fa-bars text-lg" id="menuIcon"></i>
                    </button>
                </div>

                <!-- Desktop Navigation -->
                <div class="hidden md:flex md:items-center md:gap-8">
                    <a href="index.php" class="nav-link flex items-center gap-1.5">
                        <i class="fas fa-home text-xs"></i>
                        <span>Beranda</span>
                    </a>
                    <a href="products.php" class="nav-link flex items-center gap-1.5">
                        <i class="fas fa-birthday-cake text-xs"></i>
                        <span>Menu</span>
                    </a>
                    <a href="about.php" class="nav-link flex items-center gap-1.5">
                        <i class="fas fa-info-circle text-xs"></i>
                        <span>About</span>
                    </a>
                    <a href="kontak.php" class="nav-link flex items-center gap-1.5">
                        <i class="fas fa-envelope text-xs"></i>
                        <span>Kontak</span>
                    </a>
                    <a href="testimoni.php" class="nav-link flex items-center gap-1.5">
                        <i class="fas fa-star text-xs"></i>
                        <span>Testimoni</span>
                    </a>
                    <a href="tracking.php" class="nav-link flex items-center gap-1.5">
                        <i class="fas fa-shopping-bag text-xs"></i>
                        <span>Riwayat Pesanan</span>
                    </a>

                    <!-- User Account -->
                    <?php if (isCustomerLoggedIn()): 
                        $customerHeader = getCustomerData();
                    ?>
                        <div class="relative group">
                            <button class="flex items-center gap-2 nav-link">
                                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center border border-blue-200">
                                    <i class="fas fa-user text-blue-500 text-xs"></i>
                                </div>
                                <span class="font-semibold text-sm max-w-[100px] truncate"><?php echo htmlspecialchars($customerHeader['nama']); ?></span>
                                <i class="fas fa-chevron-down text-[10px] ml-1"></i>
                            </button>
                            <!-- Dropdown -->
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-xl border border-gray-100 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform origin-top-right scale-95 group-hover:scale-100 z-50">
                                <div class="p-2 space-y-1">
                                    <a href="profil.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-lg transition-colors"><i class="fas fa-user-circle w-5"></i> Profil Saya</a>
                                    <a href="profil.php?tab=riwayat" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-lg transition-colors"><i class="fas fa-shopping-bag w-5"></i> Riwayat Pesanan</a>
                                    <div class="border-t border-gray-100 my-1"></div>
                                    <a href="logout_customer.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50 rounded-lg transition-colors"><i class="fas fa-sign-out-alt w-5"></i> Keluar</a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="login_customer.php" class="nav-link flex items-center gap-1.5 font-semibold">
                            <i class="fas fa-sign-in-alt text-xs"></i>
                            <span>Masuk / Daftar</span>
                        </a>
                    <?php endif; ?>

                </div>
            </div>

            <!-- Mobile Navigation -->
            <div class="mobile-menu md:hidden" id="mobileMenu">
                <div class="pb-4 pt-2 space-y-1">
                    <a href="index.php" class="mobile-link">
                        <i class="fas fa-home w-5 text-center text-blue-400"></i>
                        <span>Beranda</span>
                    </a>
                    <a href="products.php" class="mobile-link">
                        <i class="fas fa-birthday-cake w-5 text-center text-purple-400"></i>
                        <span>Menu</span>
                    </a>
                    <a href="about.php" class="mobile-link">
                        <i class="fas fa-info-circle w-5 text-center text-emerald-400"></i>
                        <span>About</span>
                    </a>
                    <a href="kontak.php" class="mobile-link">
                        <i class="fas fa-envelope w-5 text-center text-amber-400"></i>
                        <span>Kontak</span>
                    </a>
                    <a href="testimoni.php" class="mobile-link">
                        <i class="fas fa-star w-5 text-center text-yellow-400"></i>
                        <span>Testimoni</span>
                    </a>
                    <a href="tracking.php" class="mobile-link">
                        <i class="fas fa-shopping-bag w-5 text-center text-cyan-400"></i>
                        <span>Riwayat Pesanan</span>
                    </a>
                    <div class="border-t border-white/10 my-2"></div>
                    <?php if (isCustomerLoggedIn()): ?>
                        <a href="profil.php" class="mobile-link">
                            <i class="fas fa-user-circle w-5 text-center text-blue-400"></i>
                            <span>Profil Saya</span>
                        </a>
                        <a href="logout_customer.php" class="mobile-link text-red-400">
                            <i class="fas fa-sign-out-alt w-5 text-center text-red-400"></i>
                            <span>Keluar</span>
                        </a>
                    <?php else: ?>
                        <a href="login_customer.php" class="mobile-link">
                            <i class="fas fa-sign-in-alt w-5 text-center text-emerald-400"></i>
                            <span>Masuk / Daftar</span>
                        </a>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </nav>

    <!-- Spacer for fixed navbar -->
    <div class="h-16"></div>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const menuIcon = document.getElementById('menuIcon');
        let menuOpen = false;

        mobileMenuBtn.addEventListener('click', () => {
            menuOpen = !menuOpen;
            mobileMenu.classList.toggle('open', menuOpen);
            menuIcon.className = menuOpen ? 'fas fa-times text-lg' : 'fas fa-bars text-lg';
        });

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            document.getElementById('mainNav').classList.toggle('scrolled', window.scrollY > 10);
        });

        // Active nav link
        const currentPage = window.location.pathname.split('/').pop() || 'index.php';
        document.querySelectorAll('.nav-link, .mobile-link').forEach(link => {
            const href = link.getAttribute('href');
            if (href === currentPage) {
                link.classList.add('active');
                if (link.classList.contains('mobile-link')) {
                    link.style.background = 'rgba(255,255,255,0.06)';
                    link.style.color = '#f1f5f9';
                }
            }
        });
    </script>
</body>
</html>