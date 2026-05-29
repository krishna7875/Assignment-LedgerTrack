<?php
/**
 * LedgerTrack - System Audit Logs Directory
 *
 * Renders a read-only list of database modifications.
 * Filters logs by table name, operator, and date.
 * Restricted to super_admin and audit_admin roles.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Enforce role: super_admin or audit_admin
requireRole(['super_admin', 'audit_admin']);

// 1. Fetch filter option values dynamically
$tableOptions = [];
try {
    $tableStmt = $pdo->query("SELECT DISTINCT table_name FROM audit_logs ORDER BY table_name ASC");
    $tableOptions = $tableStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("LedgerTrack Fetch Tables Filter Option Exception: " . $e->getMessage());
}

$operatorOptions = [];
try {
    // Select all users to map logs (even soft-deleted ones can be mapped if they exist)
    $opStmt = $pdo->query("SELECT id, full_name, login_id FROM users ORDER BY full_name ASC");
    $operatorOptions = $opStmt->fetchAll();
} catch (PDOException $e) {
    error_log("LedgerTrack Fetch Operator Filter Option Exception: " . $e->getMessage());
}

// 2. Process active GET filters
$selectedTable = isset($_GET['table_name']) ? trim($_GET['table_name']) : '';
$selectedOperator = isset($_GET['changed_by']) ? trim($_GET['changed_by']) : '';
$selectedDate = isset($_GET['changed_date']) ? trim($_GET['changed_date']) : '';

$where = [];
$params = [];

if ($selectedTable !== '') {
    $where[] = "a.table_name = :table_name";
    $params['table_name'] = $selectedTable;
}

if ($selectedOperator !== '') {
    $where[] = "a.changed_by = :changed_by";
    $params['changed_by'] = (int)$selectedOperator;
}

if ($selectedDate !== '') {
    $where[] = "DATE(a.changed_at) = :changed_date";
    $params['changed_date'] = $selectedDate;
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

// 3. Execute main audit logs search query
try {
    $query = "
        SELECT 
            a.id, a.table_name, a.record_id, a.field_name, a.old_value, a.new_value, a.changed_at, 
            u.full_name AS operator_name, u.login_id AS operator_login 
        FROM audit_logs a 
        LEFT JOIN users u ON a.changed_by = u.id 
        $whereSql 
        ORDER BY a.id DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("LedgerTrack Fetch Audit Logs Exception: " . $e->getMessage());
    set_flash_message('danger', 'Database error occurred while fetching audit trail logs.');
    $logs = [];
}

$pageTitle = 'Audit Logs';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- DataTables CSS injected in body -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

<!-- Content Wrapper -->
<main class="app-main">
    <!-- Content Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h3 class="mb-0"><i class="fas fa-history me-2 text-primary"></i>Audit Trail Viewer</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>index.php" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Audit Logs</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="app-content">
        <div class="container-fluid">
            
            <?php display_flash_message(); ?>

            <!-- Simple Filters Card -->
            <div class="card card-default shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title text-dark mb-0 font-weight-bold">
                        <i class="fas fa-filter me-2 text-secondary"></i>Filter Logs
                    </h5>
                </div>
                <form action="list.php" method="get">
                    <div class="card-body">
                        <div class="row">
                            <!-- Table Name Filter -->
                            <div class="col-md-4 mb-3">
                                <label for="table_name" class="form-label small font-weight-bold">Table Name</label>
                                <select name="table_name" id="table_name" class="form-select">
                                    <option value="">All Tables</option>
                                    <?php foreach ($tableOptions as $tableOption): ?>
                                        <option value="<?php echo htmlspecialchars($tableOption); ?>" <?php echo $selectedTable === $tableOption ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($tableOption); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Operator Filter -->
                            <div class="col-md-4 mb-3">
                                <label for="changed_by" class="form-label small font-weight-bold">Changed By</label>
                                <select name="changed_by" id="changed_by" class="form-select">
                                    <option value="">All Users</option>
                                    <?php foreach ($operatorOptions as $opOption): ?>
                                        <option value="<?php echo (int)$opOption['id']; ?>" <?php echo $selectedOperator === (string)$opOption['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($opOption['full_name'] . ' (' . $opOption['login_id'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Date Filter -->
                            <div class="col-md-4 mb-3">
                                <label for="changed_date" class="form-label small font-weight-bold">Date</label>
                                <input type="date" name="changed_date" id="changed_date" class="form-control" value="<?php echo htmlspecialchars($selectedDate); ?>">
                            </div>
                        </div>
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer bg-light py-3 d-flex justify-content-end">
                        <a href="list.php" class="btn btn-outline-secondary px-3 me-2">Reset Filters</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-search me-1"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>
            <!-- /.card -->

            <!-- Audit Logs List Card -->
            <div class="card card-primary card-outline shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title text-primary mb-0 font-weight-bold">
                        <i class="fas fa-history me-2"></i>Audit History Log Trail
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="audit-table" class="table table-bordered table-striped table-hover align-middle w-100">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th style="width: 80px;">ID</th>
                                    <th>Table</th>
                                    <th style="width: 100px;">Record ID</th>
                                    <th>Field Name</th>
                                    <th>Old Value</th>
                                    <th>New Value</th>
                                    <th>Changed By</th>
                                    <th style="width: 180px;">Changed At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['id']); ?></td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-secondary border px-2 py-1 text-uppercase">
                                                <?php echo htmlspecialchars($log['table_name']); ?>
                                            </span>
                                        </td>
                                        <td><strong>#<?php echo htmlspecialchars($log['record_id']); ?></strong></td>
                                        <td><code><?php echo htmlspecialchars($log['field_name']); ?></code></td>
                                        <td class="text-wrap" style="max-width: 200px;">
                                            <span class="text-secondary small">
                                                <?php echo $log['old_value'] !== null ? htmlspecialchars($log['old_value']) : '<span class="text-muted italic">[null/empty]</span>'; ?>
                                            </span>
                                        </td>
                                        <td class="text-wrap" style="max-width: 200px;">
                                            <span class="text-dark">
                                                <?php echo $log['new_value'] !== null ? htmlspecialchars($log['new_value']) : '<span class="text-muted italic">[null/empty]</span>'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($log['operator_name']): ?>
                                                <?php echo htmlspecialchars($log['operator_name'] . ' (' . $log['operator_login'] . ')'); ?>
                                            <?php else: ?>
                                                <span class="text-muted italic">[System/Deleted]</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small">
                                            <?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($log['changed_at']))); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- /.card -->

        </div><!-- /.container-fluid -->
    </div>
</main>
<!-- /.content-wrapper -->

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

<!-- DataTables Scripts and configuration -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    $('#audit-table').DataTable({
        "order": [[ 0, "desc" ]],
        "responsive": true,
        "language": {
            "search": "_INPUT_",
            "searchPlaceholder": "Search audit trail..."
        }
    });
});
</script>
