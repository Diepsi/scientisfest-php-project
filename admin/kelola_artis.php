<?php
session_start(); // Memulai sesi PHP.
include '../koneksi.php'; // Menyertakan file koneksi database.

// Set zona waktu default ke WIB (Asia/Jakarta)
date_default_timezone_set('Asia/Jakarta');

// Pastikan hanya admin yang dapat mengakses halaman ini
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); // Alihkan ke halaman login jika bukan admin
    exit();
}

// ⚠️ MODIFIKASI PHP UNTUK BATAS MINIMUM TANGGAL ⚠️
// Hitung tanggal 6 bulan dari sekarang (batas minimum input)
$min_date_obj = new DateTime('+6 months', new DateTimeZone('Asia/Jakarta'));
// Format tanggal minimum dalam format yang dibutuhkan input datetime-local: YYYY-MM-DDTHH:MM
// Kita atur waktunya ke 00:00 untuk membatasi input pada hari itu
$min_date_formatted = $min_date_obj->format('Y-m-d\TH:i');


// Inisialisasi pesan untuk notifikasi sukses atau error
$success_message = null;
$error_message = null;

// Proses tambah artis
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_artis'])) {
    // Mengambil dan membersihkan data dari form
    $nama_artis = trim($_POST['nama_artis']);
    $genre = trim($_POST['genre']);
    $deskripsi = trim($_POST['deskripsi']);
    $tanggal_konser = $_POST['tanggal_konser']; // Format ini seharusnya sudah YYYY-MM-DDTHH:MM dari input
    $harga_tiket = $_POST['harga_tiket'];
    $lokasi = trim($_POST['lokasi']);
    $status_acara = $_POST['status_acara'] ?? 'upcoming'; // Default 'upcoming' jika tidak diset
    $stok_tiket = (int)($_POST['stok_tiket'] ?? 0); // Ambil stok_tiket dari POST

    // ⚠️ VALIDASI SERVER TAMBAHAN UNTUK TANGGAL ⚠️
    if (strtotime($tanggal_konser) < strtotime($min_date_formatted)) {
        $error_message = "Tanggal Konser harus minimal 6 bulan dari hari ini.";
    }

    // Inisialisasi jalur foto
    $foto_path = null;

    // Menangani upload foto
    if (!isset($error_message) && isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $upload_dir = '../assets/images/'; // Direktori untuk menyimpan foto

        // Buat folder jika belum ada
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true); // Buat direktori dengan izin 0755
        }

        // Ambil ekstensi file dan periksa jenis file yang diizinkan
        $file_extension = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        // Validasi Sisi Server (Wajib untuk Keamanan)
        if (in_array($file_extension, $allowed_extensions)) {
            // Buat nama file unik untuk menghindari duplikasi
            $filename = 'artist_' . time() . '_' . uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $filename;

            // Pindahkan file yang diupload dari lokasi sementara ke direktori tujuan
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_path)) {
                $foto_path = 'assets/images/' . $filename; // Simpan jalur relatif untuk database
            } else {
                $error_message = "Gagal mengupload foto. Pastikan folder assets/images dapat ditulis.";
            }
        } else {
            $error_message = "Format foto tidak valid. Gunakan JPG, JPEG, PNG, atau GIF.";
        }
    }

    // Validasi input wajib sebelum memasukkan ke database
    if (!isset($error_message) && !empty($nama_artis) && !empty($genre) && !empty($tanggal_konser) && !empty($harga_tiket)) {
        // Query SQL untuk memasukkan data artis baru
        $sql = "INSERT INTO artis (nama_artis, genre, deskripsi, tanggal_konser, harga_tiket, lokasi, foto, status_acara, stok_tiket) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = $conn->prepare($sql)) {
            // Bind parameter ke statement
            // "ssssdsssi" mewakili tipe data: string, string, string, string, double, string, string, string, integer
            $stmt->bind_param("ssssdsssi", $nama_artis, $genre, $deskripsi, $tanggal_konser, $harga_tiket, $lokasi, $foto_path, $status_acara, $stok_tiket);
            if ($stmt->execute()) {
                $success_message = "Artis berhasil ditambahkan! Data akan muncul di halaman utama.";
            } else {
                $error_message = "Gagal menambahkan artis: " . $stmt->error; // Tampilkan error jika eksekusi gagal
            }
            $stmt->close(); // Tutup statement
        } else {
            $error_message = "Error preparing statement: " . $conn->error; // Tampilkan error jika prepare gagal
        }
    } else if (!isset($error_message)) {
        $error_message = "Harap isi semua field yang wajib (Nama Artis, Genre, Tanggal Konser, Harga Tiket, dan Status Acara).";
    }
}

// Proses edit artis
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_artis'])) {
    // Mengambil dan membersihkan data dari form
    $id = $_POST['id'];
    $nama_artis = trim($_POST['nama_artis']);
    $genre = trim($_POST['genre']);
    $deskripsi = trim($_POST['deskripsi']);
    $tanggal_konser = $_POST['tanggal_konser']; // Format ini seharusnya sudah YYYY-MM-DDTHH:MM dari input
    $harga_tiket = $_POST['harga_tiket'];
    $lokasi = trim($_POST['lokasi']);
    $status_acara = $_POST['status_acara'] ?? 'upcoming'; // Default 'upcoming' jika tidak diset
    $stok_tiket = (int)($_POST['stok_tiket'] ?? 0); // Ambil stok_tiket dari POST

    // ⚠️ VALIDASI SERVER TAMBAHAN UNTUK TANGGAL PADA EDIT ⚠️
    // Hanya validasi jika tanggal yang dimasukkan lebih awal dari batas minimum 6 bulan.
    if (strtotime($tanggal_konser) < strtotime($min_date_formatted)) {
        $error_message = "Tanggal Konser harus minimal 6 bulan dari hari ini.";
    }

    $foto_path = null;
    $update_foto = false; // Flag untuk menentukan apakah foto perlu diupdate di database

    // Menangani upload foto untuk edit
    if (!isset($error_message) && isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $upload_dir = '../assets/images/';

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_extension = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        // Validasi Sisi Server (Wajib untuk Keamanan)
        if (in_array($file_extension, $allowed_extensions)) {
            // Ambil jalur foto lama dari database untuk dihapus
            $query_old_foto = "SELECT foto FROM artis WHERE id = ?";
            if ($stmt = $conn->prepare($query_old_foto)) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $old_foto_path = $row['foto'];
                    // Hapus foto lama jika ada dan bukan salah satu foto default
                    $default_images = ['sample-event.jpg', 'jkt48.jpg', 'Bernadya.jpg', 'placeholder.jpg', 'raisa.jpg', 'tulus.jpg', 'fiersa.jpg', 'noah.jpg']; // Tambahkan daftar gambar default Anda
                    $is_default_image = false;
                    foreach ($default_images as $default_img) {
                        if (str_contains($old_foto_path, $default_img)) {
                            $is_default_image = true;
                            break;
                        }
                    }

                    if ($old_foto_path && file_exists('../' . $old_foto_path) && !$is_default_image) {
                        unlink('../' . $old_foto_path);
                    }
                }
                $stmt->close();
            }

            // Upload foto baru
            $filename = 'artist_' . time() . '_' . uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $filename;

            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_path)) {
                $foto_path = 'assets/images/' . $filename; // Simpan jalur relatif
                $update_foto = true; // Set flag update foto menjadi true
            } else {
                $error_message = "Gagal mengupload foto baru.";
            }
        } else {
            $error_message = "Format foto tidak valid. Gunakan JPG, JPEG, PNG, atau GIF.";
        }
    }

    // Update data artis di database
    if (!isset($error_message)) {
        if ($update_foto) {
            // Query untuk update data artis termasuk foto
            $sql = "UPDATE artis SET nama_artis = ?, genre = ?, deskripsi = ?, tanggal_konser = ?, harga_tiket = ?, lokasi = ?, foto = ?, status_acara = ?, stok_tiket = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            // "ssssdsssi" mewakili tipe data: string, string, string, string, double, string, string, string, integer
            $stmt->bind_param("ssssdsssii", $nama_artis, $genre, $deskripsi, $tanggal_konser, $harga_tiket, $lokasi, $foto_path, $status_acara, $stok_tiket, $id);
        } else {
            // Query untuk update data artis tanpa mengubah foto
            $sql = "UPDATE artis SET nama_artis = ?, genre = ?, deskripsi = ?, tanggal_konser = ?, harga_tiket = ?, lokasi = ?, status_acara = ?, stok_tiket = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            // "ssssdssii" mewakili tipe data: string, string, string, string, double, string, string, integer, integer (ditambah id)
            $stmt->bind_param("ssssdssii", $nama_artis, $genre, $deskripsi, $tanggal_konser, $harga_tiket, $lokasi, $status_acara, $stok_tiket, $id);
        }

        if ($stmt->execute()) {
            $success_message = "Data artis berhasil diperbarui!";
            // Redirect untuk membersihkan parameter GET 'edit' dari URL setelah berhasil edit
            header("Location: kelola_artis.php?status=success_edit");
            exit();
        } else {
            $error_message = "Gagal memperbarui data artis: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Proses hapus artis
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];

    // Ambil jalur foto dari database sebelum menghapus data
    $query_foto = "SELECT foto FROM artis WHERE id = ?";
    if ($stmt = $conn->prepare($query_foto)) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $foto_path = $row['foto'];
            // Hapus foto dari server jika ada dan bukan salah satu foto default
            $default_images = ['sample-event.jpg', 'jkt48.jpg', 'Bernadya.jpg', 'placeholder.jpg', 'raisa.jpg', 'tulus.jpg', 'fiersa.jpg', 'noah.jpg']; // Tambahkan daftar gambar default Anda
            $is_default_image = false;
            foreach ($default_images as $default_img) {
                if (str_contains($foto_path, $default_img)) {
                    $is_default_image = true;
                    break;
                }
            }
            if ($foto_path && file_exists('../' . $foto_path) && !$is_default_image) {
                unlink('../' . $foto_path);
            }
        }
        $stmt->close();
    }

    // Hapus data dari database
    $sql = "DELETE FROM artis WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success_message = "Artis berhasil dihapus!";
            // Redirect untuk membersihkan parameter GET 'delete' dari URL setelah berhasil hapus
            header("Location: kelola_artis.php?status=success_delete");
            exit();
        } else {
            $error_message = "Gagal menghapus artis: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Ambil data artis untuk form edit (jika ada parameter 'edit' di URL)
$edit_data = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $id = $_GET['edit'];
    $query_edit = "SELECT * FROM artis WHERE id = ?";
    if ($stmt = $conn->prepare($query_edit)) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $edit_data = $result->fetch_assoc(); // Ambil data artis yang akan diedit
        $stmt->close();
    }
}

// Menangani pesan status dari redirect
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'success_edit') {
        $success_message = "Data artis berhasil diperbarui!";
    } elseif ($_GET['status'] == 'success_delete') {
        $success_message = "Artis berhasil dihapus!";
    }
}

// Ambil semua data artis untuk ditampilkan di tabel
$query_artis = "SELECT * FROM artis ORDER BY tanggal_konser ASC";
$result_artis = $conn->query($query_artis);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Artis - Platform Konser Admin</title>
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

        .card {
            background: #FFFFFF;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }

        .form-group input, .form-group textarea, .form-group select {
            padding: 12px;
            border: 2px solid #DDDDDD;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: #0A1128;
        }

        .photo-upload {
            border: 2px dashed #DDDDDD;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            transition: border-color 0.3s ease;
        }

        .photo-upload:hover {
            border-color: #0A1128;
        }

        .photo-preview {
            max-width: 200px;
            max-height: 200px;
            margin: 10px auto;
            border-radius: 8px;
            object-fit: cover;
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

        .btn-warning {
            background: linear-gradient(135deg, #FFC107, #FF8F00);
            padding: 8px 15px;
            font-size: 12px;
        }

        .btn-danger {
            background: linear-gradient(135deg, #E20404, #C70000);
            padding: 8px 15px;
            font-size: 12px;
        }

        .btn-success {
            background: linear-gradient(135deg, #28A745, #20C997);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6C757D, #5A6268);
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            min-width: 800px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            vertical-align: middle;
        }

        th {
            background: linear-gradient(135deg, #0A1128, #001F54);
            color: white;
            font-weight: 500;
        }

        tr:hover {
            background-color: #f5f5f5;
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

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            white-space: nowrap;
        }

        .status-upcoming {
            background: #E0F2F7;
            color: #004085;
        }

        .status-past {
            background: #F0F0F0;
            color: #666;
        }

        .artist-photo {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .instructions {
            background: #E0F2F7;
            border-left: 4px solid #0A1128;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .preview-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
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

            .card {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .btn {
                width: auto;
                margin-right: 5px;
                padding: 10px 15px;
                font-size: 0.9rem;
                display: block;
                margin-bottom: 10px;
            }
            .btn-success, .btn-secondary {
                display: block;
                width: 100%;
                margin-bottom: 10px;
            }

            /* Table specific adjustments for mobile */
            table {
                min-width: unset;
            }
            th, td {
                padding: 8px;
                font-size: 0.8rem;
            }
            .artist-photo {
                width: 40px;
                height: 40px;
            }
            .status-badge {
                font-size: 0.7rem;
            }
            .btn-warning, .btn-danger {
                padding: 6px 10px;
                font-size: 0.75rem;
                display: inline-block;
                margin: 2px;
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
        <a href="kelola_pengguna.php">Pengguna</a>
        <a href="kelola_pesanan.php">Pemesanan</a>
        <a href="../logout.php" class="btn-danger">Keluar</a>
    </div>
</div>

<div class="container">
    <div class="page-title">
        <h1>Kelola Artis</h1>
        <p style="color: rgba(255,255,255,0.8);">Tambah, edit, dan kelola data artis konser yang akan tampil di halaman utama</p>
    </div>


    <div class="card">
        <h3 style="margin-bottom: 20px; color: #333;">
            <?= $edit_data ? 'Edit Artis' : 'Tambah Artis Baru' ?>
        </h3>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <?= $success_message ?>
                <?php if (!isset($_GET['status'])): // Hanya tampilkan link ini jika bukan dari redirect status ?>
                    <a href="../index.php" style="color: #155724; font-weight: bold; text-decoration: underline;">Lihat di Beranda</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"> <?= $error_message ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <?php if ($edit_data): ?>
                <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="nama_artis">Nama Artis *</label>
                    <input type="text" id="nama_artis" name="nama_artis"
                                 value="<?= $edit_data ? htmlspecialchars($edit_data['nama_artis']) : '' ?>"
                                 placeholder="Contoh: Taylor Swift" required>
                </div>

                <div class="form-group">
                    <label for="genre">Genre Musik *</label>
                    <select id="genre" name="genre" required>
                        <option value="">Pilih Genre</option>
                        <option value="Pop" <?= ($edit_data && $edit_data['genre'] == 'Pop') ? 'selected' : '' ?>>Pop</option>
                        <option value="Rock" <?= ($edit_data && $edit_data['genre'] == 'Rock') ? 'selected' : '' ?>>Rock</option>
                        <option value="Jazz" <?= ($edit_data && $edit_data['genre'] == 'Jazz') ? 'selected' : '' ?>>Jazz</option>
                        <option value="R&B" <?= ($edit_data && $edit_data['genre'] == 'R&B') ? 'selected' : '' ?>>R&B</option>
                        <option value="Hip Hop" <?= ($edit_data && $edit_data['genre'] == 'Hip Hop') ? 'selected' : '' ?>>Hip Hop</option>
                        <option value="Electronic" <?= ($edit_data && $edit_data['genre'] == 'Electronic') ? 'selected' : '' ?>>Electronic</option>
                        <option value="Indie" <?= ($edit_data && $edit_data['genre'] == 'Indie') ? 'selected' : '' ?>>Indie</option>
                        <option value="Alternative" <?= ($edit_data && $edit_data['genre'] == 'Alternative') ? 'selected' : '' ?>>Alternative</option>
                        <option value="Dangdut" <?= ($edit_data && $edit_data['genre'] == 'Dangdut') ? 'selected' : '' ?>>Dangdut</option>
                        <option value="Klasik" <?= ($edit_data && $edit_data['genre'] == 'Klasik') ? 'selected' : '' ?>>Klasik</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal_konser">Tanggal & Waktu Konser *</label>
                    <input type="datetime-local" id="tanggal_konser" name="tanggal_konser"
                                 value="<?= $edit_data ? date('Y-m-d\TH:i', strtotime($edit_data['tanggal_konser'])) : '' ?>"
                                 min="<?= $min_date_formatted ?>"
                                 required>
                    <p style="color: #666; font-size: 0.85rem; margin-top: 5px;">
                        Tanggal harus minimal 6 bulan dari sekarang (Minimum: **<?= date('d M Y, H:i', strtotime($min_date_formatted)) ?>**)
                    </p>
                </div>

                <div class="form-group">
                    <label for="harga_tiket">Harga Tiket (Rp) *</label>
                    <input type="number" id="harga_tiket" name="harga_tiket"
                                 value="<?= $edit_data ? $edit_data['harga_tiket'] : '' ?>"
                                 min="0" step="1000" placeholder="250000" required>
                </div>

                <div class="form-group">
                    <label for="stok_tiket">Stok Tiket *</label>
                    <input type="number" id="stok_tiket" name="stok_tiket"
                                 value="<?= $edit_data ? $edit_data['stok_tiket'] : 0 ?>"
                                 min="0" placeholder="Jumlah tiket tersedia" required>
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi Konser</label>
                    <input type="text" id="lokasi" name="lokasi"
                                 value="<?= $edit_data ? htmlspecialchars($edit_data['lokasi']) : '' ?>"
                                 placeholder="Contoh: Jakarta Convention Center, Hall A">
                </div>

                <div class="form-group">
                    <label for="status_acara">Status Acara *</label>
                    <select id="status_acara" name="status_acara" required>
                        <option value="upcoming" <?= ($edit_data && ($edit_data['status_acara'] ?? '') == 'upcoming') ? 'selected' : '' ?>>Akan Datang</option>
                        <option value="other" <?= ($edit_data && ($edit_data['status_acara'] ?? '') == 'other') ? 'selected' : '' ?>>Lainnya/Selesai</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="foto">Foto Artis</label>
                    <div class="photo-upload">
                        <input type="file" id="foto" name="foto" 
                               accept="image/jpeg, image/png, image/gif" 
                               onchange="previewImage(this); validateFile(this);">
                        <p style="margin: 10px 0; color: #666;">Klik untuk memilih foto (JPG, JPEG, PNG, GIF)</p>
                        
                        <span id="file-error-message" style="color: #E20404; font-size: 0.85rem; display: none; margin-top: 5px; font-weight: 500;">
                            Hanya file JPG, JPEG, PNG, dan GIF yang diperbolehkan.
                        </span>
                        <?php if ($edit_data && $edit_data['foto']): ?>
                            <div class="preview-container" id="existing-photo-preview">
                                <img src="../<?= htmlspecialchars($edit_data['foto']) ?>"
                                        alt="Foto saat ini" class="photo-preview">
                                <span style="color: #666; font-size: 0.85rem;">Foto saat ini</span>
                            </div>
                        <?php endif; ?>

                        <img id="new-photo-preview" class="photo-preview" style="display: none;">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi Konser</label>
                <textarea id="deskripsi" name="deskripsi" rows="4"
                                 placeholder="Contoh: Konser spektakuler dengan hits terbaik sepanjang masa..."><?= $edit_data ? htmlspecialchars($edit_data['deskripsi']) : '' ?></textarea>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" name="<?= $edit_data ? 'edit_artis' : 'tambah_artis' ?>" class="btn btn-success">
                    <?= $edit_data ? 'Simpan Perubahan' : 'Tambah Artis' ?>
                </button>

                <?php if ($edit_data): ?>
                    <a href="kelola_artis.php" class="btn btn-secondary">Batal Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-bottom: 20px; color: #333;">Daftar Artis Terdaftar</h3>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>ID</th>
                        <th>Nama Artis</th>
                        <th>Genre</th>
                        <th>Tanggal Konser</th>
                        <th>Harga Tiket</th>
                        <th>Stok</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_artis && $result_artis->num_rows > 0): ?>
                        <?php while ($row = $result_artis->fetch_assoc()): ?>
                            <?php
                            $tanggal_konser_obj = null;
                            $status_info = 'unknown'; // Untuk menentukan apakah acara sudah lewat atau akan datang

                            if (!empty($row['tanggal_konser'])) {
                                try {
                                    // Membuat objek DateTime dari string tanggal_konser
                                    $tanggal_konser_obj = new DateTime($row['tanggal_konser'], new DateTimeZone('Asia/Jakarta'));
                                    $sekarang = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
                                    $status_info = ($tanggal_konser_obj > $sekarang) ? 'upcoming' : 'past';
                                } catch (Exception $e) {
                                    $status_info = 'unknown';
                                }
                            }
                            ?>
                            <tr>
                                <td>
                                    <?php if (!empty($row['foto']) && file_exists('../' . $row['foto'])): ?>
                                        <img src="../<?= htmlspecialchars($row['foto']) ?>"
                                                     alt="<?= htmlspecialchars($row['nama_artis']) ?>"
                                                     class="artist-photo">
                                    <?php else: ?>
                                        <div style="width: 60px; height: 60px; background: #f0f0f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.75rem; text-align: center;">
                                            No Img
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['id']) ?></td>
                                <td><strong><?= htmlspecialchars($row['nama_artis']) ?></strong></td>
                                <td>
                                    <span style="background: #E0F2F7; color: #1976D2; padding: 2px 8px; border-radius: 12px; font-size: 11px; white-space: nowrap;">
                                        <?= htmlspecialchars($row['genre']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($tanggal_konser_obj): ?>
                                        <?= $tanggal_konser_obj->format('d/m/Y H:i') ?>
                                    <?php else: ?>
                                        <span style="color: #999; font-size: 0.8em;">Tanggal tidak valid</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (isset($row['harga_tiket']) && is_numeric($row['harga_tiket'])): ?>
                                        <strong style="color: #28a745;">Rp <?= number_format($row['harga_tiket'], 0, ',', '.') ?></strong>
                                    <?php else: ?>
                                        <span style="color: #999;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['stok_tiket']) ?></td>
                                <td><?= htmlspecialchars($row['lokasi'] ?: '-') ?></td>
                                <td>
                                    <?php
                                    // Menggunakan operator null coalescing untuk menangani kasus jika 'status_acara' tidak ada
                                    $status_acara_display = $row['status_acara'] ?? '';
                                    if ($status_acara_display == 'upcoming'): ?>
                                        <span class="status-badge status-upcoming">Akan Datang</span>
                                    <?php elseif ($status_acara_display == 'other'): ?>
                                        <span class="status-badge status-past">Acara Lainnya</span>
                                    <?php else: ?>
                                        <span class="status-badge" style="background: #f0f0f0; color: #666;">Tidak diketahui</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="?edit=<?= $row['id'] ?>"
                                       class="btn-warning">
                                            Edit
                                    </a>
                                    <a href="?delete=<?= $row['id'] ?>"
                                       class="btn-danger"
                                       onclick="return confirm('Yakin ingin menghapus artis ini? Ini akan menghapus semua data terkait.')">
                                            Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" style="text-align: center; color: #666;">
                                Belum ada data artis
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Fungsi untuk menampilkan preview gambar yang diupload
    function previewImage(input) {
        var newPreview = document.getElementById('new-photo-preview');
        var existingPreviewContainer = document.getElementById('existing-photo-preview');

        // Sembunyikan preview lama jika ada
        if (existingPreviewContainer) {
            existingPreviewContainer.style.display = 'none';
        }
        
        // HANYA tampilkan preview jika validasi file lolos 
        if (input.files && input.files[0] && document.getElementById('file-error-message').style.display !== 'block') {
            var reader = new FileReader();
            reader.onload = function(e) {
                newPreview.src = e.target.result;
                newPreview.style.display = 'block'; // Tampilkan preview gambar baru
            };
            reader.readAsDataURL(input.files[0]);
        } else {
            newPreview.src = '';
            newPreview.style.display = 'none'; // Sembunyikan preview jika tidak ada file dipilih atau file tidak valid
            // Tampilkan kembali preview lama jika tidak ada file baru dan ada preview lama
            if (existingPreviewContainer && !input.files[0]) {
                existingPreviewContainer.style.display = 'flex';
            }
        }
    }

    // Fungsi Validasi File Sisi Klien untuk Notifikasi 
    function validateFile(input) {
        const file = input.files[0];
        const errorMessage = document.getElementById('file-error-message');
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        let isValid = true;

        if (file) {
            // Cek tipe file (MIME type)
            if (!allowedTypes.includes(file.type)) {
                isValid = false;
            }
            
            // Jika tidak valid, kosongkan input file dan tampilkan pesan error
            if (!isValid) {
                input.value = ''; // Mengosongkan input file agar tidak terkirim (PENTING!)
                errorMessage.style.display = 'block';
                // Panggil previewImage lagi untuk memastikan preview disembunyikan
                previewImage(input); 
            } else {
                // Jika valid, sembunyikan pesan error
                errorMessage.style.display = 'none';
            }
        } else {
            // Sembunyikan pesan error jika pengguna menghapus pilihan file
            errorMessage.style.display = 'none';
        }
    }
</script>

</body>
</html>