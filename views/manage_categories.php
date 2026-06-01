<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
require_once '../config/database.php';

// Generate Token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// CRUD: Tambah Kategori
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    if (isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
        $name = trim($_POST['name']);
        if (!empty($name)) {
            $check = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND (user_id = ? OR user_id IS NULL)");
            $check->execute([$name, $_SESSION['user_id']]);
            
            if ($check->rowCount() == 0) {
                $stmt = $pdo->prepare("INSERT INTO categories (user_id, name) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'], $name]);
            }
        }
        header("Location: manage_categories.php?status=success");
        exit;
    }
}

// CRUD: Hapus Kategori
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete'], $_SESSION['user_id']]);
    header("Location: manage_categories.php?status=deleted");
    exit;
}

// Ambil semua kategori
$stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id IS NULL OR user_id = ? ORDER BY (user_id IS NOT NULL), name ASC");
$stmt->execute([$_SESSION['user_id']]);
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Kelola Kategori</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5 col-md-6">
        <div class="card p-4 shadow">
            <h3 class="mb-4">Kelola Kategori</h3>
            
            <?php if (isset($_GET['status'])): ?>
                <div class="alert alert-info alert-dismissible fade show">
                    Aksi berhasil dilakukan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" class="mb-4">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="input-group">
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Hiburan, Investasi..." required>
                    <button type="submit" name="add" class="btn btn-primary">Tambah</button>
                </div>
            </form>

            <table class="table table-hover">
                <thead class="table-light">
                    <tr><th>Nama Kategori</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($cat['name']); ?>
                            <?php if ($cat['user_id'] === null): ?>
                                <span class="badge bg-secondary ms-2">Sistem</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($cat['user_id'] !== null): ?>
                            <a href="?delete=<?php echo $cat['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                            <?php else: ?>
                                <small class="text-muted">Bawaan</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="d-grid gap-2">
                <a href="add_transaction.php" class="btn btn-outline-secondary">Kembali ke Transaksi</a>
                <a href="dashboard.php" class="btn btn-secondary">Kembali ke Dashboard</a>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>