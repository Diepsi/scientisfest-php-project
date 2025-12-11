<?php
session_start();
include 'koneksi.php';

// Cek apakah user adalah admin
$is_admin = (isset($_SESSION['loggedin']) && $_SESSION['role'] === 'admin');

$error_message = null; // Tambahkan variabel error message untuk debugging

// Query untuk mengambil data artis
// Jika user adalah admin, ambil semua artis.
// Jika bukan admin, hanya ambil artis yang tanggal konsernya belum lewat ATAU statusnya 'upcoming'.
if ($is_admin) {
    $query_artis = "SELECT * FROM artis ORDER BY tanggal_konser ASC";
} else {
    $query_artis = "SELECT * FROM artis WHERE tanggal_konser >= NOW() OR status_acara = 'upcoming' ORDER BY tanggal_konser ASC";
}

$result_artis = $conn->query($query_artis);

$artis_list = [];
if ($result_artis) { // Cek apakah query berhasil
    if ($result_artis->num_rows > 0) {
        while ($row = $result_artis->fetch_assoc()) {
            $artis_list[] = $row;
        }
    }
} else {
    $error_message = "Error fetching artists from database: " . $conn->error;
}


// Tambahkan definisi $default_artis di sini
// Ini adalah data fallback jika database kosong. Anda bisa mengisinya dengan data statis.
$default_artis = [];
/* Contoh data default (jika Anda memiliki data yang ingin ditampilkan saat DB kosong):
$default_artis = [
    [
        'id' => 1,
        'nama_artis' => 'Artis Default 1',
        'genre' => 'Pop',
        'deskripsi' => 'Deskripsi konser artis default 1.',
        'tanggal_konser' => '2025-07-15 19:00:00',
        'harga_tiket' => 150000,
        'lokasi' => 'Jakarta',
        'foto' => 'assets/images/sample-event.jpg',
        'status_acara' => 'upcoming'
    ],
    [
        'id' => 2,
        'nama_artis' => 'Artis Default 2',
        'genre' => 'Rock',
        'deskripsi' => 'Deskripsi konser artis default 2.',
        'tanggal_konser' => '2025-08-20 20:00:00',
        'harga_tiket' => 200000,
        'lokasi' => 'Bandung',
        'foto' => 'assets/images/sample-event.jpg',
        'status_acara' => 'upcoming'
    ]
];
*/

// Gabungkan data dari database dengan data default (jika database kosong)
if (empty($artis_list)) {
    if ($is_admin) {
        $events = $default_artis;
        // Sort default events by date descending if admin to match general display
        usort($events, function($a, $b) {
            return strtotime($b['tanggal_konser']) - strtotime($a['tanggal_konser']);
        });
    } else {
        // Jika bukan admin, saring hanya acara yang akan datang dari default data
        $events = array_values(array_filter($default_artis, function($event) {
            $eventDateTime = new DateTime($event['tanggal_konser']);
            $now = new DateTime();
            return ($eventDateTime >= $now || ($event['status_acara'] ?? '') == 'upcoming');
        }));
        usort($events, function($a, $b) {
            return strtotime($a['tanggal_konser']) - strtotime($b['tanggal_konser']);
        });
    }
} else {
    $events = $artis_list;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Acara - Scientis Fest</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <style>
        /* CSS yang sudah ada dari index.php */
        .hero-bg {
            background: linear-gradient(135deg, #0A1128 0%, #001F54 100%);
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-hover {
            transition: all 0.3s ease;
        }

        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .no-image {
            background: linear-gradient(135deg, #0A1128, #001F54);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            text-align: center; /* Added for better centering */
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

        /* Hamburger menu styles for consistency with index.php */
        .hamburger {
            display: none;
            flex-direction: column;
            cursor: pointer;
            padding: 4px;
            z-index: 30;
        }

        .hamburger span {
            width: 25px;
            height: 3px;
            background-color: white;
            margin: 3px 0;
            transition: 0.3s;
        }

        /* Hamburger animation for 'X' icon */
        .hamburger.active span:nth-child(1) {
            transform: translateY(8px) rotate(45deg);
        }
        .hamburger.active span:nth-child(2) {
            opacity: 0;
        }
        .hamburger.active span:nth-child(3) {
            transform: translateY(-8px) rotate(-45deg);
        }

        @media (max-width: 768px) {
            .hamburger {
                display: flex;
            }

            .desktop-nav {
                display: none;
            }

            .mobile-nav {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background-color: #0A1128;
                padding: 1rem;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                transform: translateY(-100%);
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
                z-index: 20;
            }

            .mobile-nav.active {
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
            }

            .mobile-nav a {
                display: block;
                padding: 0.75rem 0;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
                text-align: center;
            }

            .mobile-nav div.border-t {
                border-color: rgba(255, 255, 255, 0.2);
            }
        }

        @media (min-width: 1024px) {
            .mobile-nav {
                display: none;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <header class="bg-primary-dark text-white p-4 shadow-lg relative"> <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <a href="index.php" class="text-2xl font-bold hover:text-primary-light transition-colors">
                    Scientis Fest
                </a>
            </div>

            <div class="flex-1 max-w-md mx-4 hidden md:block"> <form action="search.php" method="GET" class="relative">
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
                        aria-label="Cari"
                    >
                        Search</button>
                </form>
            </div>

            <nav class="hidden md:flex items-center space-x-4 desktop-nav"> <a href="index.php" class="hover:text-primary-light transition-colors">Beranda</a>
                <a href="semua_event.php" class="hover:text-primary-light transition-colors font-bold">Semua Acara</a>
                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                    <div class="flex items-center space-x-3">
                        <span class="text-primary-light text-sm"> Halo, <?= htmlspecialchars($_SESSION['name']) ?>
                        </span>

                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <a href="admin/admin_panel.php"
                               class="bg-accent-yellow hover:bg-accent-yellow-light text-gray-800 px-3 py-2 rounded-lg font-semibold transition-all duration-300 text-sm"> Panel Admin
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

            <button class="hamburger md:hidden" onclick="toggleMobileMenu()" aria-label="Toggle navigation menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>

        <div class="md:hidden mt-4 px-4" id="mobileSearchBar"> <form action="search.php" method="GET" class="relative">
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
                    aria-label="Cari"
                >
                    Search
                </button>
            </form>
        </div>

        <nav class="mobile-nav" id="mobileNav">
            <a href="index.php" class="hover:text-primary-light transition-colors block py-2">Beranda</a>
            <a href="semua_event.php" class="hover:text-primary-light transition-colors block py-2">Semua Acara</a>
            <a href="about.php" class="hover:text-primary-light transition-colors block py-2">Tentang Kami</a>
            <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                <div class="border-t border-gray-600 pt-4 mt-4">
                    <div class="text-primary-light mb-3 font-medium text-center">
                        Halo, <?= htmlspecialchars($_SESSION['name']) ?>
                    </div>

                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="admin/admin_panel.php"
                           class="bg-accent-yellow hover:bg-accent-yellow-light text-gray-800 px-4 py-2 rounded-lg font-semibold transition-all duration-300 block text-center mb-3">
                            Panel Admin
                        </a>
                    <?php else: ?>
                        <a href="profile.php" class="hover:text-primary-light transition-colors block py-2">
                            Profil
                        </a>
                        <a href="riwayat_pemesanan.php" class="hover:text-primary-light transition-colors block py-2">
                            Riwayat
                        </a>
                    <?php endif; ?>

                    <a href="logout.php" class="bg-danger-red hover:bg-danger-red-dark px-4 py-2 rounded-lg transition-colors block text-center mt-3">
                        Keluar
                    </a>
                </div>
            <?php else: ?>
                <div class="border-t border-gray-600 pt-4 mt-4">
                    <a href="login.php" class="hover:text-primary-light transition-colors block py-2 text-center">Masuk</a>
                    <a href="register.php" class="bg-white text-primary-dark px-4 py-2 rounded-lg hover:bg-gray-100 transition-colors block text-center mt-3">
                        Daftar
                    </a>
                </div>
            <?php endif; ?>
        </nav>
    </header>

    <main class="py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-12">
                <h1 class="text-4xl font-bold text-gray-800 mb-4">
                    Semua Acara Konser
                </h1>
                <p class="text-xl text-gray-600">
                    Jelajahi daftar lengkap konser yang akan datang dan yang telah berlalu.
                </p>
            </div>

            <?php if (!empty($error_message)): // Tampilkan pesan error koneksi database jika ada ?>
                <div class="text-center py-12 lg:py-16">
                    <p class="text-xl lg:text-2xl font-bold text-red-600 mb-4">Terjadi Kesalahan!</p>
                    <p class="text-red-500 mb-6 lg:mb-8"><?= $error_message ?></p>
                </div>
            <?php elseif (empty($events)): ?>
                <div class="text-center py-16">
                    <div class="text-6xl mb-4"></div>
                    <h3 class="text-2xl font-bold text-gray-600 mb-4">Belum Ada Acara</h3>
                    <p class="text-gray-500 mb-8">Saat ini belum ada acara konser yang tersedia.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach ($events as $event): ?>
                        <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover">
                            <div class="relative">
                                <?php
                                // Path gambar yang benar (cek keberadaan file)
                                $foto_path_display = 'assets/images/placeholder.jpg'; // Default fallback image
                                if (!empty($event['foto'])) {
                                    // Asumsi event['foto'] menyimpan path relatif seperti 'assets/images/jkt48.jpg'
                                    if (file_exists($event['foto'])) { // Cek di root
                                        $foto_path_display = $event['foto'];
                                    } elseif (file_exists('assets/images/' . basename($event['foto']))) { // Cek di assets/images (jika hanya nama file disimpan)
                                        $foto_path_display = 'assets/images/' . basename($event['foto']);
                                    } elseif (file_exists('../' . $event['foto'])) { // Cek di parent directory assets/images (misal jika dari admin/kelola_artis.php)
                                        $foto_path_display = '../' . $event['foto'];
                                    }
                                }
                                // Pastikan path benar-benar ada sebelum ditampilkan
                                if (!file_exists($foto_path_display)) {
                                    $foto_path_display = 'assets/images/placeholder.jpg';
                                }
                                ?>
                                <img src="<?= htmlspecialchars($foto_path_display) ?>"
                                         alt="<?= htmlspecialchars($event['nama_artis']) ?>"
                                         class="w-full h-48 object-cover">

                                <div class="absolute top-4 left-4">
                                    <span class="bg-primary-dark text-white px-3 py-1 rounded-full text-sm font-semibold">
                                        <?= htmlspecialchars($event['genre'] ?? 'Music') ?>
                                    </span>
                                </div>
                                <div class="absolute top-4 right-4">
                                    <?php
                                    $current_date = new DateTime();
                                    $event_date_obj = null;
                                    try {
                                        $event_date_obj = new DateTime($event['tanggal_konser']);
                                    } catch (Exception $e) {
                                        // Tanggal tidak valid
                                    }

                                    if ($event_date_obj && $event_date_obj > $current_date) {
                                        echo '<span class="bg-green-500 text-white px-3 py-1 rounded-full text-xs font-semibold">Akan Datang</span>';
                                    } else {
                                        // Hanya admin yang bisa melihat badge "Selesai" jika Anda ingin
                                        if ($is_admin) {
                                            echo '<span class="bg-gray-500 text-white px-3 py-1 rounded-full text-xs font-semibold">Selesai</span>';
                                        }
                                    }
                                    ?>
                                </div>
                            </div>

                            <div class="p-6">
                                <h3 class="text-xl font-bold text-gray-800 mb-2">
                                    <?= htmlspecialchars($event['nama_artis']) ?>
                                </h3>

                                <p class="text-gray-600 mb-4">
                                    <?= htmlspecialchars($event['deskripsi'] ?? 'Konser Spektakuler') ?>
                                </p>

                                <div class="space-y-2 mb-4">
                                    <div class="flex items-center text-gray-600">
                                        <?php
                                        try {
                                            $tanggal = new DateTime($event['tanggal_konser']);
                                            echo $tanggal->format('d F Y, H:i') . ' WIB'; // Sesuaikan zona waktu
                                        } catch (Exception $e) {
                                            echo 'Tanggal tidak valid';
                                        }
                                        ?>
                                    </div>

                                    <div class="flex items-center text-gray-600">
                                        <?= htmlspecialchars($event['lokasi'] ?? 'Jakarta') ?>
                                    </div>

                                    <div class="flex items-center text-primary-dark font-semibold">
                                        Rp <?= number_format($event['harga_tiket'], 0, ',', '.') ?>
                                    </div>
                                </div>

                                <div class="flex space-x-2">
                                    <a href="detail_event.php?id=<?= $event['id'] ?>"
                                       class="flex-1 bg-primary-dark hover:bg-primary-light text-white text-center py-2 px-4 rounded-lg transition-colors">
                                        Detail
                                    </a>

                                    <?php
                                    $current_date_check = new DateTime();
                                    $event_date_obj_check = null;
                                    try {
                                        $event_date_obj_check = new DateTime($event['tanggal_konser']);
                                    } catch (Exception $e) {
                                        // Tanggal tidak valid
                                    }

                                    // Tombol "Pesan" hanya muncul jika acara akan datang DAN user login
                                    if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] && $event_date_obj_check && $event_date_obj_check > $current_date_check): ?>
                                        <a href="pesan_tiket.php?id=<?= $event['id'] ?>"
                                           class="flex-1 bg-green-600 hover:bg-green-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                                            Pesan
                                        </a>
                                    <?php elseif (!isset($_SESSION['loggedin']) && $event_date_obj_check && $event_date_obj_check > $current_date_check): // Jika tidak login tapi acara akan datang, tunjukkan login untuk pesan ?>
                                        <a href="login.php"
                                           class="flex-1 bg-gray-600 hover:bg-gray-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                                            Login untuk Pesan
                                        </a>
                                    <?php else: // Jika acara sudah lewat, tidak tampilkan tombol pesan ?>
                                        <?php if ($is_admin): // Admin masih bisa melihat tombol ini, mungkin untuk keperluan internal ?>
                                            <a class="flex-1 bg-gray-400 text-white text-center py-2 px-4 rounded-lg cursor-not-allowed">
                                                Selesai
                                            </a>
                                        <?php else: // Pengguna biasa tidak melihat tombol jika acara sudah lewat ?>
                                            <a class="flex-1 bg-gray-400 text-white text-center py-2 px-4 rounded-lg cursor-not-allowed">
                                                Selesai
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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
        function toggleMobileMenu() {
            const mobileNav = document.getElementById('mobileNav');
            const hamburger = document.querySelector('.hamburger');

            mobileNav.classList.toggle('active');
            hamburger.classList.toggle('active');
        }

        document.querySelectorAll('#mobileNav a').forEach(item => {
            item.addEventListener('click', () => {
                const mobileNav = document.getElementById('mobileNav');
                const hamburger = document.querySelector('.hamburger');
                mobileNav.classList.remove('active');
                hamburger.classList.remove('active');
            });
        });

        window.addEventListener('resize', () => {
            const mobileNav = document.getElementById('mobileNav');
            const hamburger = document.querySelector('.hamburger');
            if (window.innerWidth > 768) {
                mobileNav.classList.remove('active');
                hamburger.classList.remove('active');
            }
        });

        // Smooth scrolling for anchor links (if any were added in this file)
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Animation on scroll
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

        // Observe all cards
        document.querySelectorAll('.card-hover').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(card);
        });
    </script>
</body>
</html>