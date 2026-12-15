<?php
header('Content-Type: application/json');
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

        // Process Delivery / Ongkir Tab
        elseif (isset($_POST['store_lat']) || isset($_POST['base_shipping_cost'])) {
            updateSetting($conn, 'store_lat', $_POST['store_lat'] ?? '-5.425217');
            updateSetting($conn, 'store_lng', $_POST['store_lng'] ?? '105.277040');
            updateSetting($conn, 'base_shipping_cost', $_POST['base_shipping_cost'] ?? '5000');
            updateSetting($conn, 'base_distance_km', $_POST['base_distance_km'] ?? '2');
            updateSetting($conn, 'per_km_cost', $_POST['per_km_cost'] ?? '2500');
            updateSetting($conn, 'max_delivery_distance', $_POST['max_delivery_distance'] ?? '15');
            updateSetting($conn, 'free_shipping_min_order', $_POST['free_shipping_min_order'] ?? '0');
            $response['message'] = 'Pengaturan pengiriman & ongkir berhasil disimpan!';
        }
        
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = 'Terjadi kesalahan: ' . $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}