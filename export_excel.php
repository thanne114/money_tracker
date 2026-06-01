<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) { exit("Akses ditolak."); }

// Header untuk memaksa download sebagai file .csv
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Laporan_Keuangan_'.date('Y-m-d').'.csv');

// Buka output stream
$output = fopen('php://output', 'w');

// Tambahkan BOM untuk memastikan karakter UTF-8 terbaca dengan benar di Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Buat Baris Header
fputcsv($output, array('Tanggal', 'Kategori', 'Tipe', 'Jumlah'));

// Ambil data
$stmt = $pdo->prepare("SELECT date, category, type, amount FROM transactions WHERE user_id = ? ORDER BY date DESC");
$stmt->execute([$_SESSION['user_id']]);

// Masukkan isi data
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, array(
        $row['date'], 
        $row['category'], 
        ucfirst($row['type']), 
        $row['amount']
    ));
}

fclose($output);
exit;
?>