<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kue - Dashboard Admin</title>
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
    <?php
    require_once 'config.php';
    
    if (isset($_GET['id'])) {
        $id = sanitize($_GET['id']);
        $stmt = $db->prepare("SELECT * FROM kue WHERE id = ?");
        $stmt->execute([$id]);
        $kue = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$kue) {
            header("Location: index.php");
            exit;
        }
    } else {
        header("Location: index.php");
        exit;
    }
    ?>

    <div class="min-h-screen flex">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main id="mainContent" class="ml-64 flex-1 transition-all duration-300">
            <div class="p-8">
                <!-- Header -->
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-800">Edit Kue</h2>
                    <nav class="flex" aria-label="Breadcrumb">
                        <ol class="flex items-center space-x-2 text-gray-500 text-sm">
                            <li><a href="index.php" class="hover:text-blue-600">Dashboard</a></li>
                            <li class="flex items-center space-x-2">
                                <i class="fa-solid fa-chevron-right text-xs"></i>
                                <span>Edit Kue</span>
                            </li>
                        </ol>
                    </nav>
                </div>

                <!-- Edit Form -->
                <div class="bg-white rounded-xl shadow-md">
                    <div class="p-6">
                        <form action="proses_edit.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($kue['id']); ?>">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <div class="mb-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Nama Kue</label>
                                        <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                               name="nama" value="<?php echo htmlspecialchars($kue['nama']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Kategori</label>
                                        <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                name="kategori" required>
                                            <?php
                                            $stmt = $db->query("SELECT nama FROM kategori ORDER BY nama");
                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                $selected = ($kue['kategori'] == $row['nama']) ? 'selected' : '';
                                                echo "<option value='" . htmlspecialchars($row['nama']) . "' $selected>" . 
                                                     htmlspecialchars($row['nama']) . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Harga</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500">Rp</span>
                                            <input type="number" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                   name="harga" value="<?php echo htmlspecialchars($kue['harga']); ?>" required>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Stok</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500"><i class="fas fa-boxes-stacked"></i></span>
                                            <input type="number" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                   name="stok" value="<?php echo htmlspecialchars($kue['stok'] ?? 0); ?>" required min="0">
                                        </div>
                                    </div>
                                </div>
                                
                                <div>
                                    <div class="mb-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
                                        <textarea class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                  name="deskripsi" rows="3"><?php echo htmlspecialchars($kue['deskripsi']); ?></textarea>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Gambar Saat Ini</label>
                                        <div class="mb-2">
                                            <img src="uploads/<?php echo htmlspecialchars($kue['gambar']); ?>" 
                                                 class="w-32 h-32 object-cover rounded-lg" alt="Preview">
                                        </div>
                                        <input type="file" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                               name="gambar" accept="image/*">
                                        <p class="mt-1 text-sm text-gray-500">Kosongkan jika tidak ingin mengubah gambar</p>
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end space-x-3 mt-6">
                                <a href="index.php" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                                    <i class="fa-solid fa-arrow-left mr-2"></i>Kembali
                                </a>
                                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                    <i class="fa-solid fa-save mr-2"></i>Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    </script>
<?php include 'includes/sidebar_js.php'; ?>
</body>
</html>