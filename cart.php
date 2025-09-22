<?php
session_start();
include('config/db.php');

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Proses aksi yang dipilih oleh pengguna (remove, increase, decrease)
if (isset($_GET['action']) && isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);

    // Hapus produk dari keranjang
    if ($_GET['action'] == 'remove') {
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
    }

    // Tambah jumlah produk di keranjang
    if ($_GET['action'] == 'increase') {
        $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
    }

    // Kurangi jumlah produk di keranjang, pastikan jumlah tidak kurang dari 1
    if ($_GET['action'] == 'decrease') {
        $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $item = $res->fetch_assoc();
        if ($item && $item['quantity'] > 1) {
            $stmt = $conn->prepare("UPDATE cart SET quantity = quantity - 1 WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
        }
    }

    // Redirect ke halaman keranjang setelah aksi selesai
    header("Location: cart.php");
    exit();
}

// Ambil semua produk di keranjang pengguna
$stmt = $conn->prepare("SELECT cart.quantity, products.* 
                        FROM cart 
                        JOIN products ON cart.product_id = products.id 
                        WHERE cart.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang Belanja</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style-navfot.css">
    <link rel="stylesheet" href="css/cart.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body>

<?php include('assets/components/navbar.php'); ?>

<div class="container">
    <h2 class="cart-title">Keranjang Belanja</h2>

    <!-- Jika keranjang kosong, tampilkan pesan kosong -->
    <?php if ($result->num_rows == 0): ?>
        <div class="empty-message">
            Keranjang Anda kosong. Yuk mulai belanja!
            <br><br>
            <a href="index.php" class="btn btn-checkout"><i class="fas fa-shopping-cart"></i> Belanja Sekarang</a>
        </div>
    <?php else: ?>
        <!-- Form checkout yang menampilkan daftar produk di keranjang -->
        <form action="checkout.php" method="POST" id="cartForm" onsubmit="return validateSelection()">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll"> Pilih Semua</th>
                        <th>Gambar</th>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()):
                        $subtotal = $row['price'] * $row['quantity'];
                    ?>
                    <tr>
                        <!-- Checkbox untuk memilih produk -->
                        <td><input type="checkbox" class="select-item" name="selected_items[]" value="<?= $row['id'] ?>" data-subtotal="<?= $subtotal ?>"></td>
                        <td><img src="images/<?= $row['image'] ?>" alt="<?= htmlspecialchars($row['name']) ?>"></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td>Rp <?= number_format($row['price'], 0, ',', '.') ?></td>
                        <td>
                            <!-- Tombol untuk mengubah jumlah produk -->
                            <a href="cart.php?action=decrease&product_id=<?= $row['id'] ?>" class="btn btn-minus">-</a>
                            <?= $row['quantity'] ?>
                            <a href="cart.php?action=increase&product_id=<?= $row['id'] ?>" class="btn btn-plus">+</a>
                        </td>
                        <td>Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                        <!-- Tombol untuk menghapus produk dari keranjang -->
                        <td><a href="cart.php?action=remove&product_id=<?= $row['id'] ?>" class="btn btn-remove"><i class="fas fa-trash-alt"></i> Hapus</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="total-box">
                <!-- Menampilkan total harga yang dipilih -->
                <h3>Total Dipilih: Rp <span id="selectedTotal">0</span></h3>
                <button type="submit" class="btn btn-checkout"><i class="fas fa-credit-card"></i> Proses Pembayaran</button>
                <button type="button" class="btn btn-remove" onclick="deleteSelected()"><i class="fas fa-trash"></i> Hapus yang Dipilih</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include('assets/components/footer.html'); ?>

<script>
    // Update total harga yang dipilih
    const checkboxes = document.querySelectorAll('.select-item');
    const totalDisplay = document.getElementById('selectedTotal');
    const selectAllCheckbox = document.getElementById('selectAll');

    function updateSelectedTotal() {
        let total = 0;
        checkboxes.forEach(cb => {
            if (cb.checked) {
                total += parseInt(cb.dataset.subtotal);
            }
        });
        totalDisplay.textContent = total.toLocaleString('id-ID');
    }

    // Tambahkan event listener pada checkbox untuk update total harga
    checkboxes.forEach(cb => cb.addEventListener('change', updateSelectedTotal));
    updateSelectedTotal();

    // Fungsi untuk memilih atau membatalkan semua produk
    selectAllCheckbox.addEventListener('change', function () {
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateSelectedTotal();
    });

    // Validasi form sebelum lanjut ke checkout
    function validateSelection() {
        const selectedItems = document.querySelectorAll('input[name="selected_items[]"]:checked');
        if (selectedItems.length === 0) {
            alert('Silakan pilih produk yang ingin dibeli sebelum melanjutkan ke pembayaran.');
            return false;
        }
        return true;
    }

    // Fungsi untuk menghapus produk yang dipilih dari keranjang
    function deleteSelected() {
        const selectedItems = document.querySelectorAll('input[name="selected_items[]"]:checked');
        if (selectedItems.length === 0) {
            alert('Silakan pilih produk yang ingin dihapus.');
            return;
        }

        if (confirm('Apakah Anda yakin ingin menghapus produk yang dipilih?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'delete-selected.php';

            selectedItems.forEach(item => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_items[]';
                input.value = item.value;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        }
    }
</script>

</body>
</html>
