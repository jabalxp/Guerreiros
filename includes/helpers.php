<?php
/**
 * Guerreiros Offline - Funções Auxiliares
 */

if (!defined('GUERREIROS_APP')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/**
 * Sanitiza uma string para output HTML
 */
function esc($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redireciona para uma URL
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * Verifica se o usuário está logado
 */
function is_logged_in() {
    return isset($_SESSION['usuario_id']);
}

/**
 * Verifica se o usuário é administrador
 */
function is_admin() {
    return isset($_SESSION['usuario_role']) && $_SESSION['usuario_role'] === 'admin';
}

/**
 * Retorna os dados do usuário logado
 */
function get_user_data() {
    if (!is_logged_in()) return null;
    return [
        'id' => $_SESSION['usuario_id'],
        'nome' => $_SESSION['usuario_nome'] ?? '',
        'nome_usuario' => $_SESSION['usuario_username'] ?? '',
        'email' => $_SESSION['usuario_email'] ?? '',
        'role' => $_SESSION['usuario_role'] ?? 'usuario',
        'pontos' => $_SESSION['usuario_pontos'] ?? 0,
        'avatar' => $_SESSION['usuario_avatar'] ?? null,
    ];
}

/**
 * Define uma mensagem flash na sessão
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Recupera e limpa a mensagem flash
 */
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Renderiza a mensagem flash como HTML
 */
function render_flash() {
    $flash = get_flash();
    if (!$flash) return '';
    $type = esc($flash['type']);
    $msg = esc($flash['message']);
    return '<div class="alert alert-' . $type . '" id="flash-message">' . $msg . '<button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>';
}

/**
 * Upload seguro de imagem
 * Retorna o nome final do arquivo ou false em caso de erro
 */
function upload_image($file, $subdir = '') {
    // Verificar se houve erro no upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Erro no upload do arquivo.'];
    }

    // Verificar tamanho
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'error' => 'Arquivo excede o tamanho máximo de 2MB.'];
    }

    // Verificar extensão
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'error' => 'Extensão de arquivo não permitida. Use: jpg, png ou webp.'];
    }

    // Verificar MIME type real
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ALLOWED_MIMES)) {
        return ['success' => false, 'error' => 'Tipo de arquivo inválido.'];
    }

    // Gerar nome aleatório
    $new_name = bin2hex(random_bytes(16)) . '.' . $ext;

    // Definir diretório de destino
    $target_dir = UPLOAD_DIR;
    if ($subdir) {
        $target_dir .= rtrim($subdir, '/') . '/';
    }

    // Criar diretório se não existir
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    $target_path = $target_dir . $new_name;

    // Mover arquivo
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        $relative_path = ($subdir ? $subdir . '/' : '') . $new_name;
        return ['success' => true, 'filename' => $new_name, 'path' => $relative_path];
    }

    return ['success' => false, 'error' => 'Falha ao salvar o arquivo no servidor.'];
}

/**
 * Formata preço para exibição
 */
function format_price($price) {
    return 'R$ ' . number_format($price, 2, ',', '.');
}

/**
 * Gera token CSRF
 */
function generate_csrf() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida token CSRF
 */
function validate_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Renderiza input hidden com token CSRF
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . generate_csrf() . '">';
}

/**
 * Retorna a URL base do site
 */
function base_url($path = '') {
    return SITE_URL . '/' . ltrim($path, '/');
}
