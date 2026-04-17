<?php
/**
 * Guerreiros Offline - Configuração de Conexão com o Banco de Dados
 * Extensão: MySQLi (obrigatório - PDO proibido)
 */

// Impedir acesso direto
if (!defined('GUERREIROS_APP')) {
    http_response_code(403);
    exit('Acesso negado.');
}

// Configurações do banco
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'guerreiros_offline');
define('DB_CHARSET', 'utf8mb4');

// Configurações do site
define('SITE_NAME', 'Guerreiros Offline');
define('SITE_URL', 'http://localhost/parafal');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);
define('ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/webp']);

// Conexão MySQLi
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    error_log('Erro de conexão MySQL: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Erro interno do servidor. Tente novamente mais tarde.');
}

// Definir charset
mysqli_set_charset($conn, DB_CHARSET);

// Configurar timezone
mysqli_query($conn, "SET time_zone = '-03:00'");

// Iniciar sessão se ainda não estiver ativa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
