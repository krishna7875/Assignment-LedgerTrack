<?php
/**
 * LedgerTrack - Ledger Entries Directory Listing
 *
 * Displays financial ledger records utilizing DataTables.
 * All authenticated users may view this index.
 * Gated view configurations for audit_admin (read-only).
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Enforce login
requireLogin();

// Audit admin visibility flag
$isAuditAdmin = hasRole('audit_admin');

try {
    // Query ledger entries with creator details
    $stmt = $pdo->prepare("
        SELECT e.id, e.account, e.narration, e.currency, e.credit, e.debit, e.created_at, u.full_name AS creator_name 
        FROM entries e 
        INNER JOIN users u ON e.created_by = u.id 
        ORDER BY e.id DESC
    ");
    $stmt->execute();
    $entries = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("LedgerTrack Entries Listing Exception: " . $e->getMessage());
    set_flash_message('danger', 'Database error occurred while fetching ledger entries.');
    $entries = [];
}

$pageTitle = 'Ledger Entries';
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
                    <h3 class="mb-0"><i class="fas fa-list-alt me-2 text-primary"></i>Financial Ledger</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>index.php" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Entries</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="app-content">
        <div class="container-fluid">
            
            <?php display_flash_message(); ?>

            <!-- Entries Table Card -->
            <div class="card card-primary card-outline shadow-sm">
                <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
                    <h5 class="card-title text-primary mb-0 font-weight-bold">
                        <i class="fas fa-file-invoice-dollar me-2"></i>Ledger Registry
                    </h5>
                    <!-- Hide Add Entry button for audit_admin -->
                    <?php if (!$isAuditAdmin): ?>
                        <a href="add.php" class="btn btn-primary btn-sm px-3">
                            <i class="fas fa-plus me-1"></i> Add Entry
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="entries-table" class="table table-bordered table-striped table-hover align-middle w-100">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th style="width: 80px;">ID</th>
                                    <th>Account</th>
                                    <th>Narration</th>
                                    <th style="width: 100px;">Currency</th>
                                    <th style="width: 120px;" class="text-end">Credit</th>
                                    <th style="width: 120px;" class="text-end">Debit</th>
                                    <th>Created By</th>
                                    <th>Created Date</th>
                                    <!-- Hide actions column header for audit_admin -->
                                    <?php if (!$isAuditAdmin): ?>
                                        <th style="width: 100px;" class="text-center">Actions</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entries as $entry): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($entry['id']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($entry['account']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($entry['narration']); ?></td>
                                        <td>
                                            <span class="badge bg-secondary px-2 py-1">
                                                <?php echo htmlspecialchars($entry['currency']); ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-success font-weight-bold">
                                            <?php echo (float)$entry['credit'] > 0 ? htmlspecialchars(number_format($entry['credit'], 2)) : '-'; ?>
                                        </td>
                                        <td class="text-end text-danger font-weight-bold">
                                            <?php echo (float)$entry['debit'] > 0 ? htmlspecialchars(number_format($entry['debit'], 2)) : '-'; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($entry['creator_name']); ?></td>
                                        <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($entry['created_at']))); ?></td>
                                        <!-- Hide actions cell for audit_admin -->
                                        <?php if (!$isAuditAdmin): ?>
                                            <td class="text-center">
                                                <a href="edit.php?id=<?php echo $entry['id']; ?>" class="btn btn-outline-primary btn-xs" title="Edit Entry">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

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
    $('#entries-table').DataTable({
        "order": [[ 0, "desc" ]],
        "responsive": true,
        "language": {
            "search": "_INPUT_",
            "searchPlaceholder": "Search ledger entries..."
        }
    });
});
</script>
