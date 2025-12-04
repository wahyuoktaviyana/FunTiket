<?php
session_start();
$user = $_SESSION['user'] ?? null;

if (!$user) {
    die("Akses ditolak - Harus login dulu");
}

$orderId = $_GET['order'] ?? null;
$order = null;

foreach ($_SESSION['orders'][$user['username']] as $ord) {
    if ($ord['id'] === $orderId) {
        $order = $ord;
        break;
    }
}

if (!$order || $order['status'] !== 'paid') {
    die("Order belum dibayar atau tidak ditemukan");
}

// Generate PDF sederhana
require_once 'vendor/autoload.php'; // jika nanti pakai library

header("Content-Type: application/pdf");
header("Content-Disposition: attachment; filename=tiket-$orderId.pdf");

echo "%PDF-1.4\n%Mock PDF Tiket FunTiket untuk order $orderId";