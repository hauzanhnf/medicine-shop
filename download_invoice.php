<?php
require('libs/fpdf.php');
include('config/db.php');

if (isset($_GET['code'])) {
    $invoice_code = $_GET['code'];
    
    // Ambil data transaksi berdasarkan invoice code
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE invoice_code = ?");
    $stmt->bind_param("s", $invoice_code);
    $stmt->execute();
    $result = $stmt->get_result();

    // Jika invoice tidak ditemukan
    if ($result->num_rows == 0) {
        echo "<p>Invoice tidak ditemukan.</p>";
        exit();
    }

    // Ambil data transaksi
    $invoice = $result->fetch_assoc();

    // Ambil data item dalam transaksi
    $stmt_items = $conn->prepare("SELECT p.name, i.quantity, i.price FROM transaction_items i JOIN products p ON i.product_id = p.id WHERE i.transaction_id = ?");
    $stmt_items->bind_param("i", $invoice['id']);
    $stmt_items->execute();
    $items = $stmt_items->get_result();

    // Membuat PDF
    $pdf = new FPDF();
    $pdf->AddPage();
    
    // Header Invoice
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(200, 10, 'INVOICE', 0, 1, 'C');
    $pdf->Ln(10);
    
    // Tanggal dan informasi invoice
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(100, 10, 'Invoice Code: ' . $invoice['invoice_code'], 0, 1);
    $pdf->Cell(100, 10, 'Tanggal: ' . date('d-m-Y H:i', strtotime($invoice['created_at'])), 0, 1);
    $pdf->Cell(100, 10, 'Metode Pembayaran: ' . $invoice['payment_method'], 0, 1);
    $pdf->Ln(10);

    // Tabel Produk
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(80, 10, 'Produk', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Jumlah', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Harga', 1, 0, 'C');
    $pdf->Cell(50, 10, 'Total', 1, 1, 'C');
    $pdf->SetFont('Arial', '', 12);

    $total = 0;
    while ($item = $items->fetch_assoc()) {
        $item_total = $item['price'] * $item['quantity'];
        $total += $item_total;

        $pdf->Cell(80, 10, $item['name'], 1, 0);
        $pdf->Cell(30, 10, $item['quantity'], 1, 0, 'C');
        $pdf->Cell(30, 10, 'Rp ' . number_format($item['price'], 2, ',', '.'), 1, 0, 'C');
        $pdf->Cell(50, 10, 'Rp ' . number_format($item_total, 2, ',', '.'), 1, 1, 'C');
    }

    // Total pembayaran
    $pdf->Ln(10);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(140, 10, 'Total Pembayaran', 1, 0);
    $pdf->Cell(50, 10, 'Rp ' . number_format($total, 2, ',', '.'), 1, 1, 'C');

    // Output PDF
    $pdf->Output('D', 'Invoice-' . $invoice_code . '.pdf');
    exit();
}
?>
