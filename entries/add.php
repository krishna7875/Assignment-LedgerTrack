<?php
/**
 * LedgerTrack - Add Ledger Entry
 *
 * Renders the add entry form and processes transaction inserts.
 * Restricted to super_admin and admin roles.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Enforce role: super_admin or admin only
requireRole(['super_admin', 'admin']);

$errors = [];
$account = '';
$narration = '';
$currency = 'USD';
$credit = '0.00';
$debit = '0.00';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and retrieve inputs
    $account = isset($_POST['account']) ? trim($_POST['account']) : '';
    $narration = isset($_POST['narration']) ? trim($_POST['narration']) : '';
    $currency = isset($_POST['currency']) ? trim($_POST['currency']) : 'USD';
    $creditInput = isset($_POST['credit']) ? trim($_POST['credit']) : '0.00';
    $debitInput = isset($_POST['debit']) ? trim($_POST['debit']) : '0.00';

    // 1. Required validation
    if (empty($account)) {
        $errors[] = 'Account identifier is required.';
    }
    if (empty($narration)) {
        $errors[] = 'Narration description is required.';
    }

    // 2. Length validation
    if (!empty($account) && strlen($account) > 100) {
        $errors[] = 'Account identifier cannot exceed 100 characters.';
    }

    // 3. Currency validation (Enum check)
    $validCurrencies = ['USD', 'INR', 'EUR'];
    if (!in_array($currency, $validCurrencies, true)) {
        $errors[] = 'Invalid currency specified.';
    }

    // 4. Numeric and range validation
    if (!is_numeric($creditInput) || (float)$creditInput < 0) {
        $errors[] = 'Credit value must be a non-negative number.';
    }
    if (!is_numeric($debitInput) || (float)$debitInput < 0) {
        $errors[] = 'Debit value must be a non-negative number.';
    }

    $creditVal = (float)$creditInput;
    $debitVal = (float)$debitInput;

    // 5. Credit/Debit business validation rules
    if (empty($errors)) {
        // Both cannot be zero
        if ($creditVal == 0 && $debitVal == 0) {
            $errors[] = 'At least one transaction amount (Credit or Debit) must be greater than zero.';
        }
        // Both cannot contain values
        if ($creditVal > 0 && $debitVal > 0) {
            $errors[] = 'A transaction cannot contain values in both Credit and Debit. Choose only one.';
        }
    }

    // If no errors, execute INSERT
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO entries (account, narration, currency, credit, debit, created_by)
                VALUES (:account, :narration, :currency, :credit, :debit, :created_by)
            ");
            $stmt->execute([
                'account'    => $account,
                'narration'  => $narration,
                'currency'   => $currency,
                'credit'     => number_format($creditVal, 2, '.', ''),
                'debit'      => number_format($debitVal, 2, '.', ''),
                'created_by' => (int)$_SESSION['user_id']
            ]);

            set_flash_message('success', 'Ledger entry was successfully created.');
            header("Location: " . BASE_URL . "entries/list.php");
            exit;
        } catch (PDOException $e) {
            error_log("LedgerTrack Insert Entry Exception: " . $e->getMessage());
            $errors[] = 'Failed to save the ledger entry. Please try again.';
        }
    }
}

$pageTitle = 'Add Entry';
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
                    <h3 class="mb-0"><i class="fas fa-plus me-2 text-primary"></i>Add Ledger Entry</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>index.php" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>entries/list.php" class="text-decoration-none">Entries</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Add Entry</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="app-content">
        <div class="container-fluid">
            
            <!-- Error messages list -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><strong>Please correct the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Form Card -->
            <div class="row">
                <div class="col-md-8 col-lg-6">
                    <div class="card card-primary card-outline shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h5 class="card-title text-primary mb-0 font-weight-bold">
                                <i class="fas fa-file-invoice me-2"></i>Transaction Details
                            </h5>
                        </div>
                        <form action="add.php" method="post" autocomplete="off">
                            <div class="card-body">
                                <!-- Account -->
                                <div class="mb-3">
                                    <label for="account" class="form-label text-dark small font-weight-bold">Account *</label>
                                    <input type="text" name="account" id="account" class="form-control" placeholder="e.g. Sales, Cash, Office Expense" value="<?php echo htmlspecialchars($account); ?>" required maxlength="100">
                                </div>

                                <!-- Narration -->
                                <div class="mb-3">
                                    <label for="narration" class="form-label text-dark small font-weight-bold">Narration *</label>
                                    <textarea name="narration" id="narration" class="form-control" rows="3" placeholder="Brief details about the transaction" required><?php echo htmlspecialchars($narration); ?></textarea>
                                </div>

                                <!-- Currency -->
                                <div class="mb-3">
                                    <label for="currency" class="form-label text-dark small font-weight-bold">Currency *</label>
                                    <select name="currency" id="currency" class="form-select" required>
                                        <option value="USD" <?php echo $currency === 'USD' ? 'selected' : ''; ?>>USD - US Dollar</option>
                                        <option value="INR" <?php echo $currency === 'INR' ? 'selected' : ''; ?>>INR - Indian Rupee</option>
                                        <option value="EUR" <?php echo $currency === 'EUR' ? 'selected' : ''; ?>>EUR - Euro</option>
                                    </select>
                                </div>

                                <!-- Credit -->
                                <div class="mb-3">
                                    <label for="credit" class="form-label text-dark small font-weight-bold">Credit Amount *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-plus-circle text-success"></i></span>
                                        <input type="number" step="0.01" min="0" name="credit" id="credit" class="form-control" placeholder="0.00" value="<?php echo htmlspecialchars($credit); ?>" required>
                                    </div>
                                </div>

                                <!-- Debit -->
                                <div class="mb-3">
                                    <label for="debit" class="form-label text-dark small font-weight-bold">Debit Amount *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-minus-circle text-danger"></i></span>
                                        <input type="number" step="0.01" min="0" name="debit" id="debit" class="form-control" placeholder="0.00" value="<?php echo htmlspecialchars($debit); ?>" required>
                                    </div>
                                </div>
                            </div>
                            <!-- /.card-body -->
                            <div class="card-footer bg-light py-3 d-flex justify-content-end">
                                <a href="list.php" class="btn btn-outline-secondary px-3 me-2">Cancel</a>
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-save me-1"></i> Save Entry
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- /.row -->

        </div><!-- /.container-fluid -->
    </div>
</main>
<!-- /.content-wrapper -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const creditInput = document.getElementById('credit').value;
            const debitInput = document.getElementById('debit').value;
            let errors = [];

            const creditVal = parseFloat(creditInput) || 0;
            const debitVal = parseFloat(debitInput) || 0;

            if (creditVal < 0) {
                errors.push('Credit value must be a non-negative number.');
            }
            if (debitVal < 0) {
                errors.push('Debit value must be a non-negative number.');
            }

            if (creditVal === 0 && debitVal === 0) {
                errors.push('At least one transaction amount (Credit or Debit) must be greater than zero.');
            }

            if (creditVal > 0 && debitVal > 0) {
                errors.push('A transaction cannot contain values in both Credit and Debit. Choose only one.');
            }

            if (errors.length > 0) {
                e.preventDefault(); // Stop submission

                // Remove any existing alerts
                const activeAlerts = document.querySelectorAll('.alert-danger, .js-alert');
                activeAlerts.forEach(function(alert) {
                    alert.remove();
                });

                // Create alert container
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-danger alert-dismissible fade show shadow-sm mb-4 js-alert';
                alertDiv.setAttribute('role', 'alert');

                let errorListHtml = '<strong>Please correct the following errors:</strong><ul class="mb-0 mt-2">';
                errors.forEach(function(error) {
                    errorListHtml += '<li>' + error + '</li>';
                });
                errorListHtml += '</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';

                alertDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>' + errorListHtml;

                // Insert alert before the main form card row
                const mainContent = document.querySelector('.app-content .container-fluid');
                if (mainContent) {
                    mainContent.insertBefore(alertDiv, mainContent.firstChild);
                }

                // Scroll to top smoothly
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
