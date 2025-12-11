<?php session_start(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scientis Fest</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Base styles for consistent branding colors */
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

        /* Hamburger menu specific styles */
        .hamburger {
            display: none; /* Tersembunyi secara default di desktop */
            flex-direction: column;
            cursor: pointer;
            padding: 4px;
            z-index: 30; /* Pastikan berada di atas konten lain saat terlihat */
        }

        .hamburger span {
            width: 25px;
            height: 3px;
            background-color: white; /* Warna garis hamburger */
            margin: 3px 0;
            transition: 0.3s; /* Transisi halus untuk animasi */
        }

        /* Hamburger animation to transform into an 'X' icon */
        .hamburger.active span:nth-child(1) {
            transform: translateY(8px) rotate(45deg);
        }
        .hamburger.active span:nth-child(2) {
            opacity: 0; /* Sembunyikan garis tengah */
        }
        .hamburger.active span:nth-child(3) {
            transform: translateY(-8px) rotate(-45deg);
        }

        /* Mobile navigation container styles */
        /* Gaya di bawah ini hanya relevan saat di mobile dan 'active'. */
        .mobile-nav {
            position: absolute;
            top: 100%; /* Posisikan tepat di bawah header */
            left: 0;
            right: 0;
            background-color: #0A1128; /* Warna latar belakang sesuai header */
            padding: 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transform: translateY(-100%); /* Mulai di luar layar (tersembunyi) */
            opacity: 0; /* Sepenuhnya transparan (tersembunyi) */
            visibility: hidden; /* Tidak bisa diklik/interaktif saat tersembunyi */
            transition: all 0.3s ease; /* Efek geser dan pudar yang halus */
            z-index: 20; /* Pastikan berada di atas konten utama */
        }

        .mobile-nav.active {
            transform: translateY(0); /* Geser ke tampilan */
            opacity: 1; /* Sepenuhnya buram */
            visibility: visible; /* Interaktif */
        }

        .mobile-nav a {
            display: block;
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1); /* Pembatas untuk tautan */
            text-align: center;
            color: white;
            transition: color 0.3s ease;
        }
        .mobile-nav a:last-child {
            border-bottom: none; /* Tidak ada batas untuk tautan terakhir */
        }
        .mobile-nav .border-t {
            border-color: rgba(255, 255, 255, 0.2);
        }
        .mobile-nav .text-primary-light {
            color: #001F54;
        }


        /* Responsive adjustments for different screen sizes */
        @media (max-width: 768px) { /* Ini adalah breakpoint untuk mobile dan tablet */
            .hamburger {
                display: flex; /* Tampilkan hamburger di layar <= 768px */
            }
            
            .desktop-nav {
                display: none; /* Sembunyikan navigasi desktop di layar <= 768px */
            }

            .header-layout {
                flex-wrap: wrap;
            }
            .header-layout .search-container.md\:block {
                display: none !important;
            }
            .header-layout .desktop-nav {
                display: none !important;
            }
            .logo-wrapper {
                flex-grow: 1;
                text-align: left;
            }
            /* Display mobile search bar below header content on mobile */
            #mobileSearchBar {
                /* display: block; Ini akan di-toggle oleh JS, tapi pastikan ini bisa muncul. */
                /* CSS inline 'display: none' di HTML akan diutamakan */
                width: 100%;
                order: 3;
                margin-top: 1rem;
            }
        }

        /* ATURAN PENTING UNTUK MEMASTIKAN HIDDEN DI DESKTOP */
        /* Ini adalah "aturan agresif" yang menargetkan semua layar yang lebih lebar dari 768px */
        @media (min-width: 769px) {
            #mobileNav, #mobileSearchBar, .hamburger {
                display: none !important; /* PAKSA SEMBUNYI DENGAN PRIORITAS TERTINGGI */
                visibility: hidden !important;
                opacity: 0 !important;
                /* transform: translateY(-100%) !important; */
            }
        }
        
        @media (max-width: 480px) { /* Penyesuaian untuk layar sangat kecil */
            .navbar {
                padding: 10px 10px;
            }
            .navbar .brand {
                font-size: 1.25rem;
            }
            .search-container input {
                font-size: 0.9rem;
            }
            .search-container button {
                padding: 8px 12px;
            }
        }
    </style>

    <script>
        (function() {
            if (window.innerWidth > 768) {
                document.documentElement.style.setProperty('--mobile-nav-display', 'none');
                document.documentElement.style.setProperty('--mobile-search-display', 'none');
                document.documentElement.style.setProperty('--hamburger-display', 'none');

                const mobileNav = document.getElementById('mobileNav');
                const mobileSearchBar = document.getElementById('mobileSearchBar');
                const hamburger = document.querySelector('.hamburger');

                if (mobileNav) {
                    mobileNav.style.display = 'none';
                    mobileNav.classList.remove('active');
                }
                if (mobileSearchBar) {
                    mobileSearchBar.style.display = 'none';
                }
                if (hamburger) {
                    hamburger.style.display = 'none';
                    hamburger.classList.remove('active');
                }
            }
        })();
    </script>
    </head>
<body>
    <header class="bg-primary-dark text-white shadow-lg relative">
        <div class="container mx-auto px-4 py-4 flex justify-between items-center header-layout">
            <div class="flex items-center logo-wrapper">
                <a href="index.php" class="text-xl md:text-2xl font-bold hover:text-primary-light transition-colors">
                    Scientis Fest
                </a>
            </div>
            
            <div class="search-container mx-4 flex-grow max-w-md hidden md:block">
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
                        🔍
                    </button>
                </form>
            </div>
            
            <nav class="hidden md:flex items-center space-x-4 desktop-nav">
                <a href="index.php" class="hover:text-primary-light transition-colors">Beranda</a>
                <a href="semua_event.php" class="hover:text-primary-light transition-colors">Semua Acara</a>
                <a href="about.php" class="hover:text-primary-light transition-colors">Tentang Kami</a>
                <a href="contact.php" class="hover:text-primary-light transition-colors">Kontak</a>

                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                    <div class="flex items-center space-x-3">
                        <span class="text-primary-light text-sm">
                            Halo, <?= htmlspecialchars($_SESSION['name']) ?>
                        </span>
                        
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <a href="admin/admin_panel.php"
                               class="bg-accent-yellow hover:bg-accent-yellow-light text-gray-800 px-3 py-2 rounded-lg font-semibold transition-all duration-300 text-sm">
                                Panel Admin
                            </a>
                        <?php else: ?>
                            <a href="profile.php" class="hover:text-primary-light transition-colors text-sm">
                                Profil
                            </a>
                            <a href="riwayat_pemesanan.php" class="hover:text-primary-light transition-colors text-sm">
                                Riwayat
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
        
        <div class="md:hidden px-4 pb-4 hidden" id="mobileSearchBar" style="display: none;">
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
                    🔍
                </button>
            </form>
        </div>

        <nav class="mobile-nav text-white md:hidden" id="mobileNav" style="display: none;">
            <a href="index.php" class="hover:text-primary-light transition-colors">Beranda</a>
            <a href="semua_event.php" class="hover:text-primary-light transition-colors">Semua Acara</a>
            <a href="about.php" class="hover:text-primary-light transition-colors">Tentang Kami</a>
            <a href="contact.php" class="hover:text-primary-light transition-colors">Kontak</a>

            <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                <div class="border-t border-gray-600 pt-4 mt-4">
                    <div class="text-white mb-3 font-medium text-center">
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
    
    <script>
        function toggleMobileMenu() {
            const mobileNav = document.getElementById('mobileNav');
            const hamburger = document.querySelector('.hamburger');
            const mobileSearchBar = document.getElementById('mobileSearchBar');

            // Logika hanya berjalan jika di layar mobile
            if (window.innerWidth <= 768) {
                mobileNav.classList.toggle('active');
                hamburger.classList.toggle('active');
                
                if (mobileNav.classList.contains('active')) {
                    mobileSearchBar.classList.remove('hidden'); 
                    mobileSearchBar.style.display = 'block'; // Pastikan display block saat aktif di mobile
                } else {
                    mobileSearchBar.classList.add('hidden');
                    mobileSearchBar.style.display = 'none'; // Pastikan display none saat tidak aktif di mobile
                }
                
                // Pastikan nav mobile disembunyikan/ditampilkan dengan benar
                mobileNav.style.display = mobileNav.classList.contains('active') ? 'block' : 'none';
            } else {
                // Jika entah bagaimana fungsi ini dipanggil di desktop, pastikan semua elemen mobile tersembunyi
                mobileNav.classList.remove('active');
                hamburger.classList.remove('active');
                mobileSearchBar.classList.add('hidden');
                
                // Memaksa display: none untuk desktop
                mobileNav.style.display = 'none';
                mobileSearchBar.style.display = 'none';
                hamburger.style.display = 'none'; // Sembunyikan hamburger juga
            }
        }

        // Close mobile menu when a link is clicked (improves UX)
        document.querySelectorAll('#mobileNav a').forEach(item => {
            item.addEventListener('click', () => {
                const mobileNav = document.getElementById('mobileNav');
                const hamburger = document.querySelector('.hamburger');
                const mobileSearchBar = document.getElementById('mobileSearchBar');

                mobileNav.classList.remove('active'); // Close the mobile nav
                hamburger.classList.remove('active'); // Reset hamburger icon
                
                // Sembunyikan search bar mobile juga setelah link diklik (hanya jika di mobile)
                if (window.innerWidth <= 768) {
                    mobileSearchBar.classList.add('hidden'); 
                    mobileSearchBar.style.display = 'none';
                    mobileNav.style.display = 'none'; // Sembunyikan nav mobile juga
                }
            });
        });

        // Close mobile menu if window is resized above mobile breakpoint (768px)
        window.addEventListener('resize', () => {
            const mobileNav = document.getElementById('mobileNav');
            const hamburger = document.querySelector('.hamburger');
            const mobileSearchBar = document.getElementById('mobileSearchBar');
            
            // If window width is greater than the mobile breakpoint
            if (window.innerWidth > 768) {
                mobileNav.classList.remove('active'); // Pastikan mobile nav tertutup
                mobileNav.classList.add('hidden'); // Tambahkan hidden kembali untuk memastikan
                mobileNav.style.display = 'none'; // Memaksa display none
                
                hamburger.classList.remove('active'); // Pastikan hamburger disetel ulang
                hamburger.classList.add('hidden'); // Sembunyikan hamburger di desktop
                hamburger.style.display = 'none'; // Memaksa display none
                
                mobileSearchBar.classList.add('hidden'); // Sembunyikan search bar mobile
                mobileSearchBar.style.display = 'none'; // Memaksa display none
            } else { // Jika diubah ke ukuran mobile, pastikan elemen mobile bisa tampil
                hamburger.classList.remove('hidden'); // Hamburger bisa tampil jika di mobile
                hamburger.style.display = 'flex'; // Atau 'block' tergantung pada tata letak
            }
        });
    </script>