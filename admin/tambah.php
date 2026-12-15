<?php require_once 'auth_check.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Kue - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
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
                    <h2 class="text-2xl font-bold text-gray-800">Tambah Kue</h2>
                    <nav class="flex" aria-label="Breadcrumb">
                        <ol class="flex items-center space-x-2 text-gray-500 text-sm">
                            <li><a href="#" class="hover:text-blue-600">Home</a></li>
                            <li class="flex items-center space-x-2">
                                <i class="fa-solid fa-chevron-right text-xs"></i>
                                <span>Tambah Kue</span>
                            </li>
                        </ol>
                    </nav>
                </div>

                <!-- Form Card -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <form action="proses_tambah.php" method="POST" enctype="multipart/form-data" id="productForm">
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                            <!-- Product Details -->
                            <div class="lg:col-span-2 space-y-6">
                                <div>
                                    <label for="nama" class="block text-sm font-medium text-gray-700 mb-2">Nama Kue</label>
                                    <input type="text" id="nama" name="nama" required
                                           class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                </div>

                                <div>
                                    <label for="deskripsi" class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
                                    <textarea id="deskripsi" name="deskripsi" rows="4"
                                              class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"></textarea>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label for="harga" class="block text-sm font-medium text-gray-700 mb-2">Harga (Rp)</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-gray-500">Rp</span>
                                            <input type="number" id="harga" name="harga" required min="0"
                                                   class="w-full pl-12 pr-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                        </div>
                                    </div>

                                    <div>
                                        <label for="stok" class="block text-sm font-medium text-gray-700 mb-2">Stok</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-gray-500"><i class="fas fa-boxes-stacked"></i></span>
                                            <input type="number" id="stok" name="stok" required min="0" value="0"
                                                   class="w-full pl-12 pr-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                        </div>
                                    </div>

                                    <div>
                                        <label for="kategori" class="block text-sm font-medium text-gray-700 mb-2">Kategori</label>
                                        <select id="kategori" name="kategori" required
                                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                            <option value="">Pilih Kategori</option>
                                            <?php
                                            require_once 'config.php';
                                            try {
                                                $stmt = $db->query("SELECT nama FROM kategori ORDER BY nama ASC");
                                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                    echo "<option value='" . htmlspecialchars($row['nama']) . "'>" .
                                                        htmlspecialchars($row['nama']) . "</option>";
                                                }
                                            } catch (PDOException $e) {
                                                echo "<option value=''>Error loading categories</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Image Upload -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Gambar Kue</label>
                                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-blue-500 transition-colors" id="dragArea">
                                    <div class="space-y-2 text-center">
                                        <i class="fa-solid fa-cloud-upload-alt text-4xl text-gray-400"></i>
                                        <div class="text-sm text-gray-600">
                                            <label class="relative cursor-pointer rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                                <span>Upload gambar</span>
                                                <input type="file" name="gambar" class="sr-only" id="fileInput" accept="image/*" required>
                                            </label>
                                            <p class="mt-1">atau drag and drop</p>
                                        </div>
                                        <p class="text-xs text-gray-500">PNG, JPG (max. 2MB)</p>
                                    </div>
                                </div>
                                <img id="imagePreview" class="mt-4 hidden max-w-full h-auto rounded-lg">
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="mt-6 flex justify-end space-x-3">
                            <button type="button" onclick="window.history.back()"
                                    class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                                <i class="fa-solid fa-arrow-left mr-2"></i>
                                Kembali
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all">
                                <i class="fa-solid fa-save mr-2"></i>
                                Simpan Kue
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Image preview and drag & drop functionality
        const dragArea = document.getElementById('dragArea');
        const fileInput = document.getElementById('fileInput');
        const imagePreview = document.getElementById('imagePreview');

        dragArea.addEventListener('click', () => fileInput.click());

        dragArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            dragArea.classList.add('border-blue-500', 'bg-blue-50');
        });

        dragArea.addEventListener('dragleave', () => {
            dragArea.classList.remove('border-blue-500', 'bg-blue-50');
        });

        dragArea.addEventListener('drop', (e) => {
            e.preventDefault();
            dragArea.classList.remove('border-blue-500', 'bg-blue-50');
            fileInput.files = e.dataTransfer.files;
            showPreview(e.dataTransfer.files[0]);
        });

        fileInput.addEventListener('change', () => {
            showPreview(fileInput.files[0]);
        });

        function showPreview(file) {
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.classList.remove('hidden');
                    imagePreview.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        }

        // Form validation
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const price = document.querySelector('input[name="harga"]').value;
            if (price <= 0) {
                e.preventDefault();
                alert('Harga harus lebih besar dari 0');
            }
        });

    </script>
<?php include 'includes/sidebar_js.php'; ?>
</body>
</html>