<?php
/**
 * Guerreiros Offline - Página de Login
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Se já está logado, redirecionar
if (is_logged_in()) {
    redirect(base_url());
}

$errors = [];
$old_login = '';

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar CSRF
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de segurança inválido. Tente novamente.';
    } else {
        $login = trim($_POST['login'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $old_login = $login;

        if (empty($login)) {
            $errors[] = 'Informe seu e-mail ou nome de usuário.';
        }
        if (empty($senha)) {
            $errors[] = 'Informe sua senha.';
        }

        if (empty($errors)) {
            // Buscar usuário por email ou nome de usuário
            $stmt = mysqli_prepare($conn, "SELECT id, nome_completo, nome_usuario, email, senha_hash, role, pontos, avatar FROM usuarios WHERE email = ? OR nome_usuario = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "ss", $login, $login);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($user && password_verify($senha, $user['senha_hash'])) {
                // Login bem-sucedido - Definir sessão
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario_nome'] = $user['nome_completo'];
                $_SESSION['usuario_username'] = $user['nome_usuario'];
                $_SESSION['usuario_email'] = $user['email'];
                $_SESSION['usuario_role'] = $user['role'];
                $_SESSION['usuario_pontos'] = $user['pontos'];
                $_SESSION['usuario_avatar'] = $user['avatar'];

                // Regenerar ID de sessão por segurança
                session_regenerate_id(true);

                // Registrar log LGPD
                $log_stmt = mysqli_prepare($conn, "INSERT INTO logs_lgpd (usuario_id, acao, ip_address) VALUES (?, 'login', ?)");
                $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                mysqli_stmt_bind_param($log_stmt, "is", $user['id'], $ip);
                mysqli_stmt_execute($log_stmt);
                mysqli_stmt_close($log_stmt);

                set_flash('success', 'Bem-vindo, ' . $user['nome_completo'] . '!');

                // Redirecionar admin para painel ou usuário para home
                if ($user['role'] === 'admin') {
                    redirect(base_url('admin/index.php'));
                } else {
                    redirect(base_url());
                }
            } else {
                $errors[] = 'Credenciais inválidas. Verifique seu e-mail/usuário e senha.';
            }
        }
    }
}

$page_title = 'Entrar';
$page_description = 'Acesse sua conta na Guerreiros Offline.';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<section class="auth-wrapper">
  <div class="auth-card">
    <h1 class="auth-card__title">Acessar Conta</h1>
    <p class="auth-card__subtitle">Informe suas credenciais para continuar</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger" id="flash-message">
        <?= esc($errors[0]) ?>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
      </div>
    <?php endif; ?>

    <form method="POST" action="" id="login-form" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="login">E-mail ou Nome de Usuário</label>
        <input type="text" name="login" id="login" class="form-control"
               placeholder="seu@email.com ou usuario"
               value="<?= esc($old_login) ?>"
               required autocomplete="username">
      </div>

      <div class="form-group">
        <label for="senha">Senha</label>
        <input type="password" name="senha" id="senha" class="form-control"
               placeholder="Sua senha"
               required autocomplete="current-password">
      </div>

      <button type="submit" class="btn btn-primary btn-lg" id="login-submit">Entrar</button>
    </form>

    <p class="auth-card__footer">
      Não possui conta? <a href="<?= base_url('auth/cadastro.php') ?>">Cadastre-se aqui</a>
    </p>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
