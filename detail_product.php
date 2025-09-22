<?php
include('config/db.php');

// Cek apakah ID produk tersedia di parameter URL
if (!isset($_GET['id'])) {
    echo "Produk tidak ditemukan.";
    exit();
}

$product_id = $_GET['id'];

// Ambil data produk dari database berdasarkan ID
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

// Jika produk tidak ditemukan, tampilkan pesan
if ($result->num_rows === 0) {
    echo "Produk tidak ditemukan.";
    exit();
}

// Ambil data produk dalam bentuk array asosiatif
$product = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($product['name']) ?> - Detail Produk</title>
    <!-- Include CSS untuk navbar/footer dan halaman detail produk -->
    <link rel="stylesheet" href="assets/css/style-navfot.css">
    <link rel="stylesheet" href="assets/css/detail_product.css"> <!-- Buat file CSS ini jika belum ada -->
</head>
<body>

<?php include('assets/components/navbar.html'); ?> <!-- Navbar -->

<div class="product-detail-container">
    <!-- Bagian gambar produk -->
    <div class="image">
        <img src="images/<?= $product['image'] ?>" alt="<?= htmlspecialchars($product['name']) ?>">
    </div>

    <!-- Bagian informasi produk -->
    <div class="info">
        <h2><?= htmlspecialchars($product['name']) ?></h2>
        <p class="price">Rp <?= number_format($product['price'], 0, ',', '.') ?></p>
        <!-- nl2br digunakan agar baris baru di deskripsi tetap ditampilkan -->
        <p class="description"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

        <!-- Form untuk menambahkan produk ke keranjang -->
        <form method="POST" action="index.php">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <button type="submit">+ Tambah ke Keranjang</button>
        </form>
    </div>
</div>

<?php include('assets/components/footer.html'); ?> <!-- Footer -->

</body>
</html>
