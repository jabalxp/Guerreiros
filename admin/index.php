<?php
/**
 * Guerreiros Offline - Painel Administrativo (Dashboard)
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!is_admin()) {
    set_flash('danger', 'Acesso restrito a administradores.');
    redirect(base_url());
}

// Estatísticas
$stats = [];

$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE role = 'usuario'");
$stats['usuarios'] = mysqli_fetch_assoc($r)['total'];

$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM reservas WHERE status = 'pendente'");
$stats['reservas_pendentes'] = mysqli_fetch_assoc($r)['total'];

$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM cardapios WHERE ativo = 1");
$stats['cardapios_ativos'] = mysqli_fetch_assoc($r)['total'];

$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE solicitacao_exclusao = 1");
$stats['exclusoes_pendentes'] = mysqli_fetch_assoc($r)['total'];

// Reservas recentes
$reservas_recentes = [];
$rr = mysqli_query($conn, 
    "SELECT r.*, u.nome_completo, u.nome_usuario, s.nome AS sala_nome 
     FROM reservas r 
     JOIN usuarios u ON r.usuario_id = u.id 
     JOIN salas s ON r.sala_id = s.id 
     ORDER BY r.criado_em DESC LIMIT 10"
);
while ($row = mysqli_fetch_assoc($rr)) {
    $reservas_recentes[] = $row;
}

$page_title = 'Painel Administrativo';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

// Determinar página ativa do admin
$admin_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<div class="admin-layout">
  <!-- Sidebar -->
  <aside class="admin-sidebar">
    <a href="<?= base_url('admin/index.php') ?>" class="admin-sidebar__link <?= $admin_page === 'index' ? 'active' : '' ?>">
      📊 Dashboard
    </a>
    <a href="<?= base_url('admin/cardapio/index.php') ?>" class="admin-sidebar__link <?= strpos($_SERVER['PHP_SELF'], 'cardapio') !== false ? 'active' : '' ?>">
      🍔 Cardápios
    </a>
    <a href="<?= base_url('admin/jogos/index.php') ?>" class="admin-sidebar__link <?= strpos($_SERVER['PHP_SELF'], 'jogos') !== false ? 'active' : '' ?>">
      🎲 Catálogo de Jogos
    </a>
    <a href="<?= base_url('admin/reservas/index.php') ?>" class="admin-sidebar__link <?= strpos($_SERVER['PHP_SELF'], 'reservas') !== false ? 'active' : '' ?>">
      📅 Reservas
    </a>
    <a href="<?= base_url('admin/tasks/index.php') ?>" class="admin-sidebar__link <?= strpos($_SERVER['PHP_SELF'], 'tasks') !== false ? 'active' : '' ?>">
      🏆 Tasks / Pontos
    </a>
    <div style="margin: var(--space-xl) 0; border-top: 1px solid rgba(201,168,76,0.08);"></div>
    <a href="<?= base_url() ?>" class="admin-sidebar__link">
      ← Voltar ao Site
    </a>
  </aside>

  <!-- Conteúdo principal -->
  <main class="admin-main">
    <?= render_flash() ?>

    <div class="admin-header">
      <h1 class="admin-header__title">Dashboard</h1>
      <span style="font-family: var(--font-ui); font-size: 0.82rem; color: var(--color-text-muted);">
        <?= date('d/m/Y H:i') ?>
      </span>
    </div>

    <!-- Estatísticas -->
    <div class="admin-stats">
      <div class="admin-stat">
        <div class="admin-stat__value"><?= (int)$stats['usuarios'] ?></div>
        <div class="admin-stat__label">Usuários</div>
      </div>
      <div class="admin-stat">
        <div class="admin-stat__value"><?= (int)$stats['reservas_pendentes'] ?></div>
        <div class="admin-stat__label">Reservas Pendentes</div>
      </div>
      <div class="admin-stat">
        <div class="admin-stat__value"><?= (int)$stats['cardapios_ativos'] ?></div>
        <div class="admin-stat__label">Cardápios Ativos</div>
      </div>
      <div class="admin-stat">
        <div class="admin-stat__value"><?= (int)$stats['exclusoes_pendentes'] ?></div>
        <div class="admin-stat__label">Exclusões LGPD</div>
      </div>
    </div>

    <!-- Reservas recentes -->
    <h3 style="margin-bottom: var(--space-lg);">Reservas Recentes</h3>
    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Usuário</th>
            <th>Sala</th>
            <th>Data</th>
            <th>Horário</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($reservas_recentes)): ?>
            <tr><td colspan="6" style="text-align: center; color: var(--color-text-muted);">Nenhuma reserva encontrada.</td></tr>
          <?php else: ?>
            <?php foreach ($reservas_recentes as $res): ?>
              <?php
                $sc = match($res['status']) {
                    'confirmada' => 'badge-success',
                    'pendente' => 'badge-warning',
                    'fila_espera' => 'badge-info',
                    'cancelada' => 'badge-danger',
                    'expirada' => 'badge-neutral',
                    default => 'badge-neutral'
                };
                $sl = match($res['status']) {
                    'confirmada' => 'Confirmada',
                    'pendente' => 'Pendente',
                    'fila_espera' => 'Fila',
                    'cancelada' => 'Cancelada',
                    'expirada' => 'Expirada',
                    default => $res['status']
                };
              ?>
              <tr>
                <td>
                  <strong><?= esc($res['nome_completo']) ?></strong><br>
                  <small style="color: var(--color-text-muted);">@<?= esc($res['nome_usuario']) ?></small>
                </td>
                <td><?= esc($res['sala_nome']) ?></td>
                <td><?= date('d/m/Y', strtotime($res['data_reserva'])) ?></td>
                <td><?= substr($res['horario_inicio'], 0, 5) ?> – <?= substr($res['horario_fim'], 0, 5) ?></td>
                <td><span class="badge <?= $sc ?>"><?= $sl ?></span></td>
                <td>
                  <?php if ($res['status'] === 'pendente'): ?>
                    <a href="<?= base_url('admin/reservas/acao.php?id=' . $res['id'] . '&acao=confirmar') ?>" 
                       class="btn btn-primary btn-sm">Confirmar</a>
                    <a href="<?= base_url('admin/reservas/acao.php?id=' . $res['id'] . '&acao=cancelar') ?>" 
                       class="btn btn-danger btn-sm">Cancelar</a>
                  <?php else: ?>
                    <span style="color: var(--color-text-muted);">—</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
