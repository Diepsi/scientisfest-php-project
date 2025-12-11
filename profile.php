<?php
session_start();

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit();
}

// Pastikan semua variabel session tersedia
$nama = $_SESSION['name'] ?? 'Pengguna';
$email = $_SESSION['email'] ?? 'Email tidak tersedia';
$phone = $_SESSION['phone'] ?? 'Belum diisi';
$role = $_SESSION['role'] ?? 'pengguna';

// Cek jika ada pesan sukses dari halaman edit_profile.php
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil Pengguna</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #ADD8E6 0%, #87CEEB 100%);
      min-height: 100vh;
      color: #333;
    }

    .navbar {
      background: linear-gradient(135deg, #000080 0%, #4682B4 100%);
      padding: 15px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 2px 20px rgba(0,0,0,0.3);
      position: sticky;
      top: 0;
      z-index: 100;
      border-bottom: 1px solid rgba(255,255,255,0.2);
    }

    .navbar a.brand {
      color: white;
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
      color: white;
      font-weight: 500;
    }

    .navbar .nav-right a {
      color: white;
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

    .profile-container {
      max-width: 800px;
      margin: 40px auto;
      padding: 0 20px;
    }

    .profile-header {
      text-align: center;
      margin-bottom: 30px;
    }

    .profile-header h1 {
      color: white;
      font-size: 2.5rem;
      margin-bottom: 10px;
      text-shadow: 0 2px 10px rgba(0,0,0,0.3);
    }

    .profile-header p {
      color: rgba(255,255,255,0.8);
      font-size: 1.1rem;
    }

    .success-message {
        background-color: #d4edda;
        color: #155724;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        text-align: center;
        border: 1px solid #c3e6cb;
    }

    .profile-card {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 20px;
      padding: 40px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.1);
      backdrop-filter: blur(10px);
      position: relative;
      overflow: hidden;
    }

    .profile-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 5px;
      background: linear-gradient(90deg, #000080, #4682B4);
    }

    .avatar-section {
      text-align: center;
      margin-bottom: 30px;
    }

    .avatar {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      background: linear-gradient(135deg, #000080, #4682B4);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 15px;
      font-size: 3rem;
      color: white;
      box-shadow: 0 10px 30px rgba(0,0,128,0.3);
    }

    .user-name {
      font-size: 1.8rem;
      font-weight: 600;
      color: #333;
      margin-bottom: 5px;
    }

    .user-role {
      color: #000080;
      font-weight: 500;
      text-transform: capitalize;
      background: rgba(0,0,128,0.1);
      padding: 5px 15px;
      border-radius: 15px;
      display: inline-block;
    }

    .profile-info {
      display: grid;
      gap: 20px;
      margin-bottom: 30px;
    }

    .info-item {
      background: rgba(255, 255, 255, 0.7);
      border: 1px solid rgba(0,0,0,0.05);
      display: flex;
      align-items: center;
      padding: 15px 20px;
      border-radius: 10px;
      transition: all 0.3s ease;
    }

    .info-item:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .info-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, #000080, #4682B4);
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 15px;
      font-size: 1.2rem;
      color: white;
    }

    .info-content {
      flex: 1;
    }

    .info-label {
      font-size: 0.9rem;
      color: #666;
      margin-bottom: 2px;
    }

    .info-value {
      font-size: 1.1rem;
      font-weight: 500;
      color: #333;
    }

    .action-buttons {
      display: flex;
      gap: 15px;
      justify-content: center;
      flex-wrap: wrap;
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
      background: linear-gradient(135deg, #000080, #4682B4);
      color: white;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(0,0,128,0.3);
    }

    .btn-danger {
      background: linear-gradient(135deg, #dc3545, #d9534f);
      color: white;
    }

    .btn-danger:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(220,53,69,0.3);
    }

    .btn-secondary {
        background: linear-gradient(135deg, #000080, #4682B4);
        color: white;
        border: none;
    }

    .btn-secondary:hover {
        background: linear-gradient(135deg, #0000B2, #5F9EA0);
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0,0,128,0.3);
    }

    @media (max-width: 768px) {
      .profile-header h1 {
        font-size: 2rem;
      }

      .profile-card {
        padding: 25px;
        margin: 20px;
      }

      .avatar {
        width: 100px;
        height: 100px;
        font-size: 2.5rem;
      }

      .user-name {
        font-size: 1.5rem;
      }

      .action-buttons {
        flex-direction: column;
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
      .info-item {
        flex-direction: column;
        align-items: flex-start;
        padding: 10px 15px;
      }
      .info-icon {
        margin-right: 0;
        margin-bottom: 5px;
      }
      .info-label {
        font-size: 0.8rem;
      }
      .info-value {
        font-size: 1rem;
      }
    }
    @media (max-width: 480px) {
        .profile-card {
            padding: 15px;
            margin: 15px;
        }
        .profile-header h1 {
            font-size: 1.8rem;
        }
        .user-name {
            font-size: 1.3rem;
        }
        .avatar {
            width: 80px;
            height: 80px;
            font-size: 2rem;
        }
        .btn {
            width: 100%;
            padding: 10px;
            font-size: 0.9rem;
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

<div class="profile-container">
  <div class="profile-header">
    <h1>Profil Pengguna</h1>
    <p>Kelola informasi akun Anda</p>
  </div>

  <?php if (isset($success_message)): ?>
    <div class="success-message">
        <?= htmlspecialchars($success_message) ?>
    </div>
  <?php endif; ?>

  <div class="profile-card">
    <div class="avatar-section">
      <div class="avatar">
        <?= strtoupper(substr($nama, 0, 1)) ?>
      </div>
      <div class="user-name"><?= htmlspecialchars($nama) ?></div>
      <div class="user-role"><?= htmlspecialchars($role) ?></div>
    </div>

    <div class="profile-info">
      <div class="info-item">
        <div class="info-content">
          <div class="info-label">Nama Lengkap</div>
          <div class="info-value"><?= htmlspecialchars($nama) ?></div>
        </div>
      </div>

      <div class="info-item">
        <div class="info-content">
          <div class="info-label">Email</div>
          <div class="info-value"><?= htmlspecialchars($email) ?></div>
        </div>
      </div>

      <div class="info-item">
        <div class="info-content">
          <div class="info-label">Nomor Telepon</div>
          <div class="info-value"><?= htmlspecialchars($phone) ?></div>
        </div>
      </div>

      <div class="info-item">
        <div class="info-content">
          <div class="info-label">Peran</div>
          <div class="info-value"><?= ucfirst(htmlspecialchars($role)) ?></div>
        </div>
      </div>
    </div>


    <div class="action-buttons">
      <a href="edit_profil.php" class="btn btn-primary">
          Edit Profil
      </a>
      <a href="index.php" class="btn btn-secondary"> Kembali ke Beranda
      </a>
      <a href="logout.php" class="btn btn-danger">
          Keluar
      </a>
    </div>
  </div>
</div>
<footer class="bg-gray-800 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4"> Scientis Fest</h3>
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
</body>
</html>