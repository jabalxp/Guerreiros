<?php
/**
 * Guerreiros Offline - Página de Cadastro
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Se já está logado, redirecionar
if (is_logged_in()) {
    redirect(base_url());
}

$errors = [];
$old = [
    'nome_completo' => '',
    'nome_usuario'  => '',
    'email'         => '',
    'celular'       => '',
];

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar CSRF
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de segurança inválido. Tente novamente.';
    } else {
        $nome_completo = trim($_POST['nome_completo'] ?? '');
        $nome_usuario  = trim($_POST['nome_usuario'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $celular       = trim($_POST['celular'] ?? '');
        $senha         = $_POST['senha'] ?? '';
        $senha_conf    = $_POST['senha_confirmacao'] ?? '';
        $aceite        = isset($_POST['aceite_termos']);

        $old = compact('nome_completo', 'nome_usuario', 'email', 'celular');

        // Validações
        if (empty($nome_completo) || mb_strlen($nome_completo) < 3) {
            $errors[] = 'Nome completo deve ter no mínimo 3 caracteres.';
        }
        if (empty($nome_usuario) || mb_strlen($nome_usuario) < 3) {
            $errors[] = 'Nome de usuário deve ter no mínimo 3 caracteres.';
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $nome_usuario)) {
            $errors[] = 'Nome de usuário deve conter apenas letras, números e underline.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido.';
        }
        if (mb_strlen($senha) < 6) {
            $errors[] = 'A senha deve ter no mínimo 6 caracteres.';
        }
        if ($senha !== $senha_conf) {
            $errors[] = 'As senhas não coincidem.';
        }
        if (!$aceite) {
            $errors[] = 'É necessário aceitar os termos de uso e política de privacidade.';
        }

        // Verificar duplicatas
        if (empty($errors)) {
            $check_stmt = mysqli_prepare($conn, "SELECT id FROM usuarios WHERE email = ? OR nome_usuario = ? LIMIT 1");
            mysqli_stmt_bind_param($check_stmt, "ss", $email, $nome_usuario);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);

            if (mysqli_fetch_assoc($check_result)) {
                $errors[] = 'E-mail ou nome de usuário já está em uso.';
            }
            mysqli_stmt_close($check_stmt);
        }

        // Criar conta
        if (empty($errors)) {
            $senha_hash = password_hash($senha, PASSWORD_BCRYPT);
            $celular_db = !empty($celular) ? $celular : null;

            $insert_stmt = mysqli_prepare($conn, 
                "INSERT INTO usuarios (nome_completo, nome_usuario, email, celular, senha_hash, aceite_termos, aceite_termos_data) VALUES (?, ?, ?, ?, ?, 1, NOW())"
            );
            mysqli_stmt_bind_param($insert_stmt, "sssss", $nome_completo, $nome_usuario, $email, $celular_db, $senha_hash);

            if (mysqli_stmt_execute($insert_stmt)) {
                $new_id = mysqli_insert_id($conn);
                mysqli_stmt_close($insert_stmt);

                // Registrar log LGPD de cadastro
                $log_stmt = mysqli_prepare($conn, "INSERT INTO logs_lgpd (usuario_id, acao, detalhes, ip_address) VALUES (?, 'cadastro', 'Aceite de termos de uso e política de privacidade.', ?)");
                $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                mysqli_stmt_bind_param($log_stmt, "is", $new_id, $ip);
                mysqli_stmt_execute($log_stmt);
                mysqli_stmt_close($log_stmt);

                set_flash('success', 'Conta criada com sucesso! Faça login para continuar.');
                redirect(base_url('auth/login.php'));
            } else {
                mysqli_stmt_close($insert_stmt);
                $errors[] = 'Erro ao criar conta. Tente novamente.';
            }
        }
    }
}

$page_title = 'Cadastro';
$page_description = 'Crie sua conta na Guerreiros Offline e comece a reservar mesas e acumular pontos.';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<section class="auth-wrapper">
  <div class="auth-card" style="max-width: 520px;">
    <h1 class="auth-card__title">Criar Conta</h1>
    <p class="auth-card__subtitle">Preencha os dados abaixo para se cadastrar</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger" id="flash-message">
        <?= esc($errors[0]) ?>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
      </div>
    <?php endif; ?>

    <form method="POST" action="" id="cadastro-form" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="nome_completo">Nome Completo *</label>
        <input type="text" name="nome_completo" id="nome_completo" class="form-control"
               placeholder="Seu nome completo"
               value="<?= esc($old['nome_completo']) ?>"
               required>
      </div>

      <div class="form-group">
        <label for="nome_usuario">Nome de Usuário *</label>
        <input type="text" name="nome_usuario" id="nome_usuario" class="form-control"
               placeholder="seu_usuario"
               value="<?= esc($old['nome_usuario']) ?>"
               required pattern="[a-zA-Z0-9_]+">
      </div>

      <div class="form-group">
        <label for="email">E-mail *</label>
        <input type="email" name="email" id="email" class="form-control"
               placeholder="seu@email.com"
               value="<?= esc($old['email']) ?>"
               required>
      </div>

      <div class="form-group">
        <label for="celular">Celular <span style="color: var(--color-text-muted);">(opcional)</span></label>
        <input type="tel" name="celular" id="celular" class="form-control"
               placeholder="(00) 00000-0000"
               value="<?= esc($old['celular']) ?>"
               oninput="maskPhone(this)">
      </div>

      <div class="form-group">
        <label for="senha">Senha * <span style="color: var(--color-text-muted); text-transform: none; font-weight: 400;">(mínimo 6 caracteres)</span></label>
        <input type="password" name="senha" id="senha" class="form-control"
               placeholder="Sua senha"
               required minlength="6" autocomplete="new-password">
      </div>

      <div class="form-group">
        <label for="senha_confirmacao">Confirmar Senha *</label>
        <input type="password" name="senha_confirmacao" id="senha_confirmacao" class="form-control"
               placeholder="Repita sua senha"
               required autocomplete="new-password">
      </div>

      <div class="form-group" style="display: flex; align-items: flex-start; gap: 0.5rem;">
        <input type="checkbox" name="aceite_termos" id="aceite_termos" required
               style="margin-top: 4px; accent-color: var(--color-gold); width: 16px; height: 16px;">
        <label for="aceite_termos" style="text-transform: none; letter-spacing: 0; font-weight: 400; font-size: 0.82rem; cursor: pointer;">
          Li e concordo com os <a href="<?= base_url('termos.php') ?>" target="_blank">Termos de Uso</a> e a
          <a href="<?= base_url('privacidade.php') ?>" target="_blank">Política de Privacidade</a>.
        </label>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" id="cadastro-submit">Criar Conta</button>
    </form>

    <p class="auth-card__footer">
      Já possui conta? <a href="<?= base_url('auth/login.php') ?>">Faça login aqui</a>
    </p>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
