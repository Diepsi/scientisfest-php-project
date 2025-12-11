<?php
session_start();
require_once "koneksi.php";

// Inisialisasi variabel
$username = $email = $password = $phone = "";
$error = ""; 

// Proses data form saat form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validasi nama/username
    if (empty(trim($_POST["username"]))) {
        $error = "Silakan masukkan nama.";
    } else {
        $username = trim($_POST["username"]);
    }

    // Validasi email jika nama valid
    if (empty($error) && empty(trim($_POST["email"]))) {
        $error = "Silakan masukkan email.";
    } elseif (empty($error)) {
        // Periksa apakah email sudah ada
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $check_stmt = $conn->prepare($check_sql);
        
        // Periksa apakah prepare berhasil
        if ($check_stmt === false) {
            die("Error dalam prepare statement: " . $conn->error);
        }
        
        $check_stmt->bind_param("s", $param_email);
        $param_email = trim($_POST["email"]);

        // Validasi domain email
        if (!preg_match('/@[^@\s]+\.(com|edu|ac\.id|co\.id|id|org|net|sch\.id|my\.id|go\.id|io|ai)$/i', $param_email)) {
          $error = "Masukan Email yang Valid!";
        }

        if (empty($error)) {
            $check_stmt->execute();
            $check_stmt->store_result();
            
            if ($check_stmt->num_rows > 0) {
                $error = "Email ini sudah terdaftar.";
            } else {
                $email = trim($_POST["email"]);
            }
        }
        
        $check_stmt->close();
    }

    // Validasi nomor ponsel
    if (empty($error) && empty(trim($_POST["phone"]))) {
        $error = "Silakan masukkan nomor ponsel.";
    } elseif (empty($error)) {
        $phone_input = trim($_POST["phone"]);
        
        // Validasi format nomor ponsel Indonesia
        if (!preg_match('/^(\+62|62|0)8[1-9][0-9]{6,9}$/', $phone_input)) {
            $error = "Format nomor ponsel tidak valid. Gunakan format 08xxxxxxxxx atau +628xxxxxxxxx";
        } else {
            // Normalisasi format nomor ponsel ke +62
            if (substr($phone_input, 0, 1) == '0') {
                $phone = '+62' . substr($phone_input, 1);
            } elseif (substr($phone_input, 0, 2) == '62') {
                $phone = '+' . $phone_input;
            } else {
                $phone = $phone_input;
            }
        }
    }

    // Validasi password jika semua field valid
    if (empty($error) && empty(trim($_POST["password"]))) {
        $error = "Silakan masukkan password.";
    } elseif (empty($error) && strlen(trim($_POST["password"])) < 6) {
        $error = "Password harus memiliki minimal 6 karakter.";
    } elseif (empty($error)) {
        $password = password_hash(trim($_POST["password"]), PASSWORD_DEFAULT); // Hash password
    }

    // Periksa kesalahan input sebelum memasukkan ke database
    if (empty($error)) {
        // Periksa struktur tabel users terlebih dahulu
        $check_table_sql = "DESCRIBE users";
        $table_result = $conn->query($check_table_sql);
        
        if ($table_result) {
            $columns = [];
            while ($row = $table_result->fetch_assoc()) {
                $columns[] = $row['Field'];
            }
            
            // Cek apakah kolom phone ada
            $has_phone_column = in_array('phone', $columns);
            
            // Jika ada kolom phone, periksa duplikasi nomor ponsel
            if ($has_phone_column && !empty($phone)) {
                $check_phone_sql = "SELECT id FROM users WHERE phone = ?";
                $check_phone_stmt = $conn->prepare($check_phone_sql);
                
                if ($check_phone_stmt !== false) {
                    $check_phone_stmt->bind_param("s", $phone);
                    $check_phone_stmt->execute();
                    $check_phone_stmt->store_result();
                    
                    if ($check_phone_stmt->num_rows > 0) {
                        $error = "Nomor ponsel ini sudah terdaftar.";
                    }
                    
                    $check_phone_stmt->close();
                }
            }
            
            // Jika tidak ada error, lanjutkan insert
            if (empty($error)) {
                // Menentukan query yang tepat berdasarkan struktur tabel
                if (in_array('name', $columns)) {
                    // Jika kolom name ada
                    if ($has_phone_column) {
                        // Dengan kolom phone
                        $insert_sql = "INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)";
                        $insert_stmt = $conn->prepare($insert_sql);
                        
                        if ($insert_stmt === false) {
                            die("Error dalam prepare statement: " . $conn->error);
                        }
                        
                        $insert_stmt->bind_param("ssss", $username, $email, $phone, $password);
                    } else {
                        // Tanpa kolom phone - simpan tanpa nomor ponsel
                        $insert_sql = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
                        $insert_stmt = $conn->prepare($insert_sql);
                        
                        if ($insert_stmt === false) {
                            die("Error dalam prepare statement: " . $conn->error);
                        }
                        
                        $insert_stmt->bind_param("sss", $username, $email, $password);
                        
                        // Beri peringatan bahwa nomor ponsel tidak disimpan
                        echo "<script>console.log('Peringatan: Nomor ponsel tidak disimpan karena kolom phone tidak ada di database.');</script>";
                    }
                } 
                elseif (in_array('username', $columns)) {
                    // Jika kolom username ada
                    if ($has_phone_column) {
                        // Dengan kolom phone
                        $insert_sql = "INSERT INTO users (username, email, phone, password) VALUES (?, ?, ?, ?)";
                        $insert_stmt = $conn->prepare($insert_sql);
                        
                        if ($insert_stmt === false) {
                            die("Error dalam prepare statement: " . $conn->error);
                        }
                        
                        $insert_stmt->bind_param("ssss", $username, $email, $phone, $password);
                    } else {
                        // Tanpa kolom phone - simpan tanpa nomor ponsel
                        $insert_sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
                        $insert_stmt = $conn->prepare($insert_sql);
                        
                        if ($insert_stmt === false) {
                            die("Error dalam prepare statement: " . $conn->error);
                        }
                        
                        $insert_stmt->bind_param("sss", $username, $email, $password);
                        
                        // Beri peringatan bahwa nomor ponsel tidak disimpan
                        echo "<script>console.log('Peringatan: Nomor ponsel tidak disimpan karena kolom phone tidak ada di database.');</script>";
                    }
                }
                else {
                    // Jika tidak ada kolom name atau username
                    die("Struktur tabel users tidak sesuai. Silakan periksa koneksi.php dan database Anda.");
                }
                
                // Eksekusi pernyataan
                if (isset($insert_stmt) && $insert_stmt->execute()) {
                    // Redirect ke halaman login setelah registrasi berhasil
                    header("location: login.php");
                    exit();
                } elseif (isset($insert_stmt)) {
                    $error = "Terjadi kesalahan. Silakan coba lagi nanti: " . $insert_stmt->error;
                }
                
                if (isset($insert_stmt)) {
                    $insert_stmt->close();
                }
            }
        } else {
            $error = "Tidak dapat memeriksa struktur tabel users: " . $conn->error;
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
  <title>Daftar</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #ADD8E6 0%, #87CEEB 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0;
      color: #333;
    }
    .form-container {
      background: rgba(255, 255, 255, 0.95);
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
      background: linear-gradient(90deg, #000080, #4682B4);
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
    input[type="text"], 
    input[type="email"], 
    input[type="tel"], 
    input[type="password"] {
      width: 100%;
      padding: 12px;
      border: 2px solid #ddd;
      border-radius: 8px;
      font-size: 1rem;
      transition: border-color 0.3s ease;
      box-sizing: border-box;
    }
    input[type="text"]:focus, 
    input[type="email"]:focus, 
    input[type="tel"]:focus, 
    input[type="password"]:focus {
      outline: none;
      border-color: #000080;
    }
    button[type="submit"] {
      width: 100%;
      padding: 12px;
      margin-top: 20px;
      background: linear-gradient(135deg, #000080, #4682B4);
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
      box-shadow: 0 10px 25px rgba(0,0,128,0.3);
    }
    .nav-links {
      text-align: center;
      margin-top: 20px;
      font-size: 0.95rem;
    }
    .nav-links a {
      color: #000080;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s ease;
    }
    .nav-links a:hover {
      color: #4682B4;
      text-decoration: underline;
    }
    .nav-links span {
        color: #666;
        margin: 0 5px;
    }
    .error {
      color: #ff6b6b;
      text-align: center;
      margin-bottom: 15px;
      font-weight: 500;
    }
    .phone-info {
      font-size: 0.85rem;
      color: #666;
      margin-top: -10px;
      margin-bottom: 15px;
      text-align: left;
    }
    .logo-link {
        display: block;
        text-align: center;
        margin-bottom: 20px;
        color: #000080;
        font-size: 2.5rem;
        font-weight: bold;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    .logo-link:hover {
        color: #4682B4;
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
    <h2>Daftar Akun Baru</h2>
    <?php if (!empty($error)): ?>
      <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <div class="form-group">
            <label for="username">Nama Lengkap</label>
            <input type="text" id="username" name="username" placeholder="Nama lengkap Anda" required value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="Alamat email Anda" required value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
        </div>
        <div class="form-group">
            <label for="phone">Nomor Ponsel</label>
            <input type="tel" id="phone" name="phone" placeholder="Contoh: 081234567890" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
        </div>
        <div class="form-group">   
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required>
        </div>
        <button type="submit">Daftar</button>
    </form>
    <div class="nav-links">
        Sudah punya akun? <a href="login.php">Login di sini</a>
    </div>
  </div>
</body>
</html>