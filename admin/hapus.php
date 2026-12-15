<?php
require_once 'auth_check.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyAdminCsrf($_POST['csrf_token'] ?? '')) {
    header("Location: index.php");
    exit;
}

$redirect = (isset($_POST['redirect']) && in_array($_POST['redirect'], ['index.php', 'kelola.php'], true))
    ? $_POST['redirect']
    : 'index.php';

if (isset($_POST['id'])) {
    $id = (int)$_POST['id'];

    if ($id > 0) {
        try {
            // Ambil nama file gambar
            $stmt = $db->prepare("SELECT gambar FROM kue WHERE id = ?");
            $stmt->execute([$id]);
            $gambar = $stmt->fetchColumn();

            // Hapus data dari database terlebih dahulu
            $stmt = $db->prepare("DELETE FROM kue WHERE id = ?");
            $stmt->execute([$id]);

            // Hapus file gambar jika ada
            if ($gambar && strpos($gambar, '..') === false && is_file(__DIR__ . "/uploads/" . $gambar)) {
                @unlink(__DIR__ . "/uploads/" . $gambar);
            }
        } catch(PDOException $e) {
            // Abaikan dan kembalikan ke daftar produk
        }
    }
}

header("Location: " . $redirect);
exit;
?>