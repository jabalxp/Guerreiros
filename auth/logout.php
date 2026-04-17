<?php
/**
 * Guerreiros Offline - Logout
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_logged_in()) {
    // Registrar log LGPD
    $log_stmt = mysqli_prepare($conn, "INSERT INTO logs_lgpd (usuario_id, acao, ip_address) VALUES (?, 'logout', ?)");
    $uid = $_SESSION['usuario_id'];
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    mysqli_stmt_bind_param($log_stmt, "is", $uid, $ip);
    mysqli_stmt_execute($log_stmt);
    mysqli_stmt_close($log_stmt);
}

// Destruir sessão
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Redirecionar para a home
header("Location: " . 'http://localhost/parafal/');
exit;
