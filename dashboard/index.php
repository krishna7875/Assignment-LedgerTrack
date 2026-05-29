<?php
/**
 * LedgerTrack - Analytical Financial Dashboard
 *
 * Computes financial metrics aggregates, fetches recent ledger entries,
 * and configures Chart.js configurations for Pie and Bar charts.
 * Restricted to super_admin and admin roles.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Enforce roles: super_admin or admin only
requireRole(['super_admin', 'admin']);

// 1. Metric Cards Query
$metrics = ['total_count' => 0, 'total_credit' => 0.00, 'total_debit' => 0.00];
try {
    $metricStmt = $pdo->query("
        SELECT 
            COUNT(*) AS total_count, 
            COALESCE(SUM(credit), 0) AS total_credit, 
            COALESCE(SUM(debit), 0) AS total_debit 
        FROM entries
    ");
    $metrics = $metricStmt->fetch();
} catch (PDOException $e) {
    error_log("LedgerTrack Dashboard Metrics Query Exception: " . $e->getMessage());
}

$netBalance = (float)$metrics['total_credit'] - (float)$metrics['total_debit'];

// 2. Recent 5 Entries Query
$recentEntries = [];
try {
    $recentStmt = $pdo->query("
        SELECT account, narration, currency, credit, debit, created_at 
        FROM entries 
        ORDER BY id DESC 
        LIMIT 5
    ");
    $recentEntries = $recentStmt->fetchAll();
} catch (PDOException $e) {
    error_log("LedgerTrack Dashboard Recent Entries Exception: " . $e->getMessage());
}

// 3. Monthly Transaction Summary (Bar Chart Data)
$monthlyLabels = [];
$monthlyCredits = [];
$monthlyDebits = [];
try {
    $monthlyStmt = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%b %Y') AS month_label,
            DATE_FORMAT(created_at, '%Y-%m') AS raw_month,
            COALESCE(SUM(credit), 0) AS monthly_credit, 
            COALESCE(SUM(debit), 0) AS monthly_debit 
        FROM entries 
        GROUP BY raw_month, month_label
        ORDER BY raw_month ASC 
        LIMIT 12
    ");
    $monthlyData = $monthlyStmt->fetchAll();

    foreach ($monthlyData as $row) {
        $monthlyLabels[] = $row['month_label'];
        $monthlyCredits[] = (float)$row['monthly_credit'];
        $monthlyDebits[] = (float)$row['monthly_debit'];
    }
} catch (PDOException $e) {
    error_log("LedgerTrack Dashboard Monthly Aggregates Exception: " . $e->getMessage());
}

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Content Wrapper -->
<main class="app-main">
    <!-- Content Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h3 class="mb-0"><i class="fas fa-tachometer-alt me-2 text-primary"></i>Dashboard</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>index.php" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="app-content">
        <div class="container-fluid">
            
            <?php display_flash_message(); ?>

            <!-- Summary Cards Row -->
            <div class="row">
                <!-- Total Entries -->
                <div class="col-sm-6 col-lg-3 mb-4">
                    <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #ffffff;">
                        <div class="card-body d-flex align-items-center justify-content-between p-4">
                            <div>
                                <h6 class="text-white-50 text-uppercase mb-1 small font-weight-bold">Total Entries</h6>
                                <h2 class="display-6 font-weight-bold mb-0"><?php echo number_format($metrics['total_count']); ?></h2>
                            </div>
                            <div class="fs-1 text-white-50"><i class="fas fa-list-alt"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Total Credits -->
                <div class="col-sm-6 col-lg-3 mb-4">
                    <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%); color: #ffffff;">
                        <div class="card-body d-flex align-items-center justify-content-between p-4">
                            <div>
                                <h6 class="text-white-50 text-uppercase mb-1 small font-weight-bold">Total Credits</h6>
                                <h2 class="display-6 font-weight-bold mb-0">$<?php echo number_format($metrics['total_credit'], 2); ?></h2>
                            </div>
                            <div class="fs-1 text-white-50"><i class="fas fa-plus-circle"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Total Debits -->
                <div class="col-sm-6 col-lg-3 mb-4">
                    <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: #ffffff;">
                        <div class="card-body d-flex align-items-center justify-content-between p-4">
                            <div>
                                <h6 class="text-white-50 text-uppercase mb-1 small font-weight-bold">Total Debits</h6>
                                <h2 class="display-6 font-weight-bold mb-0">$<?php echo number_format($metrics['total_debit'], 2); ?></h2>
                            </div>
                            <div class="fs-1 text-white-50"><i class="fas fa-minus-circle"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Net Balance -->
                <div class="col-sm-6 col-lg-3 mb-4">
                    <div class="card border-0 shadow-sm" style="background: <?php echo $netBalance >= 0 ? 'linear-gradient(135deg, #4f46e5 0%, #4338ca 100%)' : 'linear-gradient(135deg, #ea580c 0%, #c2410c 100%)'; ?>; color: #ffffff;">
                        <div class="card-body d-flex align-items-center justify-content-between p-4">
                            <div>
                                <h6 class="text-white-50 text-uppercase mb-1 small font-weight-bold">Net Balance</h6>
                                <h2 class="display-6 font-weight-bold mb-0">$<?php echo number_format($netBalance, 2); ?></h2>
                            </div>
                            <div class="fs-1 text-white-50"><i class="fas fa-wallet"></i></div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /.row -->

            <!-- Recent Entries & Credit vs Debit Pie Chart Row -->
            <div class="row">
                <!-- Recent Entries Table -->
                <div class="col-lg-8 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h5 class="card-title text-dark mb-0 font-weight-bold">
                                <i class="fas fa-history me-2 text-primary"></i>Recent Transactions
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light text-secondary small text-uppercase">
                                        <tr>
                                            <th>Account</th>
                                            <th>Narration</th>
                                            <th style="width: 80px;">Currency</th>
                                            <th style="width: 120px;" class="text-end">Amount</th>
                                            <th style="width: 150px;">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recentEntries)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">No entries registered.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($recentEntries as $entry): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($entry['account']); ?></strong></td>
                                                    <td class="text-muted small"><?php echo htmlspecialchars($entry['narration']); ?></td>
                                                    <td>
                                                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                                                            <?php echo htmlspecialchars($entry['currency']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-end font-weight-bold">
                                                        <?php if ((float)$entry['credit'] > 0): ?>
                                                            <span class="text-success">+$<?php echo number_format($entry['credit'], 2); ?></span>
                                                        <?php else: ?>
                                                            <span class="text-danger">-$<?php echo number_format($entry['debit'], 2); ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="small"><?php echo htmlspecialchars(date('M d, Y', strtotime($entry['created_at']))); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Credit vs Debit Pie Chart -->
                <div class="col-lg-4 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h5 class="card-title text-dark mb-0 font-weight-bold">
                                <i class="fas fa-chart-pie me-2 text-primary"></i>Credit vs Debit
                            </h5>
                        </div>
                        <div class="card-body d-flex flex-column justify-content-center align-items-center p-4">
                            <?php if ((float)$metrics['total_credit'] == 0 && (float)$metrics['total_debit'] == 0): ?>
                                <div class="text-muted my-5">No transaction data to plot.</div>
                            <?php else: ?>
                                <div style="position: relative; height:200px; width:100%">
                                    <canvas id="pieChart"></canvas>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /.row -->

            <!-- Monthly Transaction Summary Bar Chart -->
            <div class="row">
                <div class="col-12 mb-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h5 class="card-title text-dark mb-0 font-weight-bold">
                                <i class="fas fa-chart-bar me-2 text-primary"></i>Monthly Transaction Summary
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <?php if (empty($monthlyLabels)): ?>
                                <div class="text-muted text-center py-5">No monthly records to chart.</div>
                            <?php else: ?>
                                <div style="position: relative; height:300px; width:100%">
                                    <canvas id="barChart"></canvas>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /.row -->

        </div><!-- /.container-fluid -->
    </div>
</main>
<!-- /.content-wrapper -->

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

<!-- Chart.js Libraries and Setup -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if ((float)$metrics['total_credit'] > 0 || (float)$metrics['total_debit'] > 0): ?>
    // 1. Pie Chart
    const ctxPie = document.getElementById('pieChart').getContext('2d');
    new Chart(ctxPie, {
        type: 'pie',
        data: {
            labels: ['Credits', 'Debits'],
            datasets: [{
                data: [
                    <?php echo (float)$metrics['total_credit']; ?>,
                    <?php echo (float)$metrics['total_debit']; ?>
                ],
                backgroundColor: ['#16a34a', '#dc2626'],
                borderWidth: 1,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    <?php endif; ?>

    <?php if (!empty($monthlyLabels)): ?>
    // 2. Bar Chart
    const ctxBar = document.getElementById('barChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($monthlyLabels); ?>,
            datasets: [
                {
                    label: 'Credits ($)',
                    data: <?php echo json_encode($monthlyCredits); ?>,
                    backgroundColor: '#16a34a',
                    borderRadius: 4
                },
                {
                    label: 'Debits ($)',
                    data: <?php echo json_encode($monthlyDebits); ?>,
                    backgroundColor: '#dc2626',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#f1f5f9'
                    }
                }
            }
        }
    });
    <?php endif; ?>
});
</script>
