<?php
// Memulai session
session_start();
include('config/db.php'); // Menghubungkan ke database

// Aktifkan error reporting untuk debugging (hanya untuk pengembangan)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Jika user sudah login, redirect ke halaman utama
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Proses saat form dikirim dengan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name']; // Ambil nama dari input
    $email = $_POST['email']; // Ambil email dari input
    // Enkripsi password menggunakan hash agar aman
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Cek apakah email sudah terdaftar
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        // Jika email sudah digunakan
        $error = "Email sudah digunakan.";
    } else {
        // Jika email belum digunakan, simpan data ke tabel users
        $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $password);

        if ($stmt->execute()) {
            // Jika registrasi berhasil, redirect ke halaman login
            header("Location: login.php");
            exit(); // Pastikan eksekusi dihentikan
        } else {
            // Jika gagal menyimpan ke database
            $error = "Gagal mendaftar.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <!-- Styling khusus halaman register -->
    <link rel="stylesheet" href="css/register.css">
</head>
<body>

    <!-- Kartu Form Registrasi -->
    <div class="register-card">
        <h2>Registrasi</h2>

        <!-- Form input registrasi -->
        <form method="POST">
            <input type="text" name="name" placeholder="Nama Lengkap" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Daftar</button>
        </form>

        <!-- Tautan ke halaman login -->
        <p>Sudah punya akun? <a href="login.php">Login disini</a></p>

        <!-- Tampilkan notifikasi error jika ada -->
        <?php if (isset($error)): ?>
            <script>
                alert('<?= $error ?>');
            </script>
        <?php endif; ?>
    </div>

</body>
</html>
