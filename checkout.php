<?php
include('config/db.php');
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); // Arahkan ke halaman login jika belum login
    exit();
}

$user_id = $_SESSION['user_id']; // Ambil ID user yang login

// Proses ketika form checkout disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Jika ada item yang dipilih untuk checkout
    if (isset($_POST['selected_items'])) {
        $selected_items = $_POST['selected_items']; // Ambil ID produk yang dipilih
        $selected_item_ids = implode(",", array_map('intval', $selected_items)); // Konversi array menjadi string ID produk yang dipilih

        // Ambil data produk di keranjang sesuai dengan produk yang dipilih
        $stmt = $conn->prepare("SELECT cart.id AS cart_id, products.id AS product_id, products.name, products.price, cart.quantity 
                                FROM cart 
                                JOIN products ON cart.product_id = products.id 
                                WHERE cart.user_id = ? AND cart.product_id IN ($selected_item_ids)");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $cart_items = $stmt->get_result(); // Ambil hasil query produk yang dipilih

        $grand_total = 0; // Total keseluruhan
        $items = []; // Array untuk menampung detail item
        while ($item = $cart_items->fetch_assoc()) {
            $total = $item['price'] * $item['quantity']; // Hitung total per item
            $grand_total += $total; // Tambahkan ke total keseluruhan
            $items[] = $item; // Simpan detail item
        }

        // Jika tombol checkout ditekan
        if (isset($_POST['checkout'])) {
            // Cek apakah metode pembayaran sudah dipilih
            if (!isset($_POST['payment_method']) || empty($_POST['payment_method'])) {
                echo "<script>alert('Pilih metode pembayaran terlebih dahulu.');</script>";
            } else {
                $method = $_POST['payment_method']; // Ambil metode pembayaran
                $invoice_code = 'INV-' . strtoupper(uniqid()); // Generate kode invoice unik
                $date = date('Y-m-d H:i:s'); // Ambil tanggal sekarang

                // Simpan data transaksi ke tabel transactions
                $stmt = $conn->prepare("INSERT INTO transactions (user_id, total_amount, payment_method, invoice_code, created_at) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("idsss", $user_id, $grand_total, $method, $invoice_code, $date);
                $stmt->execute();
                $transaction_id = $stmt->insert_id; // Ambil ID transaksi yang baru dibuat

                // Simpan detail transaksi ke tabel transaction_items
                foreach ($items as $item) {
                    $product_id = $item['product_id'];
                    $qty = $item['quantity'];
                    $price = $item['price'];
                    $stmt = $conn->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("iiid", $transaction_id, $product_id, $qty, $price);
                    $stmt->execute(); // Eksekusi untuk setiap item transaksi
                }

                // Hapus produk yang dibeli dari keranjang
                $conn->query("DELETE FROM cart WHERE user_id = $user_id AND product_id IN ($selected_item_ids)");

                // Arahkan ke halaman invoice dengan kode invoice
                header("Location: invoice.php?code=$invoice_code");
                exit();
            }
        }
    } else {
        // Jika tidak ada produk yang dipilih, tampilkan alert
        echo "<script>alert('Silakan pilih produk terlebih dahulu'); window.location.href='cart.php';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout</title>
    <link rel="stylesheet" href="css/style.css"> <!-- Style umum -->
    <link rel="stylesheet" href="css/checkout.css"> <!-- Style khusus untuk halaman checkout -->
</head>
<body>

<div class="checkout-container">
    <h2 class="checkout-title"><i class="fas fa-credit-card"></i> Checkout</h2>

    <?php if (!empty($items)): ?>
        <!-- Jika ada item yang dipilih untuk checkout, tampilkan form checkout -->
        <form method="POST" class="checkout-form">
            <!-- Kirim ulang selected_items (produk yang dipilih) -->
            <?php foreach ($selected_items as $id): ?>
                <input type="hidden" name="selected_items[]" value="<?= htmlspecialchars($id) ?>">
            <?php endforeach; ?>

            <div class="section">
                <h3><i class="fas fa-wallet"></i> Metode Pembayaran</h3>
                <!-- Pilih metode pembayaran -->
                <select name="payment_method" required class="payment-select">
                    <option value="">-- Pilih Metode --</option>
                    <option value="COD">Cash on Delivery</option>
                    <option value="BANK">Transfer Bank</option>
                    <option value="PAYPAL">PayPal</option>
                </select>
            </div>

            <div class="section">
                <h3><i class="fas fa-list-ul"></i> Ringkasan Pembelian</h3>
                <!-- Tampilkan ringkasan pembelian -->
                <ul class="summary-list">
                    <?php foreach ($items as $item): ?>
                        <li><?= htmlspecialchars($item['name']) ?> x <?= $item['quantity'] ?> = 
                            <span class="price">Rp <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <!-- Tampilkan total harga -->
                <div class="total-amount">
                    Total: <span>Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
                </div>
            </div>

            <div class="btn-group">
                <!-- Tombol untuk mengkonfirmasi pembayaran -->
                <button type="submit" name="checkout" class="btn-checkout"><i class="fas fa-paper-plane"></i> Bayar Sekarang</button>
                <!-- Tombol kembali ke keranjang -->
                <a href="cart.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Keranjang</a>
            </div>
        </form>
    <?php else: ?>
        <!-- Jika tidak ada item di keranjang, tampilkan pesan kosong -->
        <p class="empty-msg">Keranjang kamu kosong.</p>
        <a href="index.php" class="btn-back">Belanja Sekarang</a>
    <?php endif; ?>
</div>

</body>
</html>
