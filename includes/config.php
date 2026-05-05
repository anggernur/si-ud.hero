<?php
// Configuration for database connection
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'si_udhero');
define('APP_URL', '/si-udhero');

/**
 * Connect to MySQL database
 * @return mysqli connection
 */
function get_db_connection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}

/**
 * Start session securely
 */
function start_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Check if the user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if the user is an admin
 */
function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Redirect with a message
 */
function redirect($url, $msg = '', $type = 'success') {
    if ($msg) {
        $_SESSION['flash_msg'] = $msg;
        $_SESSION['flash_type'] = $type;
    }
    header("Location: " . $url);
    exit();
}

/**
 * Show flash message if exists
 */
function show_flash_message() {
    if (isset($_SESSION['flash_msg'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        echo "<div class='alert alert-{$type}'>" . $_SESSION['flash_msg'] . "</div>";
        unset($_SESSION['flash_msg']);
        unset($_SESSION['flash_type']);
    }
}

/**
 * Begin DB helpers: prepared statements and transaction helpers
 */

// Helper to get references for call_user_func_array bind_param
function _ref_values(array &$arr) {
    $refs = [];
    foreach ($arr as $key => $value) {
        $refs[$key] = &$arr[$key];
    }
    return $refs;
}

/**
 * Prepare, bind and execute a statement.
 * $params is an array of values. Types are inferred automatically.
 * Returns the mysqli_stmt on success (even for SELECT), or false on prepare failure.
 */
function db_prepare_and_execute(mysqli $conn, string $sql, array $params = []) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }

    if (!empty($params)) {
        $types = '';
        foreach ($params as $p) {
            if (is_int($p)) {
                $types .= 'i';
            } elseif (is_float($p) || is_double($p)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }

        $bind_params = array_merge([$types], $params);
        call_user_func_array([$stmt, 'bind_param'], _ref_values($bind_params));
    }

    $stmt->execute();
    return $stmt;
}

function db_begin_transaction(mysqli $conn) {
    return $conn->begin_transaction();
}

function db_commit(mysqli $conn) {
    return $conn->commit();
}

function db_rollback(mysqli $conn) {
    return $conn->rollback();
}

function db_last_error(mysqli $conn) {
    return $conn->error;
}
?>
