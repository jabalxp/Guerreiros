<?php
/**
 * Guerreiros Offline - Admin: Gestão de Tasks e Pontos
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!is_admin()) { redirect(base_url()); }

$errors = [];
$admin = get_user_data();

// Processar criação de task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token inválido.';
    } else {
        // Criar nova task
        if ($_POST['action'] === 'criar_task') {
            $titulo = trim($_POST['titulo'] ?? '');
            $descricao = trim($_POST['descricao'] ?? '');
            $pontos = max(0, (int)($_POST['pontos'] ?? 0));
            $tipo = $_POST['tipo'] ?? 'diaria';

            if (empty($titulo)) { $errors[] = 'Título obrigatório.'; }
            if ($pontos <= 0) { $errors[] = 'Pontos devem ser maiores que zero.'; }

            if (empty($errors)) {
                $s = mysqli_prepare($conn, "INSERT INTO tasks (titulo, descricao, pontos, tipo) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($s, "ssis", $titulo, $descricao, $pontos, $tipo);
                mysqli_stmt_execute($s);
                mysqli_stmt_close($s);
                set_flash('success', 'Task criada com sucesso!');
                redirect(base_url('admin/tasks/index.php'));
            }
        }

        // Atribuir pontos a um usuário
        if ($_POST['action'] === 'atribuir_pontos') {
            $usuario_id = (int)($_POST['usuario_id'] ?? 0);
            $task_id = (int)($_POST['task_id'] ?? 0);

            if ($usuario_id <= 0 || $task_id <= 0) { $errors[] = 'Selecione usuário e task.'; }

            if (empty($errors)) {
                // Buscar pontos da task
                $ts = mysqli_prepare($conn, "SELECT pontos FROM tasks WHERE id = ?");
                mysqli_stmt_bind_param($ts, "i", $task_id);
                mysqli_stmt_execute($ts);
                $task_data = mysqli_fetch_assoc(mysqli_stmt_get_result($ts));
                mysqli_stmt_close($ts);

                if ($task_data) {
                    $pts = (int)$task_data['pontos'];

                    // Registrar conclusão
                    $ut = mysqli_prepare($conn, "INSERT INTO user_tasks (usuario_id, task_id, concluida, pontos_atribuidos, atribuido_por, data_conclusao) VALUES (?, ?, 1, ?, ?, NOW())");
                    mysqli_stmt_bind_param($ut, "iiii", $usuario_id, $task_id, $pts, $admin['id']);
                    mysqli_stmt_execute($ut);
                    mysqli_stmt_close($ut);

                    // Atualizar pontos do usuário
                    $up = mysqli_prepare($conn, "UPDATE usuarios SET pontos = pontos + ? WHERE id = ?");
                    mysqli_stmt_bind_param($up, "ii", $pts, $usuario_id);
                    mysqli_stmt_execute($up);
                    mysqli_stmt_close($up);

                    set_flash('success', "Pontos (+{$pts}) atribuídos com sucesso!");
                    redirect(base_url('admin/tasks/index.php'));
                } else {
                    $errors[] = 'Task não encontrada.';
                }
            }
        }
    }
}

// Excluir task
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $d = mysqli_prepare($conn, "DELETE FROM tasks WHERE id = ?");
    $did = (int)$_GET['delete'];
    mysqli_stmt_bind_param($d, "i", $did);
    mysqli_stmt_execute($d);
    mysqli_stmt_close($d);
    set_flash('success', 'Task excluída.');
    redirect(base_url('admin/tasks/index.php'));
}

// Buscar tasks
$tasks = [];
$tr = mysqli_query($conn, "SELECT * FROM tasks ORDER BY tipo, titulo");
while ($row = mysqli_fetch_assoc($tr)) { $tasks[] = $row; }

// Buscar usuários (para atribuição)
$usuarios = [];
$ur = mysqli_query($conn, "SELECT id, nome_completo, nome_usuario, pontos FROM usuarios WHERE role = 'usuario' ORDER BY nome_completo");
while ($row = mysqli_fetch_assoc($ur)) { $usuarios[] = $row; }

// Histórico recente de atribuições
$historico = [];
$hr = mysqli_query($conn, 
    "SELECT ut.*, u.nome_completo AS usuario_nome, t.titulo AS task_titulo, a.nome_completo AS admin_nome 
     FROM user_tasks ut 
     JOIN usuarios u ON ut.usuario_id = u.id 
     JOIN tasks t ON ut.task_id = t.id 
     LEFT JOIN usuarios a ON ut.atribuido_por = a.id 
     ORDER BY ut.criado_em DESC LIMIT 20"
);
while ($row = mysqli_fetch_assoc($hr)) { $historico[] = $row; }

$page_title = 'Admin - Tasks e Pontos';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <a href="<?= base_url('admin/index.php') ?>" class="admin-sidebar__link">📊 Dashboard</a>
    <a href="<?= base_url('admin/cardapio/index.php') ?>" class="admin-sidebar__link">🍔 Cardápios</a>
    <a href="<?= base_url('admin/jogos/index.php') ?>" class="admin-sidebar__link">🎲 Catálogo de Jogos</a>
    <a href="<?= base_url('admin/reservas/index.php') ?>" class="admin-sidebar__link">📅 Reservas</a>
    <a href="<?= base_url('admin/tasks/index.php') ?>" class="admin-sidebar__link active">🏆 Tasks / Pontos</a>
    <div style="margin: var(--space-xl) 0; border-top: 1px solid rgba(201,168,76,0.08);"></div>
    <a href="<?= base_url() ?>" class="admin-sidebar__link">← Voltar ao Site</a>
  </aside>

  <main class="admin-main">
    <?= render_flash() ?>
    <div class="admin-header">
      <h1 class="admin-header__title">Tasks e Pontuação</h1>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger"><?= esc($errors[0]) ?><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-xl); margin-bottom: var(--space-2xl);">
      <!-- Criar Task -->
      <div style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl);">
        <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Nova Task</h3>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="criar_task">
          <div class="form-group">
            <label>Título *</label>
            <input type="text" name="titulo" class="form-control" placeholder="Ex: Jogar 3 partidas diferentes" required>
          </div>
          <div class="form-group">
            <label>Descrição</label>
            <textarea name="descricao" class="form-control" rows="2" placeholder="Descrição da tarefa"></textarea>
          </div>
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-md);">
            <div class="form-group">
              <label>Pontos *</label>
              <input type="number" name="pontos" class="form-control" value="10" min="1" required>
            </div>
            <div class="form-group">
              <label>Tipo</label>
              <select name="tipo" class="form-control">
                <option value="diaria">Diária</option>
                <option value="semanal">Semanal</option>
                <option value="especial">Especial</option>
              </select>
            </div>
          </div>
          <button type="submit" class="btn btn-primary" style="width: 100%;">Criar Task</button>
        </form>
      </div>

      <!-- Atribuir Pontos -->
      <div style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl);">
        <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Atribuir Pontos</h3>
        <p style="font-size: 0.82rem; color: var(--color-text-muted); font-family: var(--font-ui); margin-bottom: var(--space-md);">
          Crédito manual de pontos após verificação presencial.
        </p>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="atribuir_pontos">
          <div class="form-group">
            <label>Usuário *</label>
            <select name="usuario_id" class="form-control" required>
              <option value="">Selecione o usuário</option>
              <?php foreach ($usuarios as $u): ?>
                <option value="<?= $u['id'] ?>">
                  <?= esc($u['nome_completo']) ?> (@<?= esc($u['nome_usuario']) ?>) — <?= (int)$u['pontos'] ?> pts
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Task Concluída *</label>
            <select name="task_id" class="form-control" required>
              <option value="">Selecione a task</option>
              <?php foreach ($tasks as $t): ?>
                <option value="<?= $t['id'] ?>">
                  <?= esc($t['titulo']) ?> (+<?= (int)$t['pontos'] ?> pts) [<?= ucfirst($t['tipo']) ?>]
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary" style="width: 100%;">Atribuir Pontos</button>
        </form>
      </div>
    </div>

    <!-- Tasks Cadastradas -->
    <h3 style="margin-bottom: var(--space-lg);">Tasks Cadastradas</h3>
    <div class="table-wrapper" style="margin-bottom: var(--space-2xl);">
      <table class="table">
        <thead>
          <tr><th>Título</th><th>Descrição</th><th>Pontos</th><th>Tipo</th><th>Status</th><th>Ações</th></tr>
        </thead>
        <tbody>
          <?php if (empty($tasks)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--color-text-muted);">Nenhuma task cadastrada.</td></tr>
          <?php else: foreach ($tasks as $t):
              $tipo_badge = match($t['tipo']) { 'diaria'=>'badge-info','semanal'=>'badge-warning','especial'=>'badge-success',default=>'badge-neutral' };
          ?>
            <tr>
              <td><strong style="color:var(--color-parchment);"><?= esc($t['titulo']) ?></strong></td>
              <td style="max-width:200px;"><?= esc(mb_substr($t['descricao'], 0, 60)) ?></td>
              <td style="color:var(--color-gold);font-weight:700;">+<?= (int)$t['pontos'] ?></td>
              <td><span class="badge <?= $tipo_badge ?>"><?= ucfirst($t['tipo']) ?></span></td>
              <td><span class="badge <?= $t['ativa'] ? 'badge-success' : 'badge-neutral' ?>"><?= $t['ativa'] ? 'Ativa' : 'Inativa' ?></span></td>
              <td><a href="?delete=<?= $t['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Excluir esta task?')">Excluir</a></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Histórico de atribuições -->
    <h3 style="margin-bottom: var(--space-lg);">Histórico de Pontuação</h3>
    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr><th>Usuário</th><th>Task</th><th>Pontos</th><th>Atribuído por</th><th>Data</th></tr>
        </thead>
        <tbody>
          <?php if (empty($historico)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--color-text-muted);">Nenhuma atribuição registrada.</td></tr>
          <?php else: foreach ($historico as $h): ?>
            <tr>
              <td><?= esc($h['usuario_nome']) ?></td>
              <td><?= esc($h['task_titulo']) ?></td>
              <td style="color:var(--color-gold);">+<?= (int)$h['pontos_atribuidos'] ?></td>
              <td><?= esc($h['admin_nome'] ?? 'Sistema') ?></td>
              <td><?= date('d/m/Y H:i', strtotime($h['criado_em'])) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
