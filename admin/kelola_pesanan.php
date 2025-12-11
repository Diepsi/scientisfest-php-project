<?php
session_start();

// Pastikan hanya admin yang dapat mengakses halaman ini
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_panel.php");
    exit();
}

include '../koneksi.php'; // Menggunakan $conn untuk koneksi database

// Sertakan autoloader PHPMailer
require '../vendor/autoload.php';

// Sertakan konfigurasi email Anda
// Pastikan file ini ada di direktori scientisfest/
include '../email_config.php'; // Menggunakan variabel global dari email_config.php

// Gunakan namespace PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Inisialisasi pesan
$success_message = null;
$error_message = null;

// Proses update status pemesanan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['new_status'];

    // Ambil status lama dan detail pesanan untuk email
    $query_old_status = "SELECT pm.status, pm.jumlah_tiket, pm.artis_id, u.email as user_email, u.name as user_name, a.nama_artis, a.tanggal_konser, a.lokasi
                         FROM pemesanan pm
                         LEFT JOIN users u ON pm.user_id = u.id
                         LEFT JOIN artis a ON pm.artis_id = a.id
                         WHERE pm.id = ?";
    
    // Gunakan prepared statement untuk keamanan
    $stmt_old_status = $conn->prepare($query_old_status);
    $stmt_old_status->bind_param("i", $order_id);
    $stmt_old_status->execute();
    $result_old_status = $stmt_old_status->get_result();
    $old_order_data = $result_old_status->fetch_assoc();
    $stmt_old_status->close();

    $old_status = $old_order_data['status'];
    $jumlah_tiket = $old_order_data['jumlah_tiket'];
    $artis_id = $old_order_data['artis_id'];
    $user_email = $old_order_data['user_email']; // Ambil email pengguna
    $user_name = $old_order_data['user_name']; // Ambil nama pengguna
    $nama_artis = $old_order_data['nama_artis']; // Ambil nama artis
    $tanggal_konser = $old_order_data['tanggal_konser']; // Ambil tanggal konser

    $sql = "UPDATE pemesanan SET status = ? WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("si", $new_status, $order_id);
        if ($stmt->execute()) {
            $success_message = "Status pemesanan berhasil diubah!";

            // Logika pengembalian atau pengurangan stok
            if ($new_status == 'cancelled') {
                // Jika status diubah menjadi 'cancelled', kembalikan stok
                $update_stok_sql = "UPDATE artis SET stok_tiket = stok_tiket + ? WHERE id = ?";
                if ($stmt_update_stok = $conn->prepare($update_stok_sql)) {
                    $stmt_update_stok->bind_param("ii", $jumlah_tiket, $artis_id);
                    $stmt_update_stok->execute();
                    $stmt_update_stok->close();
                    
                    // --- FUNGSI PENGIRIMAN EMAIL DIMULAI DI SINI ---
                    // Menggunakan fungsi sendGeneralEmail dari email_config.php
                    $subject = 'Pemberitahuan: Pesanan Tiket ScientisFest Anda Dibatalkan';
                    $html_body = '
                        <!DOCTYPE html>
                        <html lang="id">
                        <head>
                            <meta charset="UTF-8">
                            <meta name="viewport" content="width=device-width, initial-scale=1.0">
                            <title>Pesanan Tiket Dibatalkan</title>
                            <style>
                                body { font-family: sans-serif; line-height: 1.6; color: #333; }
                                .container { max-width: 600px; margin: 20px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background-color: #f9f9f9; }
                                .header { background-color: #dc3545; color: white; padding: 15px; text-align: center; border-radius: 8px 8px 0 0; }
                                .content { padding: 20px; }
                                .footer { font-size: 0.8em; text-align: center; padding: 10px; border-top: 1px solid #eee; margin-top: 20px; color: #777; }
                                .highlight { font-weight: bold; color: #dc3545; }
                            </style>
                        </head>
                        <body>
                            <div class="container">
                                <div class="header">
                                    <h2>Pesanan Anda Dibatalkan</h2>
                                </div>
                                <div class="content">
                                    <p>Halo ' . htmlspecialchars($user_name ?? 'Pengguna') . ',</p>
                                    <p>Kami memberitahukan bahwa pesanan tiket Anda berikut ini telah <span class="highlight">Dibatalkan</span> oleh administrator:</p>
                                    <ul>
                                        <li><strong>ID Pesanan:</strong> ' . htmlspecialchars($order_id) . '</li>
                                        <li><strong>Nama Event:</strong> ' . htmlspecialchars($nama_artis ?? 'N/A') . '</li>
                                        <li><strong>Tanggal Konser:</strong> ' . htmlspecialchars(date('d F Y, H:i', strtotime($tanggal_konser ?? ''))) . ' WIB</li>
                                        <li><strong>Jumlah Tiket:</strong> ' . htmlspecialchars($jumlah_tiket) . '</li>
                                    </ul>
                                    <p>Mohon maaf atas ketidaknyamanan yang ditimbulkan.</p>
                                    <p>Jika Anda memiliki pertanyaan lebih lanjut atau memerlukan klarifikasi, jangan ragu untuk menghubungi kami.</p>
                                    <p>Terima kasih atas pengertian Anda.</p>
                                </div>
                                <div class="footer">
                                    <p>Hormat kami,</p>
                                    <p>Tim ScientisFest</p>
                                    <p>Email ini dikirim secara otomatis. Mohon tidak membalas email ini.</p>
                                </div>
                            </div>
                        </body>
                        </html>
                    ';
                    $alt_body = 'Halo ' . ($user_name ?? 'Pengguna') . ',\n\nKami memberitahukan bahwa pesanan tiket Anda berikut ini telah Dibatalkan oleh administrator:\n\nID Pesanan: ' . $order_id . '\nNama Event: ' . ($nama_artis ?? 'N/A') . '\nTanggal Konser: ' . date('d F Y, H:i', strtotime($tanggal_konser ?? '')) . ' WIB\nJumlah Tiket: ' . $jumlah_tiket . '\n\nMohon maaf atas ketidaknyamanan yang ditimbulkan.\n\nJika Anda memiliki pertanyaan lebih lanjut atau memerlukan klarifikasi, jangan ragu untuk menghubungi kami.\n\nTerima kasih atas pengertian Anda.\n\nHormat kami,\nTim ScientisFest';

                    if (!empty($user_email)) {
                        if (sendGeneralEmail($user_email, $user_name, $subject, $html_body, $alt_body)) {
                            $success_message .= ' Email pemberitahuan pembatalan berhasil dikirim kepada pengguna.';
                        } else {
                            $error_message = "Pesanan berhasil dibatalkan, namun email pemberitahuan GAGAL dikirim.";
                        }
                    } else {
                        $error_message = "Pesanan berhasil dibatalkan, namun email pengguna tidak ditemukan sehingga pemberitahuan gagal dikirim.";
                    }
                    // --- FUNGSI PENGIRIMAN EMAIL BERAKHIR DI SINI ---

                } else {
                    error_log("Failed to prepare stock refund query: " . $conn->error);
                    $error_message = "Gagal mengubah status pesanan dan mengembalikan stok tiket.";
                }
            } elseif ($new_status == 'confirmed') { // Tambahkan logika email untuk status 'confirmed'
                // Logika pengurangan stok (jika belum dikurangi saat pending/pembayaran)
                // Ini mungkin sudah dihandle di tempat lain (misal: saat pemesanan awal)
                // Jadi pastikan Anda tidak mengurangi stok dua kali.
                // Jika ingin mengirim email konfirmasi, lakukan di sini:

                $subject = 'Pemberitahuan: Pesanan Tiket ScientisFest Anda Telah Dikonfirmasi';
                $html_body = '
                    <!DOCTYPE html>
                    <html lang="id">
                    <head>
                        <meta charset="UTF-8">
                        <meta name="viewport" content="width=device-width, initial-scale=1.0">
                        <title>Pesanan Tiket Dikonfirmasi</title>
                        <style>
                            body { font-family: sans-serif; line-height: 1.6; color: #333; }
                            .container { max-width: 600px; margin: 20px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background-color: #f9f9f9; }
                            .header { background-color: #28a745; color: white; padding: 15px; text-align: center; border-radius: 8px 8px 0 0; }
                            .content { padding: 20px; }
                            .footer { font-size: 0.8em; text-align: center; padding: 10px; border-top: 1px solid #eee; margin-top: 20px; color: #777; }
                            .highlight { font-weight: bold; color: #28a745; }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <div class="header">
                                <h2>Pesanan Anda Telah Dikonfirmasi!</h2>
                            </div>
                            <div class="content">
                                <p>Halo ' . htmlspecialchars($user_name ?? 'Pengguna') . ',</p>
                                <p>Selamat! Pesanan tiket Anda untuk event berikut ini telah <span class="highlight">Dikonfirmasi</span>:</p>
                                <ul>
                                    <li><strong>ID Pesanan:</strong> ' . htmlspecialchars($order_id) . '</li>
                                    <li><strong>Nama Event:</strong> ' . htmlspecialchars($nama_artis ?? 'N/A') . '</li>
                                    <li><strong>Tanggal Konser:</strong> ' . htmlspecialchars(date('d F Y, H:i', strtotime($tanggal_konser ?? ''))) . ' WIB</li>
                                    <li><strong>Jumlah Tiket:</strong> ' . htmlspecialchars($jumlah_tiket) . '</li>
                                </ul>
                                <p>Tiket Anda sekarang sudah aktif. Silakan kunjungi halaman riwayat pemesanan Anda untuk melihat detail tiket atau mencetaknya.</p>
                                <p>Kami menantikan kehadiran Anda di ScientisFest!</p>
                                <p>Jika Anda memiliki pertanyaan, jangan ragu untuk menghubungi kami.</p>
                            </div>
                            <div class="footer">
                                <p>Hormat kami,</p>
                                <p>Tim ScientisFest</p>
                                <p>Email ini dikirim secara otomatis. Mohon tidak membalas email ini.</p>
                            </div>
                        </div>
                    </body>
                    </html>
                ';
                $alt_body = 'Halo ' . ($user_name ?? 'Pengguna') . ',\n\nSelamat! Pesanan tiket Anda untuk event berikut ini telah Dikonfirmasi:\n\nID Pesanan: ' . $order_id . '\nNama Event: ' . ($nama_artis ?? 'N/A') . '\nTanggal Konser: ' . date('d F Y, H:i', strtotime($tanggal_konser ?? '')) . ' WIB\nJumlah Tiket: ' . $jumlah_tiket . '\n\nTiket Anda sekarang sudah aktif. Silakan kunjungi halaman riwayat pemesanan Anda untuk melihat detail tiket atau mencetaknya.\n\nKami menantikan kehadiran Anda di ScientisFest!\n\nJika Anda memiliki pertanyaan, jangan ragu untuk menghubungi kami.\n\nHormat kami,\nTim ScientisFest';

                if (!empty($user_email)) {
                    if (sendGeneralEmail($user_email, $user_name, $subject, $html_body, $alt_body)) {
                        $success_message .= ' Email konfirmasi berhasil dikirim kepada pengguna.';
                    } else {
                        $error_message = "Pesanan berhasil dikonfirmasi, namun email konfirmasi GAGAL dikirim.";
                    }
                } else {
                    $error_message = "Pesanan berhasil dikonfirmasi, namun email pengguna tidak ditemukan sehingga pemberitahuan gagal dikirim.";
                }
            } // End of elseif $new_status == 'confirmed'
            
            // Tambahkan logika untuk status lain jika perlu email notifikasi
            // ...
        } else {
            $error_message = "Gagal mengubah status pemesanan.";
        }
        $stmt->close();
    }
}

// Proses hapus pemesanan
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    $sql = "DELETE FROM pemesanan WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success_message = "Pemesanan berhasil dihapus!";
        } else {
            $error_message = "Gagal menghapus pemesanan.";
        }
        $stmt->close();
    }
}

// Ambil data pemesanan dengan join ke tabel artis dan users
$query_orders = "SELECT
    p.*,
    u.name as user_name,
    u.email as user_email,
    a.nama_artis,
    a.tanggal_konser,
    a.lokasi
FROM pemesanan p
LEFT JOIN users u ON p.user_id = u.id
LEFT JOIN artis a ON p.artis_id = a.id
ORDER BY p.tanggal_pesan DESC";

$result_orders = $conn->query($query_orders);

// Ambil statistik pemesanan
$query_stats = "SELECT
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_orders,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
    SUM(total_harga) as total_revenue
FROM pemesanan";

$result_stats = $conn->query($query_stats);
$stats = $result_stats->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pemesanan - Panel Admin</title>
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
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar .brand {
            font-size: 1.5rem;
            font-weight: bold;
            color: #0A1128;
            text-decoration: none;
            flex-shrink: 0;
        }

        .navbar .nav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .navbar .nav-right a {
            color: #0A1128;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 20px;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .navbar .nav-right a:hover {
            background: #0A1128;
            color: white;
        }

        .container {
            max-width: 1600px;
            margin: 20px auto;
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #FFFFFF;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0A1128, #001F54);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 1.2rem;
            color: white;
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .card {
            background: #FFFFFF;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .table-container {
            overflow-x: auto; /* Membuat tabel bisa discroll horizontal di mobile */
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            min-width: 900px; /* Lebar minimum tabel agar tidak terlalu menyusut */
        }

        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: linear-gradient(135deg, #0A1128, #001F54);
            color: white;
            font-weight: 500;
            font-size: 13px;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .btn {
            display: inline-block;
            padding: 6px 12px;
            background: linear-gradient(135deg, #0A1128, #001F54);
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 2px;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(10, 17, 40, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #E20404, #C70000);
        }

        .btn-danger:hover {
            box-shadow: 0 5px 15px rgba(226, 4, 4, 0.3);
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            white-space: nowrap;
        }

        .status-pending {
            background: #FFF3CD;
            color: #856404;
        }

        .status-confirmed {
            background: #D4EDDA;
            color: #155724;
        }

        .status-cancelled {
            background: #F8D7DA;
            color: #721C24;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
        }

        .alert-success {
            background: #D4EDDA;
            color: #155724;
            border: 1px solid #C3E6CB;
        }

        .alert-error {
            background: #F8D7DA;
            color: #721C24;
            border: 1px solid #F5C6CB;
        }

        select {
            padding: 5px 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 12px;
        }

        .order-info {
            font-size: 12px;
            color: #666;
            white-space: nowrap;
        }

        /* Mobile specific styles */
        @media (max-width: 768px) {
            .navbar {
                flex-wrap: wrap;
                justify-content: center;
                padding: 10px 15px;
            }

            .navbar .brand {
                width: 100%;
                text-align: center;
                margin-bottom: 10px;
            }

            .navbar .nav-right {
                width: 100%;
                justify-content: center;
                gap: 10px;
                flex-wrap: wrap;
            }
            .navbar .nav-right a {
                padding: 6px 12px;
                font-size: 0.85rem;
                margin: 0 5px;
            }

            .page-title h1 {
                font-size: 2rem;
            }

            .container {
                padding: 0 15px;
                margin: 20px auto;
            }

            .stats-grid {
                grid-template-columns: 1fr; /* Satu kolom di mobile */
                gap: 15px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-number {
                font-size: 1.5rem;
            }
            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .card {
                padding: 20px;
            }

            /* Table specific adjustments for mobile */
            table {
                min-width: unset; /* Hapus min-width di mobile */
            }
            th, td {
                padding: 8px;
                font-size: 0.75rem;
            }
            .order-info {
                font-size: 0.7rem;
            }
            .status-badge {
                font-size: 0.65rem;
            }
            select {
                padding: 4px 6px;
                font-size: 0.7rem;
            }
            .btn-danger {
                padding: 5px 10px;
                font-size: 0.65rem;
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <a href="admin_panel.php" class="brand">Dasbor Admin</a>
    <div class="nav-right">
        <a href="../index.php">Beranda</a>
        <a href="admin_panel.php">Dasbor</a>
        <a href="kelola_artis.php">Artis</a> <a href="kelola_pengguna.php">Pengguna</a> <a href="../logout.php">Keluar</a>
    </div>
</div>

<div class="container">
    <div class="page-title">
        <h1>Kelola Pemesanan</h1>
        <p style="color: rgba(255,255,255,0.8);">Lihat dan kelola data pemesanan tiket konser</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $stats['total_orders'] ?></div>
            <div class="stat-label">Total Pemesanan</div>
        </div>

        <div class="stat-card">
            <div class="stat-number"><?= $stats['pending_orders'] ?></div>
            <div class="stat-label">Menunggu Konfirmasi</div>
        </div>

        <div class="stat-card">
            <div class="stat-number"><?= $stats['confirmed_orders'] ?></div>
            <div class="stat-label">Dikonfirmasi</div>
        </div>

        <div class="stat-card">
            <div class="stat-number"><?= $stats['cancelled_orders'] ?></div>
            <div class="stat-label">Dibatalkan</div>
        </div>

        <div class="stat-card">
            <div class="stat-number">Rp <?= number_format($stats['total_revenue'] ?? 0, 0, ',', '.') ?></div>
            <div class="stat-label">Total Pendapatan</div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom: 20px; color: #333;">Daftar Pemesanan</h3>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?= $success_message ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?= $error_message ?></div>
        <?php endif; ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pemesan</th>
                        <th>Artis/Konser</th>
                        <th>Tanggal Konser</th>
                        <th>Jumlah Tiket</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Tanggal Pesan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_orders && $result_orders->num_rows > 0): ?>
                        <?php while ($row = $result_orders->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['user_name'] ?? 'Pengguna Dihapus') ?></strong>
                                    <div class="order-info"><?= htmlspecialchars($row['user_email'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($row['nama_artis'] ?? 'Artis Dihapus') ?></strong>
                                    <div class="order-info"><?= htmlspecialchars($row['lokasi'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <?php if ($row['tanggal_konser']): ?>
                                        <?= date('d/m/Y H:i', strtotime($row['tanggal_konser'])) ?>
                                    <?php else: ?>
                                        <span class="order-info">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $row['jumlah_tiket'] ?></td>
                                <td>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                                <td>
                                    <span class="status-badge status-<?= $row['status'] ?>">
                                        <?php
                                        switch($row['status']) {
                                            case 'pending': echo 'Tertunda'; break;
                                            case 'confirmed': echo 'Dikonfirmasi'; break;
                                            case 'cancelled': echo 'Dibatalkan'; break;
                                            default: echo $row['status'];
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($row['tanggal_pesan'])) ?></td>
                                <td>
                                    <form method="post" style="display: inline-block; margin-right: 5px;">
                                        <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                        <select name="new_status" onchange="this.form.submit()">
                                            <option value="pending" <?= ($row['status'] == 'pending') ? 'selected' : '' ?>>Tertunda</option>
                                            <option value="confirmed" <?= ($row['status'] == 'confirmed') ? 'selected' : '' ?>>Dikonfirmasi</option>
                                            <option value="cancelled" <?= ($row['status'] == 'cancelled') ? 'selected' : '' ?>>Dibatalkan</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>

                                    <a href="?delete=<?= $row['id'] ?>"
                                       class="btn btn-danger"
                                       onclick="return confirm('Yakin ingin menghapus pemesanan ini?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: #666;">
                                Belum ada data pemesanan
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>