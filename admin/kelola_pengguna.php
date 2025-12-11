<?php
session_start();

// Pastikan hanya admin yang dapat mengakses halaman ini
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_panel.php");
    exit();
}

include '../koneksi.php';

// Inisialisasi pesan
$success_message = null;
$error_message = null;

// Proses hapus pengguna
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];

    // Cek agar tidak menghapus admin sendiri
    if ($id != $_SESSION['user_id']) {
        $sql = "DELETE FROM users WHERE id = ? AND role != 'admin'";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $success_message = "Pengguna berhasil dihapus!";
            } else {
                $error_message = "Gagal menghapus pengguna.";
            }
            $stmt->close();
        }
    } else {
        $error_message = "Tidak dapat menghapus akun admin yang sedang aktif.";
    }
}

// Proses ubah role pengguna
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'];
    $new_role = $_POST['new_role'];

    if ($user_id != $_SESSION['user_id']) { // Tidak bisa mengubah role sendiri
        $sql = "UPDATE users SET role = ? WHERE id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("si", $new_role, $user_id);
            if ($stmt->execute()) {
                $success_message = "Peran pengguna berhasil diubah!";
            } else {
                $error_message = "Gagal mengubah peran pengguna.";
            }
            $stmt->close();
        }
    } else {
        $error_message = "Tidak dapat mengubah peran sendiri.";
    }
}

// Ambil data pengguna
$query_users = "SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC";
$result_users = $conn->query($query_users);

// Ambil statistik
$query_stats = "SELECT
    COUNT(*) as total_users,
    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as total_admin,
    SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as total_regular
    FROM users";
$result_stats = $conn->query($query_stats);
$stats = $result_stats->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - Panel Admin</title>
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
            max-width: 1400px;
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
            min-width: 700px; /* Lebar minimum tabel agar tidak terlalu menyusut */
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: linear-gradient(135deg, #0A1128, #001F54);
            color: white;
            font-weight: 500;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .btn {
            display: inline-block;
            padding: 8px 15px;
            background: linear-gradient(135deg, #0A1128, #001F54);
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 20px;
            font-size: 12px;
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

        .btn-warning {
            background: linear-gradient(135deg, #FFC107, #FF8F00);
        }

        .btn-warning:hover {
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.3);
        }

        .role-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            white-space: nowrap;
        }

        .role-admin {
            background: #FFF3CD;
            color: #856404;
        }

        .role-user {
            background: #D1ECF1;
            color: #0C5460;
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
                padding: 15px; /* Perkecil padding kartu */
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
                font-size: 0.8rem;
            }
            .role-badge {
                font-size: 0.7rem;
            }
            select {
                padding: 4px 6px;
                font-size: 0.75rem;
            }
            .btn-danger {
                padding: 5px 10px;
                font-size: 0.7rem;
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
        <a href="kelola_artis.php">Artis</a> <a href="kelola_pesanan.php">Pemesanan</a> <a href="../logout.php">Keluar</a>
    </div>
</div>

<div class="container">
    <div class="page-title">
        <h1>Kelola Pengguna</h1>
        <p style="color: rgba(255,255,255,0.8);">Lihat dan kelola data pengguna sistem</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $stats['total_users'] ?></div>
            <div class="stat-label">Total Pengguna</div>
        </div>

        <div class="stat-card">
            <div class="stat-number"><?= $stats['total_admin'] ?></div>
            <div class="stat-label">Admin</div>
        </div>

        <div class="stat-card">
            <div class="stat-number"><?= $stats['total_regular'] ?></div>
            <div class="stat-label">Pengguna Biasa</div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom: 20px; color: #333;">Daftar Pengguna</h3>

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
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Tanggal Daftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_users && $result_users->num_rows > 0): ?>
                        <?php while ($row = $result_users->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td>
                                    <span class="role-badge role-<?= $row['role'] ?>">
                                        <?= $row['role'] == 'admin' ? 'Admin' : 'Pengguna' ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($row['created_at'] ?? 'now')) ?></td>
                                <td>
                                    <form method="post" style="display: inline-block; margin-right: 10px;">
                                        <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                                        <select name="new_role" onchange="this.form.submit()"
                                                <?= ($row['id'] == $_SESSION['user_id']) ? 'disabled' : '' ?>>
                                            <option value="user" <?= ($row['role'] == 'user') ? 'selected' : '' ?>>Pengguna</option>
                                            <option value="admin" <?= ($row['role'] == 'admin') ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                        <input type="hidden" name="update_role" value="1">
                                    </form>

                                    <?php if ($row['id'] != $_SESSION['user_id'] && $row['role'] != 'admin'): ?>
                                        <a href="?delete=<?= $row['id'] ?>"
                                           class="btn btn-danger"
                                           onclick="return confirm('Yakin ingin menghapus pengguna ini?')">
                                            Hapus
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #666;">
                                Belum ada data pengguna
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