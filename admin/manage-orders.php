<?php
session_start();
include('../config/db.php');

// Pastikan hanya admin yang dapat mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Ambil semua pesanan, tidak hanya yang statusnya pending
$stmt = $conn->prepare("SELECT * FROM transactions ORDER BY created_at DESC");
$stmt->execute();
$orders = $stmt->get_result();

// Jika pesanan diubah statusnya menjadi dikirim
if (isset($_GET['action']) && $_GET['action'] == 'ship' && isset($_GET['id'])) {
    $orderId = $_GET['id'];
    $updateStmt = $conn->prepare("UPDATE transactions SET status = 'dikirim' WHERE id = ?");
    $updateStmt->bind_param("i", $orderId);
    $updateStmt->execute();
    header("Location: manage-orders.php");
    exit();
}

// Jika pesanan diubah statusnya menjadi diterima oleh pelanggan
if (isset($_GET['action']) && $_GET['action'] == 'receive' && isset($_GET['id'])) {
    $orderId = $_GET['id'];
    $updateStmt = $conn->prepare("UPDATE transactions SET status = 'terima' WHERE id = ?");
    $updateStmt->bind_param("i", $orderId);
    $updateStmt->execute();
    header("Location: manage-orders.php");
    exit();
}

// Jika pesanan dihapus
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $orderId = $_GET['id'];
    $deleteStmt = $conn->prepare("DELETE FROM transactions WHERE id = ?");
    $deleteStmt->bind_param("i", $orderId);
    $deleteStmt->execute();
    header("Location: manage-orders.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Pesanan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
            * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            display: flex;
            background-color: #f0f4f8;
        }

        .sidebar {
    width: 250px;
    background-color: #2c3e50;
    color: white;
    padding: 20px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.sidebar h2 {
    font-size: 22px;
    margin-bottom: 30px;
    color: white;
    position: relative;
    z-index: 10;
    align-self: flex-start;
}


        .sidebar a {
            display: block;
            color: white;
            padding: 12px;
            margin-bottom: 10px;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .sidebar a:hover {
            background-color: #34495e;
        }

        .main-content {
            margin-left: 270px;
            padding: 30px;
            width: calc(100% - 270px);
        }

        .main-content h2 {
            font-size: 28px;
            margin-bottom: 20px;
        }

        .order-card {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-card:hover {
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
        }

        .order-info {
            flex: 1;
        }

        .order-info p {
            margin: 5px 0;
        }

        .order-status {
            font-weight: bold;
            color: #2ecc71;
        }

        .action-links {
            text-align: right;
        }

        .action-links a {
            color: #3498db;
            text-decoration: none;
            margin: 5px;
            padding: 5px 10px;
            border: 1px solid #3498db;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .action-links a:hover {
            background-color: #3498db;
            color: white;
        }

        .action-links a.delete {
            border-color: #e74c3c;
            color: #e74c3c;
        }

        .action-links a.delete:hover {
            background-color: #e74c3c;
            color: white;
        }

        @media screen and (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
            }

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>Admin Panel</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="manage-products.php">Produk</a>
    <a href="manage-orders.php">Pesanan</a>
    <a href="../logout.php">Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">
    <h2>Kelola Pesanan</h2>

    <?php while ($order = $orders->fetch_assoc()): ?>
        <div class="order-card">
            <div class="order-info">
                <p><strong>ID Pesanan:</strong> <?= htmlspecialchars($order['id']) ?></p>
                <p><strong>User ID:</strong> <?= htmlspecialchars($order['user_id']) ?></p>
                <p><strong>Total Pembayaran:</strong> Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></p>
                <p><strong>Metode Pembayaran:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
                <p><strong>Kode Invoice:</strong> <?= htmlspecialchars($order['invoice_code']) ?></p>
                <p><strong>Tanggal Pemesanan:</strong> <?= htmlspecialchars($order['created_at']) ?></p>
                <p class="order-status">Status: <?= htmlspecialchars($order['status']) ?></p>
            </div>
            <div class="action-links">
                <?php if ($order['status'] == 'pending'): ?>
                    <a href="manage-orders.php?action=ship&id=<?= $order['id'] ?>">Kirim</a>
                <?php elseif ($order['status'] == 'dikirim'): ?>
                    <a href="manage-orders.php?action=receive&id=<?= $order['id'] ?>">Barang Diterima</a>
                <?php endif; ?>
                <a href="manage-orders.php?action=delete&id=<?= $order['id'] ?>" class="delete" onclick="return confirmDelete()">Hapus</a>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<script>
    function confirmDelete() {
        return confirm("Yakin ingin menghapus pesanan ini?");
    }
</script>

</body>
</html>
