<?php
// Memulai session agar bisa mengakses $_SESSION
session_start();

// Menghubungkan ke database
include('config/db.php');

// Mengecek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    // Jika belum login, redirect ke halaman login
    header("Location: login.php");
    exit();
}

// Mengecek apakah request datang dari form dengan metode POST dan tombol 'mark_received' diklik
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_received'])) {
    // Mengambil data dari session dan form
    $user_id = $_SESSION['user_id'];
    $invoice_code = $_POST['invoice_code'];

    // Cek apakah transaksi sesuai dengan invoice_code dan milik user yang sedang login
    $stmt = $conn->prepare("SELECT status FROM transactions WHERE invoice_code = ? AND user_id = ?");
    if ($stmt) {
        $stmt->bind_param("si", $invoice_code, $user_id);
        $stmt->execute();
        $stmt->store_result();

        // Jika transaksi ditemukan
        if ($stmt->num_rows > 0) {
            $stmt->bind_result($status);
            $stmt->fetch();
            $stmt->close();

            // Periksa apakah status transaksi masih bisa diperbarui
            if ($status === 'pending' || $status === 'dikirim') {
                // Lakukan update status menjadi 'diterima'
                $update_stmt = $conn->prepare("UPDATE transactions SET status = 'diterima' WHERE invoice_code = ? AND user_id = ?");
                $update_stmt->bind_param("si", $invoice_code, $user_id);
                
                // Cek apakah eksekusi berhasil
                if ($update_stmt->execute()) {
                    // Simpan pesan sukses ke session
                    $_SESSION['success_message'] = "Status berhasil diperbarui menjadi 'diterima'.";
                } else {
                    // Jika gagal eksekusi query
                    $_SESSION['error_message'] = "Gagal memperbarui status: " . $update_stmt->error;
                }
                $update_stmt->close();
            } else {
                // Jika status bukan 'pending' atau 'dikirim', tidak perlu diperbarui
                $_SESSION['error_message'] = "Status transaksi tidak perlu diperbarui.";
            }
        } else {
            // Jika transaksi tidak ditemukan atau bukan milik user
            $_SESSION['error_message'] = "Transaksi tidak ditemukan atau tidak valid.";
        }
    } else {
        // Jika query gagal disiapkan
        $_SESSION['error_message'] = "Query gagal: " . $conn->error;
    }
}

// Redirect kembali ke halaman riwayat transaksi
header("Location: history.php");
exit();
?>
