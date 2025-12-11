<?php
session_start();
include 'koneksi.php'; // Sesuaikan jalur koneksi jika index.php berada di root

// Ambil data artis populer berdasarkan jumlah checkout terbanyak
// Menggunakan LEFT JOIN agar artis yang belum memiliki pemesanan tetap muncul
// Menggunakan SUM(p.jumlah_tiket) untuk menghitung total tiket terjual
// Menggunakan GROUP BY a.id untuk mengelompokkan hasil per artis
// Mengurutkan berdasarkan total_tickets_sold DESC untuk top 3
$query_popular_artists = "SELECT 
                            a.*, 
                            SUM(CASE WHEN p.status = 'confirmed' THEN p.jumlah_tiket ELSE 0 END) AS total_tickets_sold 
                          FROM 
                            artis a
                          LEFT JOIN 
                            pemesanan p ON a.id = p.artis_id
                          GROUP BY 
                            a.id
                          ORDER BY 
                            total_tickets_sold DESC, a.popularity_score DESC, a.nama_artis ASC
                          LIMIT 3"; // Mengambil top 3 artis berdasarkan jumlah checkout terbanyak
$result_popular_artists = $conn->query($query_popular_artists);

$popular_artists = [];
if ($result_popular_artists && $result_popular_artists->num_rows > 0) {
    while ($row = $result_popular_artists->fetch_assoc()) {
        $popular_artists[] = $row;
    }
}

$homepage_message = null;
if (!$result_popular_artists && !empty($conn->error)) {
    $homepage_message = "Error fetching artists: " . $conn->error;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scientis Fest</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <style>
        /* Mobile-first responsive design */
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

        .admin-badge {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #333;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .no-image {
            background: linear-gradient(135deg, #0A1128, #001F54);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            text-align: center;
            padding: 1rem;
        }

        /* Hero section responsive */
        #hero-section {
            background-image: url('assets/images/konser.jpeg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            min-height: 70vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.7);
        }

        /* Mobile hero adjustments */
        @media (max-width: 768px) {
            #hero-section {
                min-height: 60vh;
                padding: 2rem 1rem;
            }

            .no-image {
                font-size: 1.5rem;
            }
        }

        #hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1;
        }

        #hero-section > .container {
            z-index: 2;
            position: relative;
        }

        /* Mobile navigation */
        .mobile-menu {
            display: none;
        }

        .mobile-menu.active {
            display: block;
        }

        /* Responsive text sizes */
        @media (max-width: 640px) {
            .hero-title {
                font-size: 2.5rem !important;
                line-height: 1.2;
            }

            .hero-subtitle {
                font-size: 1.1rem !important;
            }

            .section-title {
                font-size: 2.5rem !important;
            }
        }

        /* Mobile button adjustments */
        @media (max-width: 480px) {
            .mobile-button-stack {
                flex-direction: column;
                gap: 0.75rem;
            }

            .mobile-button-stack > * {
                width: 100%;
                text-align: center;
            }
        }

        /* Color variables */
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

        /* Hamburger menu styles */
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

        /* Card responsive adjustments */
        @media (max-width: 640px) {
            .event-card {
                margin-bottom: 1rem;
            }

            .event-card .card-content {
                padding: 1rem;
            }

            .event-card h3 {
                font-size: 1.25rem;
            }

            .event-card .button-group {
                flex-direction: column;
                gap: 0.5rem;
            }

            .event-card .button-group > * {
                width: 100%;
            }
        }
        .rank-badge {
            position: absolute;
            top: 0;
            right: 0;
            background-color: #F59E0B; /* Yellow accent */
            color: #0A1128; /* Dark blue text */
            padding: 0.5rem 1rem;
            border-bottom-left-radius: 12px;
            font-weight: bold;
            font-size: 1.125rem;
            z-index: 10;
        }
    </style>
</head>
<body class="bg-gray-100">
    <header class="bg-primary-dark text-white shadow-lg relative">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <a href="index.php" class="text-xl md:text-2xl font-bold hover:text-primary-light transition-colors">
                        Scientis Fest
                    </a>
                </div>

                <div class="hidden md:flex flex-1 max-w-md mx-4">
                    <form action="search.php" method="GET" class="relative w-full">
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

                <nav class="hidden md:flex items-center space-x-4 desktop-nav">
                    <a href="index.php" class="hover:text-primary-light transition-colors">Beranda</a>
                    <a href="semua_event.php" class="hover:text-primary-light transition-colors">Semua Acara</a>

                    <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <a href="admin/admin_panel.php"
                               class="bg-accent-yellow hover:bg-accent-yellow-light text-gray-800 px-3 py-2 rounded-lg font-semibold transition-all duration-300 text-sm">
                                Panel Admin
                            </a>
                        <?php else: ?>
                            <a href="riwayat_pemesanan.php" class="hover:text-primary-light transition-colors">Riwayat</a>
                        <?php endif; ?>
                        <span class="text-primary-light text-sm">
                            Halo, <?= htmlspecialchars($_SESSION['name']) ?>
                        </span>
                            <a href="profile.php" class="hover:text-primary-light transition-colors">Profil</a>
                        <a href="logout.php" class="bg-danger-red hover:bg-danger-red-dark px-4 py-2 rounded-lg transition-colors">
                            Keluar
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="hover:text-primary-light transition-colors">Masuk</a>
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

            <div class="md:hidden mt-4" id="mobileSearchBar">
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
                        aria-label="Cari"
                    >
                        Search
                    </button>
                </form>
            </div>
        </div>

        <nav class="mobile-nav" id="mobileNav">
            <a href="index.php" class="hover:text-primary-light transition-colors block py-2">Beranda</a>
            <a href="semua_event.php" class="hover:text-primary-light transition-colors block py-2">Semua Acara</a>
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

    <section id="hero-section" class="text-center relative overflow-hidden">
        <div class="container mx-auto px-4 relative z-10 py-16 sm:py-20 lg:py-24">
            <h1 class="hero-title text-3xl sm:text-4xl lg:text-5xl font-bold mb-4 lg:mb-6">
                Temukan Konser Impianmu
            </h1>
            <p class="hero-subtitle text-lg sm:text-xl mb-6 lg:mb-8 opacity-90 max-w-2xl mx-auto">
                Platform terpercaya untuk mencari dan memesan tiket konser artis favorit Anda
            </p>

            <div class="flex flex-col sm:flex-row justify-center items-center space-y-4 sm:space-y-0 sm:space-x-4 mobile-button-stack">
                <a href="#popular-artists" class="bg-white text-primary-dark px-6 sm:px-8 py-3 rounded-full font-semibold hover:bg-gray-100 transition-all transform hover:scale-105">
                    Lihat Artis Populer
                </a>
                <?php if (!isset($_SESSION['loggedin'])): ?>
                    <a href="register.php" class="glass-effect text-white px-6 sm:px-8 py-3 rounded-full font-semibold hover:bg-white hover:bg-opacity-20 transition-all">
                        Bergabung Sekarang
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section id="popular-artists" class="py-12 lg:py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-8 lg:mb-12">
                <h2 class="section-title text-3xl sm:text-4xl font-bold text-gray-800 mb-4">
                    Artis Populer
                </h2>
                <p class="text-lg sm:text-xl text-gray-600 max-w-2xl mx-auto">
                    Lihat artis-artis top yang paling banyak di-checkout tiketnya!
                </p>
            </div>

            <?php if (!empty($homepage_message)): // Tampilkan pesan error koneksi database jika ada ?>
                <div class="text-center py-12 lg:py-16">
                    <p class="text-xl lg:text-2xl font-bold text-red-600 mb-4">Terjadi Kesalahan!</p>
                    <p class="text-red-500 mb-6 lg:mb-8"><?= $homepage_message ?></p>
                </div>
            <?php elseif (empty($popular_artists)): ?>
                <div class="text-center py-12 lg:py-16">
                    <div class="text-4xl lg:text-6xl mb-4"></div>
                    <h3 class="text-xl lg:text-2xl font-bold text-gray-600 mb-4">Belum Ada Artis Populer</h3>
                    <p class="text-gray-500 mb-6 lg:mb-8">Saat ini belum ada data artis populer berdasarkan checkout tiket.</p>
                    <?php if (isset($_SESSION['loggedin']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="admin/kelola_artis.php"
                           class="bg-primary-dark hover:bg-primary-light text-white px-6 lg:px-8 py-3 rounded-full font-semibold transition-all transform hover:scale-105">
                            Tambah Artis
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 lg:gap-8">
                    <?php
                    $rank = 0;
                    foreach ($popular_artists as $event):
                        $rank++;
                    ?>
                        <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover event-card relative">
                            <?php if ($rank <= 3): // Tampilkan badge hanya untuk top 3 ?>
                                <div class="rank-badge">
                                    Top <?= $rank ?>
                                </div>
                            <?php endif; ?>
                            <div class="relative">
                                <?php
                                $foto_path_display = 'assets/images/placeholder.jpg';
                                if (!empty($event['foto'])) {
                                    if (file_exists($event['foto'])) {
                                        $foto_path_display = $event['foto'];
                                    } elseif (file_exists('assets/images/' . basename($event['foto']))) {
                                        $foto_path_display = 'assets/images/' . basename($event['foto']);
                                    } elseif (file_exists('../' . $event['foto'])) {
                                        $foto_path_display = '../' . $event['foto'];
                                    }
                                }
                                if (!file_exists($foto_path_display)) {
                                    $foto_path_display = 'assets/images/placeholder.jpg';
                                }
                                ?>
                                <img src="<?= htmlspecialchars($foto_path_display) ?>"
                                     alt="<?= htmlspecialchars($event['nama_artis']) ?>"
                                     class="w-full h-40 sm:h-48 object-cover">

                                <div class="absolute top-4 left-4">
                                    <span class="bg-primary-dark text-white px-2 sm:px-3 py-1 rounded-full text-xs sm:text-sm font-semibold">
                                        <?= htmlspecialchars($event['genre'] ?? 'Musik') ?>
                                    </span>
                                </div>
                            </div>

                            <div class="card-content p-4 lg:p-6">
                                <h3 class="text-lg sm:text-xl font-bold text-gray-800 mb-2">
                                    <?= htmlspecialchars($event['nama_artis']) ?>
                                </h3>

                                <p class="text-gray-600 mb-4 text-sm sm:text-base line-clamp-3">
                                    <?= htmlspecialchars($event['deskripsi'] ?? 'Konser Spektakuler') ?>
                                </p>

                                <div class="space-y-2 mb-4 text-sm sm:text-base">
                                    <div class="flex items-center text-gray-600">
                                        <span class="mr-2"></span>
                                        <?php
                                        try {
                                            $tanggal = new DateTime($event['tanggal_konser']);
                                            echo $tanggal->format('d F Y, H:i') . ' WIB';
                                        } catch (Exception $e) {
                                            echo 'Tanggal tidak valid';
                                        }
                                        ?>
                                    </div>

                                    <div class="flex items-center text-gray-600">
                                        <span class="mr-2"></span> <?= htmlspecialchars($event['lokasi'] ?: 'Lokasi Belum Ditentukan') ?>
                                    </div>

                                    <div class="flex items-center text-primary-dark font-semibold">
                                        <span class="mr-2"></span> Rp <?= number_format($event['harga_tiket'], 0, ',', '.') ?>
                                    </div>
                                    <?php if (isset($event['total_tickets_sold'])): // Tampilkan jumlah tiket terjual jika ada ?>
                                        <div class="flex items-center text-gray-600">
                                            <span class="mr-2"></span> Total Tiket Terjual: <span class="font-bold"><?= htmlspecialchars($event['total_tickets_sold']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="button-group flex space-x-2">
                                    <a href="detail_event.php?id=<?= $event['id'] ?>"
                                       class="flex-1 bg-primary-dark hover:bg-primary-light text-white text-center py-2 px-3 sm:px-4 rounded-lg transition-colors text-sm sm:text-base">
                                        Detail
                                    </a>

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
                                        <a href="pesan_tiket.php?id=<?= $event['id'] ?>"
                                           class="flex-1 bg-green-600 hover:bg-green-700 text-white text-center py-2 px-3 sm:px-4 rounded-lg transition-colors text-sm sm:text-base">
                                            Pesan
                                        </a>
                                    <?php elseif (!isset($_SESSION['loggedin']) && $is_event_upcoming): ?>
                                        <a href="login.php"
                                           class="flex-1 bg-gray-600 hover:bg-gray-700 text-white text-center py-2 px-3 sm:px-4 rounded-lg transition-colors text-sm sm:text-base">
                                            Login untuk Pesan
                                        </a>
                                    <?php else: ?>
                                        <a class="flex-1 bg-gray-400 text-white text-center py-2 px-3 sm:px-4 rounded-lg cursor-not-allowed">
                                            Acara Selesai
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <footer class="bg-primary-dark text-white py-8 lg:py-12">
        <div class="container mx-auto px-4 text-center">
            <div class="mb-6">
                <a href="index.php" class="text-2xl font-bold hover:text-primary-light transition-colors">Scientis Fest</a>
            </div>
            <nav class="flex flex-wrap justify-center gap-4 mb-6">
                <a href="index.php" class="hover:text-primary-light transition-colors text-sm sm:text-base">Beranda</a>
                <a href="semua_event.php" class="hover:text-primary-light transition-colors text-sm sm:text-base">Semua Acara</a>
                <a href="about.php" class="hover:text-primary-light transition-colors text-sm sm:text-base">Tentang kami</a>
            </nav>
            <div class="text-gray-400 text-sm">
                &copy; <?= date('Y') ?> Scientis Fest. Hak Cipta Dilindungi Undang-Undang.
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

        // Close mobile menu when a link is clicked (optional, but good for UX)
        document.querySelectorAll('#mobileNav a').forEach(item => {
            item.addEventListener('click', () => {
                const mobileNav = document.getElementById('mobileNav');
                const hamburger = document.querySelector('.hamburger');

                mobileNav.classList.remove('active');
                hamburger.classList.remove('active');
            });
        });

        // Optional: Close mobile menu if window is resized above mobile breakpoint
        window.addEventListener('resize', () => {
            const mobileNav = document.getElementById('mobileNav');
            const hamburger = document.querySelector('.hamburger');

            if (window.innerWidth > 768) { // Assuming 768px is your md breakpoint
                mobileNav.classList.remove('active');
                hamburger.classList.remove('active');
            }
        });

        // Smooth scrolling for anchor links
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

        // Animation on scroll for event cards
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

        document.querySelectorAll('.event-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(card);
        });
    </script>
</body>
</html>