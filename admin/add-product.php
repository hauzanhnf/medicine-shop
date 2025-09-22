<?php
session_start();
include('../config/db.php');

// Pastikan hanya admin yang dapat mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Proses tambah produk
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    $imageName = '';

    // Upload gambar
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $uploadDir = '../images/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true); // Buat folder jika belum ada
        }

        $imageName = time() . '_' . basename($_FILES['image']['name']);
        $uploadFile = $uploadDir . $imageName;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
            echo "Gagal mengunggah gambar.";
            exit();
        }
    }

    $stmt = $conn->prepare("INSERT INTO products (name, price, description, image) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $price, $description, $imageName);

    if ($stmt->execute()) {
        header("Location: manage-products.php");
        exit();
    } else {
        echo "Gagal menambah produk!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0; padding: 0; box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f4f7fc;
            color: #333;
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            background-color: #2c3e50;
            color: white;
            width: 250px;
            padding: 20px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar a {
            color: #ecf0f1;
            display: block;
            padding: 10px;
            text-decoration: none;
            margin: 10px 0;
            border-radius: 6px;
            transition: background-color 0.3s ease;
        }

        .sidebar a:hover {
            background-color: #34495e;
        }

        .sidebar h2 {
            font-size: 24px;
            margin-bottom: 30px;
        }

        .main-content {
            margin-left: 270px;
            width: calc(100% - 270px);
            padding: 30px;
        }

        h2 {
            text-align: center;
            color: #2c3e50;
            font-size: 32px;
            margin-bottom: 40px;
        }

        form {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            margin: 0 auto;
        }

        label {
            font-size: 16px;
            margin-bottom: 8px;
            display: block;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            margin: 10px 0 20px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
        }

        input:focus, textarea:focus {
            border-color: #3498db;
            outline: none;
        }

        button {
            background-color: #28a745;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            border: none;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #218838;
        }

        @media screen and (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
            }

            .sidebar {
                width: 200px;
            }

            form {
                padding: 20px;
            }

            button {
                width: 100%;
                padding: 14px;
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
    <a href="manage-users.php">Pengguna</a>
    <a href="settings.php">Pengaturan</a>
    <a href="logout.php">Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">
    <h2>Tambah Produk Baru</h2>

    <form action="add-product.php" method="POST" enctype="multipart/form-data">
        <label for="name">Nama Produk</label>
        <input type="text" name="name" required>

        <label for="price">Harga</label>
        <input type="number" name="price" required>

        <label for="description">Deskripsi</label>
        <textarea name="description" required></textarea>

        <label for="image">Gambar Produk</label>
        <input type="file" name="image" accept="image/*" required>

        <button type="submit">Tambah Produk</button>
    </form>
</div>

</body>
</html>
