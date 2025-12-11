<?php
session_start();
require_once "koneksi.php";

if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    if ($_SESSION["role"] === "admin") {
        header("Location: admin/admin_panel.php"); // Mengarahkan ke admin_panel.php
    } else {
        header("Location: profile.php");
    }
    exit;
}

$email = $password = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    if (empty($email)) {
        $error = "Silakan masukkan email.";
    } elseif (empty($password)) {
        $error = "Silakan masukkan kata sandi.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? AND status = 'active'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows == 1) {
            $stmt->bind_result($id, $name, $email_db, $hashed_password, $role);
            $stmt->fetch();

            if (password_verify($password, $hashed_password)) {
                $_SESSION['loggedin'] = true;
                $_SESSION['user_id'] = $id; // Pastikan menggunakan user_id, bukan id
                $_SESSION['name'] = $name;
                $_SESSION['role'] = $role;

                if ($role === "admin") {
                    header("Location: admin/admin_panel.php"); // Mengarahkan ke admin_panel.php
                } else {
                    header("Location: profile.php");
                }
                exit;
            } else {
                $error = "Kata sandi salah.";
            }
        } else {
            $error = "Email tidak ditemukan atau akun tidak aktif.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0"> <title>Login - Tiket Konser</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    /* Base styles */
    body {
      font-family: sans-serif;
      background: linear-gradient(135deg, #0A1128 0%, #001F54 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      margin: 0;
    }
    .form-container {
      background: #FFFFFF;
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 15px 35px rgba(0,0,0,0.1);
      width: 100%;
      max-width: 400px;
      box-sizing: border-box; /* Pastikan padding tidak menambah lebar */
    }
    .logo {
      text-align: center;
      margin-bottom: 30px;
    }
    .logo h1 {
      color: #0A1128;
      font-size: 28px;
      margin: 0;
      font-weight: bold;
    }
    .logo p {
      color: #666;
      margin: 5px 0 0 0;
      font-size: 14px;
    }
    h2 {
      text-align: center;
      margin-bottom: 30px;
      color: #333;
      font-size: 24px;
    }
    input, button {
      width: 100%;
      padding: 15px;
      margin-top: 15px;
      border: 2px solid #eee;
      border-radius: 8px;
      box-sizing: border-box;
      font-size: 16px;
      transition: all 0.3s ease;
    }
    input:focus {
      border-color: #0A1128;
      outline: none;
      box-shadow: 0 0 0 3px rgba(0, 31, 84, 0.1);
    }
    button {
      background: linear-gradient(135deg, #0A1128 0%, #001F54 100%);
      color: white;
      cursor: pointer;
      border: none;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
    button:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(10, 17, 40, 0.3);
    }
    .nav {
      text-align: center;
      margin-bottom: 30px;
    }
    .nav a {
      margin: 0 15px;
      color: #0A1128;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s ease;
    }
    .nav a:hover {
      color: #001F54;
    }
    .error {
      color: #e74c3c;
      text-align: center;
      margin-bottom: 20px;
      padding: 10px;
      background: #ffeaea;
      border-radius: 8px;
      border: 1px solid #e74c3c;
    }
    .forgot {
      text-align: right;
      margin-top: 10px;
    }
    .forgot a {
      font-size: 14px;
      text-decoration: none;
      color: #0A1128;
      transition: color 0.3s ease;
    }
    .forgot a:hover {
      color: #001F54;
      text-decoration: underline;
    }
    .admin-note {
      background: #E0F2F7;
      border: 1px solid #0A1128;
      border-radius: 8px;
      padding: 15px;
      margin-top: 20px;
      text-align: center;
    }
    .admin-note p {
      margin: 0;
      color: #0C5460;
      font-size: 14px;
    }
    .admin-note strong {
      color: #0A1128;
    }
    .demo-accounts {
      background: #f8f9fa;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      padding: 15px;
      margin-top: 15px;
    }
    .demo-accounts h4 {
      margin: 0 0 10px 0;
      color: #495057;
      font-size: 14px;
    }
    .demo-account {
      background: white;
      padding: 8px;
      margin: 5px 0;
      border-radius: 4px;
      font-size: 12px;
      border: 1px solid #e9ecef;
    }

    /* Mobile specific styles */
    @media (max-width: 600px) {
        .form-container {
            padding: 25px; /* Perkecil padding di mobile */
            margin: 20px; /* Tambahkan margin agar tidak menempel ke tepi layar */
        }
        .logo h1 {
            font-size: 24px;
        }
        h2 {
            font-size: 20px;
            margin-bottom: 20px;
        }
        input, button {
            padding: 12px; /* Perkecil padding input dan tombol */
            font-size: 15px;
        }
        .nav a {
            margin: 0 10px; /* Perkecil margin antar link */
            font-size: 0.9em;
        }
        .demo-accounts {
            padding: 10px;
        }
        .demo-accounts h4, .demo-account {
            font-size: 11px;
        }
    }
  </style>
</head>
<body>
  <div class="form-container">
    <div class="logo">
      <h1>Tiket Konser</h1>
      <p>Sistem Pemesanan Tiket Konser</p>
    </div>

    <div class="nav">
      <a href="index.php">Beranda</a>
      <a href="register.php">Daftar</a>
    </div>

    <h2>Masuk</h2>

    <?php if (!empty($error)): ?>
      <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
      <input type="email" name="email" placeholder="Email" required value="<?php echo htmlspecialchars($email); ?>">
      <input type="password" name="password" placeholder="Kata Sandi" required>
      <div class="forgot">
        <a href="reset_password.php">Lupa Kata Sandi?</a>
      </div>
      <button type="submit">Masuk</button>
    </form>

    <div class="demo-accounts">
      <h4>Akun Demo:</h4>
      <div class="demo-account">
        <strong>Admin:</strong><br>
        Email: admin@konser.com<br>
        Kata Sandi: password
      </div>
      <div class="demo-account">
        <strong>Pengguna:</strong><br>
        Daftar akun baru atau gunakan email yang sudah terdaftar
      </div>
    </div>
  </div>
</body>
</html>