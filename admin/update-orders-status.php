<?php
session_start();
include('../config/db.php');

// Pastikan hanya admin yang dapat mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'];
    $status = $_POST['status']; // Status yang ingin diubah (dari pending ke delivered)

    if (empty($order_id) || empty($status)) {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
        exit();
    }

    // Update status pesanan menjadi 'delivered'
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $order_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Status pesanan berhasil diperbarui']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan saat memperbarui status']);
    }
}
?>
