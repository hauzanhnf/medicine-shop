<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>

<header class="navbar">
  <div class="navbar-brand">Toko Tongfang</div>
  <nav class="navbar-menu">
    <a href="index.php">Home</a>
    <a href="cart.php">Keranjang</a>

    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="history.php">Riwayat Pesanan</a>
      <a href="logout.php">Logout</a>
    <?php else: ?>
      <a href="login.php">Login</a>
    <?php endif; ?>
  </nav>
</header>
