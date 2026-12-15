<?php
// config.php
date_default_timezone_set('Asia/Jakarta');
$host = 'localhost';
$dbname = 'katalog_kue';
$username = 'root';
$password = '';

// PDO connection
try {
    $db = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// Add mysqli connection for settings functionality 
$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// Fungsi untuk mengamankan input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Normalisasi nomor telepon/WhatsApp ke format internasional wa.me (contoh: 0812xxx -> 62812xxx)
function formatWhatsAppNumber($number) {
    $digits = preg_replace('/[^0-9]/', '', (string)$number);
    if ($digits === '') {
        return '';
    }
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    } elseif (strpos($digits, '8') === 0) {
        $digits = '62' . $digits;
    }
    return $digits;
}

// Ambil nomor WhatsApp toko dari tabel settings (fallback ke phone jika whatsapp kosong)
function getStoreWhatsApp($db) {
    static $cachedWa = null;
    if ($cachedWa !== null) {
        return $cachedWa;
    }
    try {
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('whatsapp', 'phone')");
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $raw = !empty($rows['whatsapp']) ? $rows['whatsapp'] : ($rows['phone'] ?? '');
        $cachedWa = formatWhatsAppNumber($raw);
    } catch (PDOException $e) {
        $cachedWa = '';
    }
    return $cachedWa;
}

// Fungsi validasi & simpan bukti pembayaran QRIS ke admin/uploads/payments/
function savePaymentProofFile($file, $orderCode = '') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File bukti pembayaran gagal diunggah.'];
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Ukuran file bukti pembayaran maksimal 5MB.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/jpg'  => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMimes[$mimeType])) {
        return ['success' => false, 'message' => 'Format bukti pembayaran harus berupa gambar JPG, PNG, atau WEBP.'];
    }

    if (getimagesize($file['tmp_name']) === false) {
        return ['success' => false, 'message' => 'File yang diunggah bukan gambar yang valid.'];
    }

    $uploadDir = __DIR__ . '/uploads/payments';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safePrefix = $orderCode ? preg_replace('/[^A-Za-z0-9_-]/', '', $orderCode) . '_' : '';
    $ext = $allowedMimes[$mimeType];
    $filename = 'proof_' . $safePrefix . uniqid() . '.' . $ext;
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'message' => 'Gagal menyimpan file bukti pembayaran ke server.'];
    }

    return [
        'success' => true,
        'path'    => 'payments/' . $filename
    ];
}

// Fungsi untuk upload gambar
function uploadImage($file) {
    $target_dir = "uploads/";
    
    // Generate nama file unik
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $unique_filename = uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $unique_filename;
    
    // Validasi file
    $errors = array();
    
    // Cek apakah file adalah gambar
    $check = getimagesize($file["tmp_name"]);
    if($check === false) {
        $errors[] = "File bukan gambar valid.";
    }
    
    // Cek ukuran file (max 5MB)
    if ($file["size"] > 5000000) {
        $errors[] = "Ukuran file terlalu besar (maksimal 5MB).";
    }
    
    // Validasi format file
    $allowed_types = array('jpg', 'jpeg', 'png');
    if (!in_array($file_extension, $allowed_types)) {
        $errors[] = "Hanya file JPG, JPEG, & PNG yang diperbolehkan.";
    }
    
    // Jika ada error, return false dan tampilkan pesan
    if (!empty($errors)) {
        foreach ($errors as $error) {
            echo "<div class='alert alert-danger'>Error: $error</div>";
        }
        return false;
    }
    
    // Upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return $unique_filename;
    } else {
        echo "<div class='alert alert-danger'>Maaf, terjadi error saat mengupload file.</div>";
        return false;
    }
}

// Buat tabel jika belum ada
try {
    // Create kue table
    $db->exec("CREATE TABLE IF NOT EXISTS kue (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        deskripsi TEXT,
        harga DECIMAL(10,2) NOT NULL,
        gambar VARCHAR(255),
        kategori VARCHAR(50),
        stok INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Add stok column if not exists (for existing tables)
    try {
        $db->exec("ALTER TABLE kue ADD COLUMN stok INT NOT NULL DEFAULT 0");
    } catch(PDOException $e) {
        // Column already exists, ignore
    }

    // Create testimoni table
    $db->exec("CREATE TABLE IF NOT EXISTS testimoni (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        rating INT NOT NULL DEFAULT 5,
        pesan TEXT NOT NULL,
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create settings table
    $db->exec("CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(50) NOT NULL,
        setting_value TEXT DEFAULT NULL,
        PRIMARY KEY (setting_key)
    )");
} catch(PDOException $e) {
    echo "Error creating table: " . $e->getMessage();
}

// Create orders and order_items tables
try {
    $db->exec("CREATE TABLE IF NOT EXISTS customers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        alamat TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_code VARCHAR(20) NOT NULL UNIQUE,
        customer_id INT DEFAULT NULL,
        customer_name VARCHAR(100) NOT NULL,
        customer_phone VARCHAR(20) NOT NULL,
        customer_address TEXT,
        notes TEXT,
        total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
        status ENUM('pending','diproses','siap_diambil','selesai','dibatalkan') DEFAULT 'pending',
        payment_method ENUM('qris','tunai','transfer','cod') DEFAULT 'qris',
        payment_proof VARCHAR(255) DEFAULT NULL,
        pickup_date DATE NULL,
        pickup_time VARCHAR(10) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
    )");

    // Inspect existing columns once for clean idempotent migrations
    $existingOrderCols = $db->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_ASSOC);
    $orderColMap = [];
    foreach ($existingOrderCols as $col) {
        $orderColMap[$col['Field']] = $col;
    }

    if (!isset($orderColMap['customer_id'])) {
        try {
            $db->exec("ALTER TABLE orders ADD COLUMN customer_id INT DEFAULT NULL");
            $db->exec("ALTER TABLE orders ADD CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL");
        } catch(PDOException $e) {
            // Constraint might already exist, ignore
        }
    }

    // Migrate pickup schedule & legacy delivery metadata columns if missing
    $extraOrderColumns = [
        'pickup_date'   => "pickup_date DATE NULL",
        'pickup_time'   => "pickup_time VARCHAR(10) NULL",
        'delivery_type' => "delivery_type ENUM('pickup', 'delivery') DEFAULT 'pickup'",
        'distance_km'   => "distance_km DECIMAL(6,2) DEFAULT 0.00",
        'shipping_cost' => "shipping_cost INT(11) DEFAULT 0",
        'customer_lat'  => "customer_lat DECIMAL(10,8) NULL",
        'customer_lng'  => "customer_lng DECIMAL(11,8) NULL"
    ];
    foreach ($extraOrderColumns as $colName => $colDef) {
        if (!isset($orderColMap[$colName])) {
            try {
                $db->exec("ALTER TABLE orders ADD COLUMN $colDef");
            } catch(PDOException $e) {
                // Ignore if already exists
            }
        }
    }

    // Migrate orders.status ENUM: replace 'dikirim' with 'siap_diambil' safely
    if (isset($orderColMap['status']) && strpos($orderColMap['status']['Type'], "'siap_diambil'") === false) {
        try {
            $db->exec("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','diproses','dikirim','siap_diambil','selesai','dibatalkan') DEFAULT 'pending'");
            $db->exec("UPDATE orders SET status = 'siap_diambil' WHERE status = 'dikirim'");
            $db->exec("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','diproses','siap_diambil','selesai','dibatalkan') DEFAULT 'pending'");
        } catch(PDOException $e) {
            // Ignore migration errors on restricted schemas
        }
    }

    // Migrate orders.payment_method ENUM: support 'qris' and 'tunai' (keep legacy values intact for historical rows)
    if (isset($orderColMap['payment_method']) && strpos($orderColMap['payment_method']['Type'], "'tunai'") === false) {
        try {
            $db->exec("ALTER TABLE orders MODIFY COLUMN payment_method ENUM('qris','tunai','transfer','cod') DEFAULT 'qris'");
        } catch(PDOException $e) {
            // Ignore migration errors on restricted schemas
        }
    }

    // Initialize default outlet location settings (used for customer pickup Google Maps directions)
    $defaultOutletSettings = [
        'store_lat' => '-5.425217',
        'store_lng' => '105.277040'
    ];
    try {
        $checkSetting = $db->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = ?");
        $insertSetting = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($defaultOutletSettings as $sKey => $sVal) {
            $checkSetting->execute([$sKey]);
            if ($checkSetting->fetchColumn() == 0) {
                $insertSetting->execute([$sKey, $sVal]);
            }
        }
    } catch(PDOException $e) {
        // Ignore if settings table not ready
    }

    $db->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        kue_id INT DEFAULT NULL,
        product_name VARCHAR(100) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        unit_price DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(12,2) NOT NULL,
        notes TEXT DEFAULT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (kue_id) REFERENCES kue(id) ON DELETE SET NULL
    )");

    $existingItemCols = $db->query("SHOW COLUMNS FROM order_items")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('notes', $existingItemCols, true)) {
        try {
            $db->exec("ALTER TABLE order_items ADD COLUMN notes TEXT DEFAULT NULL");
        } catch(PDOException $e) {
            // Ignore if already exists
        }
    }

    // Migrasi relasi order_items.kue_id dari ON DELETE CASCADE ke ON DELETE SET NULL agar riwayat pesanan lama tidak hilang saat produk dihapus
    try {
        $fkStmt = $db->query("
            SELECT CONSTRAINT_NAME, DELETE_RULE
            FROM information_schema.REFERENTIAL_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'order_items'
              AND REFERENCED_TABLE_NAME = 'kue'
        ");
        $kueFks = $fkStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($kueFks as $fkRow) {
            if (strtoupper($fkRow['DELETE_RULE']) !== 'SET NULL') {
                $fkName = str_replace('`', '', $fkRow['CONSTRAINT_NAME']);
                $db->exec("ALTER TABLE order_items DROP FOREIGN KEY `$fkName`");
                $db->exec("ALTER TABLE order_items MODIFY COLUMN kue_id INT(11) NULL DEFAULT NULL");
                $db->exec("ALTER TABLE order_items ADD CONSTRAINT fk_order_items_kue FOREIGN KEY (kue_id) REFERENCES kue(id) ON DELETE SET NULL");
            }
        }
    } catch(PDOException $e) {
        // Ignore if schema does not allow constraint alteration
    }
} catch(PDOException $e) {
    echo "Error creating order tables: " . $e->getMessage();
}

// Tambahkan di bagian create table
try {
    // Create admin table if not exists
    $db->exec("CREATE TABLE IF NOT EXISTS admin (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Check if admin exists, if not create default admin
    $stmt = $db->query("SELECT COUNT(*) as count FROM admin WHERE username = 'admin'");
    $adminExists = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($adminExists == 0) {
        $default_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO admin (username, password) VALUES ('admin', :password)");
        $stmt->execute(['password' => $default_password]);
    }
} catch(PDOException $e) {
    echo "Error creating admin table: " . $e->getMessage();
}
?>