<?php
session_start();
include('../config/db.php');

// Cek apakah user adalah admin
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Ambil ID produk
if (!isset($_GET['id'])) {
    echo "ID produk tidak ditemukan!";
    exit();
}

$product_id = $_GET['id'];

// Proses update produk
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name        = $_POST['name'];
    $price       = $_POST['price'];
    $description = $_POST['description'];

    // Cek apakah gambar diupload
    if ($_FILES['image']['name']) {
        $image = $_FILES['image']['name'];
        $tmp   = $_FILES['image']['tmp_name'];
        $path  = "../images/" . $image;
        move_uploaded_file($tmp, $path);

        $stmt = $conn->prepare("UPDATE products SET name=?, price=?, description=?, image=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $price, $description, $image, $product_id);
    } else {
        $stmt = $conn->prepare("UPDATE products SET name=?, price=?, description=? WHERE id=?");
        $stmt->bind_param("sssi", $name, $price, $description, $product_id);
    }

    if ($stmt->execute()) {
        // Redirect dengan parameter sukses
        header("Location: edit-product.php?id=$product_id&success=1");
        exit();
    } else {
        echo "Gagal mengupdate produk!";
    }
}

// Ambil data produk yang akan diedit
$stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Produk</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f4f7fc;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: #fff;
            padding: 30px;
            max-width: 600px;
            margin: auto;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: 500;
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            margin-top: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        img {
            max-width: 200px;
            margin-top: 10px;
            display: block;
        }
        button {
            background: #28a745;
            color: #fff;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            margin-top: 20px;
            cursor: pointer;
        }
        .back-button {
            display: inline-block;
            text-decoration: none;
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            margin-top: 10px;
            margin-left: 10px;
            transition: background-color 0.3s ease;
        }
        .back-button:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Edit Produk</h2>
    <form action="" method="POST" enctype="multipart/form-data">
        <label for="name">Nama Produk</label>
        <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>

        <label for="price">Harga</label>
        <input type="number" name="price" value="<?= htmlspecialchars($product['price']) ?>" required>

        <label for="description">Deskripsi</label>
        <textarea name="description" required><?= htmlspecialchars($product['description']) ?></textarea>

        <label for="image">Gambar Produk</label>
        <?php if (!empty($product['image'])): ?>
            <img src="../images/<?= $product['image'] ?>" alt="Gambar Produk">
        <?php endif; ?>
        <input type="file" name="image">

        <button type="submit">Simpan Perubahan</button>
        <a href="manage-products.php" class="back-button">Kembali</a>
    </form>
</div>

<?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
    Swal.fire({
        icon: 'success',
        title: 'Produk berhasil diperbarui!',
        showConfirmButton: false,
        timer: 1500
    }).then(() => {
        window.location.href = 'manage-products.php'; // Kembali ke halaman daftar produk setelah klik OK
    });
</script>
<?php endif; ?>

</body>
</html>
