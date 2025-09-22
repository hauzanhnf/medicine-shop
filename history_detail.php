<?php
session_start();
include('config/db.php');

// Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Cek apakah parameter id tersedia
if (!isset($_GET['id'])) {
    echo "ID pesanan tidak ditemukan.";
    exit();
}

$order_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Validasi: pastikan pesanan milik user yang sedang login
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();

// Jika tidak ditemukan, tampilkan pesan
if ($order_result->num_rows === 0) {
    echo "Pesanan tidak ditemukan.";
    exit();
}

// Ambil data pesanan
$order = $order_result->fetch_assoc();

// Ambil detail item dari tabel order_items dan join dengan tabel produk
$stmt_items = $conn->prepare("
    SELECT oi.quantity, oi.price, p.name, p.image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$items = $stmt_items->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Pesanan #<?= $order_id ?></title>
    <!-- CSS Navbar dan halaman -->
    <link rel="stylesheet" href="assets/css/style-navfot.css">
    <link rel="stylesheet" href="css/history.css">
</head>
<body>

<?php include('assets/components/navbar.php'); ?>

<div class="container">
    <h2>Detail Pesanan #<?= $order_id ?></h2>

    <!-- Informasi umum pesanan -->
    <p><strong>Tanggal:</strong> <?= date('d-m-Y H:i', strtotime($order['created_at'])) ?></p>
    <p><strong>Metode Pembayaran:</strong> <?= $order['payment_method'] ?></p>
    <p><strong>Status:</strong> <?= $order['status'] ?></p>
    <p><strong>Total:</strong> Rp <?= number_format($order['total'], 0, ',', '.') ?></p>

    <h3>Produk Dipesan:</h3>

    <!-- Tabel daftar produk -->
    <table>
        <thead>
            <tr>
                <th>Produk</th>
                <th>Harga Satuan</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <!-- Loop untuk menampilkan setiap item -->
            <?php while ($item = $items->fetch_assoc()): ?>
                <tr>
                    <td>
                        <!-- Gambar dan nama produk -->
                        <img src="images/<?= $item['image'] ?>" width="60" style="vertical-align: middle; margin-right:10px;"> 
                        <?= htmlspecialchars($item['name']) ?>
                    </td>
                    <td>Rp <?= number_format($item['price'], 0, ',', '.') ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td>Rp <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <!-- Tombol navigasi -->
    <div style="margin-top: 30px; display: flex; gap: 10px;">
        <a href="history.php" class="btn btn-secondary">← Kembali ke Riwayat</a>
        <!-- Catatan: $invoice_code belum didefinisikan di atas, bisa jadi perlu disesuaikan -->
        <a href="download_invoice.php?code=<?= htmlspecialchars($invoice_code) ?>" class="btn btn-primary">🧾 Download Invoice</a>
    </div>
</div>

<?php include('assets/components/footer.html'); ?>
</body>
</html>
