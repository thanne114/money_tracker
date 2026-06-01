<?php
session_start();
require_once '../config/database.php';

if (isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $user_id = $_SESSION['user_id'];

    if (!empty($password)) {
        // Jika password diisi, update username DAN password (dihash)
        $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
        $stmt->execute([$username, $hashed_pass, $user_id]);
    } else {
        // Jika password kosong, update username saja
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->execute([$username, $user_id]);
    }

    $_SESSION['username'] = $username; // Update session agar nama baru muncul di dashboard
    header("Location: ../views/dashboard.php?status=success");
    exit;
}