<?php
// FILE: scientisfest/email_config.php

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Pastikan PHPMailer sudah terinstall via Composer
// composer require phpmailer/phpmailer
// Sesuaikan path autoload.php jika file ini tidak di root folder
// Jika email_config.php ada di scientisfest/, maka vendor/autoload.php ada di scientisfest/vendor/autoload.php
require_once __DIR__ . '/vendor/autoload.php';

// Set zona waktu di awal file
date_default_timezone_set('Asia/Jakarta'); // PENTING: Sesuaikan dengan zona waktu server Anda (e.g., 'Asia/Jakarta' untuk WIB)

// Konfigurasi email SMTP - SESUAIKAN DENGAN PROVIDER EMAIL ANDA
$smtpHost = 'smtp.gmail.com'; // Untuk Gmail
$smtpPort = 587; // Port untuk TLS
$smtpUsername = 'scientisfest@gmail.com'; // Email pengirim
$smtpPassword = 'nuua fmrw ojiq tsks'; // App password Gmail (bukan password biasa)
$smtpFromEmail = 'scientisfest@gmail.com'; // Pastikan ini sama dengan $smtpUsername
$smtpFromName = 'Scientis Fest'; // Nama pengirim

// Variabel untuk Charset dan Enkripsi
$smtpCharset = 'UTF-8';
$smtpEncryption = PHPMailer::ENCRYPTION_STARTTLS; // Sesuaikan dengan $smtpPort Anda (PHPMailer::ENCRYPTION_SMTPS untuk port 465)

// Variabel untuk Debugging PHPMailer
// Atur ke 0 untuk produksi, 2 untuk debugging (akan menampilkan output debug ke browser/log)
$smtpDebug = 0;

// Definisi global untuk admin email dan nama
$adminEmail = 'scientisfest@gmail.com'; // Email admin yang akan menerima notifikasi
$adminName = 'Admin Scientis Fest'; // Nama admin

/**
 * Fungsi untuk mengirim email umum menggunakan konfigurasi ini
 * Digunakan untuk notifikasi pembatalan, konfirmasi pesanan, OTP, dll.
 * @param string $to_email Email tujuan
 * @param string $to_name Nama penerima
 * @param string $subject Subjek email
 * @param string $html_body Isi email dalam format HTML
 * @param string $alt_body Isi email dalam format teks biasa (fallback)
 * @param string $attachmentPath Path file yang akan dilampirkan (opsional)
 * @param string $attachmentName Nama file lampiran (opsional)
 * @return bool True jika berhasil, False jika gagal
 */
function sendGeneralEmail($to_email, $to_name, $subject, $html_body, $alt_body, $attachmentPath = '', $attachmentName = '') {
    global $smtpHost, $smtpPort, $smtpUsername, $smtpPassword, $smtpFromEmail, $smtpFromName, $smtpCharset, $smtpEncryption, $smtpDebug;

    $mail = new PHPMailer(true); // Instance PHPMailer, true mengaktifkan exception untuk error handling
    
    try {
        // Server settings
        $mail->SMTPDebug = $smtpDebug; // Enable verbose debug output (if $smtpDebug is set to 2)
        $mail->isSMTP(); // Send using SMTP
        $mail->Host       = $smtpHost; // Set the SMTP server to send through
        $mail->SMTPAuth   = true; // Enable SMTP authentication
        $mail->Username   = $smtpUsername; // SMTP username
        $mail->Password   = $smtpPassword; // SMTP password
        $mail->SMTPSecure = $smtpEncryption; // Enable implicit TLS encryption or STARTTLS
        $mail->Port       = $smtpPort; // TCP port to connect to

        // Charset for Indonesian characters
        $mail->CharSet = $smtpCharset;
        
        // Recipients
        $mail->setFrom($smtpFromEmail, $smtpFromName); // Sender
        $mail->addAddress($to_email, $to_name); // Add a recipient
        
        // Content
        $mail->isHTML(true); // Set email format to HTML
        $mail->Subject = $subject; // Email subject
        $mail->Body    = $html_body; // HTML body
        $mail->AltBody = $alt_body; // Plain text for non-HTML mail clients

        // Add attachment if provided
        if (!empty($attachmentPath) && file_exists($attachmentPath)) {
            $mail->addAttachment($attachmentPath, $attachmentName);
        }
        
        $mail->send(); // Send the email
        return true;
        
    } catch (Exception $e) {
        // Log errors for debugging
        error_log("Email Error to $to_email: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Fungsi khusus untuk mengirim notifikasi bukti pembayaran ke admin
 * @param array $order_data Data pesanan lengkap dari database
 * @param string $proof_path Path file bukti pembayaran yang diupload
 * @return bool True jika berhasil, False jika gagal
 */
function sendPaymentProofNotificationToAdmin($order_data, $proof_path) {
    global $adminEmail, $adminName;
    
    $subject = "🔔 Bukti Pembayaran Baru - Order #" . $order_data['id'] . " - " . date('d/m/Y H:i');
    
    $greeting = "Halo Admin " . $adminName . ",";
    $title = "Notifikasi Bukti Pembayaran Baru";
    
    // HTML content specific to payment notification
    $notification_html_content = '
    <div style="background: #e8f4fd; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <h3 style="color: #0A1128; margin: 0 0 15px 0;">📋 Detail Pesanan</h3>
        <table style="width: 100%; border-collapse: collapse;">
            <tr style="background: #f8f9fa;">
                <td style="padding: 12px; border: 1px solid #dee2e6; font-weight: bold; width: 35%;">Order ID</td>
                <td style="padding: 12px; border: 1px solid #dee2e6;">#' . $order_data['id'] . '</td>
            </tr>
            <tr>
                <td style="padding: 12px; border: 1px solid #dee2e6; font-weight: bold;">Nama Customer</td>
                <td style="padding: 12px; border: 1px solid #dee2e6;">' . htmlspecialchars($order_data['user_name']) . '</td>
            </tr>
            <tr style="background: #f8f9fa;">
                <td style="padding: 12px; border: 1px solid #dee2e6; font-weight: bold;">Email Customer</td>
                <td style="padding: 12px; border: 1px solid #dee2e6;">' . htmlspecialchars($order_data['user_email']) . '</td>
            </tr>
            <tr>
                <td style="padding: 12px; border: 1px solid #dee2e6; font-weight: bold;">Nama Event</td>
                <td style="padding: 12px; border: 1px solid #dee2e6;">' . htmlspecialchars($order_data['nama_artis']) . '</td>
            </tr>
            <tr style="background: #f8f9fa;">
                <td style="padding: 12px; border: 1px solid #dee2e6; font-weight: bold;">Tanggal Event</td>
                <td style="padding: 12px; border: 1px solid #dee2e6;">' . (isset($order_data['tanggal_event']) ? date('d/m/Y', strtotime($order_data['tanggal_event'])) : 'Belum ditentukan') . '</td>
            </tr>
            <tr>
                <td style="padding: 12px; border: 1px solid #dee2e6; font-weight: bold;">Jumlah Tiket</td>
                <td style="padding: 12px; border: 1px solid #dee2e6;">' . $order_data['jumlah_tiket'] . ' tiket</td>
            </tr>
            <tr style="background: #f8f9fa;">
                <td style="padding: 12px; border: 1px solid #dee2e6; font-weight: bold;">Total Pembayaran</td>
                <td style="padding: 12px; border: 1px solid #dee2e6; color: #0A1128; font-weight: bold;">Rp ' . number_format($order_data['total_harga'], 0, ',', '.') . '</td>
            </tr>
            <tr>
                <td style="padding: 12px; border: 1px solid #dee2e6; font-weight: bold;">Metode Pembayaran</td>
                <td style="padding: 12px; border: 1px solid #dee2e6;">' . htmlspecialchars($order_data['metode_pembayaran']) . '</td>
            </tr>
            <tr style="background: #f8f9fa;">
                <td style="padding: 12px; border: 1px solid #dee2e6; font-weight: bold;">Waktu Upload</td>
                <td style="padding: 12px; border: 1px solid #dee2e6;">' . date('d/m/Y H:i:s') . ' WIB</td>
            </tr>
        </table>
    </div>
    
    <div style="background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 5px solid #ffc107;">
        <h4 style="margin: 0 0 10px 0; color: #856404;">⚠️ Tindakan Diperlukan</h4>
        <p style="margin: 0; color: #856404; font-weight: 500;">
            Bukti pembayaran telah diupload dan perlu diverifikasi segera. 
            Silakan login ke admin panel untuk melihat dan memverifikasi bukti pembayaran.
        </p>
        <p style="margin: 10px 0 0 0; color: #856404; font-size: 14px;">
            <strong>File tersimpan di:</strong> <code>' . htmlspecialchars($proof_path) . '</code>
        </p>
    </div>
    
    <div style="text-align: center; margin: 30px 0;">
        <a href="' . getCurrentDomain() . '/admin/" 
           style="background: linear-gradient(135deg, #0A1128, #001F54); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; display: inline-block; font-weight: 500; box-shadow: 0 4px 15px rgba(10, 17, 40, 0.3);">
            🚀 Buka Admin Panel
        </a>
    </div>
    
    <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0;">
        <p style="margin: 0; font-size: 14px; color: #666;">
            <strong>Catatan:</strong> Email ini dikirim otomatis ketika customer mengupload bukti pembayaran. 
            Harap verifikasi dalam waktu 1x24 jam untuk memberikan kepastian kepada customer.
        </p>
    </div>';
    
    $footer_text = "Email ini dikirim otomatis pada " . date('d F Y, H:i:s') . " WITA. Jangan balas email ini."; // Updated timezone suffix

    // Construct the full HTML email body using the general template
    $html_body = getGeneralEmailTemplate($title, $greeting, $notification_html_content, $footer_text);
    
    // Plain text version for email clients that don't support HTML
    $alt_body = "BUKTI PEMBAYARAN BARU DITERIMA\n\n" .
                "=== DETAIL PESANAN ===\n" .
                "Order ID: #" . $order_data['id'] . "\n" .
                "Customer: " . $order_data['user_name'] . "\n" .
                "Email: " . $order_data['user_email'] . "\n" .
                "Event: " . $order_data['nama_artis'] . "\n" .
                "Jumlah Tiket: " . $order_data['jumlah_tiket'] . "\n" .
                "Total: Rp " . number_format($order_data['total_harga'], 0, ',', '.') . "\n" .
                "Metode Pembayaran: " . $order_data['metode_pembayaran'] . "\n" .
                "Waktu Upload: " . date('d/m/Y H:i:s') . " WITA\n\n" . // Updated timezone suffix
                "TINDAKAN DIPERLUKAN:\n" .
                "Silakan login ke admin panel untuk memverifikasi bukti pembayaran ini.\n" .
                "File tersimpan di: " . $proof_path . "\n\n" .
                "Admin Panel: " . getCurrentDomain() . "/admin/\n\n" .
                "Catatan: Email ini dikirim otomatis. Jangan balas email ini.";
    
    // User-friendly attachment file name
    $attachment_name = 'bukti_pembayaran_order_' . $order_data['id'] . '.' . pathinfo($proof_path, PATHINFO_EXTENSION);
    
    // Send email with attachment
    $result = sendGeneralEmail(
        $adminEmail,
        $adminName,
        $subject,
        $html_body,
        $alt_body,
        $proof_path,
        $attachment_name
    );
    
    // Log success or failure
    if ($result) {
        error_log("Admin notification sent successfully for Order ID: " . $order_data['id']);
    } else {
        error_log("Failed to send admin notification for Order ID: " . $order_data['id']);
        
        // Optionally, try to send a backup email without the attachment if the first attempt failed
        // This is a safety net in case the attachment causes issues.
        $backup_result = sendGeneralEmail(
            $adminEmail,
            $adminName,
            $subject . " (Backup - Tanpa Lampiran)", // Indicate it's a backup
            $html_body, // Still use the full HTML body (if issue is not HTML-related)
            $alt_body // Use plain text as fallback
        );
        
        if ($backup_result) {
            error_log("Backup admin notification sent successfully for Order ID: " . $order_data['id']);
            return true; // Return true if backup was successful
        }
    }
    
    return $result; // Return the original result (even if backup failed or wasn't attempted)
}

/**
 * Helper function to get the current domain URL
 * This ensures links in emails are correct for your environment.
 * @return string Domain URL (e.g., https://yourdomain.com/scientisfest)
 */
function getCurrentDomain() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $domain = $_SERVER['HTTP_HOST'];
    // dirname($_SERVER['SCRIPT_NAME']) will give you the path to the current script's directory
    // e.g., for /scientisfest/email_config.php, it returns /scientisfest
    $path = dirname($_SERVER['SCRIPT_NAME']); 
    // Ensure path is correct for root or subfolder installs
    $path = ($path == DIRECTORY_SEPARATOR) ? '' : $path; // If it's root '/', make it empty
    
    // If running in CLI context (e.g., cron job), HTTP_HOST might not be set.
    // Provide a fallback. Adjust 'localhost' to your actual production domain if this script runs via CLI.
    if (empty($domain) && (php_sapi_name() === 'cli' || defined('STDIN'))) {
        $domain = 'your-production-domain.com'; // IMPORTANT: Change this to your actual domain
    }

    return $protocol . '://' . $domain . $path;
}

/**
 * Fungsi untuk generate OTP random 6 digit
 * @return string 6-digit OTP
 */
function generateOTP() {
    // Generate a random integer between 0 and 999999
    // str_pad ensures it's always 6 digits, padding with '0' on the left if necessary
    return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Fungsi untuk mengirim email OTP (One-Time Password)
 * @param string $to_email Email penerima
 * @param string $to_name Nama penerima
 * @param string $otp Kode OTP yang akan dikirim
 * @return bool True jika berhasil, False jika gagal
 */
function sendOTPEmail($to_email, $to_name, $otp) {
    $title = 'Kode OTP Reset Password';
    $greeting = "Halo $to_name,"; // Greeting for the OTP email

    $otp_html_content = getOTPEmailTemplateContent($to_name, $otp); // Get only the content part for OTP
    $alt_body = "Halo $to_name,\n\nKode OTP untuk reset password Anda adalah: $otp\n\nKode ini berlaku selama 15 menit.\n\nJika Anda tidak meminta reset password, abaikan email ini.\n\nTerima kasih.";
    $subject = 'Kode OTP Reset Password - ' . date('d/m/Y H:i');

    // Use the general email template to wrap the OTP content
    $full_html_body = getGeneralEmailTemplate($title, $greeting, $otp_html_content, "Email ini dikirim otomatis. Jangan balas.");

    return sendGeneralEmail($to_email, $to_name, $subject, $full_html_body, $alt_body);
}

/**
 * Fungsi untuk mengirim OTP dan menyimpan di session
 * @param string $to_email Email penerima
 * @param string $to_name Nama penerima
 * @return bool True jika berhasil, False jika gagal
 */
function sendOTPEmailAndSaveSession($to_email, $to_name) {
    // Ensure session is started before using $_SESSION
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    $otp = generateOTP();

    $_SESSION['otp_code'] = $otp;
    $_SESSION['otp_email'] = $to_email;
    $_SESSION['otp_expired'] = time() + (15 * 60); // OTP expires in 15 minutes

    return sendOTPEmail($to_email, $to_name, $otp);
}

/**
 * Fungsi untuk validasi OTP
 * @param string $input_otp OTP yang dimasukkan user
 * @param string $input_email Email user
 * @return bool True jika OTP valid, False jika tidak
 */
function verifyOTP($input_otp, $input_email) {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    // Check if OTP data exists in session
    if (!isset($_SESSION['otp_code'], $_SESSION['otp_email'], $_SESSION['otp_expired'])) {
        return false;
    }

    // Check if email matches
    if ($_SESSION['otp_email'] !== $input_email) {
        return false;
    }

    // Check if OTP code matches
    if ($_SESSION['otp_code'] !== $input_otp) {
        return false;
    }

    // Check if OTP has expired
    if (time() > $_SESSION['otp_expired']) {
        return false;
    }

    // If all checks pass, OTP is valid, clear session data
    unset($_SESSION['otp_code'], $_SESSION['otp_email'], $_SESSION['otp_expired']);
    return true;
}

/**
 * Template email HTML untuk konten OTP (inner content)
 * @param string $name Nama penerima
 * @param string $otp Kode OTP
 * @return string HTML content for OTP email body
 */
function getOTPEmailTemplateContent($name, $otp) {
    return '
    <h2>Halo, ' . htmlspecialchars($name) . '!</h2>
    <p>Kami menerima permintaan untuk mereset password akun Anda.</p>
    <p>Gunakan kode OTP berikut untuk melanjutkan proses reset password:</p>
    
    <div style="background: #f8f9fa; border: 2px dashed #0A1128; border-radius: 10px; padding: 20px; margin: 30px 0; font-size: 32px; font-weight: bold; color: #0A1128; letter-spacing: 8px; font-family: "Courier New", monospace;">' . $otp . '</div>
    
    <div style="background: #fff3cd; border: 1px solid #fdeaa7; border-radius: 5px; padding: 15px; margin: 20px 0; color: #856404;">
        <strong>⚠️ Penting:</strong><br>
        • Kode ini berlaku selama <strong>15 menit</strong><br>
        • Jangan bagikan kode ini kepada siapa pun<br>
        • Jika Anda tidak meminta reset password, abaikan email ini
    </div>
    
    <p>Setelah memasukkan kode OTP, Anda dapat membuat password baru untuk akun Anda.</p>';
}


/**
 * Template email HTML umum yang dapat disesuaikan
 * Ini adalah kerangka dasar untuk semua email agar konsisten.
 * @param string $title Judul yang akan tampil di header email
 * @param string $greeting Ucapan salam untuk penerima (e.g., "Halo Admin," atau "Halo Nama Anda,")
 * @param string $body_html Konten HTML utama dari email (seperti detail pesanan atau OTP content)
 * @param string $footer_text Teks di bagian footer email
 * @return string Full HTML email template
 */
function getGeneralEmailTemplate($title, $greeting, $body_html, $footer_text) {
    return '
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($title) . '</title>
        <style>
            body {
                font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
                line-height: 1.6;
                color: #333;
                margin: 0;
                padding: 0;
                background-color: #f4f4f4;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
                background: #ffffff;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
                border-radius: 8px;
                overflow: hidden;
            }
            .header {
                background: linear-gradient(135deg, #0A1128 0%, #001F54 100%);
                color: white;
                padding: 30px;
                text-align: center;
            }
            .header h1 {
                margin: 0;
                font-size: 24px;
            }
            .content {
                padding: 40px 30px;
                text-align: left;
            }
            .content p, .content ul, .content ol {
                margin-bottom: 1em;
            }
            .footer {
                background: #f8f9fa;
                padding: 20px;
                text-align: center;
                font-size: 12px;
                color: #666;
                border-top: 1px solid #dee2e6;
            }
            .button {
                display: inline-block;
                background: linear-gradient(135deg, #0A1128, #001F54);
                color: white;
                padding: 12px 25px;
                text-decoration: none;
                border-radius: 25px;
                margin: 20px 0;
                font-weight: 500;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>' . htmlspecialchars($title) . '</h1>
            </div>
            
            <div class="content">
                <h2 style="margin-top:0;">' . htmlspecialchars($greeting) . '</h2>
                ' . $body_html . '
            </div>
            
            <div class="footer">
                <p>' . htmlspecialchars($footer_text) . '</p>
            </div>
        </div>
    </body>
    </html>';
}
?>