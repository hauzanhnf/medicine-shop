<?php
session_start();
include('../config/db.php');

// Pastikan hanya admin yang dapat mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Ambil ID produk dari URL
if (!isset($_GET['id'])) {
    echo "ID produk tidak ditemukan!";
    exit();
}

$product_id = $_GET['id'];

// Hapus produk dari database
$stmt = $conn->prepare("DELETE FROM products WHERE id=?");
$stmt->bind_param("i", $product_id);

if ($stmt->execute()) {
    // Redirect dengan parameter sukses setelah berhasil menghapus produk
    header("Location: manage-products.php?success=1");
    exit();
} else {
    echo "Gagal menghapus produk!";
}
?>
