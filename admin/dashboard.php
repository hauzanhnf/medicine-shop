<?php
session_start();
include('../config/db.php');

// Nonaktifkan cache browser agar data yang ditampilkan selalu terbaru
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");

// Pastikan hanya admin yang dapat mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    // Jika bukan admin, redirect ke halaman login
    header("Location: login.php");
    exit();
}

// Ambil data produk terbaru dari database
$stmt = $conn->prepare("SELECT * FROM products ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$products = $stmt->get_result();

// Ambil data pesanan terbaru dari database
$stmt2 = $conn->prepare("SELECT * FROM transactions ORDER BY created_at DESC LIMIT 5");
$stmt2->execute();
$transactions = $stmt2->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <style>
        /* Resetting default margin and padding for all elements */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Styling for body */
        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            display: flex;
            background-color: #f0f4f8;
        }

        /* Sidebar styling */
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

        /* Sidebar links */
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

        /* Main content area */
        .main-content {
            margin-left: 270px;
            width: calc(100% - 270px);
            padding: 30px;
        }

        /* Heading style */
        h2 {
            text-align: center;
            font-size: 32px;
            margin-bottom: 40px;
        }

        /* Styling for dashboard cards */
        .dashboard-cards {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .card {
            background-color: white;
            padding: 25px;
            width: 48%;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            border-radius: 12px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        /* Card title style */
        .card h3 {
            font-size: 24px;
            margin-bottom: 20px;
            color: #007bff;
        }

        /* List inside cards */
        .card ul {
            list-style-type: none;
            padding: 0;
        }

        /* Styling for list items inside card */
        .card ul li {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #ecf0f1;
        }

        .card ul li:last-child {
            border-bottom: none;
        }

        /* Styling for links inside cards */
        .card a {
            color: #007bff;
            text-decoration: none;
        }

        /* Styling for action buttons in cards */
        .card-actions a {
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
            text-decoration: none;
        }

        .card-actions a:hover {
            background-color: #0056b3;
        }

        /* Responsive design for smaller screens */
        @media screen and (max-width: 768px) {
            .dashboard-cards {
                flex-direction: column;
            }

            .card {
                width: 100%;
            }

            .sidebar {
                width: 200px;
            }

            .main-content {
                margin-left: 210px;
                width: calc(100% - 210px);
            }
        }
    </style>
</head>
<body>

<!-- Sidebar navigation for admin -->
<div class="sidebar">
    <h2>Admin Panel</h2>
    <!-- Sidebar links -->
    <a href="dashboard.php">Dashboard</a>
    <a href="manage-products.php">Produk</a>
    <a href="manage-orders.php">Pesanan</a>
    <a href="../logout.php">Logout</a>
</div>

<!-- Main content area -->
<div class="main-content">
    <h2>Dashboard Admin</h2>

    <div class="dashboard-cards">
        <!-- Card showing latest products -->
        <div class="card">
            <h3>Produk Terbaru</h3>
            <ul>
                <?php while ($product = $products->fetch_assoc()): ?>
                    <li>
                        <span><?= htmlspecialchars($product['name']) ?> - Rp <?= number_format($product['price'], 0, ',', '.') ?></span>
                        <div class="card-actions">
                            <!-- Links for editing or deleting product -->
                            <a href="edit-product.php?id=<?= $product['id'] ?>">Edit</a>
                            <a href="delete-product.php?id=<?= $product['id'] ?>" onclick="return confirm('Yakin ingin menghapus produk ini?')">Hapus</a>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
            <!-- Link to manage all products -->
            <a href="manage-products.php" class="card-actions">Lihat Semua Produk</a>
        </div>

        <!-- Card showing latest transactions -->
        <div class="card">
            <h3>Pesanan Terbaru</h3>
            <ul>
                <?php while ($transaction = $transactions->fetch_assoc()): ?>
                    <li>
                        <span>Kode Invoice: <?= htmlspecialchars($transaction['invoice_code']) ?> | Total: Rp <?= number_format($transaction['total_amount'], 0, ',', '.') ?></span>
                        <div class="card-actions">
                            <!-- Link to manage specific order -->
                            <a href="manage-orders.php?order_id=<?= $transaction['id'] ?>">Kelola Pesanan</a>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
            <!-- Link to manage all orders -->
            <a href="manage-orders.php" class="card-actions">Lihat Semua Pesanan</a>
        </div>
    </div>

</div>

</body>
</html>
