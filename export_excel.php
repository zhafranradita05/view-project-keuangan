<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$view = $_GET['view'] ?? 'all';
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Define date ranges based on view (Same logic as index.php)
$where_clause = "";
$params = [];
$filename_suffix = $view;

if ($view === 'weekly') {
    $start_week = date('Y-m-d', strtotime('monday this week'));
    $end_week = date('Y-m-d', strtotime('sunday this week'));
    $where_clause = "WHERE transaction_date BETWEEN ? AND ?";
    $params = [$start_week, $end_week];
    $filename_suffix .= "_" . $start_week . "_to_" . $end_week;
} elseif ($view === 'monthly') {
    $start_month = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
    $end_month = date('Y-m-t', strtotime($start_month));
    $where_clause = "WHERE transaction_date BETWEEN ? AND ?";
    $params = [$start_month, $end_month];
    $filename_suffix .= "_" . date('F_Y', strtotime($start_month));
} elseif ($view === 'yearly') {
    $start_year = date('Y-01-01');
    $end_year = date('Y-12-31');
    $where_clause = "WHERE transaction_date BETWEEN ? AND ?";
    $params = [$start_year, $end_year];
    $filename_suffix .= "_" . date('Y');
}

// Fetch transactions
$stmt = $pdo->prepare("SELECT transaction_date, title, category, type, amount FROM transactions $where_clause ORDER BY transaction_date DESC, id DESC");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Laporan_Keuangan_' . $filename_suffix . '.csv');

// Create a file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Output the column headings
fputcsv($output, ['Tanggal', 'Keterangan', 'Kategori', 'Jenis', 'Jumlah (Rp)']);

// Output the data
$total_income = 0;
$total_expense = 0;

foreach ($transactions as $t) {
    if ($t['type'] === 'income') {
        $total_income += $t['amount'];
    } else {
        $total_expense += $t['amount'];
    }
    
    $row = [
        date('d-m-Y', strtotime($t['transaction_date'])),
        $t['title'],
        $t['category'],
        ucfirst($t['type'] === 'income' ? 'pemasukan' : 'pengeluaran'),
        $t['amount']
    ];
    fputcsv($output, $row);
}

// Add an empty row for separation
fputcsv($output, []);

// Add totals
fputcsv($output, ['', 'TOTAL PEMASUKAN', '', '', $total_income]);
fputcsv($output, ['', 'TOTAL PENGELUARAN', '', '', $total_expense]);
fputcsv($output, ['', 'SALDO AKHIR', '', '', $total_income - $total_expense]);

fclose($output);
exit;
