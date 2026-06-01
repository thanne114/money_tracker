<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
require_once '../config/database.php';

$start = $_GET['start_date'] ?? '';
$end = $_GET['end_date'] ?? '';

// --- LOGIKA ANALISIS PERBANDINGAN (BULAN INI VS BULAN LALU) ---
$month_now = date('m');
$year_now = date('Y');
$month_last = date('m', strtotime('first day of last month'));
$year_last = date('Y', strtotime('first day of last month'));

$stmt_now = $pdo->prepare("SELECT SUM(amount) FROM transactions WHERE user_id = ? AND type = 'expense' AND MONTH(date) = ? AND YEAR(date) = ?");
$stmt_now->execute([$_SESSION['user_id'], $month_now, $year_now]);
$expense_now = $stmt_now->fetchColumn() ?: 0;

$stmt_last = $pdo->prepare("SELECT SUM(amount) FROM transactions WHERE user_id = ? AND type = 'expense' AND MONTH(date) = ? AND YEAR(date) = ?");
$stmt_last->execute([$_SESSION['user_id'], $month_last, $year_last]);
$expense_last = $stmt_last->fetchColumn() ?: 0;

$diff = $expense_now - $expense_last;
$percent = ($expense_last > 0) ? ($diff / $expense_last) * 100 : 0;
// -------------------------------------------------------------

// --- 1. QUERY TRANSAKSI (UNTUK TABEL) ---
$sql = "SELECT * FROM transactions WHERE user_id = ?";
$params = [$_SESSION['user_id']];
if (!empty($start) && !empty($end)) {
    $sql .= " AND date BETWEEN ? AND ?";
    $params[] = $start;
    $params[] = $end;
}
$sql .= " ORDER BY date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();


// --- 2. QUERY RINGKASAN SALDO/CARD ---
$sum_sql = "SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND type = ?";
if (!empty($start) && !empty($end)) {
    $sum_sql = "SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND type = ? AND date BETWEEN ? AND ?";
}

$stmt_inc = $pdo->prepare($sum_sql);
if (!empty($start) && !empty($end)) {
    $stmt_inc->execute([$_SESSION['user_id'], 'income', $start, $end]);
} else {
    $stmt_inc->execute([$_SESSION['user_id'], 'income']);
}
$total_income = $stmt_inc->fetch()['total'] ?? 0;

$stmt_exp = $pdo->prepare($sum_sql);
if (!empty($start) && !empty($end)) {
    $stmt_exp->execute([$_SESSION['user_id'], 'expense', $start, $end]);
} else {
    $stmt_exp->execute([$_SESSION['user_id'], 'expense']);
}
$total_expense = $stmt_exp->fetch()['total'] ?? 0;


// --- 3. LOGIKA BARU: QUERY DATA GRAFIK (AUTO-RESET TIAP BULAN) ---
if (!empty($start) && !empty($end)) {
    // Jika filter tanggal diisi, ambil data berdasarkan rentang tanggal tersebut
    $cat_sql = "SELECT category, SUM(amount) as total FROM transactions 
                WHERE user_id = ? AND type = 'expense' AND date BETWEEN ? AND ? 
                GROUP BY category";
    $cat_params = [$_SESSION['user_id'], $start, $end];
} else {
    // Jika filter kosong, OTOMATIS reset & hanya ambil data bulan berjalan saat ini
    $cat_sql = "SELECT category, SUM(amount) as total FROM transactions 
                WHERE user_id = ? AND type = 'expense' 
                AND MONTH(date) = MONTH(CURRENT_DATE()) 
                AND YEAR(date) = YEAR(CURRENT_DATE()) 
                GROUP BY category";
    $cat_params = [$_SESSION['user_id']];
}

$stmt_cat = $pdo->prepare($cat_sql);
$stmt_cat->execute($cat_params);
$cat_data = $stmt_cat->fetchAll();

$chart_labels = [];
$chart_values = [];
foreach ($cat_data as $row) {
    $chart_labels[] = $row['category'];
    $chart_values[] = (float)$row['total'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Money Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .card { border: none; border-radius: 15px; }
        .table-container { background: white; border-radius: 15px; padding: 20px; }
        @media print { 
            .no-print, nav, .navbar, .btn, form, #myChart, .card-chart-wrapper, .dataTables_wrapper .row:first-child, .dataTables_wrapper .row:last-child { 
                display: none !important; 
            } 
            body { background-color: #fff; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-dark mb-4 no-print">
        <div class="container">
            <span class="navbar-brand fw-bold">Money Tracker</span>
            <div class="d-flex align-items-center gap-3">
                <span class="text-white small">Halo, <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></strong></span>
                <a href="edit_profile.php" class="btn btn-sm btn-outline-warning">Edit Profil</a>
                <a href="../controllers/auth.php?action=logout" class="btn btn-danger btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4">
        <div class="card shadow p-3 mb-4 no-print">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($start); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Tanggal Selesai</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($end); ?>">
                </div>
                <div class="col-md-4 pt-4">
                    <button type="submit" class="btn btn-primary btn-sm px-3">Filter</button>
                    <a href="dashboard.php" class="btn btn-secondary btn-sm px-3">Reset</a>
                    <button type="button" onclick="window.print()" class="btn btn-success btn-sm px-3 ms-3">Cetak PDF</button>
                </div>
            </form>
        </div>

        <div class="row mb-4">
            <div class="col-md-4"><div class="card text-white bg-success shadow p-4 mb-3"><h6>Total Pemasukan</h6><h3>Rp <?php echo number_format($total_income, 0, ',', '.'); ?></h3></div></div>
            <div class="col-md-4"><div class="card text-white bg-primary shadow p-4 mb-3"><h6>Saldo Akhir</h6><h3>Rp <?php echo number_format($total_income - $total_expense, 0, ',', '.'); ?></h3></div></div>
            <div class="col-md-4">
                <div class="card text-white bg-danger shadow p-4 mb-3">
                    <h6>Total Pengeluaran</h6>
                    <h3>Rp <?php echo number_format($total_expense, 0, ',', '.'); ?></h3>
                    <div class="mt-2">
                        <?php if ($percent > 0): ?>
                            <small class="text-warning fw-bold">▲ <?php echo number_format($percent, 1); ?>% lebih tinggi dari bulan lalu</small>
                        <?php elseif ($percent < 0): ?>
                            <small class="text-light fw-bold">▼ <?php echo number_format(abs($percent), 1); ?>% lebih hemat dari bulan lalu</small>
                        <?php else: ?>
                            <small class="text-light">Pengeluaran stabil</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8 mb-4">
                <div class="table-container shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h5 class="fw-bold m-0">Daftar Transaksi</h5>
                        <div class="no-print">
                            <a href="add_transaction.php" class="btn btn-sm btn-primary me-1">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Transaksi
                            </a>
                            <a href="manage_categories.php" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-tags me-1"></i> Kelola Kategori
                            </a>
                        </div>
                    </div>
                    
                    <table id="transactionTable" class="table table-hover w-100">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Tipe</th>
                                <th>Jumlah</th>
                                <th class="no-print">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($t['date']); ?></td>
                                <td><?php echo htmlspecialchars($t['category']); ?></td>
                                <td>
                                    <span class="badge <?php echo $t['type'] === 'income' ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo ucfirst($t['type']); ?>
                                    </span>
                                </td>
                                <td class="fw-bold">Rp <?php echo number_format($t['amount'], 0, ',', '.'); ?></td>
                                <td class="no-print">
                                    <div class="d-flex gap-1">
                                        <a href="edit_transaction.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-warning py-0 px-2"><i class="bi bi-pencil-square"></i></a>
                                        <a href="../controllers/transaction.php?action=delete&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-danger py-0 px-2" onclick="return confirm('Apakah Anda yakin?')"><i class="bi bi-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-4 mb-4 card-chart-wrapper">
                <div class="card shadow p-4 h-100 d-flex flex-column justify-content-center">
                    <h5 class="mb-3 fw-bold text-center">
                        <?php echo (!empty($start) && !empty($end)) ? 'Proporsi Filtered' : 'Proporsi Bulan Ini'; ?>
                    </h5>
                    <?php if(empty($chart_labels)): ?>
                        <p class="text-muted text-center my-auto">Tidak ada data pengeluaran.</p>
                    <?php else: ?>
                        <canvas id="myChart"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#transactionTable').DataTable({
                "paging": true,
                "pageLength": 10,
                "lengthMenu": [5, 10, 25, 50],
                "searching": true,
                "ordering": true,
                "order": [[0, "desc"]],
                "language": { "url": "https://cdn.datatables.net/plug-ins/1.13.4/i18n/id.json" },
                "columnDefs": [{ "orderable": false, "targets": 4 }]
            });

            const chartLabels = <?php echo json_encode($chart_labels); ?>;
            const chartData = <?php echo json_encode($chart_values); ?>;
            if (chartLabels.length > 0) {
                const generateColors = (numColors) => {
                    const baseColors = ['#0d6efd', '#fd7e14', '#6f42c1', '#198754', '#dc3545', '#0dcaf0', '#ffc107'];
                    let colors = [];
                    for (let i = 0; i < numColors; i++) { colors.push(baseColors[i % baseColors.length]); }
                    return colors;
                };
                const ctx = document.getElementById('myChart').getContext('2d');
                new Chart(ctx, { 
                    type: 'pie', 
                    data: { labels: chartLabels, datasets: [{ data: chartData, backgroundColor: generateColors(chartLabels.length) }] },
                    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
                });
            }
        });
    </script>
</body>
</html>