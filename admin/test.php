<?php
require_once 'auth_check.php';
require_once 'config.php';
require_once 'includes/settings_functions.php';

// Ambil semua pengaturan
$settings = getAllSettings($conn);

// Tentukan tab aktif dari URL atau default ke 'contact'
$activeTab = $_GET['tab'] ?? 'contact';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }
    </style>
</head>

<body class="bg-gray-50">
<div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside id="sidebar" class="w-64 bg-slate-800 text-white fixed h-screen transition-all duration-300">
    <div class="p-6 flex justify-between items-center">
        <div>
            <h4 class="text-xl font-bold">IDEW BAKERY</h4>
            <p class="text-slate-400 text-sm">Admin Dashboard</p>
        </div>
        <button id="sidebarToggle" class="text-white hover:text-gray-300">
            <i class="fa-solid fa-bars text-xl"></i>
        </button>
    </div>
    <nav class="mt-6">
                <a href="index.php" class="flex items-center px-6 py-3 text-slate-300 hover:bg-slate-700 transition-colors">
                    <i class="fa-solid fa-chart-line w-5 h-5 mr-3"></i>
                    <span>Dashboard</span>
                </a>
                <a href="kelola.php"
                    class="flex items-center px-6 py-3 text-slate-300 hover:bg-slate-700 transition-colors">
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
                <a href="settings.php" class="flex items-center px-6 py-3 text-white bg-blue-600 bg-opacity-25">
                    <i class="fa-solid fa-cog w-5 h-5 mr-3"></i>
                    <span>Pengaturan</span>
                </a>
            </nav>
</aside>

        <!-- Main Content -->
        <main id="mainContent" class="ml-64 flex-1 transition-all duration-300">
            <div class="p-8">
                <!-- Header -->
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-800">Pengaturan</h2>
                    <nav class="flex" aria-label="Breadcrumb">
                        <ol class="flex items-center space-x-2 text-gray-500 text-sm">
                            <li><a href="#" class="hover:text-blue-600">Home</a></li>
                            <li class="flex items-center space-x-2">
                                <i class="fa-solid fa-chevron-right text-xs"></i>
                                <span>Pengaturan</span>
                            </li>
                        </ol>
                    </nav>
                </div>

                <!-- Notification Messages -->
                <?php if (isset($_GET['message'])): ?>
                <div class="mb-4 p-4 rounded-lg <?php echo $_GET['success'] === 'true' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo htmlspecialchars($_GET['message']); ?>
                </div>
                <?php endif; ?>

                <!-- Settings Content -->
                <div class="bg-white rounded-xl shadow-md">
                    <div class="border-b border-gray-200">
                        <nav class="flex space-x-4 px-6 py-4" aria-label="Tabs">
                            <button onclick="showTab('contact')" 
                                    class="tab-button px-4 py-2 text-sm font-medium rounded-lg transition-colors <?php echo $activeTab === 'contact' ? 'bg-blue-50 text-blue-600' : 'text-gray-500'; ?>"
                                    data-tab="contact">
                                <i class="fa-solid fa-phone-alt mr-2"></i>Kontak
                            </button>
                            <button onclick="showTab('hours')"
                                    class="tab-button px-4 py-2 text-sm font-medium rounded-lg transition-colors <?php echo $activeTab === 'hours' ? 'bg-blue-50 text-blue-600' : 'text-gray-500'; ?>"
                                    data-tab="hours">
                                <i class="fa-solid fa-clock mr-2"></i>Jam Operasional
                            </button>
                            <button onclick="showTab('footer')"
                                    class="tab-button px-4 py-2 text-sm font-medium rounded-lg transition-colors <?php echo $activeTab === 'footer' ? 'bg-blue-50 text-blue-600' : 'text-gray-500'; ?>"
                                    data-tab="footer">
                                <i class="fa-solid fa-file-alt mr-2"></i>Footer
                            </button>
                        </nav>
                    </div>

                    <div class="p-6">
                        <!-- Contact Tab -->
                        <div id="contact" class="tab-content <?php echo $activeTab === 'contact' ? 'active' : ''; ?>">
                            <form action="process_settings.php" method="POST" class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Nomor Telepon
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-solid fa-phone text-gray-400"></i>
                                            </div>
                                            <input type="tel" name="phone" 
                                                   value="<?php echo htmlspecialchars($settings['phone'] ?? ''); ?>"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            WhatsApp
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-brands fa-whatsapp text-gray-400"></i>
                                            </div>
                                            <input type="tel" name="whatsapp" 
                                                   value="<?php echo htmlspecialchars($settings['whatsapp'] ?? ''); ?>"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Email
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-solid fa-envelope text-gray-400"></i>
                                            </div>
                                            <input type="email" name="email" 
                                                   value="<?php echo htmlspecialchars($settings['email'] ?? ''); ?>"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Alamat
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 pt-2 pointer-events-none">
                                                <i class="fa-solid fa-location-dot text-gray-400"></i>
                                            </div>
                                            <textarea name="address" rows="1"
                                                class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Google Maps URL
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="fa-solid fa-map-marker-alt text-gray-400"></i>
                                        </div>
                                        <input type="url" name="maps_url" 
                                               value="<?php echo htmlspecialchars($settings['maps_url'] ?? ''); ?>"
                                               class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                        <i class="fa-solid fa-save mr-2"></i>Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Hours Tab -->
                        <div id="hours" class="tab-content <?php echo $activeTab === 'hours' ? 'active' : ''; ?>">
    <form action="process_settings.php" method="POST" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Senin - Jumat
                </label>
                <div class="space-y-3">
                    <div class="flex items-center">
                        <input type="checkbox" name="weekday_closed" id="weekday_closed"
                               <?php echo isset($settings['weekday_closed']) && $settings['weekday_closed'] ? 'checked' : ''; ?>
                               class="h-4 w-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 mr-2">
                        <label for="weekday_closed" class="text-sm text-gray-600">Tutup</label>
                    </div>
                    <div class="flex space-x-4" id="weekday_hours">
                        <input type="time" name="weekday_open" 
                               value="<?php echo htmlspecialchars($settings['weekday_open'] ?? '08:00'); ?>"
                               class="block w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <span class="self-center">-</span>
                        <input type="time" name="weekday_close" 
                               value="<?php echo htmlspecialchars($settings['weekday_close'] ?? '17:00'); ?>"
                               class="block w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Sabtu - Minggu
                </label>
                <div class="space-y-3">
                    <div class="flex items-center">
                        <input type="checkbox" name="weekend_closed" id="weekend_closed"
                               <?php echo isset($settings['weekend_closed']) && $settings['weekend_closed'] ? 'checked' : ''; ?>
                               class="h-4 w-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 mr-2">
                        <label for="weekend_closed" class="text-sm text-gray-600">Tutup</label>
                    </div>
                    <div class="flex space-x-4" id="weekend_hours">
                        <input type="time" name="weekend_open" 
                               value="<?php echo htmlspecialchars($settings['weekend_open'] ?? '10:00'); ?>"
                               class="block w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <span class="self-center">-</span>
                        <input type="time" name="weekend_close" 
                               value="<?php echo htmlspecialchars($settings['weekend_close'] ?? '15:00'); ?>"
                               class="block w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit"
                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                <i class="fa-solid fa-save mr-2"></i>Simpan Perubahan
            </button>
        </div>
    </form>
</div>

                        <!-- Footer Tab -->
                        <div id="footer" class="tab-content <?php echo $activeTab === 'footer' ? 'active' : ''; ?>">
                            <form action="process_settings.php" method="POST" class="space-y-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Footer Text
                                    </label>
                                    <textarea name="footer_text" rows="4"
                                        class="block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($settings['footer_text'] ?? ''); ?></textarea>
                                </div>
                                <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Social Media Links
                                    </label>
                                    <div class="space-y-4">
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-brands fa-instagram text-gray-400"></i>
                                            </div>
                                            <input type="url" name="instagram" 
                                                   value="<?php echo htmlspecialchars($settings['instagram'] ?? ''); ?>"
                                                   placeholder="Instagram URL"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-brands fa-facebook text-gray-400"></i>
                                            </div>
                                            <input type="url" name="facebook" 
                                                   value="<?php echo htmlspecialchars($settings['facebook'] ?? ''); ?>"
                                                   placeholder="Facebook URL"
                                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex justify-end">
                                    <button type="submit"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                        <i class="fa-solid fa-save mr-2"></i>Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

</body>
<script>
    function showTab(tabId) {
        // Existing tab switching code
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });

        document.querySelectorAll('.tab-button').forEach(button => {
            button.classList.remove('bg-blue-50', 'text-blue-600');
            button.classList.add('text-gray-500');
        });

        document.getElementById(tabId).classList.add('active');

        const selectedButton = document.querySelector(`[data-tab="${tabId}"]`);
        selectedButton.classList.remove('text-gray-500');
        selectedButton.classList.add('bg-blue-50', 'text-blue-600');

        const url = new URL(window.location);
        url.searchParams.set('tab', tabId);
        window.history.pushState({}, '', url);
    }

    function initializeOperatingHours() {
        // Get all operating hours sections
        const weekdaySection = document.getElementById('weekday_hours');
        const weekendSection = document.getElementById('weekend_hours');
        const weekdayClosed = document.getElementById('weekday_closed');
        const weekendClosed = document.getElementById('weekend_closed');

        // Function to toggle time inputs based on closed status
        function toggleTimeInputs(section, isClosed) {
            const timeInputs = section.querySelectorAll('input[type="time"]');
            timeInputs.forEach(input => {
                input.disabled = isClosed;
                // Add visual feedback
                if (isClosed) {
                    input.classList.add('bg-gray-100');
                    input.classList.add('cursor-not-allowed');
                    input.classList.add('opacity-50');
                } else {
                    input.classList.remove('bg-gray-100');
                    input.classList.remove('cursor-not-allowed');
                    input.classList.remove('opacity-50');
                }
            });
        }

        // Initialize weekday section
        if (weekdayClosed && weekdaySection) {
            toggleTimeInputs(weekdaySection, weekdayClosed.checked);
            weekdayClosed.addEventListener('change', (e) => {
                toggleTimeInputs(weekdaySection, e.target.checked);
            });
        }

        // Initialize weekend section
        if (weekendClosed && weekendSection) {
            toggleTimeInputs(weekendSection, weekendClosed.checked);
            weekendClosed.addEventListener('change', (e) => {
                toggleTimeInputs(weekendSection, e.target.checked);
            });
        }
    }

    // Function untuk update footer
    function updateFooter() {
        fetch('get_footer.php')
            .then(response => response.text())
            .then(html => {
                const footerElement = document.querySelector('footer');
                if (footerElement) {
                    footerElement.outerHTML = html;
                }
            })
            .catch(error => {
                console.error('Error updating footer:', error);
            });
    }

    // Function untuk menampilkan alert
    function showAlert(message, isSuccess) {
        // Create alert element
        const alertDiv = document.createElement('div');
        alertDiv.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg ${
            isSuccess ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
        } transition-opacity duration-500 z-50`;
        alertDiv.style.opacity = '0';
        
        // Create flex container for alert content
        const alertContent = document.createElement('div');
        alertContent.className = 'flex items-center';
        
        // Add icon
        const icon = document.createElement('i');
        icon.className = `mr-2 ${
            isSuccess ? 'fa-solid fa-check-circle' : 'fa-solid fa-exclamation-circle'
        }`;
        
        // Add message
        const messageSpan = document.createElement('span');
        messageSpan.textContent = message;
        
        // Assemble alert
        alertContent.appendChild(icon);
        alertContent.appendChild(messageSpan);
        alertDiv.appendChild(alertContent);
        document.body.appendChild(alertDiv);
        
        // Fade in
        setTimeout(() => {
            alertDiv.style.opacity = '1';
        }, 10);
        
        // Remove after 3 seconds
        setTimeout(() => {
            alertDiv.style.opacity = '0';
            setTimeout(() => {
                alertDiv.remove();
            }, 500);
        }, 3000);
    }

    // Initialize everything when DOM is loaded
    document.addEventListener('DOMContentLoaded', () => {
        // Initialize active tab
        const urlParams = new URLSearchParams(window.location.search);
        const activeTab = urlParams.get('tab') || 'contact';
        showTab(activeTab);

        // Initialize operating hours
        initializeOperatingHours();

        // Handle form submissions
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Enable disabled inputs temporarily for form submission
                const disabledInputs = form.querySelectorAll('input:disabled');
                disabledInputs.forEach(input => input.disabled = false);
                
                fetch('process_settings.php', {
                    method: 'POST',
                    body: new FormData(this)
                })
                .then(response => response.json())
                .then(data => {
                    showAlert(data.message, data.success);
                    
                    // Jika sukses dan form adalah footer, update footer
                    if (data.success && form.closest('#footer')) {
                        updateFooter();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Terjadi kesalahan saat menyimpan pengaturan', false);
                })
                .finally(() => {
                    // Re-disable inputs if necessary
                    disabledInputs.forEach(input => input.disabled = true);
                });
            });
        });
    });
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    const sidebarToggle = document.getElementById('sidebarToggle');
    let isSidebarOpen = true;

    sidebarToggle.addEventListener('click', () => {
        if (isSidebarOpen) {
            sidebar.classList.remove('w-64');
            sidebar.classList.add('w-20');
            mainContent.classList.remove('ml-64');
            mainContent.classList.add('ml-20');
            
            // Hide text content
            document.querySelectorAll('#sidebar span, #sidebar p, #sidebar h4').forEach(el => {
                el.classList.add('hidden');
            });
            
            // Center the icons
            document.querySelectorAll('#sidebar a').forEach(el => {
                el.classList.add('justify-center');
                el.classList.remove('px-6');
                el.classList.add('px-0');
            });
            
            // Adjust icon margins
            document.querySelectorAll('#sidebar i').forEach(el => {
                el.classList.remove('mr-3');
                el.classList.add('mx-auto');
            });
        } else {
            sidebar.classList.add('w-64');
            sidebar.classList.remove('w-20');
            mainContent.classList.add('ml-64');
            mainContent.classList.remove('ml-20');
            
            // Show text content
            document.querySelectorAll('#sidebar span, #sidebar p, #sidebar h4').forEach(el => {
                el.classList.remove('hidden');
            });
            
            // Restore original link styles
            document.querySelectorAll('#sidebar a').forEach(el => {
                el.classList.remove('justify-center');
                el.classList.add('px-6');
                el.classList.remove('px-0');
            });
            
            // Restore icon margins
            document.querySelectorAll('#sidebar i').forEach(el => {
                el.classList.add('mr-3');
                el.classList.remove('mx-auto');
            });
        }
        
        isSidebarOpen = !isSidebarOpen;
    });

    // Optional: Save sidebar state in localStorage
    window.addEventListener('load', () => {
        const savedState = localStorage.getItem('sidebarOpen');
        if (savedState === 'false') {
            sidebarToggle.click();
        }
    });

    sidebarToggle.addEventListener('click', () => {
        localStorage.setItem('sidebarOpen', isSidebarOpen);
    });
</script>
</html>