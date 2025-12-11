<?php
session_start(); // Memulai sesi PHP.
include 'koneksi.php'; // Sesuaikan dengan file koneksi database Anda

// Pastikan pengguna sudah login
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin'] || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$current_time = new DateTime(); // Waktu saat ini untuk perbandingan

// Ambil data pemesanan dari database untuk user yang sedang login
// Menambahkan kolom waktu_kadaluarsa, artis_id, dan jumlah_tiket untuk logic expired
$query_riwayat = "SELECT
    p.id as order_id,
    a.nama_artis as event_name,
    p.jumlah_tiket as quantity,
    p.total_harga as total_amount,
    p.status,
    p.tanggal_pesan as created_at,
    a.id as event_id_asli,
    p.metode_pembayaran,
    p.transaction_time,
    p.pdf_url,
    p.waktu_kadaluarsa,    -- Kolom baru untuk batas waktu
    p.artis_id,            -- Diperlukan untuk mengembalikan stok
    p.jumlah_tiket,         -- Diperlukan untuk mengembalikan stok
    p.bukti_pembayaran_url, -- Kolom baru untuk URL bukti pembayaran
    p.tanggal_upload_bukti  -- Kolom baru untuk tanggal upload bukti
FROM pemesanan p
LEFT JOIN artis a ON p.artis_id = a.id
WHERE p.user_id = ?
ORDER BY p.tanggal_pesan DESC";

$stmt = $conn->prepare($query_riwayat);

// --- PENTING: Penanganan Error untuk prepare() ---
if ($stmt === false) {
    // Jika prepare() gagal, tampilkan pesan error SQL yang sebenarnya
    die('Error dalam persiapan query (riwayat_pemesanan.php): ' . htmlspecialchars($conn->error) . '<br>Query yang gagal: ' . htmlspecialchars($query_riwayat));
}
// --- AKHIR PENANGANAN ERROR ---

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_riwayat = $stmt->get_result();

$pemesanan_list = [];
if ($result_riwayat->num_rows > 0) {
    while ($row = $result_riwayat->fetch_assoc()) {
        // 'Jenis Tiket' tidak diambil dari DB karena tidak ada kolom 'jenis_tiket'
        // Anda bisa menyetelnya secara default atau menambahkan kolomnya di DB jika diperlukan.
        $row['ticket_type'] = 'Reguler'; // Default atau sesuaikan jika Anda punya cara lain untuk mendapatkannya

        // Logika untuk mengecek waktu kadaluarsa dan memperbarui status
        // Hanya cek jika statusnya masih 'pending' atau 'challenge'
        if (in_array($row['status'], ['pending', 'challenge']) && !empty($row['waktu_kadaluarsa'])) {
            try {
                $expiry_time = new DateTime($row['waktu_kadaluarsa']);

                // Jika waktu saat ini sudah melewati waktu kadaluarsa
                if ($current_time > $expiry_time) {
                    // 1. Perbarui status pesanan menjadi 'expired' di database
                    $update_status_query = "UPDATE pemesanan SET status = 'expired' WHERE id = ?";
                    $stmt_update_status = $conn->prepare($update_status_query);
                    if ($stmt_update_status) {
                        $stmt_update_status->bind_param("i", $row['order_id']);
                        $stmt_update_status->execute();
                        $stmt_update_status->close();
                    } else {
                        error_log("Failed to prepare update status query: " . $conn->error);
                    }


                    // 2. Kembalikan stok tiket ke tabel 'artis' (atau tabel yang menyimpan stok)
                    // Pastikan 'artis_id' dan 'jumlah_tiket' diambil dari query di atas
                    $update_stock_query = "UPDATE artis SET stok_tiket = stok_tiket + ? WHERE id = ?";
                    $stmt_update_stock = $conn->prepare($update_stock_query);
                    if ($stmt_update_stock) {
                        $stmt_update_stock->bind_param("ii", $row['quantity'], $row['artis_id']);
                        $stmt_update_stock->execute();
                        $stmt_update_stock->close();
                    } else {
                        error_log("Failed to prepare update stock query: " . $conn->error);
                    }

                    // Perbarui status di array untuk tampilan di halaman saat ini
                    $row['status'] = 'expired';
                }
            } catch (Exception $e) {
                error_log("Error processing expiry time for order ID " . $row['order_id'] . ": " . $e->getMessage());
            }
        }
        $pemesanan_list[] = $row;
    }
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pemesanan - Scientis Fest</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f3f4f6; /* Warna latar belakang abu-abu muda */
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        .bg-dark-blue {
            background-color: #000080; /* Biru tua */
        }
        .text-dark-blue {
            color: #000080; /* Biru tua */
        }
        .hover\:text-light-blue:hover {
            color: #ADD8E6; /* Biru muda */
        }
        .shadow-lg {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .rounded-lg {
            border-radius: 0.5rem;
        }
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 9999px; /* Full rounded */
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            text-transform: capitalize;
        }
        .status-pending, .status-challenge { background-color: #fef3c7; color: #d97706; } /* yellow-100, yellow-700 */
        .status-paid, .status-settlement, .status-accept, .status-confirmed { background-color: #d1fae5; color: #065f46; } /* green-100, green-700 */
        .status-failed, .status-deny, .status-expired, .status-cancelled { background-color: #fee2e2; color: #b91c1c; } /* red-100, red-700 */
        .status-unknown { background-color: #e5e7eb; color: #4b5563; } /* gray-200, gray-700 */
        .status-pending_verification { background-color: #bfdbfe; color: #1d4ed8; } /* blue-200, blue-700 for pending verification */


        .detail-card {
            background: #fff;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 8px 24px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .detail-card strong {
            color: #4b5563; /* gray-700 */
        }
        .detail-card p {
            color: #6b7280; /* gray-600 */
        }
        .detail-card .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgb(96, 98, 102);
            padding-bottom: 1rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>

    <header class="bg-dark-blue text-white p-4 shadow-lg">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <a href="index.php" class="text-2xl font-bold hover:text-light-blue transition-colors">
                    Scientis Fest
                </a>
            </div>

            <div class="flex-1 max-w-md mx-4">
                </div>

            <nav class="flex items-center space-x-4">
                <a href="index.php" class="hover:text-light-blue transition-colors">Beranda</a>
                <a href="semua_event.php" class="hover:text-light-blue transition-colors">Semua Acara</a>
                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                    <div class="flex items-center space-x-3">
                        <span class="text-light-blue">
                            Halo, <?= htmlspecialchars($_SESSION['name']) ?>
                        </span>

                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <a href="admin/admin_panel.php"
                               class="bg-yellow-500 hover:bg-yellow-400 text-gray-800 px-4 py-2 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105">
                                Panel Admin
                            </a>
                        <?php else: ?>
                            <a href="profile.php" class="hover:text-light-blue transition-colors">
                                 Profil
                            </a>
                            <a href="riwayat_pemesanan.php" class="hover:text-light-blue transition-colors">
                                Riwayat
                            </a>
                        <?php endif; ?>

                        <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded-lg transition-colors">
                            Keluar
                        </a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="hover:text-light-blue transition-colors"> Masuk</a>
                    <a href="register.php" class="bg-white text-dark-blue px-4 py-2 rounded-lg hover:bg-gray-100 transition-colors">
                            Daftar
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="flex-grow container mx-auto px-4 py-12">
        <h1 class="text-4xl font-bold text-gray-800 text-center mb-10">Riwayat Pemesanan Anda</h1>

        <?php if (empty($pemesanan_list)): ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center text-gray-700">
                <p class="text-xl font-semibold mb-4">Anda belum memiliki riwayat pemesanan.</p>
                <p class="text-lg">Ayo jelajahi acara kami dan pesan tiket pertama Anda!</p>
                <a href="index.php" class="inline-block mt-6 bg-dark-blue hover:bg-light-blue text-white px-8 py-3 rounded-full font-semibold transition-all">
                    Kembali ke Beranda </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-6">
                <?php foreach ($pemesanan_list as $pesanan): ?>
                    <div class="detail-card">
                        <div class="header">
                            <h2 class="text-xl font-bold text-dark-blue">ID Pesanan: <?= htmlspecialchars($pesanan['order_id']) ?></h2>
                            <span class="status-badge status-<?php
                                // Menyesuaikan status agar sesuai dengan kelas CSS dan logika
                                $display_status = strtolower($pesanan['status']);
                                if ($display_status === 'confirmed') {
                                    echo 'confirmed';
                                } else if (in_array($display_status, ['paid', 'settlement', 'accept'])) {
                                    echo 'paid';
                                } else if ($display_status === 'expired') {
                                    echo 'expired';
                                } else if ($display_status === 'pending_verification') { // ADDED for new status
                                    echo 'pending_verification';
                                } else {
                                    echo $display_status;
                                }
                            ?>">
                                <?php
                                switch ($pesanan['status']) {
                                    case 'pending':
                                        echo 'Menunggu Pembayaran';
                                        break;
                                    case 'pending_verification': // ADDED case for new status
                                        echo 'Menunggu Verifikasi Admin';
                                        break;
                                    case 'confirmed':
                                        echo 'Dikonfirmasi';
                                        break;
                                    case 'paid':
                                    case 'settlement':
                                    case 'accept':
                                        echo 'Lunas';
                                        break;
                                    case 'challenge':
                                        echo 'Perlu Verifikasi';
                                        break;
                                    case 'failed':
                                    case 'deny':
                                        echo 'Gagal';
                                        break;
                                    case 'expired':
                                        echo 'Kadaluarsa';
                                        break;
                                    case 'cancelled':
                                        echo 'Dibatalkan';
                                        break;
                                    default:
                                        echo htmlspecialchars($pesanan['status']);
                                }
                                ?>
                            </span>
                        </div>
                        <p><strong>Acara:</strong> <?= htmlspecialchars($pesanan['event_name']) ?></p>
                        <p><strong>Jenis Tiket:</strong> <?= htmlspecialchars($pesanan['ticket_type']) ?></p>
                        <p><strong>Jumlah Tiket:</strong> <?= htmlspecialchars($pesanan['quantity']) ?></p>
                        <p class="text-xl font-bold text-green-600">
                            <strong>Total:</strong> Rp <?= number_format($pesanan['total_amount'], 0, ',', '.') ?>
                        </p>
                        <p><strong>Tanggal Pesan:</strong> <?= date('d F Y H:i', strtotime($pesanan['created_at'])) ?> WIB</p>

                        <?php if (!empty($pesanan['metode_pembayaran'])): ?>
                            <p><strong>Metode Pembayaran:</strong> <?= htmlspecialchars(ucwords(str_replace('_', ' ', $pesanan['metode_pembayaran']))) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($pesanan['transaction_time']) && ($pesanan['status'] == 'paid' || $pesanan['status'] == 'settlement' || $pesanan['status'] == 'accept' || $pesanan['status'] == 'confirmed')): ?>
                            <p><strong>Waktu Transaksi:</strong> <?= date('d F Y H:i', strtotime($pesanan['transaction_time'])) ?> WIB</p>
                        <?php endif; ?>

                        <?php if (!empty($pesanan['bukti_pembayaran_url'])): // Display link to proof if exists ?>
                            <p><strong>Bukti Pembayaran:</strong>
                                <a href="<?= htmlspecialchars($pesanan['bukti_pembayaran_url']) ?>" target="_blank" class="text-blue-500 hover:underline">Lihat Bukti</a>
                                <?php if (!empty($pesanan['tanggal_upload_bukti'])): ?>
                                    (Diunggah pada: <?= date('d F Y H:i', strtotime($pesanan['tanggal_upload_bukti'])) ?> WIB)
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>

                        <?php if (in_array($pesanan['status'], ['pending', 'challenge'])): ?>
                            <?php if (!empty($pesanan['waktu_kadaluarsa'])): ?>
                                <p class="text-sm text-yellow-600 mt-4">Selesaikan pembayaran sebelum:</p>
                                <p class="text-lg font-semibold text-red-600" id="countdown-<?= htmlspecialchars($pesanan['order_id']) ?>"></p>
                                <a href="confirmation.php?order_id=<?= htmlspecialchars($pesanan['order_id']) ?>" class="inline-block mt-4 bg-blue-500 hover:bg-blue-600 text-white px-5 py-2 rounded-lg font-semibold transition-all">
                                    Lanjutkan Pembayaran
                                </a>
                                <script>
                                    setupCountdown(
                                        'countdown-<?= htmlspecialchars($pesanan['order_id']) ?>',
                                        '<?= (new DateTime($pesanan['waktu_kadaluarsa']))->format(DateTime::ISO8601) ?>'
                                    );
                                </script>
                            <?php else: ?>
                                <p class="text-sm text-yellow-600 mt-4">Pesanan ini masih menunggu pembayaran. Harap selesaikan pembayaran sesuai instruksi.</p>
                            <?php endif; ?>
                        <?php elseif ($pesanan['status'] == 'pending_verification'): // NEW STATUS handling ?>
                            <p class="text-sm text-blue-600 mt-4">Bukti pembayaran Anda telah diunggah dan sedang menunggu verifikasi oleh admin.</p>
                        <?php elseif ($pesanan['status'] == 'paid' || $pesanan['status'] == 'settlement' || $pesanan['status'] == 'accept' || $pesanan['status'] == 'confirmed'): ?>
                            <p class="text-sm text-green-600 mt-4">Pembayaran Anda telah berhasil.</p>
                            <a href="cetak_tiket.php?order_id=<?= htmlspecialchars($pesanan['order_id']) ?>" target="_blank" class="inline-block mt-4 bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg font-semibold transition-all">
                                Cetak E-Tiket
                            </a>
                        <?php elseif ($pesanan['status'] == 'failed' || $pesanan['status'] == 'deny' || $pesanan['status'] == 'expired' || $pesanan['status'] == 'cancelled'): ?>
                            <p class="text-sm text-red-600 mt-4">Pesanan ini tidak berhasil atau dibatalkan. Silakan lakukan pemesanan baru jika Anda masih ingin membeli tiket.</p>
                            <?php if (!empty($pesanan['event_id_asli'])): ?>
                                <a href="detail_event.php?id=<?= htmlspecialchars($pesanan['event_id_asli']) ?>" class="inline-block mt-4 bg-dark-blue hover:bg-light-blue text-white px-5 py-2 rounded-lg font-semibold transition-all">
                                    Pesan Ulang
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="bg-gray-800 text-white py-12 footer">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4"> Scientis Fest</h3>
                    <p class="text-gray-400">
                        Scientis Fest terpercaya untuk pengalaman konser terbaik di Indonesia.
                    </p>
                </div>

                <div>
                    <h4 class="text-lg font-semibold mb-4">Tautan Cepat</h4>
                    <ul class="space-y-2">
                        <li><a href="index.php" class="text-gray-400 hover:text-white transition-colors">Beranda</a></li>
                        <li><a href="semua_event.php" class="text-gray-400 hover:text-white transition-colors">Semua Acara</a></li>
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

        // Fungsi baru untuk menginisialisasi countdown
        function setupCountdown(elementId, expiryTimeStr) {
            const countdownElement = document.getElementById(elementId);
            // Tangkap potensi error jika expiryTimeStr tidak valid
            const expiryTime = new Date(expiryTimeStr).getTime();

            // Hanya jika tanggal valid, mulai countdown
            if (!isNaN(expiryTime)) {
                const x = setInterval(function() {
                    const now = new Date().getTime();
                    const distance = expiryTime - now;

                    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                    if (distance < 0) {
                        clearInterval(x);
                        countdownElement.innerHTML = "Waktu pembayaran habis.";
                        // Opsional: Setelah waktu habis, bisa refresh halaman
                        // Ini akan memicu logika PHP di atas untuk mengubah status menjadi 'expired'
                        // setTimeout(function() { location.reload(); }, 2000);
                    } else {
                        countdownElement.innerHTML = minutes + "m " + seconds + "s";
                    }
                }, 1000);
            } else {
                countdownElement.innerHTML = "Waktu tidak valid."; // Pesan error jika waktu tidak valid
            }
        }

        // Panggilan setupCountdown akan dilakukan secara dinamis di loop PHP di atas.
        // Anda akan melihat blok <script> di dalam loop foreach di riwayat_pemesanan.php.
    </script>
</body>
</html>