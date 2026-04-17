<?php
/**
 * Guerreiros Offline - Admin: Criar Cardápio com Blocos Dinâmicos
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!is_admin()) {
    set_flash('danger', 'Acesso restrito.');
    redirect(base_url());
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de segurança inválido.';
    } else {
        $titulo = trim($_POST['titulo'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $data_inicio = trim($_POST['data_inicio'] ?? '') ?: null;
        $data_fim = trim($_POST['data_fim'] ?? '') ?: null;
        $ativo = isset($_POST['ativo']) ? 1 : 0;

        if (empty($titulo)) {
            $errors[] = 'O título do cardápio é obrigatório.';
        }

        if (empty($errors)) {
            // Inserir cardápio
            $stmt = mysqli_prepare($conn, 
                "INSERT INTO cardapios (titulo, descricao, tipo, data_inicio, data_fim, ativo) VALUES (?, ?, 'comidas_bebidas', ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "ssssi", $titulo, $descricao, $data_inicio, $data_fim, $ativo);
            mysqli_stmt_execute($stmt);
            $cardapio_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            // Processar blocos de itens
            $itens_nomes = $_POST['item_nome'] ?? [];
            $itens_desc = $_POST['item_descricao'] ?? [];
            $itens_ingr = $_POST['item_ingredientes'] ?? [];
            $itens_preco = $_POST['item_preco'] ?? [];
            $itens_destaque = $_POST['item_destaque'] ?? [];

            for ($i = 0; $i < count($itens_nomes); $i++) {
                $nome = trim($itens_nomes[$i] ?? '');
                if (empty($nome)) continue;

                $desc_item = trim($itens_desc[$i] ?? '');
                $ingredientes = trim($itens_ingr[$i] ?? '');
                $preco = floatval(str_replace(',', '.', $itens_preco[$i] ?? '0'));
                $destaque = isset($itens_destaque[$i]) ? 1 : 0;
                $ordem = $i;

                // Upload de imagem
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
                    if ($upload['success']) {
                        $imagem_path = 'comidas/' . $upload['filename'];
                    }
                }

                $item_stmt = mysqli_prepare($conn, 
                    "INSERT INTO itens_comidas (cardapio_id, nome, descricao, ingredientes, preco, imagem, destaque_mes, ordem) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($item_stmt, "isssdsii", 
                    $cardapio_id, $nome, $desc_item, $ingredientes, $preco, $imagem_path, $destaque, $ordem
                );
                mysqli_stmt_execute($item_stmt);
                mysqli_stmt_close($item_stmt);
            }

            set_flash('success', 'Cardápio criado com sucesso!');
            redirect(base_url('admin/cardapio/index.php'));
        }
    }
}

$page_title = 'Admin - Novo Cardápio';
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
    <?= render_flash() ?>

    <div class="admin-header">
      <h1 class="admin-header__title">Novo Cardápio de Comidas/Bebidas</h1>
      <a href="<?= base_url('admin/cardapio/index.php') ?>" class="btn btn-outline btn-sm">← Voltar</a>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger"><?= esc($errors[0]) ?><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="cardapio-form">
      <?= csrf_field() ?>

      <!-- Dados do cardápio principal -->
      <div style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl); margin-bottom: var(--space-xl);">
        <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Dados do Cardápio</h3>

        <div class="form-group">
          <label for="titulo">Título do Cardápio *</label>
          <input type="text" name="titulo" id="titulo" class="form-control" placeholder="Ex: Cardápio de Verão" required>
        </div>

        <div class="form-group">
          <label for="descricao">Descrição</label>
          <textarea name="descricao" id="descricao" class="form-control" rows="2" placeholder="Descrição do cardápio (opcional)"></textarea>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: var(--space-md); align-items: end;">
          <div class="form-group" style="margin-bottom: 0;">
            <label for="data_inicio">Data de Início</label>
            <input type="date" name="data_inicio" id="data_inicio" class="form-control">
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label for="data_fim">Data de Fim</label>
            <input type="date" name="data_fim" id="data_fim" class="form-control">
          </div>
          <div class="form-group" style="margin-bottom: 0; display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.2rem;">
            <input type="checkbox" name="ativo" id="ativo" checked style="accent-color: var(--color-gold); width: 18px; height: 18px;">
            <label for="ativo" style="text-transform: none; letter-spacing: 0; margin-bottom: 0; cursor: pointer;">Ativo</label>
          </div>
        </div>
      </div>

      <!-- Blocos de itens dinâmicos -->
      <div style="margin-bottom: var(--space-lg); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="color: var(--color-gold);">Itens do Cardápio</h3>
        <button type="button" class="btn btn-primary btn-sm" onclick="addItemBlock()">+ Adicionar Item</button>
      </div>

      <div id="itens-container">
        <!-- Bloco 1 (inicial) -->
        <div class="item-block" data-index="0" style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl); margin-bottom: var(--space-lg); position: relative;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-md);">
            <span style="font-family: var(--font-display); font-size: 0.9rem; color: var(--color-gold-dim);">Bloco 1</span>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeItemBlock(this)" style="display: none;">Remover</button>
          </div>

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-md);">
            <div class="form-group">
              <label>Nome do Item *</label>
              <input type="text" name="item_nome[]" class="form-control" placeholder="Ex: X-Burger Medieval" required>
            </div>
            <div class="form-group">
              <label>Preço (R$) *</label>
              <input type="text" name="item_preco[]" class="form-control" placeholder="0,00" required>
            </div>
          </div>

          <div class="form-group">
            <label>Descrição</label>
            <textarea name="item_descricao[]" class="form-control" rows="2" placeholder="Descrição do item"></textarea>
          </div>

          <div class="form-group">
            <label>Ingredientes</label>
            <input type="text" name="item_ingredientes[]" class="form-control" placeholder="Ex: Pão, carne, queijo, alface, tomate">
          </div>

          <div style="display: grid; grid-template-columns: 1fr auto; gap: var(--space-md); align-items: end;">
            <div class="form-group" style="margin-bottom: 0;">
              <label>Imagem (.jpg, .png, .webp)</label>
              <input type="file" name="item_imagem[]" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <div class="form-group" style="margin-bottom: 0; display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.5rem;">
              <input type="checkbox" name="item_destaque[0]" style="accent-color: var(--color-gold); width: 16px; height: 16px;">
              <label style="text-transform: none; letter-spacing: 0; margin-bottom: 0; font-size: 0.8rem; white-space: nowrap;">★ Destaque do Mês</label>
            </div>
          </div>
        </div>
      </div>

      <div style="display: flex; gap: var(--space-md); justify-content: flex-end; margin-top: var(--space-xl);">
        <a href="<?= base_url('admin/cardapio/index.php') ?>" class="btn btn-outline">Cancelar</a>
        <button type="submit" class="btn btn-primary btn-lg">Salvar Cardápio</button>
      </div>
    </form>
  </main>
</div>

<script>
let itemIndex = 1;

function addItemBlock() {
  const container = document.getElementById('itens-container');
  const block = document.createElement('div');
  block.className = 'item-block';
  block.dataset.index = itemIndex;
  block.style.cssText = 'background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl); margin-bottom: var(--space-lg); position: relative; animation: alertSlideIn 0.3s ease;';
  
  block.innerHTML = `
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-md);">
      <span style="font-family: var(--font-display); font-size: 0.9rem; color: var(--color-gold-dim);">Bloco ${itemIndex + 1}</span>
      <button type="button" class="btn btn-danger btn-sm" onclick="removeItemBlock(this)">Remover</button>
    </div>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-md);">
      <div class="form-group">
        <label>Nome do Item *</label>
        <input type="text" name="item_nome[]" class="form-control" placeholder="Ex: Coca-Cola 350ml" required>
      </div>
      <div class="form-group">
        <label>Preço (R$) *</label>
        <input type="text" name="item_preco[]" class="form-control" placeholder="0,00" required>
      </div>
    </div>
    <div class="form-group">
      <label>Descrição</label>
      <textarea name="item_descricao[]" class="form-control" rows="2" placeholder="Descrição do item"></textarea>
    </div>
    <div class="form-group">
      <label>Ingredientes</label>
      <input type="text" name="item_ingredientes[]" class="form-control" placeholder="Ex: Pão, carne, queijo">
    </div>
    <div style="display: grid; grid-template-columns: 1fr auto; gap: var(--space-md); align-items: end;">
      <div class="form-group" style="margin-bottom: 0;">
        <label>Imagem (.jpg, .png, .webp)</label>
        <input type="file" name="item_imagem[]" class="form-control" accept=".jpg,.jpeg,.png,.webp">
      </div>
      <div class="form-group" style="margin-bottom: 0; display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.5rem;">
        <input type="checkbox" name="item_destaque[${itemIndex}]" style="accent-color: var(--color-gold); width: 16px; height: 16px;">
        <label style="text-transform: none; letter-spacing: 0; margin-bottom: 0; font-size: 0.8rem; white-space: nowrap;">★ Destaque do Mês</label>
      </div>
    </div>
  `;
  
  container.appendChild(block);
  itemIndex++;
  updateBlockNumbers();
  block.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function removeItemBlock(btn) {
  const block = btn.closest('.item-block');
  block.style.opacity = '0';
  block.style.transform = 'translateY(-10px)';
  setTimeout(() => {
    block.remove();
    updateBlockNumbers();
  }, 300);
}

function updateBlockNumbers() {
  const blocks = document.querySelectorAll('.item-block');
  blocks.forEach((block, i) => {
    const label = block.querySelector('span');
    if (label) label.textContent = `Bloco ${i + 1}`;
    // Mostrar/ocultar botão remover (manter pelo menos 1 bloco)
    const removeBtn = block.querySelector('.btn-danger');
    if (removeBtn) removeBtn.style.display = blocks.length > 1 ? '' : 'none';
  });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
