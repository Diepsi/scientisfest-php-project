<?php
session_start(); // Memulai sesi PHP.
include 'koneksi.php'; // Menggunakan file koneksi.php untuk akses database jika diperlukan (tidak langsung di sini, tapi untuk konsistensi)

// Ambil variabel sesi untuk nama pengguna dan peran, jika sudah login
$nama = $_SESSION['name'] ?? '';
$role = $_SESSION['role'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - Scientis Fest</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Warna-warna konsisten dengan file lain */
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

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f3f4f6; /* Warna latar belakang abu-abu muda */
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .navbar {
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        /* Responsive adjustments for navbar */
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
            .navbar .flex-1.max-w-md.mx-4 { /* Hide search bar on smaller screens */
                display: none;
            }
        }
        @media (min-width: 769px) {
            .mobile-nav, .hamburger, #mobileSearchBar {
                display: none !important;
                visibility: hidden !important;
                opacity: 0 !important;
            }
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: bold;
            color: #333;
        }
        .text-gradient {
            background: linear-gradient(to right, #0A1128, #001F54);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
    </style>
</head>
<body class="bg-gray-100">

    <header class="bg-primary-dark text-white p-4 shadow-lg relative">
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
                    <a href="about.php" class="hover:text-primary-light transition-colors font-bold">Tentang Kami</a>

                    <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                        <div class="flex items-center space-x-3">
                            <span class="text-primary-light text-sm">
                                Halo, <?= htmlspecialchars($_SESSION['name']) ?>
                            </span>

                            <a href="profile.php" class="hover:text-primary-light transition-colors text-sm">
                                Profil
                            </a>
                            <a href="riwayat_pemesanan.php" class="hover:text-primary-light transition-colors text-sm">
                                Riwayat
                            </a>

                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                <a href="admin/admin_panel.php"
                                   class="bg-accent-yellow hover:bg-accent-yellow-light text-gray-800 px-3 py-2 rounded-lg font-semibold transition-all duration-300 text-sm">
                                    Panel Admin
                                </a>
                            <?php endif; ?>

                            <a href="logout.php" class="bg-danger-red hover:bg-danger-red-dark px-3 py-2 rounded-lg transition-colors text-sm">
                                Keluar
                            </a>
                        </div>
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

            <div class="md:hidden mt-4 hidden" id="mobileSearchBar">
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

        <nav class="mobile-nav text-white md:hidden" id="mobileNav" style="display: none;">
            <a href="index.php" class="hover:text-primary-light transition-colors block py-2">Beranda</a>
            <a href="semua_event.php" class="hover:text-primary-light transition-colors block py-2">Semua Acara</a>
            <a href="about.php" class="hover:text-primary-light transition-colors block py-2 font-bold">Tentang Kami</a>

            <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                <div class="border-t border-gray-600 pt-4 mt-4">
                    <div class="text-white mb-3 font-medium text-center">
                        Halo, <?= htmlspecialchars($_SESSION['name']) ?>
                    </div>
                    
                    <a href="profile.php" class="hover:text-primary-light transition-colors block py-2">
                        Profil
                    </a>
                    <a href="riwayat_pemesanan.php" class="hover:text-primary-light transition-colors block py-2">
                        Riwayat
                    </a>

                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="admin/admin_panel.php"
                           class="bg-accent-yellow hover:bg-accent-yellow-light text-gray-800 px-4 py-2 rounded-lg font-semibold transition-all duration-300 block text-center mb-3">
                            Panel Admin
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

    <main class="flex-grow container mx-auto px-4 py-12">
        <div class="bg-white p-8 md:p-12 rounded-lg shadow-lg">
            <h1 class="section-title text-center mb-8">Tentang <span class="text-gradient">Scientis Fest</span></h1>
            
            <p class="text-lg text-gray-700 leading-relaxed mb-6">
                Selamat datang di <strong class="text-primary-dark">Scientis Fest</strong>, platform terdepan yang didedikasikan untuk menghadirkan pengalaman konser tak terlupakan bagi para pecinta musik di seluruh Indonesia. Kami percaya bahwa musik adalah bahasa universal yang mampu menyatukan hati, dan kami berkomitmen untuk membuat setiap akses ke konser impian Anda menjadi lebih mudah, aman, dan menyenangkan.
            </p>
            </p>

            <h2 class="text-2xl font-semibold text-primary-dark mb-4">Misi Kami</h2>
            <ul class="list-disc list-inside text-md text-gray-700 leading-relaxed mb-8">
                <li><strong class="text-primary-dark">Kemudahan Akses:</strong> Menyediakan platform yang intuitif dan mudah digunakan untuk mencari dan memesan tiket konser.</li>
                <li><strong class="text-primary-dark">Keamanan Transaksi:</strong> Menjamin keamanan setiap transaksi dengan sistem pembayaran terenkripsi dan perlindungan data pribadi.</li>
                <li><strong class="text-primary-dark">Pilihan Beragam:</strong> Menawarkan beragam pilihan konser dari berbagai genre dan artis, memenuhi selera musik yang bervariasi.</li>
                <li><strong class="text-primary-dark">Pengalaman Terbaik:</strong> Berkomitmen untuk memberikan pengalaman pelanggan yang superior dari awal hingga akhir, termasuk dukungan purna jual.</li>
            </ul>

            <h2 class="text-2xl font-semibold text-primary-dark mb-4">Nilai-Nilai Kami</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-blue-50 p-6 rounded-lg shadow-sm">
                    <h3 class="text-xl font-semibold text-primary-dark mb-2">Integritas</h3>
                    <p class="text-gray-700 text-sm">Kami beroperasi dengan transparansi, kejujuran, dan etika tertinggi dalam setiap aspek bisnis kami.</p>
                </div>
                <div class="bg-blue-50 p-6 rounded-lg shadow-sm">
                    <h3 class="text-xl font-semibold text-primary-dark mb-2">Inovasi</h3>
                    <p class="text-gray-700 text-sm">Kami terus berinovasi untuk meningkatkan pengalaman pengguna dan menghadirkan fitur-fitur terbaik.</p>
                </div>
                <div class="bg-blue-50 p-6 rounded-lg shadow-sm">
                    <h3 class="text-xl font-semibold text-primary-dark mb-2">Pelanggan Prioritas</h3>
                    <p class="text-gray-700 text-sm">Kepuasan pelanggan adalah inti dari semua yang kami lakukan. Kami mendengarkan dan beradaptasi.</p>
                </div>
            </div>

            <p class="text-lg text-gray-700 leading-relaxed text-center mt-8">
                Terima kasih telah menjadi bagian dari perjalanan musik kami. Bersama <strong class="text-primary-dark">Scientis Fest</strong>, mari ciptakan kenangan konser yang tak terlupakan!
            </p>
        </div>
    </main>

    <footer class="bg-primary-dark text-white py-8 lg:py-12 mt-auto">
        <div class="container mx-auto px-4 text-center">
            <div class="mb-6">
                <a href="index.php" class="text-2xl font-bold hover:text-primary-light transition-colors">Scientis Fest</a>
            </div>
            <nav class="flex flex-wrap justify-center gap-4 mb-6">
                <a href="index.php" class="hover:text-primary-light transition-colors text-sm sm:text-base">Beranda</a>
                <a href="semua_event.php" class="hover:text-primary-light transition-colors text-sm sm:text-base">Semua Acara</a>
                <a href="about.php" class="hover:text-primary-light transition-colors text-sm sm:text-base">Tentang Kami</a>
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
            const mobileSearchBar = document.getElementById('mobileSearchBar');

            mobileNav.classList.toggle('active');
            hamburger.classList.toggle('active');
            
            if (mobileNav.classList.contains('active')) {
                mobileSearchBar.classList.remove('hidden');
                mobileSearchBar.style.display = 'block'; // Pastikan display block saat aktif di mobile
            } else {
                mobileSearchBar.classList.add('hidden');
                mobileSearchBar.style.display = 'none'; // Pastikan display none saat tidak aktif di mobile
            }
            
            mobileNav.style.display = mobileNav.classList.contains('active') ? 'block' : 'none';
        }

        // Close mobile menu when a link is clicked (improves UX)
        document.querySelectorAll('#mobileNav a').forEach(item => {
            item.addEventListener('click', () => {
                const mobileNav = document.getElementById('mobileNav');
                const hamburger = document.querySelector('.hamburger');
                const mobileSearchBar = document.getElementById('mobileSearchBar');

                mobileNav.classList.remove('active');
                hamburger.classList.remove('active');
                
                if (window.innerWidth <= 768) {
                    mobileSearchBar.classList.add('hidden');
                    mobileSearchBar.style.display = 'none';
                    mobileNav.style.display = 'none';
                }
            });
        });

        // Close mobile menu if window is resized above mobile breakpoint (768px)
        window.addEventListener('resize', () => {
            const mobileNav = document.getElementById('mobileNav');
            const hamburger = document.querySelector('.hamburger');
            const mobileSearchBar = document.getElementById('mobileSearchBar');
            
            if (window.innerWidth > 768) {
                mobileNav.classList.remove('active');
                mobileNav.classList.add('hidden');
                mobileNav.style.display = 'none';
                
                hamburger.classList.remove('active');
                hamburger.classList.add('hidden');
                hamburger.style.display = 'none';
                
                mobileSearchBar.classList.add('hidden');
                mobileSearchBar.style.display = 'none';
            } else {
                hamburger.classList.remove('hidden');
                hamburger.style.display = 'flex';
            }
        });
    </script>
</body>
</html>