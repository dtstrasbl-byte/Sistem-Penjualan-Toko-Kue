<?php
session_start();

// Hapus session pelanggan
unset($_SESSION['customer_logged_in']);
unset($_SESSION['customer_id']);
unset($_SESSION['customer_name']);
unset($_SESSION['customer_email']);
unset($_SESSION['customer_phone']);
unset($_SESSION['customer_address']);

header('Location: index.php');
exit();
?>
