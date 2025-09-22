<?php
// Mulai session untuk melacak login user dan data cart
session_start();
include('config/db.php');

// Proses penambahan produk ke keranjang jika form dikirim dengan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'], $_POST['quantity'])) {
    $product_id = (int) $_POST['product_id'];
    $quantity = max(1, (int) $_POST['quantity']); // Jumlah minimal 1

    // Jika user belum login, simpan produk ke keranjang sementara di session, lalu redirect ke login
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['temp_cart'][] = ['product_id' => $product_id, 'quantity' => $quantity];
        header('Location: login.php');
        exit;
    }

    // Jika user sudah login, simpan/ubah data di database cart
    $user_id = $_SESSION['user_id'];

    // Cek apakah produk sudah ada di keranjang user
    $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Jika produk sudah ada, update jumlahnya
        $row = $result->fetch_assoc();
        $new_qty = $row['quantity'] + $quantity;

        $update = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $update->bind_param("iii", $new_qty, $user_id, $product_id);
        $update->execute();
    } else {
        // Jika belum ada, insert produk ke keranjang
        $insert = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $insert->bind_param("iii", $user_id, $product_id, $quantity);
        $insert->execute();
    }

    // Tampilkan notifikasi berhasil setelah redirect
    $_SESSION['product_added'] = true;
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - Toko Alat Kesehatan</title>
    <!-- CSS dan Font -->
    <link rel="stylesheet" href="assets/css/style-navfot.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<?php include('assets/components/navbar.php'); ?>

<!-- Tampilan nama user jika sudah login -->
<?php if (isset($_SESSION['user_id'])): ?>
    <?php
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
    ?>
    <div class="user-greeting">
        <i class="fas fa-user-circle"></i>
        Halo, <?= htmlspecialchars($user['name']) ?>! Selamat datang di Toko Alat Kesehatan.
    </div>
<?php else: ?>
    <!-- Jika belum login -->
    <div class="user-greeting">
        <i class="fas fa-user-circle"></i>
        Halo, selamat datang! Silakan login untuk melanjutkan.
    </div>
<?php endif; ?>

<!-- Menampilkan produk -->
<div class="container">
    <h2>Produk Tersedia</h2>
    <div class="products">
        <?php
        $result = $conn->query("SELECT * FROM products ORDER BY name ASC");
        while ($row = $result->fetch_assoc()):
        ?>
            <div class="product-card">
                <img src="images/<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['name']) ?>">
                <h3><?= htmlspecialchars($row['name']) ?></h3>
                <p>Harga: Rp <?= number_format($row['price'], 0, ',', '.') ?></p>
                <!-- Tombol lihat detail akan membuka modal -->
                <button class="btn-cart btn-detail"
                    data-id="<?= $row['id'] ?>"
                    data-name="<?= htmlspecialchars($row['name']) ?>"
                    data-price="<?= $row['price'] ?>"
                    data-image="images/<?= htmlspecialchars($row['image']) ?>"
                    data-description="<?= htmlspecialchars($row['description']) ?>">
                    <i class="fas fa-eye"></i> Lihat Detail
                </button>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Modal produk untuk melihat detail dan menambahkan ke keranjang -->
<div id="productModal" class="modal">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <img id="modalImage" src="" alt="">
        <h3 id="modalName"></h3>
        <p id="modalDesc"></p>
        <p>Harga: Rp <span id="modalPrice"></span></p>
        <form method="POST" class="modal-form">
            <input type="hidden" name="product_id" id="modalProductId">
            <div class="quantity-control">
                <button type="button" class="qty-btn modal-minus">-</button>
                <input type="number" name="quantity" value="1" min="1" class="qty-input modal-qty">
                <button type="button" class="qty-btn modal-plus">+</button>
            </div>
            <button type="submit" class="modal-btn"><i class="fas fa-cart-plus"></i> Tambah ke Keranjang</button>
        </form>
    </div>
</div>

<!-- Notifikasi berhasil tambah ke keranjang -->
<?php if (!empty($_SESSION['product_added'])): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Produk berhasil ditambahkan ke keranjang.',
            confirmButtonText: 'Oke'
        });
    </script>
    <?php unset($_SESSION['product_added']); ?>
<?php endif; ?>

<!-- Script untuk modal interaktif -->
<script>
    const modal = document.getElementById('productModal');
    const closeBtn = document.querySelector('.close-btn');

    // Saat tombol "Lihat Detail" ditekan
    document.querySelectorAll('.btn-detail').forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById('modalName').textContent = button.dataset.name;
            document.getElementById('modalDesc').textContent = button.dataset.description || 'Deskripsi tidak tersedia';
            document.getElementById('modalPrice').textContent = parseInt(button.dataset.price).toLocaleString('id-ID');
            document.getElementById('modalImage').src = button.dataset.image;
            document.getElementById('modalProductId').value = button.dataset.id;
            document.querySelector('.modal-qty').value = 1;
            modal.style.display = 'flex'; // Tampilkan modal
        });
    });

    // Menutup modal jika tombol close ditekan
    closeBtn.addEventListener('click', () => modal.style.display = 'none');

    // Menutup modal jika klik di luar konten
    window.addEventListener('click', e => {
        if (e.target === modal) modal.style.display = 'none';
    });

    // Tombol minus quantity
    document.querySelector('.modal-minus').addEventListener('click', () => {
        let qtyInput = document.querySelector('.modal-qty');
        let val = parseInt(qtyInput.value);
        if (val > 1) qtyInput.value = val - 1;
    });

    // Tombol plus quantity
    document.querySelector('.modal-plus').addEventListener('click', () => {
        let qtyInput = document.querySelector('.modal-qty');
        qtyInput.value = parseInt(qtyInput.value) + 1;
    });
</script>

<?php include('assets/components/footer.html'); ?>
</body>
</html>
