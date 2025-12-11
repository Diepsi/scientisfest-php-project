<?php
session_start();
include 'koneksi.php';
include 'email_config.php'; // Include konfigurasi email

// Cek apakah user sudah login
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    header("Location: login.php");
    exit();
}

// Cek apakah request method adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: confirmation.php");
    exit();
}

// Cek apakah order_id ada
if (!isset($_POST['order_id']) || empty($_POST['order_id'])) {
    $_SESSION['upload_error'] = 'Order ID tidak valid.';
    header("Location: confirmation.php");
    exit();
}

$order_id = $_POST['order_id'];
$user_id = $_SESSION['user_id'];

// Verifikasi apakah order_id milik user yang sedang login
$query_verify = "SELECT p.*, a.nama_artis, u.name as user_name, u.email as user_email 
                  FROM pemesanan p 
                  LEFT JOIN artis a ON p.artis_id = a.id 
                  LEFT JOIN users u ON p.user_id = u.id 
                  WHERE p.id = ? AND p.user_id = ?";
$stmt_verify = $conn->prepare($query_verify);

if ($stmt_verify === false) {
    error_log("Error mempersiapkan statement verifikasi: " . $conn->error);
    $_SESSION['upload_error'] = 'Terjadi kesalahan sistem saat memverifikasi pesanan.';
    header("Location: confirmation.php");
    exit();
}

$stmt_verify->bind_param("ii", $order_id, $user_id);
$stmt_verify->execute();
$result_verify = $stmt_verify->get_result();

if ($result_verify->num_rows === 0) {
    $_SESSION['upload_error'] = 'Pesanan tidak ditemukan atau tidak valid.';
    header("Location: confirmation.php?order_id=" . $order_id);
    exit();
}

$order_data = $result_verify->fetch_assoc();
$stmt_verify->close();

// Cek apakah ada file yang diupload
if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['upload_error'] = 'Tidak ada file yang diupload atau terjadi error.';
    header("Location: confirmation.php?order_id=" . $order_id);
    exit();
}

$file = $_FILES['payment_proof'];
$allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
$max_size = 5 * 1024 * 1024; // 5MB

// Validasi tipe file
if (!in_array($file['type'], $allowed_types)) {
    $_SESSION['upload_error'] = 'Tipe file tidak didukung. Gunakan JPG, PNG, atau PDF.';
    header("Location: confirmation.php?order_id=" . $order_id);
    exit();
}

// Validasi ukuran file
if ($file['size'] > $max_size) {
    $_SESSION['upload_error'] = 'Ukuran file terlalu besar. Maksimal 5MB.';
    header("Location: confirmation.php?order_id=" . $order_id);
    exit();
}

// Buat direktori upload jika belum ada
$upload_dir = 'uploads/bukti_pembayaran/';
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        $_SESSION['upload_error'] = 'Gagal membuat direktori upload. Silakan coba lagi.';
        error_log("Gagal membuat direktori: " . $upload_dir);
        header("Location: confirmation.php?order_id=" . $order_id);
        exit();
    }
}

// Generate nama file unik
$file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$new_filename = 'bukti_' . $order_id . '_' . time() . '.' . $file_extension;
$upload_path = $upload_dir . $new_filename;

// Upload file
if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
    $_SESSION['upload_error'] = 'Gagal mengupload file. Silakan coba lagi.';
    error_log("Gagal memindahkan file upload dari " . $file['tmp_name'] . " ke " . $upload_path);
    header("Location: confirmation.php?order_id=" . $order_id);
    exit();
}

// Update database dengan path file bukti pembayaran
// PERBAIKAN: SESUAIKAN NAMA KOLOM DENGAN SKEMA DATABASE ANDA
$query_update = "UPDATE pemesanan SET 
                    bukti_pembayaran_url = ?, 
                    status = 'pending_verification', 
                    tanggal_upload_bukti = NOW() 
                 WHERE id = ? AND user_id = ?"; // Mengubah status menjadi 'pending_verification' agar sesuai dengan contoh data di skema
$stmt_update = $conn->prepare($query_update);

if ($stmt_update === false) {
    error_log("Error mempersiapkan statement UPDATE: " . $conn->error);
    if (file_exists($upload_path)) {
        unlink($upload_path);
    }
    $_SESSION['upload_error'] = 'Terjadi kesalahan internal saat menyimpan data pembayaran. Silakan coba lagi.';
    header("Location: confirmation.php?order_id=" . $order_id);
    exit();
}

$stmt_update->bind_param("sii", $upload_path, $order_id, $user_id);

if ($stmt_update->execute()) {
    $admin_email_sent = sendPaymentProofNotificationToAdmin($order_data, $upload_path);
    
    if ($admin_email_sent) {
        $_SESSION['upload_success'] = 'Bukti pembayaran berhasil diupload! Admin akan memverifikasi dalam 1x24 jam.';
        error_log("Bukti pembayaran berhasil diupload untuk Order ID: $order_id, Admin berhasil dinotifikasi.");
    } else {
        $_SESSION['upload_success'] = 'Bukti pembayaran berhasil diupload! Admin akan memverifikasi dalam 1x24 jam.';
        error_log("Bukti pembayaran berhasil diupload untuk Order ID: $order_id, tetapi notifikasi admin gagal.");
    }
} else {
    if (file_exists($upload_path)) {
        unlink($upload_path);
    }
    $_SESSION['upload_error'] = 'Gagal menyimpan data ke database. Silakan coba lagi.';
    error_log("Gagal memperbarui database untuk Order ID: $order_id - " . $stmt_update->error);
}

$stmt_update->close();
header("Location: confirmation.php?order_id=" . $order_id);
exit();
?>