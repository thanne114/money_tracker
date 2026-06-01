<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
require_once '../config/database.php';

// Generate CSRF token jika belum ada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$t = $stmt->fetch();

if (!$t) { die("Data transaksi tidak ditemukan!"); }

// Ambil semua kategori
$stmt_cat = $pdo->prepare("SELECT name FROM categories WHERE user_id IS NULL OR user_id = ? ORDER BY name ASC");
$stmt_cat->execute([$_SESSION['user_id']]);
$categories = $stmt_cat->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Transaksi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5 col-md-5">
        <form action="../controllers/transaction.php?action=update" method="POST" class="p-4 bg-white rounded shadow">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <h3 class="text-center mb-4">Edit Transaksi</h3>
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($t['id']); ?>">
            
            <div class="mb-3">
                <label class="form-label">Jumlah (Rp)</label>
                <input type="number" name="amount" class="form-control" value="<?php echo htmlspecialchars($t['amount']); ?>" required>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between">
                    <label class="form-label">Kategori</label>
                    <a href="manage_categories.php" class="text-decoration-none small text-primary">+ Kelola Kategori</a>
                </div>
                <select name="category" class="form-select" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat['name']); ?>" 
                            <?php if($t['category'] == $cat['name']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Tipe</label>
                <select name="type" class="form-select">
                    <option value="income" <?php if($t['type']=='income') echo 'selected'; ?>>Pemasukan</option>
                    <option value="expense" <?php if($t['type']=='expense') echo 'selected'; ?>>Pengeluaran</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Tanggal</label>
                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($t['date']); ?>" required>
            </div>

            <button type="submit" class="btn btn-warning w-100">Update Transaksi</button>
            <a href="dashboard.php" class="btn btn-outline-secondary w-100 mt-2">Kembali</a>
        </form>
    </div>
</body>
</html>