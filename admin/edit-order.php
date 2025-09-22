<?php
session_start();
include('../config/db.php');

// Pastikan hanya admin yang dapat mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Ambil ID pesanan
$order_id = $_GET['id'] ?? null;
if ($order_id === null) {
    header("Location: manage-orders.php");
    exit();
}

// Ambil data pesanan
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

// Proses pembaruan status pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'];

    $update_stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $update_stmt->bind_param("si", $status, $order_id);
    $update_stmt->execute();

    header("Location: manage-orders.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Pesanan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            background-color: #f4f7fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .container {
            background-color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            padding: 20px;
            width: 100%;
            max-width: 600px;
        }

        h2 {
            text-align: center;
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 20px;
        }

        label {
            font-size: 16px;
            color: #34495e;
            display: block;
            margin-bottom: 8px;
        }

        select, button {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ddd;
            font-size: 16px;
        }

        select {
            background-color: #fafafa;
        }

        button {
            background-color: #28a745;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background-color: #218838;
        }

        a {
            display: inline-block;
            text-align: center;
            margin-top: 20px;
            color: #007bff;
            text-decoration: none;
            font-size: 16px;
        }

        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Edit Status Pesanan</h2>

    <form method="POST">
        <label for="status">Status Pesanan:</label>
        <select name="status" id="status">
            <option value="pending" <?= ($order['status'] == 'pending') ? 'selected' : '' ?>>Pending</option>
            <option value="dikirim" <?= ($order['status'] == 'dikirim') ? 'selected' : '' ?>>Dikirim</option>
            <option value="terima" <?= ($order['status'] == 'terima') ? 'selected' : '' ?>>Terima</option>
            <option value="dibatalkan" <?= ($order['status'] == 'dibatalkan') ? 'selected' : '' ?>>Dibatalkan</option>
        </select>
        <button type="submit">Perbarui Status</button>
    </form>

    <a href="manage-orders.php">Kembali ke Daftar Pesanan</a>
</div>

</body>
</html>
