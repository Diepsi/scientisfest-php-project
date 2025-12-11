<?php
session_start();
include 'koneksi.php'; // Pastikan file koneksi database Anda

// Variabel untuk menampung data pesanan
$metode_pembayaran = 'Tidak Diketahui';
$event_name = 'Event Tidak Diketahui';
$ticket_type = 'Reguler';
$quantity = 0;
$total_amount = 0;
$order_id = 'N/A';
$artis_id_for_reorder = null;
$waktu_kadaluarsa_str = null;

// Cek apakah ada order_id di URL (dari riwayat_pemesanan.php)
if (isset($_GET['order_id']) && !empty($_GET['order_id'])) {
    $order_id_from_url = $_GET['order_id'];

    // Ambil detail pesanan dari database
    $query_order = "SELECT p.*, a.nama_artis FROM pemesanan p LEFT JOIN artis a ON p.artis_id = a.id WHERE p.id = ? AND p.user_id = ?";
    if ($stmt_order = $conn->prepare($query_order)) {
        $stmt_order->bind_param("ii", $order_id_from_url, $_SESSION['user_id']);
        $stmt_order->execute();
        $result_order = $stmt_order->get_result();
        if ($result_order->num_rows > 0) {
            $order_data = $result_order->fetch_assoc();
            $order_id = htmlspecialchars($order_data['id']);
            $metode_pembayaran = htmlspecialchars($order_data['metode_pembayaran']);
            $event_name = htmlspecialchars($order_data['nama_artis']);
            $ticket_type = htmlspecialchars($order_data['jenis_tiket']); // Asumsi ada kolom jenis_tiket di DB
            $quantity = htmlspecialchars($order_data['jumlah_tiket']); // Asumsi ada kolom jumlah_tiket di DB
            $total_amount = htmlspecialchars($order_data['total_harga']);
            $artis_id_for_reorder = htmlspecialchars($order_data['artis_id']);
            $waktu_kadaluarsa_str = htmlspecialchars($order_data['waktu_kadaluarsa']);
        } else {
            // Pesanan tidak ditemukan atau bukan milik user ini
            header("Location: riwayat_pemesanan.php");
            exit();
        }
        $stmt_order->close();
    } else {
        error_log("Failed to prepare order query in confirmation.php: " . $conn->error);
        header("Location: riwayat_pemesanan.php");
        exit();
    }
}
// Jika tidak ada order_id di URL, coba ambil dari sesi (ini kasus setelah checkout langsung)
elseif (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] && isset($_SESSION['user_id']) && isset($_SESSION['last_order_id'])) {
    // Ambil data dari sesi (seperti sebelumnya)
    $metode_pembayaran = $_SESSION['metode_pembayaran_final'] ?? 'Tidak Diketahui';
    $event_name = $_SESSION['event_name_final'] ?? 'Event Tidak Diketahui';
    $ticket_type = $_SESSION['ticket_type_final'] ?? 'Reguler';
    $quantity = $_SESSION['quantity_final'] ?? 0;
    $total_amount = $_SESSION['total_amount_final'] ?? 0;
    $order_id = $_SESSION['last_order_id'] ?? 'N/A';
    $artis_id_for_reorder = $_SESSION['artis_id_final'] ?? null;

    // Ambil waktu kadaluarsa dari sesi
    $waktu_kadaluarsa_str = $_SESSION['waktu_kadaluarsa_final'] ?? null;
}
else {
    // Pengguna tidak login atau tidak ada data pesanan di sesi/URL
    header("Location: login.php");
    exit();
}


$waktu_kadaluarsa_obj = null;
if ($waktu_kadaluarsa_str) {
    try {
        $waktu_kadaluarsa_obj = new DateTime($waktu_kadaluarsa_str);
    } catch (Exception $e) {
        // Handle error if date string is invalid
        $waktu_kadaluarsa_obj = null;
    }
}

// Fungsi untuk menghasilkan nomor virtual account (hanya contoh)
function generateVirtualAccount($bank) {
    $prefix = '';
    switch ($bank) {
        case 'BCA': $prefix = '123'; break;
        case 'BRI': $prefix = '888'; break;
        case 'BNI': $prefix = '999'; break;
        default: $prefix = '000'; break;
    }
    return $prefix . rand(10000000, 99999999);
}

// Data virtual account yang akan ditampilkan
$virtual_account_number = '';
if ($metode_pembayaran !== 'QRIS') {
    $virtual_account_number = generateVirtualAccount($metode_pembayaran);
}

// Check for and display upload messages
$upload_error = null;
$upload_success = null;
if (isset($_SESSION['upload_error'])) {
    $upload_error = $_SESSION['upload_error'];
    unset($_SESSION['upload_error']);
}
if (isset($_SESSION['upload_success'])) {
    $upload_success = $_SESSION['upload_success'];
    unset($_SESSION['upload_success']);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Berhasil - Scientis Fest</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css"/>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #F3F4F6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        .bg-primary-dark {
            background-color: #0A1128;
        }
        .text-primary-dark {
            color: #0A1128;
        }
        .hover\:text-primary-light:hover {
            color: #001F54;
        }
        .shadow-lg {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .rounded-lg {
            border-radius: 0.5rem;
        }
        .confirmation-card {
            background: #FFFFFF;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
            text-align: center;
        }
        .icon-success {
            font-size: 4rem;
            color: #10B981;
            margin-bottom: 1.5rem;
            display: inline-block;
            animation: bounceIn 0.8s ease-out;
        }
        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.1); opacity: 1; }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); }
        }
        .qris-image {
            width: 250px;
            height: auto;
            margin: 2rem auto;
            border: 1px solid #eee;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .va-number {
            font-family: 'Roboto Mono', monospace;
            font-size: 2.5rem;
            font-weight: bold;
            color: #0A1128;
            background-color: #D1ECF1;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            display: inline-block;
            margin: 1.5rem 0;
            letter-spacing: 1px;
            animation: fadeIn 1s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .copy-button {
            background-color: #0A1128;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            transition: background-color 0.3s ease;
            margin-top: 1rem;
        }
        .copy-button:hover {
            background-color: #001F54;
        }
        .footer {
            margin-top: auto;
        }

        /* Custom CSS for Payment Proof Upload */
        .upload-section {
            background: #fdfdfd;
            border: 1px dashed #d1d5db;
            border-radius: 8px;
            padding: 2rem;
            margin-top: 2rem;
            text-align: center;
        }
        .upload-section label.custom-file-upload {
            display: inline-block;
            background-color: #0A1128;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            margin-bottom: 1rem; /* Added margin */
        }
        .upload-section label.custom-file-upload:hover {
            background-color: #001F54;
        }
        .upload-section input[type="file"] {
            display: none; /* Hide default file input */
        }
        #fileNameDisplay {
            margin-top: 10px;
            color: #555;
            font-style: italic;
            min-height: 20px; /* Ensure space even when empty */
        }
        .upload-button {
            margin-top: 1.5rem;
            background-color: #10B981; /* Green color for upload */
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .upload-button:hover {
            background-color: #059669;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #f5c6cb;
        }


        /* Responsive adjustments */
        @media (max-width: 768px) {
            .navbar .flex-1.max-w-md.mx-4 {
                display: none; /* Hide search bar on smaller screens */
            }
            .navbar .nav-right {
                flex-direction: column;
                align-items: flex-end;
                gap: 10px;
            }
            .navbar .nav-right .flex.items-center.space-x-3 {
                flex-direction: column;
                align-items: flex-end;
                gap: 5px;
            }
            .navbar .nav-right span, .navbar .nav-right a {
                font-size: 0.9rem;
            }
            .container.mx-auto.flex.justify-between.items-center {
                flex-wrap: wrap;
            }
            .confirmation-card {
                padding: 20px;
                margin: 0 15px;
            }
            .icon-success {
                font-size: 3rem;
            }
            h1 {
                font-size: 2.5rem;
            }
            .va-number {
                font-size: 1.8rem;
                padding: 0.8rem 1.2rem;
            }
            .qris-image {
                width: 200px;
            }
            .copy-button {
                padding: 0.6rem 1.2rem;
                font-size: 0.9rem;
            }
            .text-xl.font-bold.mb-4 { /* Footer brand name */
                font-size: 1.5rem;
            }
            .grid.grid-cols-1.md\:grid-cols-4.gap-8 { /* Footer grid */
                grid-template-columns: 1fr;
                text-align: center;
            }
            .grid.grid-cols-1.md\:grid-cols-4.gap-8 > div {
                margin-bottom: 1rem;
            }
            .grid.grid-cols-1.md\:grid-cols-4.gap-8 > div:last-child {
                margin-bottom: 0;
            }
            .grid.grid-cols-1.md\:grid-cols-4.gap-8 ul {
                padding-left: 0;
            }
        }
        @media (max-width: 480px) {
            h1 {
                font-size: 2rem;
            }
            .va-number {
                font-size: 1.5rem;
                letter-spacing: normal;
            }
        }
    </style>
</head>
<body class="bg-gray-100">

    <header class="bg-primary-dark text-white p-4 shadow-lg">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <a href="index.php" class="text-2xl font-bold hover:text-primary-light transition-colors">
                    Scientis Fest
                </a>
            </div>

            <div class="flex-1 max-w-md mx-4">
            </div>

            <nav class="flex items-center space-x-4 nav-right">
                <a href="index.php" class="hover:text-primary-light transition-colors">Beranda</a>
                <a href="semua_event.php" class="hover:text-primary-light transition-colors">Semua Acara</a>

                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                    <div class="flex items-center space-x-3">
                        <span class="text-primary-light">
                             Halo, <?= htmlspecialchars($_SESSION['name']) ?>
                        </span>

                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <a href="admin/admin_panel.php"
                            class="bg-yellow-500 hover:bg-yellow-400 text-gray-800 px-4 py-2 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105">
                                Panel Admin
                            </a>
                        <?php else: ?>
                            <a href="profile.php" class="hover:text-primary-light transition-colors">
                                 Profil
                            </a>
                            <a href="riwayat_pemesanan.php" class="hover:text-primary-light transition-colors">
                                Riwayat
                            </a>
                        <?php endif; ?>

                        <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded-lg transition-colors">
                            Keluar
                        </a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="hover:text-primary-light transition-colors"> Masuk</a>
                    <a href="register.php" class="bg-white text-primary-dark px-4 py-2 rounded-lg hover:bg-gray-100 transition-colors">
                                Daftar
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="flex-grow container mx-auto px-4 py-12">
        <div class="confirmation-card max-w-2xl mx-auto">
            <div class="icon-success"></div>
            <h1 class="text-4xl font-bold text-gray-800 mb-4">Pembayaran Menunggu Konfirmasi!</h1>
            <p class="text-lg text-gray-700 mb-6">Terima kasih atas pesanan Anda. Silakan selesaikan pembayaran.</p>

            <?php if ($upload_success): ?>
                <div class="alert-success">
                    <?= htmlspecialchars($upload_success) ?>
                </div>
            <?php endif; ?>

            <?php if ($upload_error): ?>
                <div class="alert-error">
                    <?= htmlspecialchars($upload_error) ?>
                </div>
            <?php endif; ?>

            <div class="bg-gray-50 p-6 rounded-lg mb-8 border border-gray-200">
                <h2 class="text-2xl font-bold text-primary-dark mb-4">Detail Pesanan</h2>
                <div class="text-left text-gray-700 space-y-2">
                    <p><strong>Order ID:</strong> <?= htmlspecialchars($order_id) ?></p>
                    <p><strong>Event:</strong> <?= htmlspecialchars($event_name) ?></p>
                    <p><strong>Jenis Tiket:</strong> <?= htmlspecialchars($ticket_type) ?></p>
                    <p><strong>Jumlah Tiket:</strong> <?= htmlspecialchars($quantity) ?></p>
                    <p class="text-xl font-bold text-green-600"><strong>Total Pembayaran:</strong> Rp <?= number_format($total_amount, 0, ',', '.') ?></p>
                   
                </div>
            </div>

            <div class="bg-gray-50 p-6 rounded-lg border border-gray-200">
                <h2 class="text-2xl font-bold text-primary-dark mb-4">Instruksi Pembayaran</h2>
                <p class="text-md text-gray-700 mb-4">Metode Pembayaran Pilihan Anda: <strong class="text-primary-dark"><?= htmlspecialchars($metode_pembayaran) ?></strong></p>

                <?php if ($metode_pembayaran === 'QRIS'): ?>
                    <img src="assets/images/qris_sample.png" alt="QRIS Barcode" class="qris-image">
                    <p class="text-gray-600">Silakan scan barcode QRIS ini menggunakan aplikasi e-wallet (GoPay, OVO, Dana, LinkAja, dll.) atau mobile banking Anda.</p>
                <?php else: ?>
                    <p class="text-gray-600">Silakan transfer ke nomor Virtual Account berikut:</p>
                    <div class="va-number" id="vaNumber"><?= htmlspecialchars($virtual_account_number) ?></div>
                    <button class="copy-button" onclick="copyToClipboard('vaNumber')">Salin Nomor VA</button>
                    <p class="mt-4 text-gray-600">Pembayaran Anda akan terverifikasi secara otomatis setelah transfer berhasil.</p>
                <?php endif; ?>

                <p class="mt-8 text-md text-gray-500">
                    Jika ada kendala, silakan hubungi dukungan pelanggan kami.
                </p>
                <a href="index.php" class="inline-block mt-6 bg-primary-dark hover:bg-primary-light text-white px-8 py-3 rounded-full font-semibold transition-all transform hover:scale-105">
                    Kembali ke Beranda
                </a>
                <a href="riwayat_pemesanan.php" class="inline-block mt-6 ml-4 bg-gray-600 hover:bg-gray-700 text-white px-8 py-3 rounded-full font-semibold transition-all transform hover:scale-105">
                    Lihat Riwayat Pesanan
                </a>
            </div>

            <div class="upload-section">
                <h2 class="text-2xl font-bold text-primary-dark mb-4">Unggah Bukti Pembayaran</h2>
                <p class="text-md text-gray-700 mb-4">Silakan unggah tangkapan layar atau foto bukti transfer Anda. (Max 5MB, JPG/PNG/PDF)</p>
                <form action="upload_bukti_pembayaran.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($order_id) ?>">
                    <label for="paymentProof" class="custom-file-upload">
                        Pilih File Bukti Pembayaran
                    </label>
                    <input type="file" name="payment_proof" id="paymentProof" accept="image/jpeg, image/png, application/pdf" required>
                    <p id="fileNameDisplay" class="text-sm text-gray-500"></p>
                    <button type="submit" class="upload-button">Unggah Bukti</button>
                </form>
            </div>

        </div>
    </main>

    <footer class="bg-gray-800 text-white py-12 footer">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4">Scientis Fest</h3>
                    <p class="text-gray-400">
                        Scientis Fest terpercaya untuk pengalaman konser terbaik di Indonesia.
                    </p>
                </div>

                <div>
                    <h4 class="text-lg font-semibold mb-4">Tautan Cepat</h4>
                    <ul class="space-y-2">
                        <li><a href="index.php" class="text-gray-400 hover:text-white transition-colors">Beranda</a></li>
                        <li><a href="semua_event.php" class="text-gray-400 hover:text-white transition-colors">Semua Acara</a></li>
                        <li><a href="about.php" class="text-gray-400 hover:text-white transition-colors">Tentang Kami</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-lg font-semibold mb-4">Hubungi Kami</h4>
                    <div class="space-y-2 text-gray-400">
                        <p>kelompok4@gmail.com</p>
                        <p>+62 8159500069</p>
                        <p>Bogor, Indonesia</p>
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2025 Scientis Fest. Semua hak dilindungi.</p>
            </div>
        </div>
    </footer>

    <script>
        function copyToClipboard(elementId) {
            const element = document.getElementById(elementId);
            const textToCopy = element.innerText;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(textToCopy).then(() => {
                    alert('Nomor Virtual Account berhasil disalin!');
                }).catch(err => {
                    console.error('Gagal menyalin teks: ', err);
                });
            } else {
                // Fallback for older browsers
                const textArea = document.createElement("textarea");
                textArea.value = textToCopy;
                textArea.style.position = "fixed"; // Avoid scrolling to bottom
                textArea.style.left = "-9999px";
                textArea.style.top = "-9999px";
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                try {
                    document.execCommand('copy');
                    alert('Nomor Virtual Account berhasil disalin!');
                } catch (err) {
                    console.error('Gagal menyalin teks (fallback): ', err);
                }
                document.body.removeChild(textArea);
            }
        }

        // Script for file input display
        document.getElementById('paymentProof').addEventListener('change', function() {
            const fileNameDisplay = document.getElementById('fileNameDisplay');
            if (this.files && this.files.length > 0) {
                fileNameDisplay.textContent = 'File terpilih: ' + this.files[0].name;
            } else {
                fileNameDisplay.textContent = '';
            }
        });
    </script>
</body>
</html>