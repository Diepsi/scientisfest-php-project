<?php
session_start();
require_once "koneksi.php";

// Periksa jika pengguna sudah login
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    if (isset($_SESSION['redirect_after_login']) && !empty($_SESSION['redirect_after_login'])) {
        $redirect_url = $_SESSION['redirect_after_login'];
        unset($_SESSION['redirect_after_login']);
        header("Location: " . $redirect_url);
        exit();
    } else {
        header("location: profile.php");
        exit;
    }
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
        $sql = "SELECT id, email, name, password, role, phone FROM users WHERE email = ?";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_email);
            $param_email = $email;
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                if ($stmt->num_rows == 1) {
                    $stmt->bind_result($user_id, $email_db, $name, $hashed_password, $role, $phone_db);
                    if ($stmt->fetch()) {
                        if (password_verify($password, $hashed_password)) {
                            session_regenerate_id();

                            $_SESSION['loggedin'] = true;
                            $_SESSION['user_id'] = $user_id;
                            $_SESSION['email'] = $email_db;
                            $_SESSION['name'] = $name;
                            $_SESSION['role'] = $role ?? 'user';
                            $_SESSION['phone'] = $phone_db;

                            if (isset($_SESSION['redirect_after_login']) && !empty($_SESSION['redirect_after_login'])) {
                                $redirect_url = $_SESSION['redirect_after_login'];
                                unset($_SESSION['redirect_after_login']);
                                header("Location: " . $redirect_url);
                                exit();
                            } else {
                                if ($_SESSION['role'] === 'admin') {
                                    header("location: admin/admin_panel.php");
                                    exit();
                                } else {
                                    header("location: profile.php");
                                    exit();
                                }
                            }

                        } else {
                            $error = "Kata sandi yang Anda masukkan salah.";
                        }
                    }
                } else {
                    $error = "Akun dengan email ini tidak ditemukan.";
                }
            } else {
                $error = "Terjadi kesalahan. Silakan coba lagi nanti.";
            }
            
            $stmt->close();
        }
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #0A1128 0%, #001F54 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0;
      color: #333;
    }
    .form-container {
      background: #FFFFFF;
      backdrop-filter: blur(10px);
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      width: 100%;
      max-width: 450px;
      box-sizing: border-box;
      position: relative;
    }
    .form-container::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 5px;
      background: linear-gradient(90deg, #0A1128, #001F54);
      border-top-left-radius: 15px;
      border-top-right-radius: 15px;
    }
    h2 {
      text-align: center;
      margin-bottom: 25px;
      color: #333;
      font-size: 2rem;
      font-weight: bold;
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #333;
    }
    input[type="email"], 
    input[type="password"],
    input[type="text"] {
      width: 100%;
      padding: 12px;
      border: 2px solid #ddd;
      border-radius: 8px;
      font-size: 1rem;
      transition: border-color 0.3s ease;
      box-sizing: border-box;
    }
    input[type="email"]:focus, 
    input[type="password"]:focus,
    input[type="text"]:focus {
      outline: none;
      border-color: #0A1128;
    }
    button[type="submit"] {
      width: 100%;
      padding: 12px;
      margin-top: 20px;
      background: linear-gradient(135deg, #0A1128, #001F54);
      color: white;
      border: none;
      border-radius: 25px;
      font-size: 1.1rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    button[type="submit"]:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(10, 17, 40, 0.3);
    }
    .nav-links {
      text-align: center;
      margin-top: 20px;
      font-size: 0.95rem;
    }
    .nav-links a {
      color: #0A1128;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s ease;
    }
    .nav-links a:hover {
      color: #001F54;
      text-decoration: underline;
    }
    .nav-links span {
        color: #666;
        margin: 0 5px;
    }
    .error {
      color: #E20404;
      text-align: center;
      margin-bottom: 15px;
      font-weight: 500;
    }
    .forgot {
      text-align: right;
      margin-top: 10px;
    }
    .forgot a {
      font-size: 0.9em;
      text-decoration: none;
      color: #0A1128;
      transition: color 0.3s ease;
    }
    .forgot a:hover {
      color: #001F54;
      text-decoration: underline;
    }
    .logo-link {
        display: block;
        text-align: center;
        margin-bottom: 20px;
        color: #0A1128;
        font-size: 2.5rem;
        font-weight: bold;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    .logo-link:hover {
        color: #001F54;
    }

    /* Responsive adjustments */
    @media (max-width: 480px) {
        .form-container {
            padding: 25px;
            margin: 20px;
        }
        h2 {
            font-size: 1.8rem;
        }
        button[type="submit"] {
            font-size: 1rem;
            padding: 10px;
        }
        .logo-link {
            font-size: 2rem;
        }
    }
  </style>
</head>
<body>
  <div class="form-container">
    <a href="index.php" class="logo-link">Scientis Fest</a>
    <h2> Masuk</h2>
    
    <?php if (!empty($error)): ?>
      <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="Masukkan email Anda" required value="<?php echo htmlspecialchars($email); ?>">
        </div>
        <div class="form-group">
            <label for="password">Kata Sandi</label>
            <input type="password" id="password" name="password" placeholder="Masukkan kata sandi Anda" required>
        </div>
        <div class="forgot">
            <a href="reset_password.php">Lupa Kata Sandi?</a> </div>
        <button type="submit">Masuk</button>
    </form>
    
    <div class="nav-links">
        Belum punya akun? <a href="register.php">Daftar Sekarang</a>
    </div>
  </div>
</body>
</html>