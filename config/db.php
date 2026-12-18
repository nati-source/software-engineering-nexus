<?php
/**
 * Database Connection Configuration
 *
 * Edit ONLY the 4 database credential variables below when moving between
 * local XAMPP and InfinityFree hosting.
 */

declare(strict_types=1);

/**
 * Returns a shared PDO MySQL connection configured with prepared statements.
 */
function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // ------------------------------------------------------------------
    // Database Credentials (4 lines to change for InfinityFree deployment)
    // ------------------------------------------------------------------
    $db_host = '127.0.0.1:3307';     // InfinityFree example: 'sql305.infinityfree.com'
    $db_name = 'se_dept_hub';   // InfinityFree example: 'if0_12345678_sedepthub'
    $db_user = 'root';          // InfinityFree example: 'if0_12345678'
    $db_pass = '12345natiman@cr7';              // InfinityFree example: 'your_vpanel_password'
    // ------------------------------------------------------------------

    // Optional gitignored override (e.g., local XAMPP port 3307 or production secrets)
    if (is_file(__DIR__ . '/db.local.php')) {
        require __DIR__ . '/db.local.php';
    }

    $db_charset = 'utf8mb4';
    if (str_contains($db_host, ':')) {
        [$host_only, $port_only] = explode(':', $db_host, 2);
        $dsn = "mysql:host={$host_only};port={$port_only};dbname={$db_name};charset={$db_charset}";
    } else {
        $dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 5,
    ];

    try {
        $pdo = new PDO($dsn, $db_user, $db_pass, $options);
    } catch (PDOException $e) {
        error_log('SE Dept Hub DB connection error: ' . $e->getMessage());
        http_response_code(500);
        exit('Database connection failed. Please verify config/db.php and ensure MySQL is running.');
    }

    return $pdo;
}
