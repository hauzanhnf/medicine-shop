<?php
// Memulai sesi dan menghubungkan ke database
session_start();
include('config/db.php');

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$result = null;

// Cek koneksi database
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Ambil data transaksi milik user yang sedang login, urutkan berdasarkan tanggal terbaru
$stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC");

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $result = $stmt->get_result(); // Simpan hasil query ke variabel $result
    } else {
        die("Eksekusi query gagal: " . $stmt->error);
    }
    $stmt->close();
} else {
    die("Prepare statement gagal: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Pemesanan</title>
    <!-- Link ke stylesheet navbar/footer dan tampilan riwayat -->
    <link rel="stylesheet" href="assets/css/style-navfot.css">
    <link rel="stylesheet" href="css/history.css">
    <style>
        /* Styling tambahan langsung di file ini */
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f0f2f5;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1000px;
            margin: 80px auto;
            background-color: #fff;
            padding: 40px 40px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            border-radius: 16px;
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #007bff;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            font-size: 28px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        thead {
            background: linear-gradient(to right, #007bff, #3399ff);
            color: white;
        }

        th, td {
            padding: 14px 16px;
            border: 1px solid #e0e0e0;
            text-align: center;
            font-size: 15px;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        .btn {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease-in-out;
        }

        .btn-lihat {
            background-color: #17a2b8;
            color: #fff;
        }

        .btn-lihat:hover {
            background-color: #138496;
        }

        .btn-unduh {
            background-color: #28a745;
            color: #fff;
        }

        .btn-unduh:hover {
            background-color: #218838;
        }

        .btn-terima {
            background-color: #ffc107;
            color: #212529;
        }

        .btn-terima:hover {
            background-color: #e0a800;
        }

        /* Responsive table untuk mobile */
        @media screen and (max-width: 768px) {
            table, thead, tbody, th, td, tr {
                display: block;
            }

            thead {
                display: none;
            }

            tr {
                margin-bottom: 15px;
                border: 1px solid #ddd;
                border-radius: 8px;
                padding: 12px;
                background: #fff;
            }

            td {
                position: relative;
                padding-left: 50%;
                text-align: left;
                border: none;
                border-bottom: 1px solid #eee;
            }

            td::before {
                content: attr(data-label);
                position: absolute;
                left: 12px;
                top: 12px;
                font-weight: bold;
                color: #444;
            }

            .btn {
                display: block;
                margin: 8px 0;
                text-align: center;
            }
        }
    </style>
</head>
<body>

<!-- Menyisipkan navbar -->
<?php include('assets/components/navbar.php'); ?>

<div class="container">
    <h2>Riwayat Pemesanan</h2>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Invoice</th>
                <th>Tanggal</th>
                <th>Total</th>
                <th>Pembayaran</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td data-label="No"><?= $no++ ?></td>
                    <td data-label="Kode Invoice"><?= htmlspecialchars($row['invoice_code']) ?></td>
                    <td data-label="Tanggal"><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                    <td data-label="Total">Rp <?= number_format($row['total_amount'], 0, ',', '.') ?></td>
                    <td data-label="Pembayaran"><?= htmlspecialchars($row['payment_method']) ?></td>
                    <td data-label="Status">
                        <?php
                            // Menampilkan status dengan warna berbeda sesuai nilainya
                            $status = $row['status'];
                            if ($status === 'pending') {
                                echo '<span style="color: #ffc107; font-weight: bold;">Menunggu</span>';
                            } elseif ($status === 'dikirim') {
                                echo '<span style="color: #17a2b8; font-weight: bold;">Dikirim</span>';
                            } elseif ($status === 'diterima') {
                                echo '<span style="color: #28a745; font-weight: bold;">Diterima</span>';
                            } else {
                                echo htmlspecialchars($status);
                            }
                        ?>
                    </td>
                    <td data-label="Aksi">
                        <!-- Tombol aksi: Lihat, Unduh, dan Barang Diterima -->
                        <div style="display: flex; justify-content: center; flex-wrap: wrap; gap: 6px;">
                            <a href="invoice.php?code=<?= urlencode($row['invoice_code']) ?>" class="btn btn-lihat">Lihat</a>
                            <a href="download_invoice.php?code=<?= urlencode($row['invoice_code']) ?>" class="btn btn-unduh">Unduh</a>
                            <?php if ($row['status'] !== 'diterima'): ?>
                                <form action="update_status.php" method="POST" style="margin: 0;">
                                    <input type="hidden" name="invoice_code" value="<?= htmlspecialchars($row['invoice_code']) ?>">
                                    <button type="submit" name="mark_received" class="btn btn-terima">Barang Diterima</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Menyisipkan footer -->
<?php include('assets/components/footer.html'); ?>
</body>
</html>
