<?php
/**
 * LedgerTrack - Login Interface
 *
 * Renders the credentials form and displays authentication error notifications.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/auth.php';

// If already logged in, redirect straight to index.php (which routes to dashboard)
redirectIfLoggedIn();

// Grab and translate error codes
$errorMessage = '';
$messageType = 'danger'; // Default error alert type

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'missing':
            $errorMessage = 'Please enter both your Login ID and Password.';
            break;
        case 'invalid':
            $errorMessage = 'Invalid credentials. Please check your username and password.';
            break;
        case 'disabled':
            $errorMessage = 'This user account is deactivated or deleted.';
            break;
        case 'unauthorized':
            $errorMessage = 'Access denied. Please log in with an authorized account.';
            break;
        default:
            $errorMessage = 'An unexpected authentication error occurred.';
    }
}

if (isset($_GET['status']) && $_GET['status'] === 'logged_out') {
    $errorMessage = 'You have logged out successfully.';
    $messageType = 'success';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    
    <title>Login | <?php echo APP_NAME; ?></title>

    <!-- Favicon Icon -->
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>assets/images/favicon.png">

    <!-- Google Font: Source Sans 3 -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+3:300,400,400i,700&display=fallback">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    <!-- Theme style (AdminLTE v4) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta2/dist/css/adminlte.min.css">
    <!-- Custom stylesheet for overrides -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/custom.css">

    <style>
        body.login-page {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-box {
            width: 400px;
        }
        .card {
            border: 0;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.3), 0 8px 10px -6px rgba(0,0,0,0.3) !important;
        }
        .login-card-body {
            border-radius: 12px;
            padding: 2.5rem 2rem;
        }
        .login-logo a {
            color: #ffffff;
            font-weight: 800;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .btn-primary {
            background-color: #3b82f6;
            border-color: #3b82f6;
            font-weight: 600;
            padding: 0.6rem;
            transition: all 0.2s ease-in-out;
        }
        .btn-primary:hover {
            background-color: #2563eb;
            border-color: #2563eb;
            transform: translateY(-1px);
        }
        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25);
        }
        .input-group-text {
            background-color: #f8fafc;
            border-left: 0;
            color: #64748b;
        }
    </style>
</head>
<body class="login-page">
<div class="login-box">
    <div class="login-logo text-center mb-4">
        <a href="#" class="text-decoration-none fs-2">
            <i class="fas fa-file-invoice-dollar me-2 text-primary"></i><?php echo APP_NAME; ?>
        </a>
        <div class="text-muted fs-6 mt-1" style="color: #94a3b8 !important;">Financial Entries & Audit Management</div>
    </div>
    
    <!-- /.login-logo -->
    <div class="card bg-white">
        <div class="card-body login-card-body">
            <p class="login-box-msg text-secondary text-center mb-4">Sign in to start your session</p>

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> me-2"></i>
                    <?php echo htmlspecialchars($errorMessage); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="login_process.php" method="post" autocomplete="off">
                <!-- Login ID Input -->
                <div class="mb-3">
                    <label for="login_id" class="form-label text-dark small font-weight-bold">Login ID</label>
                    <div class="input-group">
                        <input type="text" name="login_id" id="login_id" class="form-control" placeholder="Enter Login ID" required autofocus autocomplete="username">
                        <span class="input-group-text">
                            <i class="fas fa-user"></i>
                        </span>
                    </div>
                </div>

                <!-- Password Input -->
                <div class="mb-4">
                    <label for="password" class="form-label text-dark small font-weight-bold">Password</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter Password" required autocomplete="current-password">
                        <span class="input-group-text">
                            <i class="fas fa-lock"></i>
                        </span>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-sign-in-alt me-2"></i>Sign In
                    </button>
                </div>
            </form>
        </div>
        <!-- /.login-card-body -->
    </div>
</div>
<!-- /.login-box -->

<!-- Bootstrap 5 Bundle (includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
