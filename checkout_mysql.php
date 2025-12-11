<?php
session_start();
include 'koneksi.php';

// Perbaiki pengecekan sesi agar konsisten dengan pesan_tiket.php
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin'] || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Ambil event_id yang sebenarnya dari database yang dikirim dari pesan_tiket.php
$event_db_id = $_POST['event_id_from_db'] ?? null;
$ticketType = $_POST['ticketType'] ?? 'Reguler';
$quantity = (int) ($_POST['jumlah'] ?? 1);
$selectedPaymentMethod = $_POST['metode_pembayaran'] ?? '';
$userId = $_SESSION['user_id'];

$event_name_for_display = $_POST['event'] ?? 'Unknown Event'; // Nama event untuk tampilan, bukan ID

$harga_per_tiket = 0; // Inisialisasi harga
$artis_id_for_db = null; // Ini akan menjadi foreign key ke tabel artis

// Jika event_db_id tersedia, ambil harga dari database artis
if ($event_db_id) {
    $query_event_price = "SELECT harga_tiket FROM artis WHERE id = ?";
    if ($stmt_price = $conn->prepare($query_event_price)) {
        $stmt_price->bind_param("i", $event_db_id);
        $stmt_price->execute();
        $result_price = $stmt_price->get_result();
        if ($row_price = $result_price->fetch_assoc()) {
            $base_price = $row_price['harga_tiket'];

            // Hitung harga berdasarkan jenis tiket yang dipilih
            switch ($ticketType) {
                case 'VIP':
                    $harga_per_tiket = $base_price * 2;
                    break;
                case 'VVIP':
                    $harga_per_tiket = $base_price * 4;
                    break;
                case 'Reguler':
                default:
                    $harga_per_tiket = $base_price;
                    break;
            }
            $artis_id_for_db = $event_db_id; // Simpan ID artis untuk kolom foreign key jika ada
        }
        $stmt_price->close();
    } else {
        error_log("Failed to prepare price query in checkout_mysql.php: " . $conn->error);
    }
}

// Jika harga_per_tiket masih 0 (misal event_db_id tidak valid atau tidak ditemukan), gunakan harga fallback
if ($harga_per_tiket === 0) {
    if ($ticketType === 'VIP') $harga_per_tiket = 500000;
    elseif ($ticketType === 'VVIP') $harga_per_tiket = 1000000;
    else $harga_per_tiket = 250000;
    $artis_id_for_db = null;
}

$totalAmount = $harga_per_tiket * $quantity;

// Periksa apakah ini adalah pengiriman formulir untuk menyimpan pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($selectedPaymentMethod)) {
    // === START MODIFIKASI INI: Hitung dan Simpan Waktu Kadaluarsa ===
    $waktu_sekarang = new DateTime();
    $waktu_kadaluarsa_obj = clone $waktu_sekarang; // Gunakan clone agar objek asli tidak berubah
    $waktu_kadaluarsa_obj->modify('+2 minutes'); // Tambahkan 15 menit
    $waktu_kadaluarsa_db = $waktu_kadaluarsa_obj->format('Y-m-d H:i:s'); // Format untuk database
    $waktu_kadaluarsa_session = $waktu_kadaluarsa_obj->format(DateTime::ISO8601); // Format ISO8601 untuk JavaScript
    // === END MODIFIKASI INI ===

    // Simpan data yang akan ditampilkan di halaman konfirmasi ke sesi
    $_SESSION['metode_pembayaran_final'] = $selectedPaymentMethod;
    $_SESSION['event_name_final'] = $event_name_for_display;
    $_SESSION['ticket_type_final'] = $ticketType;
    $_SESSION['quantity_final'] = $quantity;
    $_SESSION['total_amount_final'] = $totalAmount;
    $_SESSION['artis_id_final'] = $artis_id_for_db; // Penting untuk mengembalikan stok jika kadaluarsa
    $_SESSION['waktu_kadaluarsa_final'] = $waktu_kadaluarsa_session; // Simpan waktu kadaluarsa di sesi untuk countdown

    // Cek struktur tabel terlebih dahulu untuk menentukan kolom yang tersedia
    $check_columns = $conn->query("SHOW COLUMNS FROM pemesanan");
    $columns = [];
    while ($row = $check_columns->fetch_assoc()) {
        $columns[] = $row['Field'];
    }

    // Tentukan query berdasarkan kolom yang tersedia di tabel 'pemesanan'
    $stmt = null;
    $bind_params = "";
    $bind_values = [];

    // Tambahkan 'waktu_kadaluarsa' ke query INSERT
    // Pastikan kolom 'waktu_kadaluarsa' sudah ada di tabel `pemesanan` Anda.
    if (in_array('jumlah_tiket', $columns) && in_array('artis_id', $columns) && in_array('waktu_kadaluarsa', $columns)) {
        $stmt = $conn->prepare("INSERT INTO pemesanan (user_id, artis_id, jumlah_tiket, jenis_tiket, total_harga, status, metode_pembayaran, waktu_kadaluarsa)
                                 VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)");
        $bind_params = "iiisdss"; // 's' tambahan untuk waktu_kadaluarsa
        $bind_values = [$userId, $artis_id_for_db, $quantity, $ticketType, $totalAmount, $selectedPaymentMethod, $waktu_kadaluarsa_db];
    } elseif (in_array('jumlah', $columns) && in_array('artis_id', $columns) && in_array('waktu_kadaluarsa', $columns)) {
        // Jika kolom 'jumlah' digunakan, bukan 'jumlah_tiket'
        $stmt = $conn->prepare("INSERT INTO pemesanan (user_id, artis_id, jumlah, jenis_tiket, total_harga, status, metode_pembayaran, waktu_kadaluarsa)
                                 VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)");
        $bind_params = "iiisdss";
        $bind_values = [$userId, $artis_id_for_db, $quantity, $ticketType, $totalAmount, $selectedPaymentMethod, $waktu_kadaluarsa_db];
    } elseif (in_array('artis_id', $columns) && in_array('waktu_kadaluarsa', $columns)) {
        // Jika hanya artis_id dan waktu_kadaluarsa yang ada (tanpa jumlah tiket spesifik)
        $stmt = $conn->prepare("INSERT INTO pemesanan (user_id, artis_id, jenis_tiket, total_harga, status, metode_pembayaran, waktu_kadaluarsa)
                                 VALUES (?, ?, ?, ?, 'pending', ?, ?)");
        $bind_params = "iisdss";
        $bind_values = [$userId, $artis_id_for_db, $ticketType, $totalAmount, $selectedPaymentMethod, $waktu_kadaluarsa_db];
    } elseif (in_array('waktu_kadaluarsa', $columns)) { // Hanya waktu_kadaluarsa, tanpa artis_id/jumlah_tiket
        $stmt = $conn->prepare("INSERT INTO pemesanan (user_id, jenis_tiket, total_harga, status, metode_pembayaran, waktu_kadaluarsa)
                                 VALUES (?, ?, ?, 'pending', ?, ?)");
        $bind_params = "isdss";
        $bind_values = [$userId, $ticketType, $totalAmount, $selectedPaymentMethod, $waktu_kadaluarsa_db];
    } else {
        // Fallback jika kolom waktu_kadaluarsa tidak ada. Ini akan menyebabkan countdown tidak berfungsi.
        $stmt = $conn->prepare("INSERT INTO pemesanan (user_id, jenis_tiket, total_harga, status, metode_pembayaran)
                                 VALUES (?, ?, ?, 'pending', ?)");
        $bind_params = "isds";
        $bind_values = [$userId, $ticketType, $totalAmount, $selectedPaymentMethod];
        error_log("Warning: 'waktu_kadaluarsa' column not found in 'pemesanan' table. Countdown will not function.");
    }

    if (!$stmt) {
        die("Query error: " . $conn->error);
    }

    $stmt->bind_param($bind_params, ...$bind_values);
    $stmt->execute();

    if ($stmt->error) {
        die("Execute error: " . $stmt->error);
    }

    $_SESSION['last_order_id'] = $conn->insert_id;

    // Kurangi stok tiket
    if ($artis_id_for_db && $quantity > 0) {
        $update_stok_sql = "UPDATE artis SET stok_tiket = stok_tiket - ? WHERE id = ?";
        if ($stmt_update_stok = $conn->prepare($update_stok_sql)) {
            $stmt_update_stok->bind_param("ii", $quantity, $artis_id_for_db);
            $stmt_update_stok->execute();
            $stmt_update_stok->close();
        } else {
            error_log("Failed to prepare stock update query in checkout_mysql.php: " . $conn->error);
        }
    }

    header("Location: confirmation.php");
    exit();
}

// Preserve POST data untuk form agar tidak hilang jika ada navigasi mundur atau refresh
$preserved_data = [
    'event_id_from_db' => $event_db_id,
    'event' => $event_name_for_display,
    'ticketType' => $ticketType,
    'jumlah' => $quantity
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Scientis Fest</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #F3F4F6;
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
        .bg-accent-yellow {
            background-color: #F59E0B;
        }
        .hover\:bg-accent-yellow-light:hover {
            background-color: #FBBF24;
        }
        .bg-danger-red {
            background-color: #E20404;
        }
        .hover\:bg-danger-red-dark:hover {
            background-color: #C70000;
        }
        .bg-white {
            background-color: #FFFFFF;
        }
        .shadow-lg {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .rounded-lg {
            border-radius: 0.5rem;
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        /* Custom CSS untuk checkout */
        .checkout-card {
            background: #FFFFFF;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .checkout-card h2 {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 1rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 0.75rem;
        }
        .checkout-card h3 {
            font-size: 1.25rem;
            font-weight: bold;
            color: #555;
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
        }
        .radio-option {
            border: 1px solid #e0e0e0;
            padding: 16px;
            margin-bottom: 12px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .radio-option:hover {
            border-color: #0A1128;
            background-color: #E0F2F7;
        }
        .radio-option.selected {
            border-color: #0A1128;
            background-color: #D1ECF1;
            box-shadow: 0 2px 8px rgba(0, 31, 84, 0.1);
        }
        .radio-option input[type="radio"] {
            margin-right: 12px;
            transform: scale(1.2);
        }
        .payment-logo {
            height: 36px;
            object-fit: contain;
            margin-left: 15px;
        }
        .submit-btn {
            width: 100%;
            padding: 14px;
            background: #0A1128;
            color: white;
            font-weight: bold;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 1.125rem;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .submit-btn:not(:disabled):hover {
            background: #001F54;
            transform: translateY(-2px);
        }
        .disabled-btn {
            background: #D1D5DB;
            cursor: not-allowed;
        }
        .sticky-summary {
            position: sticky;
            top: 20px;
            align-self: flex-start;
        }
        @media (max-width: 768px) {
            .flex-col-mobile {
                flex-direction: column;
            }
            .sticky-summary {
                position: static; /* Non-sticky on mobile */
            }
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
            .flex-col.md\:flex-row.gap-8 {
                flex-direction: column;
            }
            .w-full.md\:w-2\/3, .w-full.md\:w-1\/3 {
                width: 100%;
            }
        }
        @media (max-width: 480px) {
            .checkout-card {
                padding: 15px;
            }
            .checkout-card h2 {
                font-size: 1.2rem;
            }
            .checkout-card h3 {
                font-size: 1.1rem;
            }
            .radio-option {
                padding: 12px;
            }
            .submit-btn {
                font-size: 1rem;
                padding: 10px;
            }
            .payment-logo {
                height: 30px;
            }
        }
    </style>
</head>
<body>

    <header class="bg-primary-dark text-white p-4 shadow-lg">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <a href="index.php" class="text-2xl font-bold hover:text-primary-light transition-colors">
                    Scientis Fest
                </a>
            </div>

            <div class="flex-1 max-w-md mx-4">
                <form action="search.php" method="GET" class="relative">
                    <input
                        type="text"
                        name="q"
                        placeholder="Cari artis atau acara..."
                        value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>"
                        class="w-full px-4 py-2 rounded-lg text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary-light"
                    >
                    <button
                        type="submit"
                        class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-600 hover:text-primary-dark"
                    >
                        Search
                    </button>
                </form>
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
                               class="bg-accent-yellow hover:bg-accent-yellow-light text-gray-800 px-4 py-2 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105">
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

                        <a href="logout.php" class="bg-danger-red hover:bg-danger-red-dark px-4 py-2 rounded-lg transition-colors">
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

    <div class="container mx-auto px-4 py-8">
        <h1 class="text-4xl font-bold text-gray-800 mb-8 text-center">
            Checkout Pesanan Anda
        </h1>

        <form method="POST" action="checkout_mysql.php" class="flex flex-col md:flex-row gap-8">
            <?php foreach ($preserved_data as $key => $value): ?>
                <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($value) ?>">
            <?php endforeach; ?>

            <div class="flex-2 w-full md:w-2/3">
                <div class="checkout-card">
                    <h2>Ringkasan Pesanan</h2>
                    <div class="space-y-3 text-lg text-gray-700">
                        <p>Event: <strong class="text-primary-dark"><?= htmlspecialchars($event_name_for_display) ?></strong></p>
                        <p>Jenis Tiket: <span class="font-semibold"><?= htmlspecialchars($ticketType) ?></span></p>
                        <p>Jumlah: <span class="font-semibold"><?= htmlspecialchars($quantity) ?></span></p>
                        <p>Harga per Tiket: <span class="font-semibold text-green-600">Rp <?= number_format($harga_per_tiket, 0, ',', '.') ?></span></p>
                        <p class="text-2xl font-bold text-primary-dark mt-4">Total Harga: Rp <?= number_format($totalAmount, 0, ',', '.') ?></p>
                    </div>
                </div>

                <div class="checkout-card">
                    <h2>Pilih Metode Pembayaran</h2>

                    <h3>Pembayaran QRIS</h3>
                    <label class="radio-option">
                        <div class="flex items-center">
                            <input type="radio" name="metode_pembayaran" value="QRIS" required class="form-radio text-primary-dark">
                            <strong class="text-gray-800 text-lg ml-2">QRIS</strong>
                        </div>
                        <img src="assets/images/qris.jpg" alt="QRIS" class="payment-logo">
                    </label>

                    <h3>Virtual Account</h3>
                    <label class="radio-option">
                        <div class="flex items-center">
                            <input type="radio" name="metode_pembayaran" value="BCA" class="form-radio text-primary-dark">
                            <strong class="text-gray-800 text-lg ml-2">BCA Virtual Account</strong>
                        </div>
                        <img src="assets/images/bca.png" alt="BCA" class="payment-logo">
                    </label>

                    <label class="radio-option">
                        <div class="flex items-center">
                            <input type="radio" name="metode_pembayaran" value="BRI" class="form-radio text-primary-dark">
                            <strong class="text-gray-800 text-lg ml-2">BRI Virtual Account</strong>
                        </div>
                        <img src="assets/images/bri.png" alt="BRI" class="payment-logo">
                    </label>

                    <label class="radio-option">
                        <div class="flex items-center">
                            <input type="radio" name="metode_pembayaran" value="BNI" class="form-radio text-primary-dark">
                            <strong class="text-gray-800 text-lg ml-2">BNI Virtual Account</strong>
                        </div>
                        <img src="assets/images/bni.png" alt="BNI" class="payment-logo">
                    </label>
                </div>
            </div>

            <div class="flex-1 w-full md:w-1/3">
                <div class="checkout-card sticky-summary">
                    <h3 class="text-center mb-4">Total Pembayaran</h3>
                    <p class="text-4xl font-extrabold text-primary-dark mb-6 text-center">
                        Rp <?= number_format($totalAmount, 0, ',', '.') ?>
                    </p>
                    <button id="submitBtn" type="submit" disabled class="submit-btn disabled-btn">
                        Lanjutkan ke Pembayaran
                    </button>
                    <p class="mt-4 text-sm text-gray-500 text-center">
                        Dengan melanjutkan, Anda menyetujui syarat dan ketentuan yang berlaku
                    </p>
                </div>
            </div>
        </form>
    </div>

    <footer class="bg-gray-800 text-white py-12 mt-8">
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
        function enablePayment() {
            const radios = document.querySelectorAll('input[name="metode_pembayaran"]');
            const btn = document.getElementById('submitBtn');
            const radioOptions = document.querySelectorAll('.radio-option');

            radios.forEach((r, index) => {
                r.addEventListener('change', () => {
                    btn.disabled = false;
                    btn.classList.remove('disabled-btn');
                    btn.classList.add('submit-btn');

                    // Update selected styling
                    radioOptions.forEach(opt => opt.classList.remove('selected'));
                    radioOptions[index].classList.add('selected');
                });
            });

            // Make entire radio option clickable
            radioOptions.forEach((option, index) => {
                option.addEventListener('click', () => {
                    radios[index].checked = true;
                    radios[index].dispatchEvent(new Event('change'));
                });
            });
        }
        window.onload = enablePayment;

        // Script untuk animasi scroll dan card hover (dari index.php)
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.checkout-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(card);
        });
    </script>   
</body>
</html>