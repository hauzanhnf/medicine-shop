<?php
// Memulai session untuk menyimpan data login pengguna
session_start();
include('config/db.php'); // Koneksi ke database

// Jika user sudah login, arahkan ke halaman utama
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Jika admin sudah login, arahkan ke dashboard admin
if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}

// Jika form login dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];          // Ambil email dari input
    $password = $_POST['password'];    // Ambil password dari input

    // Ambil data akun berdasarkan email dari database
    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // Cek apakah email ditemukan
    if ($result->num_rows > 0) {
        $akun = $result->fetch_assoc();

        // Verifikasi password
        if (password_verify($password, $akun['password'])) {

            // Login sebagai admin
            if ($akun['role'] === 'admin') {
                $_SESSION['admin_id'] = $akun['id'];
                $_SESSION['role'] = 'admin';
                header("Location: admin/dashboard.php");

            // Login sebagai user
            } else {
                $_SESSION['user_id'] = $akun['id'];
                $_SESSION['role'] = 'user';
                header("Location: index.php");
            }

            exit();

        } else {
            // Password salah
            $error = "Password salah.";
        }

    } else {
        // Email tidak ditemukan
        $error = "Email tidak ditemukan.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <!-- CSS untuk styling halaman login -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/login.css">
    <!-- SweetAlert untuk menampilkan notifikasi -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <!-- Kartu Form Login -->
    <div class="login-card">
        <h2>Login Akun</h2>

        <!-- Form login -->
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>

        <!-- Link ke halaman register -->
        <p>Belum punya akun? <a href="register.php">Daftar disini</a></p>

        <!-- Menampilkan notifikasi error jika ada -->
        <?php if (isset($error)): ?>
            <script>
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: '<?= $error ?>'
                });
            </script>
        <?php endif; ?>
    </div>

</body>
</html>
