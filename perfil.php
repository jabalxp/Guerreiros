<?php
/**
 * Guerreiros Offline - Perfil do Usuário
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

if (!is_logged_in()) {
    set_flash('warning', 'Faça login para acessar seu perfil.');
    redirect(base_url('auth/login.php'));
}

$user = get_user_data();
$errors = [];

// Buscar dados completos do usuário
$stmt = mysqli_prepare($conn, "SELECT * FROM usuarios WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user['id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$usuario_completo = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Buscar tasks do usuário
$tasks_stmt = mysqli_prepare($conn, 
    "SELECT ut.*, t.titulo, t.descricao AS task_desc, t.pontos AS task_pontos, t.tipo 
     FROM user_tasks ut 
     JOIN tasks t ON ut.task_id = t.id 
     WHERE ut.usuario_id = ? 
     ORDER BY ut.criado_em DESC 
     LIMIT 20"
);
mysqli_stmt_bind_param($tasks_stmt, "i", $user['id']);
mysqli_stmt_execute($tasks_stmt);
$tasks_result = mysqli_stmt_get_result($tasks_stmt);
$user_tasks = [];
while ($row = mysqli_fetch_assoc($tasks_result)) {
    $user_tasks[] = $row;
}
mysqli_stmt_close($tasks_stmt);

// Buscar tasks disponíveis
$avail_tasks = [];
$avail_result = mysqli_query($conn, "SELECT * FROM tasks WHERE ativa = 1 ORDER BY tipo, titulo");
while ($row = mysqli_fetch_assoc($avail_result)) {
    $avail_tasks[] = $row;
}

// Processar solicitação de exclusão de conta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'solicitar_exclusao' && validate_csrf($_POST['csrf_token'] ?? '')) {
        $excl_stmt = mysqli_prepare($conn, 
            "UPDATE usuarios SET solicitacao_exclusao = 1, solicitacao_exclusao_data = NOW() WHERE id = ?"
        );
        mysqli_stmt_bind_param($excl_stmt, "i", $user['id']);
        mysqli_stmt_execute($excl_stmt);
        mysqli_stmt_close($excl_stmt);

        // Log LGPD
        $log_stmt = mysqli_prepare($conn, "INSERT INTO logs_lgpd (usuario_id, acao, detalhes, ip_address) VALUES (?, 'solicitacao_exclusao', 'Usuário solicitou exclusão de conta e dados.', ?)");
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        mysqli_stmt_bind_param($log_stmt, "is", $user['id'], $ip);
        mysqli_stmt_execute($log_stmt);
        mysqli_stmt_close($log_stmt);

        set_flash('info', 'Sua solicitação de exclusão de conta foi registrada. Será processada em até 30 dias úteis.');
        redirect(base_url('perfil.php'));
    }

    if ($_POST['action'] === 'atualizar_perfil' && validate_csrf($_POST['csrf_token'] ?? '')) {
        $novo_nome = trim($_POST['nome_completo'] ?? '');
        $novo_celular = trim($_POST['celular'] ?? '');

        if (mb_strlen($novo_nome) < 3) {
            $errors[] = 'Nome deve ter no mínimo 3 caracteres.';
        }

        // Processar upload de avatar
        $avatar_path = $usuario_completo['avatar']; // Mantém o atual por padrão
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $upload = upload_image($_FILES['avatar'], 'avatars');
            if ($upload['success']) {
                $avatar_path = $upload['path'];
                // Opcional: deletar arquivo antigo se desejar economizar espaço
            } else {
                $errors[] = $upload['error'];
            }
        }

        if (empty($errors)) {
            $upd_stmt = mysqli_prepare($conn, "UPDATE usuarios SET nome_completo = ?, celular = ?, avatar = ? WHERE id = ?");
            $cel_db = !empty($novo_celular) ? $novo_celular : null;
            mysqli_stmt_bind_param($upd_stmt, "sssi", $novo_nome, $cel_db, $avatar_path, $user['id']);
            mysqli_stmt_execute($upd_stmt);
            mysqli_stmt_close($upd_stmt);

            $_SESSION['usuario_nome'] = $novo_nome;
            $_SESSION['usuario_avatar'] = $avatar_path;
            
            set_flash('success', 'Perfil atualizado com sucesso.');
            redirect(base_url('perfil.php'));
        }
    }
}

$page_title = 'Meu Perfil';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="section" style="margin-top: var(--navbar-height); min-height: 80vh;">
  <div class="container">
    <?= render_flash() ?>

    <div class="section__header reveal">
      <h1 class="section__title">Meu Perfil</h1>
    </div>

    <div style="display: grid; grid-template-columns: 340px 1fr; gap: var(--space-2xl); align-items: start;">

      <!-- Card do perfil -->
      <div class="reveal">
        <div class="profile-card">
          <div class="profile-card__avatar" style="width: 120px; height: 120px; margin: 0 auto 1.5rem; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 3px solid var(--color-gold); border-radius: 50%;">
            <?php if (!empty($usuario_completo['avatar'])): ?>
              <img src="<?= base_url('uploads/' . esc($usuario_completo['avatar'])) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
            <?php else: ?>
              <span style="font-size: 2.5rem; color: var(--color-gold);">
                <?= mb_strtoupper(mb_substr($usuario_completo['nome_completo'], 0, 1)) ?>
              </span>
            <?php endif; ?>
          </div>
          <h2 class="profile-card__name"><?= esc($usuario_completo['nome_completo']) ?></h2>
          <p class="profile-card__username">@<?= esc($usuario_completo['nome_usuario']) ?></p>
          <div class="profile-card__points"><?= (int)$usuario_completo['pontos'] ?></div>
          <p class="profile-card__points-label">Pontos Acumulados</p>
          <p style="font-family: var(--font-ui); font-size: 0.75rem; color: var(--color-text-muted); margin-top: var(--space-md);">
            Membro desde <?= date('d/m/Y', strtotime($usuario_completo['criado_em'])) ?>
          </p>
        </div>
      </div>

      <!-- Conteúdo -->
      <div>
        <!-- Editar perfil -->
        <div class="reveal reveal-delay-1" style="margin-bottom: var(--space-2xl);">
          <div class="reserva-form-wrapper" style="max-width: 100%;">
            <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Editar Dados</h3>

            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger">
                <?= esc($errors[0]) ?>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
              </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="atualizar_perfil">

              <div class="form-group">
                <label for="avatar">Foto de Perfil</label>
                <input type="file" name="avatar" id="avatar" class="form-control" accept="image/*">
                <small style="color: var(--color-text-muted); display: block; margin-top: 5px;">Formatos aceitos: JPG, PNG, WebP (Máx 2MB)</small>
              </div>

              <div class="form-group">
                <label for="nome_completo">Nome Completo</label>
                <input type="text" name="nome_completo" id="nome_completo" class="form-control" 
                       value="<?= esc($usuario_completo['nome_completo']) ?>" required>
              </div>

              <div class="form-group">
                <label for="email_display">E-mail</label>
                <input type="email" id="email_display" class="form-control" 
                       value="<?= esc($usuario_completo['email']) ?>" disabled 
                       style="opacity: 0.6; cursor: not-allowed;">
              </div>

              <div class="form-group">
                <label for="celular">Celular</label>
                <input type="tel" name="celular" id="celular" class="form-control" 
                       value="<?= esc($usuario_completo['celular'] ?? '') ?>" 
                       placeholder="(00) 00000-0000" oninput="maskPhone(this)">
              </div>

              <button type="submit" class="btn btn-primary" style="width: 100%;">Salvar Alterações</button>
            </form>
          </div>
        </div>

        <!-- Tasks -->
        <div class="reveal reveal-delay-2" style="margin-bottom: var(--space-2xl);">
          <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Tarefas Disponíveis</h3>
          
          <?php if (empty($avail_tasks)): ?>
            <p style="color: var(--color-text-muted);">Nenhuma tarefa disponível no momento.</p>
          <?php else: ?>
            <div style="display: grid; gap: var(--space-md);">
              <?php foreach ($avail_tasks as $task): ?>
                <?php
                  $tipo_badge = match($task['tipo']) {
                      'diaria' => 'badge-info',
                      'semanal' => 'badge-warning',
                      'especial' => 'badge-success',
                      default => 'badge-neutral'
                  };
                  $tipo_label = match($task['tipo']) {
                      'diaria' => 'Diária',
                      'semanal' => 'Semanal',
                      'especial' => 'Especial',
                      default => $task['tipo']
                  };
                ?>
                <div class="card" style="padding: var(--space-md) var(--space-lg);">
                  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                      <strong style="color: var(--color-parchment); font-family: var(--font-ui); font-size: 0.9rem;">
                        <?= esc($task['titulo']) ?>
                      </strong>
                      <br>
                      <span style="font-family: var(--font-ui); font-size: 0.82rem; color: var(--color-text-muted);">
                        <?= esc($task['descricao']) ?>
                      </span>
                    </div>
                    <div style="text-align: right;">
                      <span class="badge <?= $tipo_badge ?>"><?= $tipo_label ?></span>
                      <br>
                      <span style="font-family: var(--font-display); font-size: 1rem; color: var(--color-gold-bright); margin-top: 0.25rem; display: inline-block;">
                        +<?= (int)$task['pontos'] ?> pts
                      </span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Histórico de pontos -->
        <?php if (!empty($user_tasks)): ?>
          <div class="reveal reveal-delay-3">
            <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Histórico de Pontuação</h3>
            <div class="table-wrapper">
              <table class="table">
                <thead>
                  <tr>
                    <th>Tarefa</th>
                    <th>Tipo</th>
                    <th>Pontos</th>
                    <th>Data</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($user_tasks as $ut): ?>
                    <tr>
                      <td><?= esc($ut['titulo']) ?></td>
                      <td><span class="badge badge-info"><?= esc(ucfirst($ut['tipo'])) ?></span></td>
                      <td style="color: var(--color-gold);">+<?= (int)$ut['pontos_atribuidos'] ?></td>
                      <td><?= $ut['data_conclusao'] ? date('d/m/Y', strtotime($ut['data_conclusao'])) : '—' ?></td>
                      <td>
                        <span class="badge <?= $ut['concluida'] ? 'badge-success' : 'badge-warning' ?>">
                          <?= $ut['concluida'] ? 'Concluída' : 'Pendente' ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endif; ?>

        <!-- LGPD: Exclusão de conta -->
        <div class="reveal" style="margin-top: var(--space-2xl); padding: var(--space-lg); border: 1px solid rgba(178,34,34,0.2); border-radius: var(--radius-md); background: rgba(178,34,34,0.05);">
          <h4 style="color: var(--color-danger); margin-bottom: var(--space-sm); font-size: 0.95rem;">Exclusão de Conta</h4>
          <p style="font-family: var(--font-ui); font-size: 0.82rem; color: var(--color-text-muted); margin-bottom: var(--space-md);">
            Em conformidade com a LGPD, você pode solicitar a exclusão da sua conta e de todos os dados pessoais associados. Esta ação é irreversível e será processada em até 30 dias úteis.
          </p>
          <?php if ($usuario_completo['solicitacao_exclusao']): ?>
            <p style="font-family: var(--font-ui); font-size: 0.82rem; color: var(--color-warning);">
              ⏳ Solicitação de exclusão já registrada em <?= date('d/m/Y', strtotime($usuario_completo['solicitacao_exclusao_data'])) ?>.
            </p>
          <?php else: ?>
            <form method="POST" onsubmit="return confirm('Tem certeza que deseja solicitar a exclusão da sua conta? Esta ação é irreversível.');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="solicitar_exclusao">
              <button type="submit" class="btn btn-danger btn-sm">Solicitar Exclusão de Conta</button>
            </form>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
