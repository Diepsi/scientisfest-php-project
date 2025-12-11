<?php
session_start();

// Pastikan hanya admin yang dapat mengakses halaman ini
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../koneksi.php';

// Ambil statistik dashboard
$query_total_artis = "SELECT COUNT(*) as total FROM artis";
$result_total_artis = $conn->query($query_total_artis);
$total_artis = $result_total_artis->fetch_assoc()['total'];

$query_total_users = "SELECT COUNT(*) as total FROM users WHERE role = 'user'";
$result_total_users = $conn->query($query_total_users);
$total_users = $result_total_users->fetch_assoc()['total'];

$query_total_pemesanan = "SELECT COUNT(*) as total FROM pemesanan";
$result_total_pemesanan = $conn->query($query_total_pemesanan);
$total_pemesanan = $result_total_pemesanan ? $result_total_pemesanan->fetch_assoc()['total'] : 0;

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - Dasbor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Base styles */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0A1128 0%, #001F54 100%);
            min-height: 100vh;
        }

        .navbar {
            background: #FFFFFF;
            backdrop-filter: blur(10px);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            position: sticky; /* Tambahkan sticky navbar */
            top: 0;
            z-index: 100;
        }

        .navbar .brand {
            font-size: 1.5rem;
            font-weight: bold;
            color: #0A1128;
            text-decoration: none;
            flex-shrink: 0; /* Mencegah brand menyusut */
        }

        .navbar .nav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .navbar .nav-right span {
            color: #333;
            font-weight: 500;
        }

        .navbar .nav-right a {
            color: #0A1128;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 20px;
            transition: all 0.3s ease;
            white-space: nowrap; /* Mencegah teks link pecah baris */
        }

        .navbar .nav-right a:hover {
            background: #0A1128;
            color: white;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .page-title h1 {
            color: #FFFFFF;
            font-size: 2.5rem;
            margin-bottom: 10px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: #FFFFFF;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0A1128, #001F54);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.5rem;
            color: white;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .menu-card {
            background: #FFFFFF;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .menu-card:hover {
            transform: translateY(-5px);
        }

        .menu-card h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.3rem;
        }

        .menu-card p {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.6;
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
            margin-right: 10px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(10, 17, 40, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #E20404, #C70000);
        }

        .btn-danger:hover {
            box-shadow: 0 10px 25px rgba(226, 4, 4, 0.3);
        }

        /* Mobile specific styles */
        @media (max-width: 768px) {
            .navbar {
                flex-wrap: wrap; /* Izinkan item untuk melipat */
                justify-content: center; /* Pusatkan item */
                padding: 10px 15px;
            }

            .navbar .brand {
                width: 100%; /* Brand mengambil lebar penuh */
                text-align: center;
                margin-bottom: 10px;
            }

            .navbar .nav-right {
                width: 100%; /* Navigasi mengambil lebar penuh */
                justify-content: center; /* Pusatkan link navigasi */
                gap: 10px;
                flex-wrap: wrap; /* Izinkan link melipat */
            }

            .navbar .nav-right span {
                display: none; /* Sembunyikan pesan selamat datang di mobile */
            }
            .navbar .nav-right a {
                 padding: 6px 12px; /* Perkecil padding link */
                 font-size: 0.85rem; /* Perkecil font size */
                 margin: 0 5px; /* Sesuaikan margin */
            }

            .page-title h1 {
                font-size: 2rem;
            }

            .container {
                padding: 0 15px;
                margin: 20px auto;
            }

            .stats-grid, .menu-grid {
                grid-template-columns: 1fr; /* Satu kolom di mobile */
                gap: 15px;
            }

            .stat-card, .menu-card {
                padding: 20px; /* Perkecil padding kartu */
            }

            .stat-number {
                font-size: 1.5rem;
            }

            .stat-icon {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }

            .menu-card h3 {
                font-size: 1.2rem;
            }

            .menu-card p {
                font-size: 0.9rem;
            }

            .btn {
                width: 100%; /* Tombol mengambil lebar penuh */
                margin-right: 0;
                margin-bottom: 10px; /* Tambahkan margin bawah antar tombol */
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <a href="admin_panel.php" class="brand">Dasbor Admin</a>
    <div class="nav-right">
        <span>Selamat datang, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="../index.php">Beranda</a>
        <a href="admin_panel.php">Dasbor</a>
        <a href="kelola_pengguna.php">Pengguna</a>
        <a href="../logout.php" class="btn-danger">Keluar</a>
    </div>
</div>

<div class="container">
    <div class="page-title">
        <h1>Dasbor Admin</h1>
        <p style="color: rgba(255,255,255,0.8);">Kelola sistem konser dan acara musik</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $total_artis ?></div>
            <div class="stat-label">Total Artis</div>
        </div>

        <div class="stat-card">
            <div class="stat-number"><?= $total_users ?></div>
            <div class="stat-label">Total Pengguna</div>
        </div>

        <div class="stat-card">
            <div class="stat-number"><?= $total_pemesanan ?></div>
            <div class="stat-label">Total Pemesanan</div>
        </div>
    </div>

    <div class="menu-grid">
        <div class="menu-card">
            <h3>Kelola Artis</h3>
            <p>Tambah, edit, atau hapus data artis dan jadwal konser</p>
            <a href="kelola_artis.php" class="btn">Kelola Artis</a>
        </div>

        <div class="menu-card">
            <h3>Kelola Pengguna</h3>
            <p>Lihat dan kelola data pengguna yang terdaftar</p>
            <a href="kelola_pengguna.php" class="btn">Kelola Pengguna</a>
        </div>

        <div class="menu-card">
            <h3>Kelola Pemesanan</h3>
            <p>Lihat dan kelola data pemesanan tiket konser</p>
            <a href="kelola_pesanan.php" class="btn">Kelola Pemesanan</a>
        </div>
    </div>
</div>

</body>
</html>