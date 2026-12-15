<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Silakan login sebagai admin.']);
    exit;
}
require_once 'config.php';

// Fungsi untuk memperbarui setting
function updateSetting($conn, $key, $value) {
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) 
                           VALUES (?, ?) 
                           ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->bind_param("sss", $key, $value, $value);
    return $stmt->execute();
}

// Cek jika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $response = ['success' => true, 'message' => ''];
    
    try {
        // Process Contact Tab
        if (isset($_POST['phone'])) {
            updateSetting($conn, 'phone', $_POST['phone']);
            updateSetting($conn, 'whatsapp', $_POST['whatsapp']);
            updateSetting($conn, 'email', $_POST['email']);
            updateSetting($conn, 'address', $_POST['address']);
            updateSetting($conn, 'maps_url', $_POST['maps_url']);
            $response['message'] = 'Pengaturan kontak berhasil disimpan!';
        }
        
        // Process Hours Tab
        elseif (isset($_POST['weekday_open'])) {
            updateSetting($conn, 'weekday_closed', isset($_POST['weekday_closed']) ? '1' : '0');
            updateSetting($conn, 'weekend_closed', isset($_POST['weekend_closed']) ? '1' : '0');
            updateSetting($conn, 'weekday_open', $_POST['weekday_open']);
            updateSetting($conn, 'weekday_close', $_POST['weekday_close']);
            updateSetting($conn, 'weekend_open', $_POST['weekend_open']);
            updateSetting($conn, 'weekend_close', $_POST['weekend_close']);
            $response['message'] = 'Pengaturan jam operasional berhasil disimpan!';
        }
        
        // Process Footer Tab
        elseif (isset($_POST['footer_text'])) {
            updateSetting($conn, 'footer_text', $_POST['footer_text']);
            updateSetting($conn, 'instagram', $_POST['instagram']);
            updateSetting($conn, 'facebook', $_POST['facebook']);
            $response['message'] = 'Pengaturan footer berhasil disimpan!';
        }

        // Process Outlet Location Tab
        elseif (isset($_POST['store_lat'])) {
            updateSetting($conn, 'store_lat', $_POST['store_lat'] ?? '-5.425217');
            updateSetting($conn, 'store_lng', $_POST['store_lng'] ?? '105.277040');
            $response['message'] = 'Pengaturan lokasi outlet berhasil disimpan!';
        }
        
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = 'Terjadi kesalahan: ' . $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}