<?php
/**
 * LedgerTrack - Database Configuration & Connection
 *
 * Establishes a secure and reusable PDO instance for database operations.
 */

// Connection settings (using placeholders for local development)
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ledger_track');
define('DB_CHARSET', 'utf8mb4');

// Connection variable
$pdo = null;

try {
    // Construct DSN (Data Source Name)
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    // PDO options for security and usability
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on error
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch associative arrays by default
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Disable emulation to use native prepared statements
    ];
    
    // Create the connection
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

} catch (PDOException $e) {
    // Log the error message internally for debugging
    error_log("LedgerTrack Connection Failure: " . $e->getMessage());

    // Send a 500 status code
    header('HTTP/1.1 500 Internal Server Error');

    // Present a clean, user-friendly error layout without leakage of stack traces or credentials
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Database Configuration Error | " . APP_NAME . "</title>
        <style>
            body { font-family: 'Source Sans 3', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background-color: #f4f6f9; color: #3c8dbc; padding: 50px; text-align: center; }
            .error-card { background: white; border-radius: 8px; border-top: 4px solid #dd4b39; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 550px; margin: 50px auto; padding: 40px 30px; text-align: center; }
            h1 { color: #333333; font-size: 26px; margin-bottom: 20px; font-weight: 600; }
            p { font-size: 16px; color: #666666; line-height: 1.6; margin-bottom: 25px; }
            .badge-code { background-color: #f8d7da; color: #721c24; padding: 4px 8px; border-radius: 4px; font-family: monospace; font-size: 14px; }
            .btn-retry { display: inline-block; background-color: #3c8dbc; color: white; text-decoration: none; padding: 12px 25px; border-radius: 4px; font-weight: 600; transition: background 0.2s; }
            .btn-retry:hover { background-color: #286090; }
        </style>
    </head>
    <body>
        <div class='error-card'>
            <h1>System Configuration Issue</h1>
            <p>LedgerTrack is currently unable to communicate with the database server.</p>
            <p>Please double-check configuration details in <span class='badge-code'>config/db.php</span> and verify that your local database service is active and running.</p>
            <a href='javascript:location.reload();' class='btn-retry'><i class='fas fa-sync'></i> Try Reconnecting</a>
        </div>
    </body>
    </html>";
    exit;
}
