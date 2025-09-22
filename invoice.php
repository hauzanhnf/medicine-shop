<?php
// Menghubungkan ke database dan memulai sesi
include('config/db.php');
session_start();

// Mengecek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Ambil ID user dari session dan kode invoice dari parameter URL
$user_id = $_SESSION['user_id'];
$invoice_code = $_GET['code'] ?? '';

// Ambil data transaksi dari tabel transactions berdasarkan invoice_code dan user_id
$stmt = $conn->prepare("SELECT * FROM transactions WHERE invoice_code = ? AND user_id = ?");
$stmt->bind_param("si", $invoice_code, $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Jika invoice tidak ditemukan, tampilkan pesan dan hentikan eksekusi
if ($result->num_rows == 0) {
    echo "<p>Invoice tidak ditemukan.</p>";
    exit();
}

// Ambil data invoice dari hasil query
$invoice = $result->fetch_assoc();

// Ambil detail item transaksi dari tabel transaction_items dan nama produk dari tabel products
$stmt_items = $conn->prepare("SELECT p.name, i.quantity, i.price 
                              FROM transaction_items i 
                              JOIN products p ON i.product_id = p.id 
                              WHERE i.transaction_id = ?");
$stmt_items->bind_param("i", $invoice['id']);
$stmt_items->execute();
$items = $stmt_items->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice <?= htmlspecialchars($invoice_code) ?></title>
    <!-- Link ke file CSS khusus invoice -->
    <link rel="stylesheet" href="css/invoice.css">
</head>
<body>
    <!-- Kontainer utama invoice -->
    <div class="invoice-container">
        <!-- Header invoice -->
        <header>
            <h2>Invoice #<?= htmlspecialchars($invoice_code) ?></h2>
            <p><strong>Tanggal:</strong> <?= date('d-m-Y H:i', strtotime($invoice['created_at'])) ?></p>
            <p><strong>Metode Pembayaran:</strong> <?= $invoice['payment_method'] ?></p>
        </header>

        <!-- Bagian detail invoice (tabel item) -->
        <section class="invoice-details">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Jumlah</th>
                        <th>Harga</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Loop setiap item transaksi dan tampilkan dalam baris tabel -->
                    <?php while ($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?= $item['name'] ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>Rp <?= number_format($item['price'], 2, ',', '.') ?></td>
                            <td>Rp <?= number_format($item['price'] * $item['quantity'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <!-- Baris total keseluruhan pembayaran -->
                    <tr class="total-row">
                        <td colspan="3"><strong>Total Bayar</strong></td>
                        <td><strong>Rp <?= number_format($invoice['total_amount'], 2, ',', '.') ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- Bagian footer dengan tombol navigasi -->
        <footer>
            <a href="index.php" class="btn">Kembali ke Beranda</a>
            <a href="download_invoice.php?code=<?= htmlspecialchars($invoice_code) ?>" class="btn">Unduh PDF</a>
        </footer>
    </div>
</body>
</html>
