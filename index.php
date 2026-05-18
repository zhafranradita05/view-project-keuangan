<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$view = $_GET['view'] ?? 'all';
$current_date = date('Y-m-d');

// Month/Year navigation for monthly view
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

$month_name = date('F', mktime(0, 0, 0, $month, 10)); // English month name
$month_names_id = [
    'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
    'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
    'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
    'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
];
$display_month = $month_names_id[$month_name] . " " . $year;

// Calculate prev/next
$prev_month = $month - 1; $prev_year = $year;
if ($prev_month < 1) { $prev_month = 12; $prev_year--; }

$next_month = $month + 1; $next_year = $year;
if ($next_month > 12) { $next_month = 1; $next_year++; }

// Define date ranges based on view
$where_clause = "";
$params = [];

if ($view === 'weekly') {
    $start_week = date('Y-m-d', strtotime('monday this week'));
    $end_week = date('Y-m-d', strtotime('sunday this week'));
    $where_clause = "WHERE transaction_date BETWEEN ? AND ?";
    $params = [$start_week, $end_week];
} elseif ($view === 'monthly') {
    $start_month = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
    $end_month = date('Y-m-t', strtotime($start_month));
    $where_clause = "WHERE transaction_date BETWEEN ? AND ?";
    $params = [$start_month, $end_month];
} elseif ($view === 'yearly') {
    $start_year = date('Y-01-01');
    $end_year = date('Y-12-31');
    $where_clause = "WHERE transaction_date BETWEEN ? AND ?";
    $params = [$start_year, $end_year];
}

// Fetch transactions
$stmt = $pdo->prepare("SELECT * FROM transactions $where_clause ORDER BY transaction_date DESC, id DESC");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Calculate totals
$total_income = 0;
$total_expense = 0;

foreach ($transactions as $t) {
    if ($t['type'] === 'income') {
        $total_income += $t['amount'];
    } else {
        $total_expense += $t['amount'];
    }
}

$balance = $total_income - $total_expense;

function formatRupiah($amount) {
    return "Rp " . number_format($amount, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keuangan - Financial Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <aside>
        <div class="logo">
            <i data-lucide="wallet"></i>
            <span>Keuangan</span>
        </div>
        <nav>
            <ul>
                <li><a href="?view=all" class="<?= $view === 'all' ? 'active' : '' ?>"><i data-lucide="layout-dashboard"></i> Dashboard</a></li>
                <li><a href="?view=weekly" class="<?= $view === 'weekly' ? 'active' : '' ?>"><i data-lucide="calendar-days"></i> Mingguan</a></li>
                <li><a href="?view=monthly" class="<?= $view === 'monthly' ? 'active' : '' ?>"><i data-lucide="calendar"></i> Bulanan</a></li>
                <li><a href="?view=yearly" class="<?= $view === 'yearly' ? 'active' : '' ?>"><i data-lucide="calendar-range"></i> Tahunan</a></li>
                <li style="margin-top: auto; padding-top: 2rem;">
                    <a href="logout.php" style="color: var(--danger);">
                        <i data-lucide="log-out"></i> Keluar (<?= htmlspecialchars($_SESSION['username']) ?>)
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <main>
        <header>
            <div>
                <h1>Laporan <?= $view === 'monthly' ? "Bulanan: $display_month" : ucfirst($view) ?></h1>
                <p style="color: var(--text-muted); margin-top: 0.25rem;">Kelola pemasukan dan pengeluaran Anda</p>
                
                <?php if ($view === 'monthly'): ?>
                    <div style="margin-top: 1rem; display: flex; gap: 0.5rem; align-items: center;">
                        <a href="?view=monthly&month=<?= $prev_month ?>&year=<?= $prev_year ?>" class="btn-icon" title="Bulan Sebelumnya">
                            <i data-lucide="chevron-left"></i>
                        </a>
                        <span style="font-weight: 600; font-size: 0.875rem; min-width: 120px; text-align: center;"><?= $display_month ?></span>
                        <a href="?view=monthly&month=<?= $next_month ?>&year=<?= $next_year ?>" class="btn-icon" title="Bulan Selanjutnya">
                            <i data-lucide="chevron-right"></i>
                        </a>
                        <a href="?view=monthly" class="btn" style="padding: 0.4rem 0.8rem; font-size: 0.75rem; border: 1px solid var(--border);">Bulan Sekarang</a>
                    </div>
                <?php endif; ?>
            </div>
            <button class="btn btn-primary" onclick="openModal('add')">
                <i data-lucide="plus"></i> Tambah Transaksi
            </button>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="label">Total Saldo</div>
                <div class="value" style="color: var(--primary)"><?= formatRupiah($balance) ?></div>
            </div>
            <div class="stat-card income">
                <div class="label">Pemasukan</div>
                <div class="value"><?= formatRupiah($total_income) ?></div>
            </div>
            <div class="stat-card expense">
                <div class="label">Pengeluaran</div>
                <div class="value"><?= formatRupiah($total_expense) ?></div>
            </div>
        </div>

        <div class="content-card">
            <div class="card-header">
                <h3 style="font-weight: 600;">Daftar Transaksi</h3>
                <a href="export_excel.php?view=<?= $view ?>&month=<?= $month ?>&year=<?= $year ?>" class="btn" style="float: right; margin-left: 1rem; background: var(--success); color: #fff;">
                    <i data-lucide="file-spreadsheet"></i> Export Excel
                </a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Kategori</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                Belum ada data transaksi.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><?= date('d M Y', strtotime($t['transaction_date'])) ?></td>
                                <td style="font-weight: 500;"><?= htmlspecialchars($t['title']) ?></td>
                                <td><?= htmlspecialchars($t['category']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $t['type'] ?>">
                                        <?= ucfirst($t['type'] === 'income' ? 'pemasukan' : 'pengeluaran') ?>
                                    </span>
                                </td>
                                <td style="font-weight: 600; color: <?= $t['type'] === 'income' ? 'var(--success)' : 'var(--danger)' ?>">
                                    <?= ($t['type'] === 'income' ? '+' : '-') . formatRupiah($t['amount']) ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <button class="btn-icon" onclick='openModal("edit", <?= json_encode($t) ?>)'>
                                            <i data-lucide="edit-2"></i>
                                        </button>
                                        <form action="actions.php" method="POST" onsubmit="return confirm('Hapus transaksi ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                            <input type="hidden" name="view" value="<?= $view ?>">
                                            <input type="hidden" name="month" value="<?= $month ?>">
                                            <input type="hidden" name="year" value="<?= $year ?>">
                                            <button type="submit" class="btn-icon btn-delete">
                                                <i data-lucide="trash-2"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Modal -->
    <div id="modal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 id="modal-title">Tambah Transaksi</h2>
                <button class="btn-icon" onclick="closeModal()">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form action="actions.php" method="POST">
                <input type="hidden" name="action" id="form-action" value="add">
                <input type="hidden" name="id" id="form-id">
                <input type="hidden" name="view" value="<?= $view ?>">
                <input type="hidden" name="month" value="<?= $month ?>">
                <input type="hidden" name="year" value="<?= $year ?>">
                
                <div class="form-group">
                    <label>Keterangan</label>
                    <input type="text" name="title" id="form-title" class="form-control" placeholder="Contoh: Gaji Bulanan" required>
                </div>
                
                <div class="form-group">
                    <label>Jumlah (Rp)</label>
                    <input type="number" name="amount" id="form-amount" class="form-control" placeholder="0" required>
                </div>
                
                <div class="form-group">
                    <label>Jenis</label>
                    <select name="type" id="form-type" class="form-control" required>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Kategori</label>
                    <input type="text" name="category" id="form-category" class="form-control" list="category-list" placeholder="Pilih atau ketik kategori">
                    <datalist id="category-list">
                        <option value="Makanan">
                        <option value="Transportasi">
                        <option value="Mainan">
                        <option value="Bensin">
                        <option value="Kesehatan">
                        <option value="Belanja">
                        <option value="Lainnya">
                    </datalist>
                </div>
                
                <div class="form-group">
                    <label>Tanggal</label>
                    <input type="date" name="date" id="form-date" class="form-control" value="<?= $current_date ?>" required>
                </div>
                
                <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Simpan</button>
                    <button type="button" class="btn" style="flex: 1; border: 1px solid var(--border);" onclick="closeModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function openModal(mode, data = null) {
            const modal = document.getElementById('modal');
            const title = document.getElementById('modal-title');
            const action = document.getElementById('form-action');
            
            modal.style.display = 'flex';
            
            if (mode === 'edit' && data) {
                title.innerText = 'Edit Transaksi';
                action.value = 'edit';
                document.getElementById('form-id').value = data.id;
                document.getElementById('form-title').value = data.title;
                document.getElementById('form-amount').value = data.amount;
                document.getElementById('form-type').value = data.type;
                document.getElementById('form-category').value = data.category;
                document.getElementById('form-date').value = data.transaction_date;
            } else {
                title.innerText = 'Tambah Transaksi';
                action.value = 'add';
                document.getElementById('form-id').value = '';
                document.getElementById('form-title').value = '';
                document.getElementById('form-amount').value = '';
                document.getElementById('form-type').value = 'income';
                document.getElementById('form-category').value = '';
                document.getElementById('form-date').value = '<?= $current_date ?>';
            }
        }

        function closeModal() {
            document.getElementById('modal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('modal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
