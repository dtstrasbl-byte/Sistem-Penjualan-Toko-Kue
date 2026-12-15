<?php
require_once 'auth_check.php';
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Function to display alerts
function showAlert()
{
    if (isset($_SESSION['error'])) {
        echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                ' . htmlspecialchars($_SESSION['error']) . '
              </div>';
        unset($_SESSION['error']);
    }
    if (isset($_SESSION['success'])) {
        echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                ' . htmlspecialchars($_SESSION['success']) . '
              </div>';
        unset($_SESSION['success']);
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kategori - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.min.css">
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
                <?php showAlert(); ?>

                <!-- Header -->
                <div class="flex justify-between items-center mb-8">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Manajemen Kategori</h2>
                        <nav class="flex" aria-label="Breadcrumb">
                            <ol class="flex items-center space-x-2 text-gray-500 text-sm">
                                <li><a href="#" class="hover:text-blue-600">Home</a></li>
                                <li class="flex items-center space-x-2">
                                    <i class="fa-solid fa-chevron-right text-xs"></i>
                                    <span>Kategori</span>
                                </li>
                            </ol>
                        </nav>
                    </div>
                    <button onclick="document.getElementById('addCategoryModal').classList.remove('hidden')"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fa-solid fa-plus mr-2"></i>
                        Tambah Kategori
                    </button>
                </div>

                <!-- Categories Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php
                    try {
                        $stmt = $db->query("SELECT k.*, COUNT(p.id) as total_products FROM kategori k LEFT JOIN kue p ON k.nama = p.kategori GROUP BY k.id ORDER BY k.nama");
                        while ($category = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    ?>
                            <div class="bg-white rounded-xl shadow-md hover:shadow-lg transition-shadow p-6">
                                <div class="flex justify-between items-start">
                                    <h3 class="text-lg font-semibold text-gray-800">
                                        <?php echo htmlspecialchars($category['nama']); ?>
                                    </h3>
                                    <div class="relative" x-data="{ open: false }">
                                        <button class="text-gray-400 hover:text-gray-600"
                                            onclick="this.nextElementSibling.classList.toggle('hidden')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <div class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-10">
                                            <a href="#"
                                                onclick="editCategory('<?php echo htmlspecialchars($category['nama']); ?>', '<?php echo htmlspecialchars($category['deskripsi']); ?>')"
                                                class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                <i class="fa-solid fa-edit mr-2"></i> Edit
                                            </a>
                                            <button
                                                onclick="deleteCategory('<?php echo htmlspecialchars($category['nama']); ?>')"
                                                class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">
                                                <i class="fa-solid fa-trash mr-2"></i> Hapus
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <p class="text-gray-600 mt-2">
                                    <?php echo htmlspecialchars($category['deskripsi'] ?: 'Tidak ada deskripsi'); ?>
                                </p>
                                <div class="mt-4 inline-flex items-center px-3 py-1 bg-blue-50 text-blue-600 rounded-full text-sm">
                                    <i class="fa-solid fa-box mr-2"></i>
                                    <?php echo $category['total_products']; ?> Produk
                                </div>
                            </div>
                    <?php
                        }
                    } catch (PDOException $e) {
                        echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">Error: ' . $e->getMessage() . '</div>';
                    }
                    ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Category Modal -->
    <div id="addCategoryModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <form action="process_category.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                <div class="mb-4">
                    <h3 class="text-xl font-bold mb-4">Tambah Kategori Baru</h3>
                    <button type="button" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600"
                        onclick="document.getElementById('addCategoryModal').classList.add('hidden')">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="categoryName">
                        Nama Kategori
                    </label>
                    <input type="text" id="categoryName" name="category_name" required
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="categoryDescription">
                        Deskripsi
                    </label>
                    <textarea id="categoryDescription" name="category_description" rows="3"
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"></textarea>
                </div>
                <div class="flex justify-end space-x-2">
                    <button type="button" onclick="document.getElementById('addCategoryModal').classList.add('hidden')"
                        class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div id="editCategoryModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <form action="process_category.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                <div class="mb-4">
                    <h3 class="text-xl font-bold mb-4">Edit Kategori</h3>
                    <button type="button" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600"
                        onclick="document.getElementById('editCategoryModal').classList.add('hidden')">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
                <input type="hidden" name="old_category_name" id="oldCategoryName">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="editCategoryName">
                        Nama Kategori
                    </label>
                    <input type="text" id="editCategoryName" name="new_category_name" required
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="editCategoryDescription">
                        Deskripsi
                    </label>
                    <textarea id="editCategoryDescription" name="category_description" rows="3"
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"></textarea>
                </div>
                <div class="flex justify-end space-x-2">
                    <button type="button" onclick="document.getElementById('editCategoryModal').classList.add('hidden')"
                        class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <form id="deleteCategoryForm" action="delete_category.php" method="POST" class="hidden">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
        <input type="hidden" name="name" id="deleteCategoryNameInput">
    </form>

</body>
    <script>
    function editCategory(categoryName, categoryDescription) {
        document.getElementById('oldCategoryName').value = categoryName;
        document.getElementById('editCategoryName').value = categoryName;
        document.getElementById('editCategoryDescription').value = categoryDescription;
        document.getElementById('editCategoryModal').classList.remove('hidden');
    }

    function deleteCategory(categoryName) {
        Swal.fire({
            title: 'Konfirmasi Hapus',
            text: `Apakah Anda yakin ingin menghapus kategori "${categoryName}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('deleteCategoryNameInput').value = categoryName;
                document.getElementById('deleteCategoryForm').submit();
            }
        });
    }
    </script>
<?php include 'includes/sidebar_js.php'; ?>
</html>