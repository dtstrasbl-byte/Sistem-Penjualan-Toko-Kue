<?php
require_once 'admin/config.php';
require_once 'customer_auth.php';

header('Content-Type: application/json');

if (!isCustomerLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$customer_id = $_SESSION['customer_id'];

if ($action === 'update_profil') {
    $nama = sanitize($input['nama'] ?? '');
    $email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $phone = sanitize($input['phone'] ?? '');
    $alamat = sanitize($input['alamat'] ?? '');

    if (empty($nama) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Nama dan Email wajib diisi']);
        exit;
    }

    try {
        // Cek email duplikat (selain email sendiri)
        $stmt = $db->prepare("SELECT id FROM customers WHERE email = ? AND id != ?");
        $stmt->execute([$email, $customer_id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email sudah digunakan akun lain']);
            exit;
        }

        $stmt = $db->prepare("UPDATE customers SET nama = ?, email = ?, phone = ?, alamat = ? WHERE id = ?");
        $stmt->execute([$nama, $email, $phone, $alamat, $customer_id]);

        // Update session
        $_SESSION['customer_name'] = $nama;
        $_SESSION['customer_email'] = $email;
        $_SESSION['customer_phone'] = $phone;
        $_SESSION['customer_address'] = $alamat;

        echo json_encode(['success' => true, 'message' => 'Data diri berhasil diperbarui']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error database: ' . $e->getMessage()]);
    }

} elseif ($action === 'update_password') {
    $old_password = $input['old_password'] ?? '';
    $new_password = $input['new_password'] ?? '';

    if (empty($old_password) || empty($new_password)) {
        echo json_encode(['success' => false, 'message' => 'Semua field password wajib diisi']);
        exit;
    }

    if (strlen($new_password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password baru minimal 6 karakter']);
        exit;
    }

    try {
        $stmt = $db->prepare("SELECT password FROM customers WHERE id = ?");
        $stmt->execute([$customer_id]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($customer && password_verify($old_password, $customer['password'])) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $db->prepare("UPDATE customers SET password = ? WHERE id = ?");
            $update->execute([$hashed, $customer_id]);

            echo json_encode(['success' => true, 'message' => 'Password berhasil diperbarui']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Password saat ini salah']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error database: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
