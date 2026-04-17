<?php
/**
 * Guerreiros Offline - Admin: Catálogo de Jogos - Listagem
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!is_admin()) { redirect(base_url()); }

$cardapios = [];
$result = mysqli_query($conn, 
    "SELECT c.*, (SELECT COUNT(*) FROM itens_jogos WHERE cardapio_id = c.id) AS total_jogos 
     FROM cardapios c WHERE c.tipo = 'jogos' ORDER BY c.criado_em DESC"
);
while ($row = mysqli_fetch_assoc($result)) { $cardapios[] = $row; }

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $d = mysqli_prepare($conn, "DELETE FROM cardapios WHERE id = ? AND tipo = 'jogos'");
    mysqli_stmt_bind_param($d, "i", $del_id);
    mysqli_stmt_execute($d);
    mysqli_stmt_close($d);
    set_flash('success', 'Catálogo excluído.');
    redirect(base_url('admin/jogos/index.php'));
}

$page_title = 'Admin - Catálogo de Jogos';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <a href="<?= base_url('admin/index.php') ?>" class="admin-sidebar__link">📊 Dashboard</a>
    <a href="<?= base_url('admin/cardapio/index.php') ?>" class="admin-sidebar__link">🍔 Cardápios</a>
    <a href="<?= base_url('admin/jogos/index.php') ?>" class="admin-sidebar__link active">🎲 Catálogo de Jogos</a>
    <a href="<?= base_url('admin/reservas/index.php') ?>" class="admin-sidebar__link">📅 Reservas</a>
    <a href="<?= base_url('admin/tasks/index.php') ?>" class="admin-sidebar__link">🏆 Tasks / Pontos</a>
    <div style="margin: var(--space-xl) 0; border-top: 1px solid rgba(201,168,76,0.08);"></div>
    <a href="<?= base_url() ?>" class="admin-sidebar__link">← Voltar ao Site</a>
  </aside>

  <main class="admin-main">
    <?= render_flash() ?>
    <div class="admin-header">
      <h1 class="admin-header__title">Catálogos de Jogos</h1>
      <a href="<?= base_url('admin/jogos/criar.php') ?>" class="btn btn-primary">+ Novo Catálogo</a>
    </div>

    <div class="table-wrapper">
      <table class="table">
        <thead><tr><th>Título</th><th>Jogos</th><th>Período</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
          <?php if (empty($cardapios)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--color-text-muted);">Nenhum catálogo cadastrado.</td></tr>
          <?php else: foreach ($cardapios as $c):
              $hoje = date('Y-m-d');
              $ap = (!$c['data_inicio'] || $c['data_inicio'] <= $hoje) && (!$c['data_fim'] || $c['data_fim'] >= $hoje);
              $st = $c['ativo'] && $ap ? 'Ativo' : 'Inativo';
              $bg = $c['ativo'] && $ap ? 'badge-success' : 'badge-neutral';
          ?>
            <tr>
              <td><strong style="color:var(--color-parchment);"><?= esc($c['titulo']) ?></strong></td>
              <td><?= (int)$c['total_jogos'] ?> jogos</td>
              <td style="font-size:0.82rem;">
                <?= $c['data_inicio'] ? date('d/m/Y', strtotime($c['data_inicio'])) : '—' ?> até <?= $c['data_fim'] ? date('d/m/Y', strtotime($c['data_fim'])) : '—' ?>
              </td>
              <td><span class="badge <?= $bg ?>"><?= $st ?></span></td>
              <td>
                <a href="<?= base_url('admin/jogos/criar.php?id=' . $c['id']) ?>" class="btn btn-outline btn-sm">Editar</a>
                <a href="?delete=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Excluir catálogo e todos os jogos?')">Excluir</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
