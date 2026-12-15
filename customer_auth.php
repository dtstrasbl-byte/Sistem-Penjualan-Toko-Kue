<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Cek apakah pelanggan saat ini sudah login
 * @return bool
 */
function isCustomerLoggedIn() {
    return isset($_SESSION['customer_logged_in']) && $_SESSION['customer_logged_in'] === true;
}

/**
 * Dapatkan data pelanggan dari session
 * @return array|null
 */
function getCustomerData() {
    if (!isCustomerLoggedIn()) {
        return null;
    }
    return [
        'id' => $_SESSION['customer_id'],
        'nama' => $_SESSION['customer_name'],
        'email' => $_SESSION['customer_email'],
        'phone' => $_SESSION['customer_phone'] ?? '',
        'alamat' => $_SESSION['customer_address'] ?? ''
    ];
}

/**
 * Proteksi halaman, redirect ke login jika belum login
 */
function requireCustomerLogin() {
    if (!isCustomerLoggedIn()) {
        header('Location: login_customer.php');
        exit();
    }
}
?>
