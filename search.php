<?php
session_start();
include 'koneksi.php';

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

$events = [];
$search_count = 0;

if (!empty($search_query)) {
    $sql = "SELECT id, nama_artis, genre, tanggal_konser, harga_tiket, lokasi, deskripsi, foto
            FROM artis
            WHERE LOWER(nama_artis) LIKE LOWER(?)
               OR LOWER(deskripsi) LIKE LOWER(?)
               OR LOWER(genre) LIKE LOWER(?)
               OR LOWER(lokasi) LIKE LOWER(?)
            ORDER BY
                CASE
                    WHEN LOWER(nama_artis) LIKE LOWER(?) THEN 1
                    WHEN LOWER(nama_artis) LIKE LOWER(?) THEN 2
                    WHEN LOWER(genre) LIKE LOWER(?) THEN 3
                    WHEN LOWER(lokasi) LIKE LOWER(?) THEN 4
                    ELSE 5
                END,
                tanggal_konser ASC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $exact_match = $search_query;
        $partial_match = '%' . $search_query . '%';

        $stmt->bind_param("ssssssss",
            $partial_match, $partial_match, $partial_match, $partial_match,
            $exact_match, $partial_match, $partial_match, $partial_match
        );

        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $events[] = $row;
        }

        $search_count = count($events);
        $stmt->close();
    } else {
        error_log("Database error: " . $conn->error);
        $error_message = "Terjadi kesalahan dalam pencarian. Silakan coba lagi.";
    }
}

$nama = $_SESSION['name'] ?? '';
$role = $_SESSION['role'] ?? '';

function highlightSearchTerm($text, $search) {
    if (empty($search)) return htmlspecialchars($text);

    $highlighted = preg_replace(
        '/(' . preg_quote($search, '/') . ')/i',
        '<mark class="bg-yellow-200 px-1 rounded">$1</mark>',
        htmlspecialchars($text)
    );

    return $highlighted;
}

function formatTanggalIndonesia($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $timestamp = strtotime($tanggal);
    $hari = date('d', $timestamp);
    $bulan_num = date('n', $timestamp);
    $tahun = date('Y', $timestamp);
    $jam = date('H:i', $timestamp);

    return $hari . ' ' . $bulan[$bulan_num] . ' ' . $tahun . ', ' . $jam;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Pencarian<?php echo !empty($search_query) ? ' - ' . htmlspecialchars($search_query) : ''; ?> - Scientis Fest</title>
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
            background-color: #f3f4f6; /* Warna latar belakang abu-abu muda untuk keseluruhan halaman */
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

        .search-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            margin-top: 0.25rem;
            max-height: 200px;
            overflow-y: auto;
            z-index: 50;
            display: none;
        }

        .search-suggestion-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            border-bottom: 1px solid #f3f4f6;
        }

        .search-suggestion-item:hover {
            background-color: #f3f4f6;
        }

        .search-suggestion-item:last-child {
            border-bottom: none;
        }

        .loading-spinner {
            display: none;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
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
                <form action="search.php" method="GET" class="relative" id="searchForm">
                    <input
                        type="text"
                        name="q"
                        id="searchInput"
                        placeholder="Cari artis, genre, atau lokasi..."
                        value="<?php echo htmlspecialchars($search_query); ?>"
                        class="w-full px-4 py-2 rounded-lg text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary-light"
                        autocomplete="off"
                    >
                    <button
                        type="submit"
                        class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-600 hover:text-primary-dark"
                    >
                        <span class="loading-spinner"></span> <span class="search-icon">Search</span> </button>

                    <div id="searchSuggestions" class="search-suggestions"></div>
                </form>
            </div>

            <nav class="flex items-center space-x-4">
                <a href="index.php" class="hover:text-primary-light transition-colors">Beranda</a>
                <a href="semua_event.php" class="hover:text-primary-light transition-colors">Semua Acara</a>


                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                    <div class="flex items-center space-x-3">
                        <span class="text-primary-light">
                             Halo, <?= htmlspecialchars($_SESSION['name']) ?>
                        </span>

                        <a href="riwayat_pemesanan.php" class="hover:text-primary-light transition-colors">
                            Riwayat </a>

                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <span class="admin-badge">ADMIN</span> <a href="admin/admin_panel.php"
                               class="bg-accent-yellow hover:bg-accent-yellow-light text-gray-800 px-4 py-2 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105">
                                Panel Admin </a>
                        <?php endif; ?>

                        <a href="logout.php" class="bg-danger-red hover:bg-danger-red-dark px-4 py-2 rounded-lg transition-colors">
                            Keluar </a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="hover:text-primary-light transition-colors"> Masuk</a> <a href="register.php" class="bg-white text-primary-dark px-4 py-2 rounded-lg hover:bg-gray-100 transition-colors">
                            Daftar </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="py-8 bg-gray-50 min-h-screen">
        <div class="container mx-auto px-4">
            <div class="mb-6">
                <nav class="flex" aria-label="Breadcrumb">
                    <ol class="inline-flex items-center space-x-1 md:space-x-3">
                        <li class="inline-flex items-center">
                            <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-primary-dark">
                                Beranda </a>
                        </li>
                        <li>
                            
                        </li>
                    </ol>
                </nav>
            </div>

            <div class="text-center mb-8">
                <h1 class="text-4xl font-bold text-gray-800 mb-4">
                    Hasil Pencarian </h1>

                <?php if (!empty($search_query)): ?>
                    <p class="text-xl text-gray-600 mb-2">
                        Hasil untuk "<span class="font-semibold text-primary-dark"><?php echo htmlspecialchars($search_query); ?></span>"
                    </p>
                    <?php if ($search_count > 0): ?>
                        <p class="text-gray-500">
                            Ditemukan <?php echo $search_count; ?> acara yang sesuai
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php if (isset($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <p><?php echo $error_message; ?></p>
                </div>
            <?php endif; ?>

            <?php if (empty($search_query)): ?>
                <div class="text-center py-16">
                    <div class="text-6xl mb-6"></div> <h2 class="text-2xl font-semibold text-gray-800 mb-4">
                        Mulai Pencarian Anda
                    </h2>
                    <p class="text-gray-600 mb-8 max-w-md mx-auto">
                        Masukkan nama artis, genre, atau kata kunci lainnya untuk menemukan konser yang Anda cari.
                    </p>
                    <div class="space-y-4">
                        <div class="flex flex-wrap justify-center gap-2 mb-6">
                            <span class="text-sm text-gray-500">Contoh pencarian:</span>
                            <button onclick="searchExample('Bernadya')" class="bg-gray-200 hover:bg-gray-300 px-3 py-1 rounded-full text-sm transition-colors">Bernadya</button>
                            <button onclick="searchExample('Rock')" class="bg-gray-200 hover:bg-gray-300 px-3 py-1 rounded-full text-sm transition-colors">Rock</button>
                            <button onclick="searchExample('Jakarta')" class="bg-gray-200 hover:bg-gray-300 px-3 py-1 rounded-full text-sm transition-colors">Jakarta</button>
                        </div>
                        <a href="index.php" class="bg-primary-dark hover:bg-primary-light text-white px-6 py-3 rounded-lg font-semibold transition-colors">
                            Kembali ke Beranda </a>
                    </div>
                </div>

            <?php elseif (empty($events)): ?>
                <div class="text-center py-16">
                    <div class="text-6xl mb-6"></div> <h2 class="text-2xl font-semibold text-gray-800 mb-4">
                        Tidak Ditemukan Hasil
                    </h2>
                    <p class="text-gray-600 mb-8 max-w-md mx-auto">
                        Maaf, tidak ada acara yang cocok dengan pencarian "<strong><?php echo htmlspecialchars($search_query); ?></strong>".
                    </p>
                    <div class="space-x-4 mb-6">
                        <a href="semua_event.php"
                           class="bg-primary-dark hover:bg-primary-light text-white px-6 py-3 rounded-lg font-semibold transition-colors">
                            Lihat Semua Acara </a>
                        <button onclick="clearAndFocusSearch()"
                                 class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-3 rounded-lg font-semibold transition-colors">
                            Cari Lagi </button>
                    </div>
                    <div class="text-sm text-gray-500">
                        <p class="mb-2">Tips pencarian:</p>
                        <ul class="space-y-1">
                            <li>• Coba gunakan kata kunci yang lebih umum</li>
                            <li>• Periksa ejaan nama artis</li>
                            <li>• Coba cari berdasarkan genre atau lokasi</li>
                        </ul>
                    </div>
                </div>

            <?php else: ?>
                <div class="mb-6 flex justify-between items-center">
                    <p class="text-gray-600">
                        Menampilkan <span class="font-semibold text-primary-dark"><?php echo count($events); ?></span> hasil
                    </p>
                    <div class="flex space-x-2">
                        <select id="sortOptions" class="px-3 py-1 border rounded-lg text-sm" onchange="sortResults()">
                            <option value="relevance">Urutkan: Relevansi</option>
                            <option value="date_asc">Tanggal: Terlama</option>
                            <option value="date_desc">Tanggal: Terbaru</option>
                            <option value="price_asc">Harga: Termurah</option>
                            <option value="price_desc">Harga: Termahal</option>
                            <option value="name_asc">Nama: A-Z</option>
                            <option value="name_desc">Nama: Z-A</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8" id="eventsGrid">
                    <?php foreach ($events as $event): ?>
                        <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover"
                             data-date="<?= $event['tanggal_konser'] ?>"
                             data-price="<?= $event['harga_tiket'] ?>"
                             data-name="<?= htmlspecialchars($event['nama_artis']) ?>">
                            <div class="relative">
                                <?php
                                $foto_path = $event['foto'];
                                // Cek apakah path foto adalah URL atau path lokal
                                if (!filter_var($foto_path, FILTER_VALIDATE_URL) && !empty($foto_path) && !file_exists($foto_path)) {
                                    $foto_path = 'assets/images/default-event.jpg';
                                } elseif (empty($foto_path)) {
                                    $foto_path = 'assets/images/default-event.jpg';
                                }
                                ?>
                                <img src="<?= htmlspecialchars($foto_path) ?>"
                                     alt="<?= htmlspecialchars($event['nama_artis']) ?>"
                                     class="w-full h-48 object-cover"
                                     onerror="this.src='assets/images/default-event.jpg'">

                                <div class="absolute top-4 left-4">
                                    <span class="bg-primary-dark text-white px-3 py-1 rounded-full text-sm font-semibold">
                                        <?= highlightSearchTerm($event['genre'], $search_query) ?>
                                    </span>
                                </div>

                                <?php /*
                                if (stripos($event['nama_artis'], $search_query) !== false): ?>
                                    <div class="absolute top-4 right-4">
                                        <span class="bg-green-500 text-white px-2 py-1 rounded text-xs font-semibold">
                                            Match
                                        </span>
                                    </div>
                                <?php endif;
                                */ ?>
                            </div>

                            <div class="p-6">
                                <h3 class="text-xl font-bold text-gray-800 mb-2">
                                    <?= highlightSearchTerm($event['nama_artis'], $search_query) ?>
                                </h3>

                                <p class="text-gray-600 mb-4 line-clamp-2">
                                    <?= highlightSearchTerm($event['deskripsi'], $search_query) ?>
                                </p>

                                <div class="space-y-2 mb-4">
                                    <div class="flex items-center text-gray-600">
                                        <span class="mr-2"></span> <span class="text-sm">
                                            <?= formatTanggalIndonesia($event['tanggal_konser']) ?>
                                        </span>
                                    </div>

                                    <div class="flex items-center text-gray-600">
                                        <span class="mr-2"></span> <span class="text-sm">
                                            <?= highlightSearchTerm($event['lokasi'], $search_query) ?>
                                        </span>
                                    </div>

                                    <div class="flex items-center text-primary-dark font-semibold">
                                        <span class="mr-2"></span> <span class="text-sm">
                                            Mulai dari Rp <?= number_format($event['harga_tiket'], 0, ',', '.') ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex space-x-2">
                                    <?php
                                    $detail_page = 'detail_event.php?id=' . $event['id'];
                                    ?>

                                    <a href="<?= $detail_page ?>"
                                       class="flex-1 bg-primary-dark hover:bg-primary-light text-white text-center py-2 px-4 rounded-lg transition-colors text-sm">
                                        Detail </a>

                                    <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                                        <a href="<?= $detail_page ?>"
                                           class="flex-1 bg-green-600 hover:bg-green-700 text-white text-center py-2 px-4 rounded-lg transition-colors text-sm">
                                            Pesan </a>
                                    <?php else: ?>
                                        <a href="login.php?redirect=<?= urlencode($detail_page) ?>"
                                           class="flex-1 bg-gray-600 hover:bg-gray-700 text-white text-center py-2 px-4 rounded-lg transition-colors text-sm">
                                            Login </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center mt-12">
                    <a href="semua_event.php"
                       class="bg-primary-dark hover:bg-primary-light text-white px-8 py-3 rounded-full font-semibold transition-all transform hover:scale-105">
                        Lihat Semua Acara </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4">Scientis Fest</h3>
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

    <script>
        // Function untuk contoh pencarian
        function searchExample(term) {
            document.getElementById('searchInput').value = term;
            document.getElementById('searchForm').submit();
        }

        // Function untuk clear dan focus search input
        function clearAndFocusSearch() {
            const searchInput = document.getElementById('searchInput');
            searchInput.value = '';
            searchInput.focus();
        }

        // Function untuk sorting hasil
        function sortResults() {
            const sortValue = document.getElementById('sortOptions').value;
            const grid = document.getElementById('eventsGrid');
            const cards = Array.from(grid.children);

            cards.sort((a, b) => {
                switch(sortValue) {
                    case 'date_asc':
                        return new Date(a.dataset.date) - new Date(b.dataset.date);
                    case 'date_desc':
                        return new Date(b.dataset.date) - new Date(a.dataset.date);
                    case 'price_asc':
                        return parseInt(a.dataset.price) - parseInt(b.dataset.price);
                    case 'price_desc':
                        return parseInt(b.dataset.price) - parseInt(a.dataset.price);
                    case 'name_asc':
                        return a.dataset.name.localeCompare(b.dataset.name);
                    case 'name_desc':
                        return b.dataset.name.localeCompare(a.dataset.name);
                    default:
                        return 0; // relevance - maintain original order
                }
            });

            // Clear and re-append sorted cards
            grid.innerHTML = '';
            cards.forEach(card => grid.appendChild(card));
        }

        // Smooth scrolling untuk anchor links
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

        // Auto focus pada search input jika kosong
        <?php if (empty($search_query)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const searchInput = document.getElementById('searchInput');
                if (searchInput) {
                    searchInput.focus();
                }
            });
        <?php endif; ?>

        // Loading animation saat form disubmit
        document.getElementById('searchForm').addEventListener('submit', function() {
            const spinner = document.querySelector('.loading-spinner');
            const icon = document.querySelector('.search-icon');

            // Ini harus disesuaikan jika Anda ingin menampilkan spinner saja tanpa ikon aslinya
            // Saat ini, spinner dan icon sudah kosong di HTML di atas, jadi tidak akan ada yang terlihat
            // Jika Anda ingin spinner muncul, Anda perlu mengembalikan div spinner di HTML dan mengatur display-nya
            // spinner.style.display = 'inline';
            // icon.style.display = 'none';
        });

        // Real-time search suggestions (future enhancement)
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();

            if (query.length >= 2) {
                searchTimeout = setTimeout(() => {
                    // Implement AJAX search suggestions here if needed
                    // fetchSearchSuggestions(query);
                }, 300);
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K untuk focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                document.getElementById('searchInput').focus();
            }

            // Escape untuk clear search
            if (e.key === 'Escape' && document.activeElement === document.getElementById('searchInput')) {
                clearAndFocusSearch();
            }
        });
    </script>
</body>
</html>