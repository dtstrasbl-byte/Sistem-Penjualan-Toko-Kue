<?php
require_once 'admin/config.php';

// Ambil pengaturan dari database
$stmt = $db->query("SELECT setting_key, setting_value FROM settings");
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Include footer template
include 'footer.php';