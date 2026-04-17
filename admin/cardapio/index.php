<?php
/**
 * Guerreiros Offline - Admin: Gestão de Cardápios (Comidas/Bebidas)
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!is_admin()) {
    set_flash('danger', 'Acesso restrito.');
    redirect(base_url());
}

// Buscar todos os cardápios de comidas/bebidas
$cardapios = [];
$result = mysqli_query($conn, 
    "SELECT c.*, 
        (SELECT COUNT(*) FROM itens_comidas WHERE cardapio_id = c.id) AS total_itens 
     FROM cardapios c 
     WHERE c.tipo = 'comidas_bebidas' 
     ORDER BY c.criado_em DESC"
);
while ($row = mysqli_fetch_assoc($result)) {
    $cardapios[] = $row;
}

// Processar exclusão
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $del_stmt = mysqli_prepare($conn, "DELETE FROM cardapios WHERE id = ? AND tipo = 'comidas_bebidas'");
    mysqli_stmt_bind_param($del_stmt, "i", $del_id);
    mysqli_stmt_execute($del_stmt);
    mysqli_stmt_close($del_stmt);
    set_flash('success', 'Cardápio excluído com sucesso.');
    redirect(base_url('admin/cardapio/index.php'));
}

$page_title = 'Admin - Cardápios';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
$admin_page = 'cardapio';
?>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <a href="<?= base_url('admin/index.php') ?>" class="admin-sidebar__link">📊 Dashboard</a>
    <a href="<?= base_url('admin/cardapio/index.php') ?>" class="admin-sidebar__link active">🍔 Cardápios</a>
    <a href="<?= base_url('admin/jogos/index.php') ?>" class="admin-sidebar__link">🎲 Catálogo de Jogos</a>
    <a href="<?= base_url('admin/reservas/index.php') ?>" class="admin-sidebar__link">📅 Reservas</a>
    <a href="<?= base_url('admin/tasks/index.php') ?>" class="admin-sidebar__link">🏆 Tasks / Pontos</a>
    <div style="margin: var(--space-xl) 0; border-top: 1px solid rgba(201,168,76,0.08);"></div>
    <a href="<?= base_url() ?>" class="admin-sidebar__link">← Voltar ao Site</a>
  </aside>

  <main class="admin-main">
    <?= render_flash() ?>

    <div class="admin-header">
      <h1 class="admin-header__title">Cardápios de Comidas e Bebidas</h1>
      <a href="<?= base_url('admin/cardapio/criar.php') ?>" class="btn btn-primary">+ Novo Cardápio</a>
    </div>

    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Título</th>
            <th>Itens</th>
            <th>Período</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($cardapios)): ?>
            <tr><td colspan="5" style="text-align: center; color: var(--color-text-muted);">Nenhum cardápio cadastrado.</td></tr>
          <?php else: ?>
            <?php foreach ($cardapios as $c): ?>
              <?php
                $hoje = date('Y-m-d');
                $ativo_periodo = (!$c['data_inicio'] || $c['data_inicio'] <= $hoje) && (!$c['data_fim'] || $c['data_fim'] >= $hoje);
                $status = $c['ativo'] && $ativo_periodo ? 'Ativo' : 'Inativo';
                $badge = $c['ativo'] && $ativo_periodo ? 'badge-success' : 'badge-neutral';
              ?>
              <tr>
                <td>
                  <strong style="color: var(--color-parchment);"><?= esc($c['titulo']) ?></strong>
                  <?php if ($c['descricao']): ?>
                    <br><small style="color: var(--color-text-muted);"><?= esc(mb_substr($c['descricao'], 0, 60)) ?>...</small>
                  <?php endif; ?>
                </td>
                <td><?= (int)$c['total_itens'] ?> itens</td>
                <td style="font-size: 0.82rem;">
                  <?php if ($c['data_inicio'] || $c['data_fim']): ?>
                    <?= $c['data_inicio'] ? date('d/m/Y', strtotime($c['data_inicio'])) : '—' ?> 
                    até 
                    <?= $c['data_fim'] ? date('d/m/Y', strtotime($c['data_fim'])) : '—' ?>
                  <?php else: ?>
                    <span style="color: var(--color-text-muted);">Sem período definido</span>
                  <?php endif; ?>
                </td>
                <td><span class="badge <?= $badge ?>"><?= $status ?></span></td>
                <td>
                  <a href="<?= base_url('admin/cardapio/editar.php?id=' . $c['id']) ?>" class="btn btn-outline btn-sm">Editar</a>
                  <a href="<?= base_url('admin/cardapio/index.php?delete=' . $c['id']) ?>" 
                     class="btn btn-danger btn-sm" 
                     onclick="return confirm('Excluir este cardápio e todos os seus itens?');">Excluir</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
