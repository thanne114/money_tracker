<?php
// controllers/transaction.php
require_once '../config/database.php';
session_start();

// Proteksi akses
if (!isset($_SESSION['user_id'])) { 
    die("Akses ditolak. Silakan login terlebih dahulu."); 
}

$action = $_GET['action'] ?? '';

// Fungsi helper untuk validasi CSRF
function validateCSRF() {
    // Pastikan token ada di session dan di POST request
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Akses tidak sah (CSRF Token invalid).");
    }
}

// --- CREATE ---
if ($action == 'create') {
    validateCSRF(); 
    
    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, category, type, date) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'], 
        (float)$_POST['amount'],
        strip_tags($_POST['category']),
        $_POST['type'], 
        $_POST['date']
    ]);
    header("Location: ../views/dashboard.php?status=success");
}

// --- UPDATE ---
elseif ($action == 'update') {
    validateCSRF(); // Sekarang akan berhasil karena Anda sudah menambahkan hidden input di form edit
    
    if (isset($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE transactions SET amount = ?, category = ?, type = ?, date = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([
            (float)$_POST['amount'], 
            strip_tags($_POST['category']), 
            $_POST['type'], 
            $_POST['date'], 
            (int)$_POST['id'], 
            $_SESSION['user_id']
        ]);
        header("Location: ../views/dashboard.php?status=updated");
    }
}

// --- DELETE ---
elseif ($action == 'delete') {
    // Hapus transaksi berdasarkan ID
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->execute([(int)$_GET['id'], $_SESSION['user_id']]);
        header("Location: ../views/dashboard.php?status=deleted");
    }
}

else {
    header("Location: ../views/dashboard.php");
}
exit;
?>