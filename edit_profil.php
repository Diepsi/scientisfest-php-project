<?php
session_start();

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit();
}

// Ambil data profil dari session
$nama = $_SESSION['name'] ?? 'Pengguna';
$email = $_SESSION['email'] ?? 'Email tidak tersedia';
$phone = $_SESSION['phone'] ?? 'Belum diisi';
$role = $_SESSION['role'] ?? 'pengguna';

$error_message = '';
$success_message = '';

// Proses form jika disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_nama = trim($_POST['name']);
    $new_email = trim($_POST['email']);
    $new_phone = trim($_POST['phone']);
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';

    // Validasi sederhana untuk data profil
    if (empty($new_nama) || empty($new_email) || empty($new_phone)) {
        $error_message = 'Semua kolom profil (Nama, Email, Telepon) harus diisi.';
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Format email tidak valid.';
    } else {
        // Validasi kata sandi jika diisi
        if (!empty($new_password)) {
            if (strlen($new_password) < 6) {
                $error_message = 'Kata sandi baru minimal 6 karakter.';
            } elseif ($new_password !== $confirm_new_password) {
                $error_message = 'Konfirmasi kata sandi baru tidak cocok.';
            }
        }

        // Jika tidak ada error dari validasi profil atau password
        if (empty($error_message)) {
            // SIMULASI PEMBARUAN DATA (Anda harus mengganti ini dengan UPDATE ke database Anda)
            $_SESSION['name'] = $new_nama;
            $_SESSION['email'] = $new_email;
            $_SESSION['phone'] = $new_phone;

            if (!empty($new_password)) {
                // Dalam aplikasi nyata: password_hash($new_password, PASSWORD_DEFAULT);
                // Untuk simulasi ini, kita tidak benar-benar menyimpan hash
            }

            $_SESSION['success_message'] = 'Profil berhasil diperbarui!';
            header("Location: profile.php");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profil</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #E0F2F7 0%, #B3E5FC 100%);
      min-height: 100vh;
      color: #333;
      display: flex;
      flex-direction: column;
    }

    .navbar {
      background: #0D47A1;
      padding: 15px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 2px 20px rgba(0,0,0,0.1);
      position: sticky;
      top: 0;
      z-index: 100;
      border-bottom: 1px solid rgba(255,255,255,0.2);
    }

    .navbar a.brand {
      color: #FFFFFF;
      text-decoration: none;
      font-size: 1.5rem;
      font-weight: bold;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .navbar .nav-right {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .navbar .nav-right span {
      color: #FFFFFF;
      font-weight: 500;
    }

    .navbar .nav-right a {
      color: #FFFFFF;
      text-decoration: none;
      font-weight: 500;
      padding: 8px 16px;
      border-radius: 20px;
      transition: all 0.3s ease;
      background: rgba(255,255,255,0.1);
    }

    .navbar .nav-right a:hover {
      background: rgba(255,255,255,0.2);
      color: white;
      transform: translateY(-2px);
    }

    .edit-profile-container {
        max-width: 600px;
        margin: 40px auto;
        padding: 0 20px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .edit-profile-card {
      background: #FFFFFF;
      border-radius: 20px;
      padding: 40px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.1);
      backdrop-filter: blur(10px);
      position: relative;
      overflow: hidden;
    }

    .edit-profile-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 5px;
      background: linear-gradient(90deg, #0D47A1, #1976D2);
    }

    .edit-profile-card h1 {
        text-align: center;
        color: #333;
        margin-bottom: 30px;
        font-size: 2rem;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #555;
    }

    .form-group input[type="text"],
    .form-group input[type="email"],
    .form-group input[type="password"] {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 1rem;
        box-sizing: border-box;
    }

    .form-group input[type="text"]:focus,
    .form-group input[type="email"]:focus,
    .form-group input[type="password"]:focus {
        outline: none;
        border-color: #0D47A1;
        box-shadow: 0 0 0 3px rgba(13, 71, 161, 0.2);
    }

    .error-message {
        background-color: #f8d7da;
        color: #721c24;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        text-align: center;
        border: 1px solid #f5c6cb;
    }

    .action-buttons {
      display: flex;
      gap: 15px;
      justify-content: center;
      flex-wrap: wrap;
      margin-top: 30px;
    }

    .btn {
      padding: 12px 25px;
      border: none;
      border-radius: 25px;
      text-decoration: none;
      font-weight: 500;
      transition: all 0.3s ease;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .btn-primary {
      background: linear-gradient(135deg, #0D47A1, #1976D2);
      color: white;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(13, 71, 161, 0.3);
    }

    .btn-cancel {
        background: #F0F0F0;
        color: #555;
        border: 1px solid #ccc;
    }

    .btn-cancel:hover {
        background: #E0E0E0;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    @media (max-width: 768px) {
        .edit-profile-card {
            padding: 25px;
            margin: 20px;
        }
        .navbar {
            padding: 10px 15px;
        }
        .navbar .nav-right {
            gap: 10px;
            flex-direction: column;
            align-items: flex-end;
        }
        .navbar .nav-right span, .navbar .nav-right a {
            font-size: 0.9rem;
        }
        .edit-profile-card h1 {
            font-size: 1.8rem;
        }
        .form-group label {
            font-size: 0.9rem;
        }
        .form-group input {
            padding: 10px;
            font-size: 0.9rem;
        }
        .action-buttons {
            flex-direction: column;
        }
        .btn {
            width: 100%;
            padding: 10px;
            font-size: 0.9rem;
        }
    }
    @media (max-width: 480px) {
        .edit-profile-card {
            padding: 15px;
            margin: 15px;
        }
        .edit-profile-card h1 {
            font-size: 1.5rem;
        }
    }
  </style>
</head>
<body>

<div class="navbar">
  <a href="index.php" class="brand">
     <span>Konser</span>
  </a>
  <div class="nav-right">
    <span>Halo, <?= htmlspecialchars($nama) ?></span>
    <a href="profile.php">Profil</a>
    <a href="logout.php">Keluar</a>
  </div>
</div>

<div class="edit-profile-container">
  <div class="edit-profile-card">
    <h1>Edit Profil</h1>

    <?php if (isset($error_message) && $error_message !== ''): ?>
        <div class="error-message">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <form action="edit_profil.php" method="POST">
      <div class="form-group">
        <label for="name">Nama Lengkap:</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($nama) ?>" required>
      </div>

      <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
      </div>

      <div class="form-group">
        <label for="phone">Nomor Telepon:</label>
        <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($phone) ?>" required>
      </div>

      <hr class="my-6 border-t border-gray-200"> <h2 class="text-center text-xl font-semibold mb-4 text-gray-700">Ubah Kata Sandi (Opsional)</h2>
      <p class="text-center text-sm text-gray-500 mb-6">Biarkan kosong jika tidak ingin mengubah kata sandi.</p>

      <div class="form-group">
        <label for="new_password">Kata Sandi Baru:</label>
        <input type="password" id="new_password" name="new_password">
      </div>

      <div class="form-group">
        <label for="confirm_new_password">Konfirmasi Kata Sandi Baru:</label>
        <input type="password" id="confirm_new_password" name="confirm_new_password">
      </div>

      <div class="action-buttons">
        <button type="submit" class="btn btn-primary">
            Simpan Perubahan
        </button>
        <a href="profile.php" class="btn btn-cancel">
            Batal
        </a>
      </div>
    </form>
  </div>
</div>

</body>
</html>