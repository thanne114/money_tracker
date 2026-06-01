<?php
// controllers/auth.php
require_once '../config/database.php';
session_start();

$action = $_GET['action'] ?? '';

// --- LOGIKA LOGIN ---
if ($action == 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        echo "<script>alert('Semua field wajib diisi!'); window.location='../views/login.php';</script>";
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name']; // Menyimpan nama lengkap di session
        header("Location: ../views/dashboard.php");
    } else {
        echo "<script>alert('Username atau Password salah!'); window.location='../views/login.php';</script>";
    }
}

// --- LOGIKA REGISTER ---
elseif ($action == 'register') {
    $full_name = $_POST['full_name'] ?? '';
    $username  = $_POST['username'] ?? '';
    $password  = $_POST['password'] ?? '';

    if (empty($full_name) || empty($username) || empty($password)) {
        echo "<script>alert('Semua field wajib diisi!'); window.location='../views/register.php';</script>";
        exit;
    }

    // 1. Cek apakah username sudah ada
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    
    if ($check->rowCount() > 0) {
        echo "<script>alert('Username sudah terpakai! Silakan pilih username lain.'); window.location='../views/register.php';</script>";
        exit;
    }

    // 2. Hash password sebelum disimpan
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // 3. Simpan data
    try {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password) VALUES (?, ?, ?)");
        $stmt->execute([$full_name, $username, $hashedPassword]);
        echo "<script>alert('Pendaftaran berhasil! Silakan login.'); window.location='../views/login.php';</script>";
    } catch (PDOException $e) {
        echo "<script>alert('Terjadi kesalahan sistem.'); window.location='../views/register.php';</script>";
    }
}

// --- LOGIKA LOGOUT ---
elseif ($action == 'logout') {
    session_destroy();
    header("Location: ../views/login.php");
}
?>