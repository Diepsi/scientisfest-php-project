<?php
// Aktifkan pelaporan error PHP secara penuh untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'koneksi.php';
require_once 'vendor/autoload.php'; // Load Composer's autoloader

use Dompdf\Dompdf;
use Dompdf\Options;

// Pastikan pengguna sudah login
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin'] || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    echo "ID Pesanan tidak ditemukan.";
    exit();
}

// Ambil detail pesanan dari database
$query_order = "SELECT
    p.id as order_id,
    u.name as user_name,
    u.email as user_email,
    a.nama_artis as event_name,
    a.tanggal_konser,
    a.lokasi,
    p.jumlah_tiket as quantity,
    p.jenis_tiket as ticket_type,
    p.total_harga as total_amount,
    p.status,
    p.tanggal_pesan as created_at
FROM pemesanan p
LEFT JOIN users u ON p.user_id = u.id
LEFT JOIN artis a ON p.artis_id = a.id
WHERE p.id = ? AND p.user_id = ?"; // Pastikan pesanan milik user yang login

$stmt = $conn->prepare($query_order);
if (!$stmt) {
    echo "Gagal menyiapkan query: " . $conn->error;
    exit();
}
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$order_data = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$order_data) {
    echo "Pesanan tidak ditemukan atau Anda tidak memiliki akses ke pesanan ini.";
    exit();
}

// Hanya izinkan mencetak tiket jika statusnya 'confirmed', 'paid', 'settlement', atau 'accept'
if (!in_array($order_data['status'], ['confirmed', 'paid', 'settlement', 'accept'])) {
    echo "Tiket hanya bisa dicetak jika pembayaran sudah dikonfirmasi.";
    exit();
}

// Generate HTML content for the PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>E-Tiket Konser - ' . htmlspecialchars($order_data['event_name'] ?? 'Konser') . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            font-size: 12px;
        }
        .ticket-container {
            width: 100%;
            border: 2px solid #0A1128;
            padding: 20px;
            box-sizing: border-box;
            background-color: #f8f8f8;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #0A1128;
            font-size: 24px;
            margin: 0;
        }
        .header p {
            color: #555;
            font-size: 14px;
        }
        .section {
            margin-bottom: 15px;
            border-bottom: 1px dashed #ccc;
            padding-bottom: 10px;
        }
        .section:last-child {
            border-bottom: none;
        }
        .section h2 {
            color: #0A1128;
            font-size: 16px;
            margin-bottom: 10px;
        }
        .details p {
            margin: 5px 0;
        }
        .details strong {
            display: inline-block;
            width: 120px;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 10px;
            color: #888;
        }
        .highlight {
            font-weight: bold;
            color: #001F54;
        }
        .total-price {
            font-size: 18px;
            font-weight: bold;
            color: #28a745;
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="ticket-container">
        <div class="header">
            <h1>E-Tiket Konser Scientis Fest</h1>
            <p>Tiket Resmi Anda untuk Pengalaman Luar Biasa!</p>
        </div>

        <div class="section">
            <h2>Detail Pemesanan</h2>
            <div class="details">
                <p><strong>ID Pesanan:</strong> <span class="highlight">' . htmlspecialchars($order_data['order_id']) . '</span></p>
                <p><strong>Tanggal Pesan:</strong> ' . date('d F Y H:i', strtotime($order_data['created_at'])) . ' WIB</p>
                <p><strong>Status:</strong> <span class="highlight" style="color: ' . (($order_data['status'] == 'confirmed' || $order_data['status'] == 'paid' || $order_data['status'] == 'settlement' || $order_data['status'] == 'accept') ? '#28a745' : '#dc3545') . ';">' . htmlspecialchars(ucfirst($order_data['status'])) . '</span></p>
            </div>
        </div>

        <div class="section">
            <h2>Detail Konser</h2>
            <div class="details">
                <p><strong>Artis:</strong> <span class="highlight">' . htmlspecialchars($order_data['event_name'] ?? 'N/A') . '</span></p>
                <p><strong>Tanggal:</strong> ' . date('d F Y', strtotime($order_data['tanggal_konser'])) . '</p>
                <p><strong>Waktu:</strong> ' . date('H:i', strtotime($order_data['tanggal_konser'])) . ' WIB</p>
                <p><strong>Lokasi:</strong> ' . htmlspecialchars($order_data['lokasi'] ?? 'N/A') . '</p>
            </div>
        </div>

        <div class="section">
            <h2>Detail Tiket</h2>
            <div class="details">
                <p><strong>Jenis Tiket:</strong> <span class="highlight">' . htmlspecialchars($order_data['ticket_type']) . '</span></p>
                <p><strong>Jumlah:</strong> <span class="highlight">' . htmlspecialchars($order_data['quantity']) . '</span></p>
            </div>
        </div>

        <div class="total-price">
            Total Pembayaran: Rp ' . number_format($order_data['total_amount'], 0, ',', '.') . '
        </div>

        <div class="footer">
            <p>Terima kasih telah memesan tiket melalui Scientis Fest. Nikmati acaranya!</p>
            <p>Ini adalah dokumen yang dibuat secara otomatis. Tidak memerlukan tanda tangan.</p>
        </div>
    </div>
</body>
</html>
';

// Instantiate and use the dompdf class
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// SOLUSI 1: Langsung stream PDF tanpa menyimpan ke file
// Hapus debugging dan langsung output PDF
$pdf_output = $dompdf->output();

// Bersihkan nama file untuk header
$filename_clean = str_replace([' ', '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $order_data['event_name'] ?? 'Konser');
$pdf_filename = 'Tiket_Konser_' . $filename_clean . '_' . $order_data['order_id'] . '.pdf';

// Set headers untuk download PDF
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $pdf_filename . '"');
header('Content-Length: ' . strlen($pdf_output));
header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0, max-age=1');
header('Pragma: public');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT'); // Date in the past
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');

// Output PDF
echo $pdf_output;
exit();

// ALTERNATIF SOLUSI 2: Jika ingin tetap menyimpan file, gunakan kode di bawah ini
/*
// Gunakan direktori yang sudah ada dan dapat diakses
$base_dir = $_SERVER['DOCUMENT_ROOT'] . '/scientisfest'; // Atau sesuaikan dengan struktur folder Anda
$pdf_directory = $base_dir . '/downloads/'; // Gunakan folder downloads yang sudah ada

// Jika folder downloads belum ada, buat folder dengan cara yang lebih aman
if (!is_dir($pdf_directory)) {
    // Cek apakah parent directory dapat diakses
    if (is_writable(dirname($pdf_directory))) {
        if (!mkdir($pdf_directory, 0755, true)) {
            // Jika gagal membuat folder, fallback ke direktori temporary sistem
            $pdf_directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR;
        }
    } else {
        // Fallback ke direktori temporary sistem
        $pdf_directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR;
    }
}

// Bersihkan nama file
$filename_clean = str_replace([' ', '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $order_data['event_name'] ?? 'Konser');
$pdf_file_name = 'Tiket_Konser_' . $filename_clean . '_' . $order_data['order_id'] . '.pdf';
$pdf_file_path_full = $pdf_directory . $pdf_file_name;

// Simpan file PDF
$output = $dompdf->output();
if (file_put_contents($pdf_file_path_full, $output)) {
    // Redirect untuk download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $pdf_file_name . '"');
    header('Content-Length: ' . strlen($output));
    readfile($pdf_file_path_full);
    
    // Hapus file setelah download (opsional)
    unlink($pdf_file_path_full);
    exit();
} else {
    echo "Gagal menyimpan file PDF.";
    exit();
}
*/
?>