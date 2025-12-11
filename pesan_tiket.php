<?php
session_start();
include 'koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    // Simpan URL saat ini di sesi sebelum mengarahkan ke login
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit();
}

$event = null;

// Ambil ID event dari URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $event_id = $_GET['id'];

    // Ambil detail event dari database
    $query_event = "SELECT * FROM artis WHERE id = ?";
    if ($stmt = $conn->prepare($query_event)) {
        $stmt->bind_param("i", $event_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $event = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

// Jika event tidak ditemukan, arahkan kembali atau tampilkan error
if (!$event) {
    echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>Event Tidak Ditemukan</title><script src='https://cdn.tailwindcss.com'></script></head><body class='bg-gray-100 flex items-center justify-center min-h-screen'><div class='bg-white p-8 rounded-lg shadow-md text-center'><h1 class='text-3xl font-bold mb-4'>Event Tidak Ditemukan</h1><p class='text-gray-600 mb-6'>Maaf, event yang Anda coba pesan tidak ditemukan.</p><a href='index.php' class='bg-primary-dark text-white px-6 py-2 rounded-lg hover:bg-primary-light'>Kembali ke Beranda</a></div></body></html>";
    exit();
}

// Path gambar yang benar (cek keberadaan file)
$foto_path = 'assets/images/placeholder.jpg'; // Default fallback image
if (!empty($event['foto'])) {
    // Asumsi event['foto'] menyimpan path relatif seperti 'assets/images/jkt48.jpg'
    if (file_exists($event['foto'])) { // Cek di root
        $foto_path = $event['foto'];
    } elseif (file_exists('assets/images/' . basename($event['foto']))) { // Cek di assets/images (jika hanya nama file disimpan)
        $foto_path = 'assets/images/' . basename($event['foto']);
    } elseif (file_exists('../' . $event['foto'])) { // Cek di parent directory assets/images (misal jika dari admin/kelola_artis.php)
        $foto_path = '../' . $event['foto'];
    }
}
// Pastikan path benar-benar ada sebelum ditampilkan
if (!file_exists($foto_path)) {
    $foto_path = 'assets/images/placeholder.jpg'; // Pastikan Anda memiliki gambar placeholder ini
}

// Inisialisasi harga default
$harga_reguler = $event['harga_tiket'];
$harga_vip = $harga_reguler * 2;
$harga_vvip = $harga_reguler * 4;

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Tiket - <?= htmlspecialchars($event['nama_artis']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <style>
        .hero-bg {
            background: linear-gradient(135deg, #0A1128 0%, #001F54 100%);
        }
        .card { background: #FFFFFF; border-radius: 12px; padding: 20px; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group select, .form-group input[type="number"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: linear-gradient(135deg, #0A1128, #001F54);
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 25px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(10, 17, 40, 0.3);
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
            .main-content-wrapper {
                flex-direction: column; /* Stack event detail and form on mobile */
            }
            .w-full.md\:w-1\/2 {
                width: 100%; /* Full width on mobile */
            }
        }
        @media (max-width: 480px) {
            .card {
                padding: 15px;
            }
            .card h2 {
                font-size: 1.8rem;
            }
            .btn {
                padding: 10px 20px;
                font-size: 0.9rem;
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
            <nav class="flex items-center space-x-4 nav-right">
                <a href="index.php" class="hover:text-primary-light transition-colors">Beranda</a>
                <a href="semua_event.php" class="hover:text-primary-light transition-colors">Semua Acara</a>
                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                    <div class="flex items-center space-x-3">
                        <span class="text-primary-light"> Halo, <?= htmlspecialchars($_SESSION['name']) ?></span>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <a href="admin/admin_panel.php" class="bg-yellow-500 hover:bg-yellow-400 text-gray-800 px-4 py-2 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105">
                                 Panel Admin
                            </a>
                        <?php endif; ?>
                        <a href="profile.php" class="hover:text-primary-light transition-colors"> Profil</a>
                        <a href="riwayat_pemesanan.php" class="hover:text-primary-light transition-colors"> Riwayat</a>
                        <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded-lg transition-colors"> Keluar</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="hover:text-primary-light transition-colors"> Masuk</a>
                    <a href="register.php" class="bg-white text-primary-dark px-4 py-2 rounded-lg hover:bg-gray-100 transition-colors"> Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container mx-auto px-4 py-8">
        <div class="flex flex-wrap -mx-4 main-content-wrapper">
            <div class="w-full md:w-1/2 px-4 mb-8">
                <div class="card">
                    <img src="<?= htmlspecialchars($foto_path) ?>" alt="<?= htmlspecialchars($event['nama_artis']) ?>" class="w-full h-56 object-cover rounded-t-lg mb-4">
                    <h2 class="text-2xl font-bold mb-2"><?= htmlspecialchars($event['nama_artis']) ?></h2>
                    <p class="text-gray-600 mb-2"> <?= htmlspecialchars($event['lokasi']) ?></p>
                    <p class="text-gray-600 mb-4">
                        <?php
                        try {
                            $tanggal = new DateTime($event['tanggal_konser']);
                            echo $tanggal->format('d F Y, H:i') . ' WIB'; // Sesuaikan zona waktu
                        } catch (Exception $e) {
                            echo 'Tanggal tidak valid';
                        }
                        ?>
                    </p>
                    <p class="text-gray-700 mb-4"><?= nl2br(htmlspecialchars($event['deskripsi'])) ?></p>
                    <p class="text-lg font-bold text-primary-dark mb-4">Stok Tersedia: <?= htmlspecialchars($event['stok_tiket']) ?> Tiket</p>
                </div>
            </div>

            <div class="w-full md:w-1/2 px-4 mb-8">
                <div class="card">
                    <h2 class="text-2xl font-bold mb-4">Form Pemesanan Tiket</h2>
                    <form action="checkout_mysql.php" method="post">
                        <input type="hidden" name="event_id_from_db" value="<?= htmlspecialchars($event['id']) ?>">
                        <input type="hidden" name="event" value="<?= htmlspecialchars($event['nama_artis']) ?>">

                        <div class="form-group mb-4">
                            <label for="ticketType">Pilih Jenis Tiket</label>
                            <select name="ticketType" id="ticketType" onchange="updateTotalPrice()" required>
                                <option value="Reguler" data-price="<?= $harga_reguler ?>">Reguler - Rp<?= number_format($harga_reguler, 0, ',', '.') ?></option>
                                <option value="VIP" data-price="<?= $harga_vip ?>">VIP - Rp<?= number_format($harga_vip, 0, ',', '.') ?></option>
                                <option value="VVIP" data-price="<?= $harga_vvip ?>">VVIP - Rp<?= number_format($harga_vvip, 0, ',', '.') ?></option>
                            </select>
                        </div>

                        <div class="form-group mb-4">
                            <label for="jumlah">Jumlah Tiket</label>
                            <input type="number" name="jumlah" id="jumlah" min="1" max="<?= htmlspecialchars($event['stok_tiket']) ?>" value="1" onchange="updateTotalPrice()" required>
                            <?php if ($event['stok_tiket'] <= 5 && $event['stok_tiket'] > 0): ?>
                                <p class="text-sm text-red-500 mt-1">Stok tiket tersisa sedikit! Hanya <?= htmlspecialchars($event['stok_tiket']) ?> tiket.</p>
                            <?php elseif ($event['stok_tiket'] == 0): ?>
                                <p class="text-sm text-red-500 mt-1">Stok tiket habis!</p>
                            <?php endif; ?>
                        </div>

                        <div class="mb-6 text-xl font-bold text-primary-dark">
                            Total Harga: <span id="totalPrice">Rp<?= number_format($harga_reguler, 0, ',', '.') ?></span>
                        </div>

                        <button type="submit" class="btn w-full" <?= ($event['stok_tiket'] == 0) ? 'disabled' : '' ?>>
                            Lanjutkan ke Pembayaran
                        </button>
                        <?php if ($event['stok_tiket'] == 0): ?>
                            <p class="text-center text-red-500 mt-3">Tidak dapat memesan, stok habis.</p>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-12">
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
                        <li><a href="about.php" class="text-gray-400 hover:text-white transition-colors">Tentang kami</a></li>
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
        function updateTotalPrice() {
            const ticketTypeSelect = document.getElementById('ticketType');
            const quantityInput = document.getElementById('jumlah');
            const totalPriceSpan = document.getElementById('totalPrice');

            const selectedOption = ticketTypeSelect.options[ticketTypeSelect.selectedIndex];
            const pricePerTicket = parseFloat(selectedOption.getAttribute('data-price'));
            const quantity = parseInt(quantityInput.value);

            if (!isNaN(pricePerTicket) && !isNaN(quantity) && quantity > 0) {
                const total = pricePerTicket * quantity;
                totalPriceSpan.textContent = 'Rp' + total.toLocaleString('id-ID');
            } else {
                totalPriceSpan.textContent = 'Rp0';
            }
        }

        // Panggil saat halaman dimuat untuk inisialisasi total harga
        document.addEventListener('DOMContentLoaded', updateTotalPrice);
    </script>
</body>
</html>