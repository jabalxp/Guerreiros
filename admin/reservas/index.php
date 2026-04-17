<?php
/**
 * Guerreiros Offline - Admin: Gestão de Reservas
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!is_admin()) { redirect(base_url()); }

// Expirar reservas pendentes vencidas
$exp = mysqli_prepare($conn, "UPDATE reservas SET status = 'expirada' WHERE status = 'pendente' AND prazo_confirmacao IS NOT NULL AND prazo_confirmacao < NOW()");
mysqli_stmt_execute($exp);
mysqli_stmt_close($exp);

// Filtro de status
$filtro = $_GET['status'] ?? 'todas';
$where = '';
if ($filtro !== 'todas') {
    $where = "WHERE r.status = '" . mysqli_real_escape_string($conn, $filtro) . "'";
}

$reservas = [];
$result = mysqli_query($conn, 
    "SELECT r.*, u.nome_completo, u.nome_usuario, u.email, s.nome AS sala_nome 
     FROM reservas r 
     JOIN usuarios u ON r.usuario_id = u.id 
     JOIN salas s ON r.sala_id = s.id 
     $where 
     ORDER BY r.data_reserva DESC, r.horario_inicio ASC 
     LIMIT 50"
);
while ($row = mysqli_fetch_assoc($result)) { $reservas[] = $row; }

$page_title = 'Admin - Reservas';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <a href="<?= base_url('admin/index.php') ?>" class="admin-sidebar__link">📊 Dashboard</a>
    <a href="<?= base_url('admin/cardapio/index.php') ?>" class="admin-sidebar__link">🍔 Cardápios</a>
    <a href="<?= base_url('admin/jogos/index.php') ?>" class="admin-sidebar__link">🎲 Catálogo de Jogos</a>
    <a href="<?= base_url('admin/reservas/index.php') ?>" class="admin-sidebar__link active">📅 Reservas</a>
    <a href="<?= base_url('admin/tasks/index.php') ?>" class="admin-sidebar__link">🏆 Tasks / Pontos</a>
    <div style="margin: var(--space-xl) 0; border-top: 1px solid rgba(201,168,76,0.08);"></div>
    <a href="<?= base_url() ?>" class="admin-sidebar__link">← Voltar ao Site</a>
  </aside>

  <main class="admin-main">
    <?= render_flash() ?>
    <div class="admin-header">
      <h1 class="admin-header__title">Gestão de Reservas</h1>
    </div>

    <!-- Filtros -->
    <div style="margin-bottom: var(--space-xl); display: flex; gap: var(--space-sm); flex-wrap: wrap;">
      <a href="?status=todas" class="btn <?= $filtro === 'todas' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Todas</a>
      <a href="?status=pendente" class="btn <?= $filtro === 'pendente' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Pendentes</a>
      <a href="?status=confirmada" class="btn <?= $filtro === 'confirmada' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Confirmadas</a>
      <a href="?status=fila_espera" class="btn <?= $filtro === 'fila_espera' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Fila de Espera</a>
      <a href="?status=cancelada" class="btn <?= $filtro === 'cancelada' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Canceladas</a>
      <a href="?status=expirada" class="btn <?= $filtro === 'expirada' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Expiradas</a>
    </div>

    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Usuário</th>
            <th>Sala</th>
            <th>Data</th>
            <th>Horário</th>
            <th>Status</th>
            <th>Fila</th>
            <th>Prazo</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($reservas)): ?>
            <tr><td colspan="9" style="text-align:center;color:var(--color-text-muted);">Nenhuma reserva encontrada.</td></tr>
          <?php else: foreach ($reservas as $res):
              $sc = match($res['status']) {
                  'confirmada'=>'badge-success','pendente'=>'badge-warning','fila_espera'=>'badge-info',
                  'cancelada'=>'badge-danger','expirada'=>'badge-neutral',default=>'badge-neutral'
              };
              $sl = match($res['status']) {
                  'confirmada'=>'Confirmada','pendente'=>'Pendente','fila_espera'=>'Fila',
                  'cancelada'=>'Cancelada','expirada'=>'Expirada',default=>$res['status']
              };
          ?>
            <tr>
              <td><?= $res['id'] ?></td>
              <td><strong><?= esc($res['nome_completo']) ?></strong><br><small style="color:var(--color-text-muted);">@<?= esc($res['nome_usuario']) ?></small></td>
              <td><?= esc($res['sala_nome']) ?></td>
              <td><?= date('d/m/Y', strtotime($res['data_reserva'])) ?></td>
              <td><?= substr($res['horario_inicio'],0,5) ?>–<?= substr($res['horario_fim'],0,5) ?></td>
              <td><span class="badge <?= $sc ?>"><?= $sl ?></span></td>
              <td><?= $res['posicao_fila'] ? '#'.$res['posicao_fila'] : '—' ?></td>
              <td style="font-size:0.78rem;"><?= $res['prazo_confirmacao'] ? date('d/m H:i', strtotime($res['prazo_confirmacao'])) : '—' ?></td>
              <td>
                <?php if (in_array($res['status'], ['pendente', 'fila_espera'])): ?>
                  <a href="<?= base_url('admin/reservas/acao.php?id='.$res['id'].'&acao=confirmar') ?>" class="btn btn-primary btn-sm" style="margin-bottom:2px;">✓</a>
                  <a href="<?= base_url('admin/reservas/acao.php?id='.$res['id'].'&acao=cancelar') ?>" class="btn btn-danger btn-sm" onclick="return confirm('Cancelar esta reserva?')">✗</a>
                <?php else: ?>
                  <span style="color:var(--color-text-muted);">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
