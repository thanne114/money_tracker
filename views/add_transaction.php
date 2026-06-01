<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
require_once '../config/database.php';

// Generate Token CSRF untuk keamanan form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Ambil kategori sistem (user_id IS NULL) dan kategori user sendiri
$stmt = $pdo->prepare("SELECT name FROM categories WHERE user_id IS NULL OR user_id = ? ORDER BY name ASC");
$stmt->execute([$_SESSION['user_id']]);
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Transaksi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5 col-md-5">
        <form action="../controllers/transaction.php?action=create" method="POST" class="p-4 bg-white rounded shadow">
            <h3 class="text-center mb-4">Tambah Transaksi</h3>
            
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <div class="mb-3">
                <label class="form-label">Jumlah (Rp)</label>
                <input type="number" name="amount" class="form-control" placeholder="0" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Kategori</label>
                <select name="category" class="form-select" required>
                    <?php if (empty($categories)): ?>
                        <option value="" disabled selected>Tidak ada kategori ditemukan</option>
                    <?php else: ?>
                        <option value="" disabled selected>-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['name']); ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
                <small class="text-muted">Butuh kategori baru? <a href="manage_categories.php" class="text-decoration-none">Kelola Kategori</a></small>
            </div>

            <div class="mb-3">
                <label class="form-label">Tipe</label>
                <select name="type" class="form-select">
                    <option value="income">Pemasukan</option>
                    <option value="expense">Pengeluaran</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Tanggal</label>
                <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
            </div>

            <button type="submit" class="btn btn-success w-100">Simpan Transaksi</button>
            <a href="dashboard.php" class="btn btn-outline-secondary w-100 mt-2">Kembali</a>
        </form>
    </div>
</body>
</html>