<?php
session_start();
include 'koneksi.php';

// Pastikan ada ID yang dikirim melalui URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $event_id = $_GET['id'];

    // Ambil data artis dari database berdasarkan ID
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

// Jika event tidak ditemukan atau ID tidak valid, arahkan ke halaman utama atau tampilkan pesan error
if (!$event) {
    echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>Event Tidak Ditemukan</title><script src='https://cdn.tailwindcss.com'></script></head><body class='bg-gray-100 flex items-center justify-center min-h-screen'><div class='bg-white p-8 rounded-lg shadow-md text-center'><h1 class='text-3xl font-bold mb-4'>Event Tidak Ditemukan</h1><p class='text-gray-600 mb-6'>Maaf, detail event yang Anda cari tidak ada atau ID tidak valid.</p><a href='index.php' class='bg-primary-dark text-white px-6 py-2 rounded-lg hover:bg-primary-light'>Kembali ke Beranda</a></div></body></html>";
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
    $foto_path = 'assets/images/placeholder.jpg';
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Konser - <?= htmlspecialchars($event['nama_artis']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .hero-bg {
            background: linear-gradient(135deg, #0A1128 0%, #001F54 100%);
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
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
            .max-w-4xl.mx-auto.bg-white.rounded-lg.shadow-md.overflow-hidden {
                margin: 20px 15px; /* Adjust margin for mobile */
            }
            .w-full.h-80.object-cover {
                height: 200px; /* Smaller image height on mobile */
            }
            .p-6 {
                padding: 1.5rem;
            }
            h1.text-3xl {
                font-size: 2rem;
            }
            .text-xl.font-bold.mb-6 {
                font-size: 1.5rem;
            }
            .px-6.py-3 {
                padding: 0.8rem 1.5rem;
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
            h1.text-3xl {
                font-size: 1.8rem;
            }
            .text-xl.font-bold.mb-6 {
                font-size: 1.2rem;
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

    <main class="p-6 bg-gray-100 min-h-screen">
        <div class="max-w-4xl mx-auto bg-white rounded-lg shadow-md overflow-hidden">
            <img src="<?= htmlspecialchars($foto_path) ?>" alt="<?= htmlspecialchars($event['nama_artis']) ?>" class="w-full h-80 object-cover">
            <div class="p-6">
                <h1 class="text-3xl font-bold mb-2"><?= htmlspecialchars($event['nama_artis']) ?></h1>
                <p class="text-gray-600 mb-2">Venue: <?= htmlspecialchars($event['lokasi']) ?></p>
                <p class="text-gray-600 mb-4">
                    Tanggal:
                    <?php
                    try {
                        $tanggal = new DateTime($event['tanggal_konser']);
                        echo $tanggal->format('d F Y, H:i') . ' WIB'; // Sesuaikan zona waktu
                    } catch (Exception $e) {
                        echo 'Tanggal tidak valid';
                    }
                    ?>
                </p>
                <p class="mb-4 text-gray-700"><?= nl2br(htmlspecialchars($event['deskripsi'])) ?></p>

                <div class="flex items-center text-primary-dark font-semibold mb-6 text-xl">
                    Harga Tiket Mulai Dari: Rp <?= number_format($event['harga_tiket'], 0, ',', '.') ?>
                </div>
                <div class="flex items-center text-gray-700 mb-6 text-lg">
                    Stok Tiket Tersedia: <strong class="text-primary-dark ml-2"><?= htmlspecialchars($event['stok_tiket']) ?></strong>
                </div>

                <form action="pesan_tiket.php" method="get">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($event['id']) ?>">
                    <?php
                    $is_event_upcoming = false;
                    try {
                        $event_date_obj = new DateTime($event['tanggal_konser']);
                        $now = new DateTime();
                        if ($event_date_obj > $now) {
                            $is_event_upcoming = true;
                        }
                    } catch (Exception $e) {
                        // Ignore if date is invalid, will not be considered upcoming
                    }

                    if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] && $is_event_upcoming): ?>
                        <button type="submit" class="bg-primary-dark text-white px-6 py-3 rounded-lg hover:bg-primary-light font-semibold transition-colors">
                             Pesan Tiket Sekarang
                        </button>
                    <?php elseif (!isset($_SESSION['loggedin']) && $is_event_upcoming): ?>
                        <a href="login.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 font-semibold transition-colors">
                             Login untuk Memesan Tiket
                        </a>
                    <?php else: ?>
                         <button type="button" class="bg-gray-400 text-white px-6 py-3 rounded-lg cursor-not-allowed font-semibold">
                             Acara Selesai
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4"> Scientis Fest</h3>
                    <p class="text-gray-400">
                        Platform terpercaya untuk pengalaman konser terbaik di Indonesia.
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
</body>
</html>