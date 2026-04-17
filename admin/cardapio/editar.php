<?php
/**
 * Guerreiros Offline - Admin: Editar Cardápio com Blocos
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!is_admin()) { redirect(base_url()); }

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { redirect(base_url('admin/cardapio/index.php')); }

// Buscar cardápio
$stmt = mysqli_prepare($conn, "SELECT * FROM cardapios WHERE id = ? AND tipo = 'comidas_bebidas' LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$cardapio = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$cardapio) {
    set_flash('danger', 'Cardápio não encontrado.');
    redirect(base_url('admin/cardapio/index.php'));
}

// Buscar itens existentes
$itens_stmt = mysqli_prepare($conn, "SELECT * FROM itens_comidas WHERE cardapio_id = ? ORDER BY ordem ASC");
mysqli_stmt_bind_param($itens_stmt, "i", $id);
mysqli_stmt_execute($itens_stmt);
$itens_result = mysqli_stmt_get_result($itens_stmt);
$itens_existentes = [];
while ($row = mysqli_fetch_assoc($itens_result)) { $itens_existentes[] = $row; }
mysqli_stmt_close($itens_stmt);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token inválido.';
    } else {
        $titulo = trim($_POST['titulo'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $data_inicio = trim($_POST['data_inicio'] ?? '') ?: null;
        $data_fim = trim($_POST['data_fim'] ?? '') ?: null;
        $ativo = isset($_POST['ativo']) ? 1 : 0;

        if (empty($titulo)) { $errors[] = 'Título obrigatório.'; }

        if (empty($errors)) {
            // Atualizar cardápio
            $upd = mysqli_prepare($conn, "UPDATE cardapios SET titulo=?, descricao=?, data_inicio=?, data_fim=?, ativo=? WHERE id=?");
            mysqli_stmt_bind_param($upd, "ssssii", $titulo, $descricao, $data_inicio, $data_fim, $ativo, $id);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);

            // Remover itens antigos que foram marcados para exclusão
            $itens_manter = $_POST['item_id'] ?? [];
            if (!empty($itens_manter)) {
                $manter_ids = array_filter(array_map('intval', $itens_manter));
                if (!empty($manter_ids)) {
                    $placeholders = implode(',', array_fill(0, count($manter_ids), '?'));
                    $types = str_repeat('i', count($manter_ids) + 1);
                    $del_q = "DELETE FROM itens_comidas WHERE cardapio_id = ? AND id NOT IN ($placeholders)";
                    $del_s = mysqli_prepare($conn, $del_q);
                    $params = array_merge([$id], $manter_ids);
                    mysqli_stmt_bind_param($del_s, $types, ...$params);
                    mysqli_stmt_execute($del_s);
                    mysqli_stmt_close($del_s);
                }
            }

            // Atualizar/Inserir itens
            $itens_ids = $_POST['item_id'] ?? [];
            $itens_nomes = $_POST['item_nome'] ?? [];
            $itens_desc = $_POST['item_descricao'] ?? [];
            $itens_ingr = $_POST['item_ingredientes'] ?? [];
            $itens_preco = $_POST['item_preco'] ?? [];
            $itens_destaque = $_POST['item_destaque'] ?? [];

            for ($i = 0; $i < count($itens_nomes); $i++) {
                $nome = trim($itens_nomes[$i] ?? '');
                if (empty($nome)) continue;

                $item_id = (int)($itens_ids[$i] ?? 0);
                $desc_item = trim($itens_desc[$i] ?? '');
                $ingredientes = trim($itens_ingr[$i] ?? '');
                $preco = floatval(str_replace(',', '.', $itens_preco[$i] ?? '0'));
                $destaque = isset($itens_destaque[$i]) ? 1 : 0;
                $ordem = $i;

                // Upload
                $imagem_path = null;
                if (isset($_FILES['item_imagem']['name'][$i]) && $_FILES['item_imagem']['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['item_imagem']['name'][$i],
                        'type' => $_FILES['item_imagem']['type'][$i],
                        'tmp_name' => $_FILES['item_imagem']['tmp_name'][$i],
                        'error' => $_FILES['item_imagem']['error'][$i],
                        'size' => $_FILES['item_imagem']['size'][$i],
                    ];
                    $upload = upload_image($file, 'comidas');
                    if ($upload['success']) { $imagem_path = 'comidas/' . $upload['filename']; }
                }

                if ($item_id > 0) {
                    // Atualizar existente
                    if ($imagem_path) {
                        $u = mysqli_prepare($conn, "UPDATE itens_comidas SET nome=?, descricao=?, ingredientes=?, preco=?, imagem=?, destaque_mes=?, ordem=? WHERE id=?");
                        mysqli_stmt_bind_param($u, "sssdsiis", $nome, $desc_item, $ingredientes, $preco, $imagem_path, $destaque, $ordem, $item_id);
                    } else {
                        $u = mysqli_prepare($conn, "UPDATE itens_comidas SET nome=?, descricao=?, ingredientes=?, preco=?, destaque_mes=?, ordem=? WHERE id=?");
                        mysqli_stmt_bind_param($u, "sssdiis", $nome, $desc_item, $ingredientes, $preco, $destaque, $ordem, $item_id);
                    }
                    mysqli_stmt_execute($u);
                    mysqli_stmt_close($u);
                } else {
                    // Inserir novo
                    $ins = mysqli_prepare($conn, "INSERT INTO itens_comidas (cardapio_id, nome, descricao, ingredientes, preco, imagem, destaque_mes, ordem) VALUES (?,?,?,?,?,?,?,?)");
                    mysqli_stmt_bind_param($ins, "isssdsii", $id, $nome, $desc_item, $ingredientes, $preco, $imagem_path, $destaque, $ordem);
                    mysqli_stmt_execute($ins);
                    mysqli_stmt_close($ins);
                }
            }

            set_flash('success', 'Cardápio atualizado com sucesso!');
            redirect(base_url('admin/cardapio/index.php'));
        }
    }
}

$page_title = 'Admin - Editar Cardápio';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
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
    <div class="admin-header">
      <h1 class="admin-header__title">Editar: <?= esc($cardapio['titulo']) ?></h1>
      <a href="<?= base_url('admin/cardapio/index.php') ?>" class="btn btn-outline btn-sm">← Voltar</a>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger"><?= esc($errors[0]) ?><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl); margin-bottom: var(--space-xl);">
        <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Dados do Cardápio</h3>
        <div class="form-group">
          <label for="titulo">Título *</label>
          <input type="text" name="titulo" id="titulo" class="form-control" value="<?= esc($cardapio['titulo']) ?>" required>
        </div>
        <div class="form-group">
          <label for="descricao">Descrição</label>
          <textarea name="descricao" id="descricao" class="form-control" rows="2"><?= esc($cardapio['descricao']) ?></textarea>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: var(--space-md); align-items: end;">
          <div class="form-group" style="margin-bottom: 0;">
            <label>Data Início</label>
            <input type="date" name="data_inicio" class="form-control" value="<?= esc($cardapio['data_inicio'] ?? '') ?>">
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label>Data Fim</label>
            <input type="date" name="data_fim" class="form-control" value="<?= esc($cardapio['data_fim'] ?? '') ?>">
          </div>
          <div style="display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.2rem;">
            <input type="checkbox" name="ativo" id="ativo" <?= $cardapio['ativo'] ? 'checked' : '' ?> style="accent-color: var(--color-gold); width: 18px; height: 18px;">
            <label for="ativo" style="font-family: var(--font-ui); font-size: 0.82rem;">Ativo</label>
          </div>
        </div>
      </div>

      <div style="margin-bottom: var(--space-lg); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="color: var(--color-gold);">Itens do Cardápio</h3>
        <button type="button" class="btn btn-primary btn-sm" onclick="addItemBlock()">+ Adicionar Item</button>
      </div>

      <div id="itens-container">
        <?php foreach ($itens_existentes as $i => $item): ?>
          <div class="item-block" data-index="<?= $i ?>" style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl); margin-bottom: var(--space-lg);">
            <input type="hidden" name="item_id[]" value="<?= (int)$item['id'] ?>">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-md);">
              <span style="font-family: var(--font-display); font-size: 0.9rem; color: var(--color-gold-dim);">Bloco <?= $i + 1 ?></span>
              <button type="button" class="btn btn-danger btn-sm" onclick="removeItemBlock(this)">Remover</button>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-md);">
              <div class="form-group"><label>Nome *</label><input type="text" name="item_nome[]" class="form-control" value="<?= esc($item['nome']) ?>" required></div>
              <div class="form-group"><label>Preço (R$) *</label><input type="text" name="item_preco[]" class="form-control" value="<?= number_format($item['preco'], 2, ',', '') ?>" required></div>
            </div>
            <div class="form-group"><label>Descrição</label><textarea name="item_descricao[]" class="form-control" rows="2"><?= esc($item['descricao']) ?></textarea></div>
            <div class="form-group"><label>Ingredientes</label><input type="text" name="item_ingredientes[]" class="form-control" value="<?= esc($item['ingredientes']) ?>"></div>
            <div style="display: grid; grid-template-columns: 1fr auto; gap: var(--space-md); align-items: end;">
              <div class="form-group" style="margin-bottom: 0;">
                <label>Imagem <?php if ($item['imagem']): ?><small style="color: var(--color-text-muted);">(atual: <?= esc(basename($item['imagem'])) ?>)</small><?php endif; ?></label>
                <input type="file" name="item_imagem[]" class="form-control" accept=".jpg,.jpeg,.png,.webp">
              </div>
              <div style="display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.5rem;">
                <input type="checkbox" name="item_destaque[<?= $i ?>]" <?= $item['destaque_mes'] ? 'checked' : '' ?> style="accent-color: var(--color-gold); width: 16px; height: 16px;">
                <label style="font-family: var(--font-ui); font-size: 0.8rem; white-space: nowrap;">★ Destaque</label>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div style="display: flex; gap: var(--space-md); justify-content: flex-end; margin-top: var(--space-xl);">
        <a href="<?= base_url('admin/cardapio/index.php') ?>" class="btn btn-outline">Cancelar</a>
        <button type="submit" class="btn btn-primary btn-lg">Salvar Alterações</button>
      </div>
    </form>
  </main>
</div>

<script>
let itemIndex = <?= count($itens_existentes) ?>;

function addItemBlock() {
  const container = document.getElementById('itens-container');
  const block = document.createElement('div');
  block.className = 'item-block';
  block.dataset.index = itemIndex;
  block.style.cssText = 'background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl); margin-bottom: var(--space-lg); animation: alertSlideIn 0.3s ease;';
  block.innerHTML = `
    <input type="hidden" name="item_id[]" value="0">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-md);">
      <span style="font-family: var(--font-display); font-size: 0.9rem; color: var(--color-gold-dim);">Bloco ${itemIndex + 1}</span>
      <button type="button" class="btn btn-danger btn-sm" onclick="removeItemBlock(this)">Remover</button>
    </div>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-md);">
      <div class="form-group"><label>Nome *</label><input type="text" name="item_nome[]" class="form-control" required></div>
      <div class="form-group"><label>Preço (R$) *</label><input type="text" name="item_preco[]" class="form-control" required></div>
    </div>
    <div class="form-group"><label>Descrição</label><textarea name="item_descricao[]" class="form-control" rows="2"></textarea></div>
    <div class="form-group"><label>Ingredientes</label><input type="text" name="item_ingredientes[]" class="form-control"></div>
    <div style="display: grid; grid-template-columns: 1fr auto; gap: var(--space-md); align-items: end;">
      <div class="form-group" style="margin-bottom: 0;"><label>Imagem</label><input type="file" name="item_imagem[]" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
      <div style="display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.5rem;">
        <input type="checkbox" name="item_destaque[${itemIndex}]" style="accent-color: var(--color-gold); width: 16px; height: 16px;">
        <label style="font-family: var(--font-ui); font-size: 0.8rem; white-space: nowrap;">★ Destaque</label>
      </div>
    </div>`;
  container.appendChild(block);
  itemIndex++;
  updateBlockNumbers();
  block.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function removeItemBlock(btn) {
  const block = btn.closest('.item-block');
  block.style.opacity = '0';
  setTimeout(() => { block.remove(); updateBlockNumbers(); }, 300);
}

function updateBlockNumbers() {
  document.querySelectorAll('.item-block').forEach((block, i) => {
    const label = block.querySelector('span');
    if (label) label.textContent = `Bloco ${i + 1}`;
  });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
