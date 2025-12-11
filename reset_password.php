<?php
session_start();
require_once "koneksi.php";
require_once "email_config.php";

$email = "";
$message = "";
$error = "";
$step = 1; // 1: Input email, 2: Input OTP, 3: Reset password

// Cek step dari session atau POST
if (isset($_SESSION['reset_step'])) {
    $step = $_SESSION['reset_step'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'send_otp':
                $email = trim($_POST["email"]);
                
                if (empty($email)) {
                    $error = "Silakan masukkan email Anda.";
                } else {
                    // Cek apakah email ada di database
                    $sql = "SELECT id, name FROM users WHERE email = ?";
                    if ($stmt = $conn->prepare($sql)) {
                        $stmt->bind_param("s", $email);
                        
                        if ($stmt->execute()) {
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows == 1) {
                                $user = $result->fetch_assoc();
                                
                                // Generate OTP 6 digit
                                $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
                                $otp_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes')); // OTP berlaku 15 menit
                                
                                // Simpan OTP ke database
                                $update_sql = "UPDATE users SET reset_otp = ?, otp_expiry = ? WHERE email = ?";
                                if ($update_stmt = $conn->prepare($update_sql)) {
                                    $update_stmt->bind_param("sss", $otp, $otp_expiry, $email);
                                    
                                    if ($update_stmt->execute()) {
                                        // Kirim email OTP
                                        if (sendOTPEmail($email, $user['name'], $otp)) {
                                            $_SESSION['reset_email'] = $email;
                                            $_SESSION['reset_step'] = 2;
                                            $step = 2;
                                            $message = "Kode OTP telah dikirim ke email Anda. Silakan cek inbox atau folder spam.";
                                        } else {
                                            $error = "Gagal mengirim email. Silakan coba lagi.";
                                        }
                                    } else {
                                        $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
                                    }
                                    $update_stmt->close();
                                }
                            } else {
                                $error = "Email tidak terdaftar dalam sistem kami.";
                            }
                        } else {
                            $error = "Terjadi kesalahan. Silakan coba lagi.";
                        }
                        $stmt->close();
                    }
                }
                break;
                
            case 'verify_otp':
                $otp_input = trim($_POST["otp"]);
                $email = $_SESSION['reset_email'] ?? '';
                
                if (empty($otp_input)) {
                    $error = "Silakan masukkan kode OTP.";
                } elseif (empty($email)) {
                    $error = "Sesi telah berakhir. Silakan mulai ulang.";
                    session_destroy();
                    $step = 1;
                } else {
                    // Verifikasi OTP
                    $sql = "SELECT id FROM users WHERE email = ? AND reset_otp = ? AND otp_expiry > NOW()";
                    if ($stmt = $conn->prepare($sql)) {
                        $stmt->bind_param("ss", $email, $otp_input);
                        
                        if ($stmt->execute()) {
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows == 1) {
                                $_SESSION['reset_step'] = 3;
                                $_SESSION['otp_verified'] = true;
                                $step = 3;
                                $message = "Kode OTP berhasil diverifikasi. Silakan masukkan password baru.";
                            } else {
                                $error = "Kode OTP salah atau sudah kedaluwarsa.";
                            }
                        } else {
                            $error = "Terjadi kesalahan. Silakan coba lagi.";
                        }
                        $stmt->close();
                    }
                }
                break;
                
            case 'reset_password':
                $new_password = trim($_POST["new_password"]);
                $confirm_password = trim($_POST["confirm_password"]);
                $email = $_SESSION['reset_email'] ?? '';
                
                if (empty($email) || !isset($_SESSION['otp_verified'])) {
                    $error = "Sesi tidak valid. Silakan mulai ulang.";
                    session_destroy();
                    $step = 1;
                } elseif (empty($new_password)) {
                    $error = "Silakan masukkan password baru.";
                } elseif (strlen($new_password) < 6) {
                    $error = "Password minimal 6 karakter.";
                } elseif ($new_password !== $confirm_password) {
                    $error = "Konfirmasi password tidak cocok.";
                } else {
                    // Update password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET password = ?, reset_otp = NULL, otp_expiry = NULL WHERE email = ?";
                    
                    if ($stmt = $conn->prepare($sql)) {
                        $stmt->bind_param("ss", $hashed_password, $email);
                        
                        if ($stmt->execute()) {
                            // Hapus session reset
                            unset($_SESSION['reset_email']);
                            unset($_SESSION['reset_step']);
                            unset($_SESSION['otp_verified']);
                            
                            $message = "Password berhasil diubah! Anda akan dialihkan ke halaman login dalam 3 detik.";
                            echo "<script>
                                setTimeout(function() {
                                    window.location.href = 'login.php';
                                }, 3000);
                            </script>";
                        } else {
                            $error = "Gagal mengubah password. Silakan coba lagi.";
                        }
                        $stmt->close();
                    }
                }
                break;
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi</title>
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
        .error {
            color: #ff6b6b;
            text-align: center;
            margin-bottom: 15px;
            font-weight: 500;
        }
        .success {
            color: #51cf66;
            text-align: center;
            margin-bottom: 15px;
            font-weight: 500;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .step-indicator .step {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
            color: white;
        }
        .step.active {
            background: linear-gradient(135deg, #000080, #4682B4);
        }
        .step.inactive {
            background: #ddd;
            color: #999;
        }
        .otp-input {
            text-align: center;
            font-size: 1.5rem;
            letter-spacing: 10px;
            font-weight: bold;
        }
        .info-text {
            text-align: center;
            color: #666;
            margin-bottom: 20px;
            font-size: 0.9rem;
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
            .step-indicator .step {
                width: 25px;
                height: 25px;
                font-size: 0.9rem;
            }
            .otp-input {
                font-size: 1.2rem;
                letter-spacing: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Reset Kata Sandi</h2>
        
        <div class="step-indicator">
            <div class="step <?php echo $step >= 1 ? 'active' : 'inactive'; ?>">1</div>
            <div class="step <?php echo $step >= 2 ? 'active' : 'inactive'; ?>">2</div>
            <div class="step <?php echo $step >= 3 ? 'active' : 'inactive'; ?>">3</div>
        </div>
        
        <?php if (!empty($error)): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        
        <?php if (!empty($message)): ?>
            <p class="success"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        
        <?php if ($step == 1): ?>
            <p class="info-text">Masukkan email Anda untuk menerima kode OTP</p>
            <form method="post">
                <input type="hidden" name="action" value="send_otp">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Masukkan email Anda" required value="<?php echo htmlspecialchars($email); ?>">
                </div>
                <button type="submit">Kirim Kode OTP</button>
            </form>
            
        <?php elseif ($step == 2): ?>
            <p class="info-text">Masukkan kode OTP 6 digit yang telah dikirim ke email Anda</p>
            <form method="post">
                <input type="hidden" name="action" value="verify_otp">
                <div class="form-group">
                    <label for="otp">Kode OTP</label>
                    <input type="text" id="otp" name="otp" placeholder="000000" required maxlength="6" class="otp-input">
                </div>
                <button type="submit">Verifikasi OTP</button>
            </form>
            
            <div class="nav-links">
                <a href="javascript:void(0)" onclick="resendOTP()">Kirim Ulang OTP</a>
            </div>
            
        <?php elseif ($step == 3): ?>
            <p class="info-text">Masukkan kata sandi baru Anda</p>
            <form method="post">
                <input type="hidden" name="action" value="reset_password">
                <div class="form-group">
                    <label for="new_password">Kata Sandi Baru</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Minimal 6 karakter" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Kata Sandi</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi kata sandi baru" required>
                </div>
                <button type="submit">Ubah Kata Sandi</button>
            </form>
        <?php endif; ?>
        
        <div class="nav-links">
            <a href="login.php">← Kembali ke Login</a>
        </div>
    </div>
    
    <script>
        // Auto-format OTP input
        const otpInput = document.getElementById('otp');
        if (otpInput) {
            otpInput.addEventListener('input', function(e) {
                // Hanya angka yang diizinkan
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        }
        
        // Resend OTP function
        function resendOTP() {
            if (confirm('Kirim ulang kode OTP?')) {
                // Reset ke step 1
                const form = document.createElement('form');
                form.method = 'post';
                form.innerHTML = '<input type="hidden" name="action" value="send_otp"><input type="hidden" name="email" value="<?php echo htmlspecialchars($_SESSION['reset_email'] ?? ''); ?>">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Auto-submit OTP saat 6 digit terisi
        if (otpInput) {
            otpInput.addEventListener('input', function() {
                if (this.value.length === 6) {
                    setTimeout(() => {
                        this.form.submit();
                    }, 500);
                }
            });
        }
        
        // Validasi password match
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        
        if (confirmPassword) {
            confirmPassword.addEventListener('input', function() {
                if (newPassword.value !== this.value) {
                    this.setCustomValidity('Password tidak cocok');
                } else {
                    this.setCustomValidity('');
                }
            });
        }
    </script>
</body>
</html>