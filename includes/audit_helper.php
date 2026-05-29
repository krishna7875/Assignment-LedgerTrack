<?php
/**
 * LedgerTrack - Centralized Audit Logging Helper
 *
 * Provides functions to automatically determine changes in database rows
 * and write logs detailing column adjustments on a field-by-field basis.
 */

require_once __DIR__ . '/../config/constants.php';

// Guarantee that database connection exists
if (!isset($pdo) || $pdo === null) {
    require_once __DIR__ . '/../config/db.php';
}

/**
 * Inserts a single column-level audit row into the database.
 *
 * @param string      $tableName The database table where changes occurred.
 * @param int         $recordId  The unique primary key ID of the row being audited.
 * @param string      $fieldName The name of the database column being audited.
 * @param string|null $oldValue  The old value of the field (null on insertion).
 * @param string|null $newValue  The new value of the field (null on deletion).
 * @param int|null    $changedBy The user ID of the person making the change.
 * @return bool True on success, false on failure.
 */
function createAuditLog(
    string $tableName, 
    int $recordId, 
    string $fieldName, 
    ?string $oldValue, 
    ?string $newValue, 
    ?int $changedBy
): bool {
    global $pdo;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (table_name, record_id, field_name, old_value, new_value, changed_by)
            VALUES (:table_name, :record_id, :field_name, :old_value, :new_value, :changed_by)
        ");
        
        return $stmt->execute([
            'table_name' => $tableName,
            'record_id'  => $recordId,
            'field_name' => $fieldName,
            'old_value'  => $oldValue,
            'new_value'  => $newValue,
            'changed_by' => $changedBy
        ]);
    } catch (PDOException $e) {
        error_log("LedgerTrack Audit Logging Failure: " . $e->getMessage());
        return false;
    }
}

/**
 * Compares two associative arrays representing database records and automatically
 * logs any differences to the audit log trail.
 *
 * @param string   $tableName The database table where changes occurred.
 * @param int      $recordId  The unique primary key ID of the row being audited.
 * @param array    $oldData   The initial state of the row.
 * @param array    $newData   The updated state of the row.
 * @param int|null $changedBy The user ID of the person making the change.
 * @return void
 */
function auditChanges(
    string $tableName, 
    int $recordId, 
    array $oldData, 
    array $newData, 
    ?int $changedBy
): void {
    // List of structural/audit fields to ignore during comparison
    $ignoredKeys = ['id', 'created_at', 'updated_at', 'deleted_at'];

    // Retrieve unique list of keys from both old and new states
    $keys = array_unique(array_merge(array_keys($oldData), array_keys($newData)));

    foreach ($keys as $key) {
        // Skip ignored structural keys
        if (in_array($key, $ignoredKeys, true)) {
            continue;
        }

        $oldValue = array_key_exists($key, $oldData) ? $oldData[$key] : null;
        $newValue = array_key_exists($key, $newData) ? $newData[$key] : null;

        // Normalize values to avoid issues with type mismatches or null-states
        $normalizedOld = ($oldValue === null) ? '' : trim((string)$oldValue);
        $normalizedNew = ($newValue === null) ? '' : trim((string)$newValue);

        // If the normalized values differ, record an audit entry
        if ($normalizedOld !== $normalizedNew) {
            // Securely mask sensitive data like password hashes to prevent data exposure
            if ($key === 'password_hash') {
                $logOld = '[password hash changed]';
                $logNew = '[password hash changed]';
            } else {
                $logOld = ($oldValue === null) ? null : (string)$oldValue;
                $logNew = ($newValue === null) ? null : (string)$newValue;
            }

            createAuditLog($tableName, $recordId, $key, $logOld, $logNew, $changedBy);
        }
    }
}
